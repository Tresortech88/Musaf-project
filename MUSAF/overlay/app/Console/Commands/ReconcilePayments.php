<?php
namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Console\Command;

/** Filet de sécurité si une notification CinetPay est perdue : revérifie les paiements restés en attente. */
class ReconcilePayments extends Command
{
    protected $signature = 'musaf:reconcile-payments';
    protected $description = 'Revérifie auprès de CinetPay les paiements non confirmés';

    public function handle(PaymentService $payments): int
    {
        $n = 0;
        Payment::whereIn('status', ['initiated', 'waiting'])
            ->where('created_at', '<', now()->subMinutes(3))->where('created_at', '>', now()->subDay())
            ->each(function (Payment $p) use ($payments, &$n) {
                try { $payments->confirm($p->provider_tx); $n++; } catch (\Throwable $e) { $this->warn($p->provider_tx . ' : ' . $e->getMessage()); }
            });
        $this->info("$n paiement(s) revérifié(s).");
        return self::SUCCESS;
    }
}
