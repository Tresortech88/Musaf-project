<?php
namespace App\Services;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Seul point d'entrée pour changer le statut d'une commande : transitions, historique, stock et ledger. */
final class OrderWorkflow
{
    private const PRE_DELIVERY = [
        OrderStatus::PendingPayment, OrderStatus::Confirmed, OrderStatus::Preparing,
        OrderStatus::ReadyForPickup, OrderStatus::DeliveryFailed,
    ];

    public function transition(Order $order, OrderStatus $to, ?User $actor = null, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $to, $actor, $note) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (!$o->status->canGoTo($to)) {
                throw new InvalidTransition("Transition interdite : {$o->status->value} vers {$to->value}");
            }
            if ($actor && !$to->allowedFor($actor->role)) {
                throw new InvalidTransition("Le rôle {$actor->role->value} ne peut pas passer la commande à {$to->value}");
            }
            $this->apply($o, $to, $actor?->id, $note);
            return $o;
        });
    }

    public function openDispute(Order $order, string $reason, ?string $details = null, ?User $by = null): Order
    {
        return DB::transaction(function () use ($order, $reason, $details, $by) {
            $o = $this->transition($order, OrderStatus::Disputed, $by, $reason);
            Dispute::create(['order_id' => $o->id, 'opened_by' => $by?->id, 'reason' => $reason, 'details' => $details]);
            return $o;
        });
    }

    /** decision : refund (annule, commission annulée) | reject (retour à l'état précédent) | redeliver (nouvelle livraison). */
    public function resolveDispute(Order $order, string $decision, User $admin): Order
    {
        return DB::transaction(function () use ($order, $decision, $admin) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($o->status !== OrderStatus::Disputed) {
                throw new InvalidTransition('Cette commande n’est pas en litige.');
            }
            $before = OrderStatus::from($o->status_before_dispute);
            $target = match ($decision) {
                'refund' => OrderStatus::Cancelled,
                'redeliver' => OrderStatus::OutForDelivery,
                'reject' => $before,
                default => throw new InvalidTransition('Décision inconnue.'),
            };
            if ($decision === 'refund') {
                $o->ledger()->where('state', 'blocked')->delete();
            } else {
                $o->ledger()->where('state', 'blocked')->update(['state' => 'pending']);
            }
            $this->apply($o, $target, $admin->id, "Litige résolu : {$decision}");
            Dispute::where('order_id', $o->id)->where('status', 'open')
                ->update(['status' => 'resolved', 'decision' => $decision, 'resolved_at' => now()]);
            return $o;
        });
    }

    /** Règle 4 : commission disponible 24 h après la vente validée. Appelée par la commande planifiée. */
    public function releaseDueCommissions(): int
    {
        $n = 0;
        Order::where('status', OrderStatus::CommissionPending->value)
            ->where('commission_available_at', '<=', now())->pluck('id')
            ->each(function ($id) use (&$n) {
                DB::transaction(function () use ($id, &$n) {
                    $o = Order::whereKey($id)->lockForUpdate()->first();
                    if ($o && $o->status === OrderStatus::CommissionPending) {
                        $this->apply($o, OrderStatus::CommissionAvailable, null, 'Délai de commission écoulé');
                        $n++;
                    }
                });
            });
        return $n;
    }

    /** Annule les commandes dont l'acompte n'a jamais été payé (libère le stock réservé). */
    public function expireUnpaid(): int
    {
        $n = 0;
        $cutoff = now()->subHours((int) config('musaf.unpaid_expiry_hours'));
        Order::where('status', OrderStatus::PendingPayment->value)->where('created_at', '<', $cutoff)
            ->whereDoesntHave('payments', fn ($q) => $q->whereIn('status', ['waiting', 'succeeded', 'review']))
            ->pluck('id')->each(function ($id) use (&$n) {
                DB::transaction(function () use ($id, &$n) {
                    $o = Order::whereKey($id)->lockForUpdate()->first();
                    if ($o && $o->status === OrderStatus::PendingPayment) {
                        $this->apply($o, OrderStatus::Cancelled, null, 'Acompte non payé, commande expirée');
                        $n++;
                    }
                });
            });
        return $n;
    }

    private function apply(Order $o, OrderStatus $to, ?int $actorId, ?string $note): void
    {
        $from = $o->status;
        if ($to === OrderStatus::Disputed) {
            $o->status_before_dispute = $from->value;
        }
        if ($to === OrderStatus::Delivered) {
            $o->delivered_at = now();
        }
        $o->status = $to;
        $o->save();
        OrderStatusHistory::create([
            'order_id' => $o->id, 'from_status' => $from->value, 'to_status' => $to->value,
            'actor_id' => $actorId, 'note' => $note,
        ]);
        OrderStatusChanged::dispatch($o, $from, $to);

        match ($to) {
            OrderStatus::Cancelled => $this->restock($o, $from),
            OrderStatus::Disputed => $o->ledger()->where('state', 'pending')->update(['state' => 'blocked']),
            OrderStatus::BalancePaid => $this->onBalancePaid($o),
            OrderStatus::CommissionAvailable => $o->ledger()->where('state', 'pending')
                ->update(['state' => 'available', 'available_at' => now()]),
            default => null,
        };
    }

    private function restock(Order $o, OrderStatus $from): void
    {
        $was = $from === OrderStatus::Disputed ? OrderStatus::from($o->status_before_dispute) : $from;
        if (in_array($was, self::PRE_DELIVERY, true)) {
            Product::whereKey($o->product_id)->increment('stock', $o->quantity);
        }
    }

    /** Solde payé : on fige la répartition dans le ledger, la vente est réalisée, la commission passe en attente. */
    private function onBalancePaid(Order $o): void
    {
        $s = CommissionEngine::split($o->unit_base_price, $o->unit_commission, $o->logistics_fee, $o->quantity, $o->total, (bool) $o->affiliate_id);
        $rows = [
            ['supplier', $o->merchant_id, $s['supplier']],
            ['affiliate', $o->affiliate_id, $s['affiliate']],
            ['logistics', $o->courier_id, $s['logistics']],
            ['musaf', null, $s['musaf']],
        ];
        foreach ($rows as [$party, $userId, $amount]) {
            if ($amount != 0.0) {
                $o->ledger()->create(['party' => $party, 'user_id' => $userId, 'amount' => $amount, 'state' => 'pending']);
            }
        }
        $this->apply($o, OrderStatus::SaleCompleted, null, 'Vente réalisée');
        $o->commission_available_at = now()->addHours((int) config('musaf.commission_delay_hours'));
        $o->save();
        $this->apply($o, OrderStatus::CommissionPending, null, 'Commission en attente');
    }
}
