<?php
namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\AffiliateLink;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Création d'une commande : stock réservé, attribution (règles 2, 3, 5, 7, 8), plan 25/75, paiement de l'acompte. */
final class OrderPlacement
{
    public function __construct(private PaymentService $payments, private OrderWorkflow $workflow) {}

    /** @return array{0: Order, 1: Payment} */
    public function place(Product $product, array $d, ?AffiliateLink $link, ?User $buyer = null): array
    {
        $order = DB::transaction(function () use ($product, $d, $link, $buyer) {
            $p = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $qty = (int) $d['quantity'];
            if (!$p->isPurchasable() || $p->stock < $qty) {
                throw new OutOfStock('Ce produit n’est plus disponible en quantité suffisante.');
            }
            $affiliate = $this->resolveAffiliate($p, $link, $d['phone'], $buyer);
            $total = round($p->price * $qty, 2);
            [$deposit, $balance] = PaymentPlan::split($total, (float) config('musaf.deposit_rate'), (bool) config('cinetpay.integer_amounts'));
            $p->decrement('stock', $qty);

            do {
                $number = 'MSF-' . date('ymd') . '-' . strtoupper(Str::random(4));
            } while (Order::where('number', $number)->exists());

            $o = Order::create([
                'number' => $number, 'track_token' => Str::random(32),
                'product_id' => $p->id, 'merchant_id' => $p->merchant_id,
                'affiliate_id' => $affiliate?->id, 'affiliate_link_id' => $affiliate ? $link->id : null,
                'customer_name' => $d['name'], 'customer_phone' => $d['phone'], 'customer_email' => $d['email'] ?? null,
                'commune' => $d['commune'], 'address' => $d['address'], 'quantity' => $qty,
                'unit_price' => $p->price, 'unit_base_price' => $p->base_price, 'unit_commission' => $p->affiliate_commission,
                'logistics_fee' => $p->logistics_fee, 'total' => $total, 'deposit_amount' => $deposit, 'balance_amount' => $balance,
                'currency' => config('cinetpay.currency'), 'status' => OrderStatus::PendingPayment->value,
                'pickup_code' => (string) random_int(1000, 9999), 'delivery_code' => (string) random_int(1000, 9999),
            ]);
            OrderStatusHistory::create(['order_id' => $o->id, 'from_status' => null, 'to_status' => OrderStatus::PendingPayment->value, 'note' => 'Commande créée']);
            return $o;
        });

        try {
            $payment = $this->payments->startDeposit($order);
        } catch (\Throwable $e) {
            $this->workflow->transition($order, OrderStatus::Cancelled, null, 'Échec d’initialisation du paiement');
            throw $e;
        }
        return [$order, $payment];
    }

    /** Règle 7 : lien invalide = pas d'erreur, juste pas d'attribution. Règle 3 : auto-achat = pas de commission. */
    private function resolveAffiliate(Product $p, ?AffiliateLink $link, string $customerPhone, ?User $buyer): ?User
    {
        if (!$link || $link->product_id !== $p->id) {
            return null;
        }
        $aff = $link->affiliate;
        if (!$aff || $aff->status !== 'active' || $aff->affiliateProfile?->status !== 'approved') {
            return null;
        }
        if (Phone::same($customerPhone, $aff->phone) || ($buyer && $buyer->id === $aff->id)) {
            return null;
        }
        return $aff;
    }
}
