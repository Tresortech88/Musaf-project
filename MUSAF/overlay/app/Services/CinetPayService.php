<?php
namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Client minimal de l'API CinetPay v2 (checkout). Docs : https://docs.cinetpay.com/api/1.0-en/checkout/initialisation */
class CinetPayService
{
    /** @return array{payment_token: string, payment_url: string} */
    public function init(Payment $payment, Order $order): array
    {
        $amount = $this->formatAmount($payment->amount);
        [$first, $last] = $this->splitName($order->customer_name);
        $body = [
            'apikey' => config('cinetpay.api_key'),
            'site_id' => config('cinetpay.site_id'),
            'transaction_id' => $payment->provider_tx,
            'amount' => $amount,
            'currency' => config('cinetpay.currency'),
            'description' => $this->clean(sprintf('Commande %s %s', $order->number, $payment->kind === 'deposit' ? 'acompte' : 'solde')),
            'notify_url' => $this->publicUrl(route('cinetpay.notify', [], false)),
            'return_url' => $this->publicUrl(route('cinetpay.return', ['tx' => $payment->provider_tx], false)),
            'channels' => config('cinetpay.channels'),
            'lang' => 'fr',
            'metadata' => $order->number,
            'customer_id' => (string) $order->id,
            'customer_name' => $first,
            'customer_surname' => $last,
            'customer_phone_number' => \App\Support\Phone::international($order->customer_phone),
            'customer_email' => $order->customer_email ?: 'client@musaf.cd',
            'customer_address' => $this->clean($order->address) ?: 'Lubumbashi',
            'customer_city' => 'Lubumbashi',
            'customer_country' => 'CD',
            'customer_state' => 'CD',
            'customer_zip_code' => '00000',
        ];
        $res = Http::acceptJson()->asJson()->timeout(25)->post(config('cinetpay.base_url') . '/payment', $body);
        $json = $res->json() ?? [];
        if (($json['code'] ?? null) !== '201' || empty($json['data']['payment_url'])) {
            Log::error('CinetPay init refusé', ['tx' => $payment->provider_tx, 'response' => $json]);
            throw new CinetPayException('Le service de paiement est indisponible. Réessayez dans un instant.');
        }
        return ['payment_token' => $json['data']['payment_token'] ?? '', 'payment_url' => $json['data']['payment_url']];
    }

    /** Source de vérité : on ne fait jamais confiance aux données reçues sur la notification. */
    public function check(string $transactionId): array
    {
        $res = Http::acceptJson()->asJson()->timeout(25)->post(config('cinetpay.base_url') . '/payment/check', [
            'apikey' => config('cinetpay.api_key'),
            'site_id' => config('cinetpay.site_id'),
            'transaction_id' => $transactionId,
        ]);
        return $res->json() ?? [];
    }

    private function formatAmount(float $amount): int|float
    {
        if (config('cinetpay.integer_amounts')) {
            if (abs($amount - round($amount)) > 0.001) {
                throw new CinetPayException("Montant non entier ($amount) : arrondissez les prix au dollar ou désactivez CINETPAY_INTEGER_AMOUNTS.");
            }
            return (int) round($amount);
        }
        return $amount;
    }

    private function publicUrl(string $path): string
    {
        return rtrim(config('cinetpay.public_url') ?: config('app.url'), '/') . $path;
    }

    private function clean(string $s): string
    {
        return trim(preg_replace('/[#\/$_&%]+/', ' ', $s));
    }

    /** @return array{0: string, 1: string} */
    private function splitName(string $full): array
    {
        $parts = preg_split('/\s+/', trim($full), 2);
        return [$parts[0] ?: 'Client', $parts[1] ?? ($parts[0] ?: 'MUSAF')];
    }
}
