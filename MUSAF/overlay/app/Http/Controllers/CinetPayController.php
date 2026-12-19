<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CinetPayController extends Controller
{
    /** CinetPay appelle en POST (et en GET pour tester la disponibilité). Toujours répondre 200. */
    public function notify(Request $r, PaymentService $payments)
    {
        $tx = $r->input('cpm_trans_id');
        if ($r->isMethod('post') && $tx) {
            try {
                $payments->confirm((string) $tx);
            } catch (\Throwable $e) {
                Log::error('CinetPay notify : erreur de traitement', ['tx' => $tx, 'error' => $e->getMessage()]);
            }
        }
        return response('OK', 200);
    }

    /** Retour du client après le guichet de paiement : on revérifie tout de suite pour afficher le bon statut. */
    public function back(Request $r, string $tx, PaymentService $payments)
    {
        $payment = Payment::where('provider_tx', $tx)->with('order')->firstOrFail();
        try {
            $payment = $payments->confirm($tx) ?? $payment;
        } catch (\Throwable $e) {
            Log::warning('CinetPay retour : vérification différée', ['tx' => $tx, 'error' => $e->getMessage()]);
        }
        $msg = match ($payment->status) {
            'succeeded' => ['ok', 'Paiement reçu. Merci !'],
            'failed' => ['err', 'Le paiement a échoué. Vous pouvez réessayer depuis le suivi de commande.'],
            default => ['ok', 'Paiement en cours de confirmation. Cette page se mettra à jour.'],
        };
        return redirect()->route('order.track', $payment->order->track_token)->with($msg[0] === 'ok' ? 'ok' : 'err', $msg[1]);
    }
}
