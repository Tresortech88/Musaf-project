<?php
namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class PaymentService
{
    public function __construct(private CinetPayService $cinetpay, private OrderWorkflow $workflow) {}

    public function startDeposit(Order $order): Payment
    {
        return $this->start($order, 'deposit', $order->deposit_amount);
    }

    public function startBalance(Order $order): Payment
    {
        if ($order->status !== OrderStatus::Delivered) {
            throw new InvalidTransition('Le solde se paie une fois la commande livrée.');
        }
        return $this->start($order, 'balance', $order->balance_amount);
    }

    private function start(Order $order, string $kind, float $amount): Payment
    {
        $payment = Payment::create([
            'order_id' => $order->id, 'kind' => $kind, 'amount' => $amount, 'currency' => config('cinetpay.currency'),
            'provider_tx' => sprintf('MSF-%s-%s-%s', $order->number, $kind === 'deposit' ? 'D' : 'B', strtoupper(Str::random(6))),
        ]);
        $data = $this->cinetpay->init($payment, $order);
        $payment->update(['payment_token' => $data['payment_token'], 'payment_url' => $data['payment_url']]);
        return $payment;
    }

    /** Appelée par la notification ET par la page de retour : idempotente, vérifie toujours auprès de CinetPay. */
    public function confirm(string $transactionId): ?Payment
    {
        $payment = Payment::where('provider_tx', $transactionId)->first();
        if (!$payment) {
            Log::warning('CinetPay : transaction inconnue', ['tx' => $transactionId]);
            return null;
        }
        if ($payment->status === 'succeeded') {
            return $payment;
        }
        $res = $this->cinetpay->check($transactionId);
        $status = $res['data']['status'] ?? null;

        if (($res['code'] ?? null) === '00' && $status === 'ACCEPTED') {
            $paid = (float) ($res['data']['amount'] ?? 0);
            $cur = strtoupper((string) ($res['data']['currency'] ?? ''));
            if (abs($paid - $payment->amount) > 0.01 || $cur !== $payment->currency) {
                Log::critical('CinetPay : montant ou devise différent', ['tx' => $transactionId, 'expected' => $payment->amount, 'got' => $paid, 'cur' => $cur]);
                $payment->update(['status' => 'review', 'raw' => $res]);
                return $payment;
            }
            DB::transaction(function () use ($payment, $res) {
                $p = Payment::whereKey($payment->id)->lockForUpdate()->first();
                if ($p->status === 'succeeded') {
                    return;
                }
                $p->update(['status' => 'succeeded', 'paid_at' => now(), 'method' => $res['data']['payment_method'] ?? null, 'raw' => $res]);
                try {
                    $this->workflow->transition($p->order, $p->kind === 'deposit' ? OrderStatus::Confirmed : OrderStatus::BalancePaid, null, 'Paiement CinetPay confirmé');
                } catch (InvalidTransition $e) {
                    // Argent reçu sur une commande déjà annulée : à traiter à la main par l'admin.
                    Log::critical('Paiement reçu sur commande non payable', ['tx' => $p->provider_tx, 'error' => $e->getMessage()]);
                    $p->update(['status' => 'review']);
                }
            });
        } elseif ($status === 'REFUSED') {
            $payment->update(['status' => 'failed', 'raw' => $res]);
        } elseif ($status === 'WAITING_FOR_CUSTOMER') {
            $payment->update(['status' => 'waiting']);
        }
        return $payment->refresh();
    }
}
