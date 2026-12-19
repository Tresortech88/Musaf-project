<?php
namespace App\Console\Commands;

use App\Services\OrderWorkflow;
use Illuminate\Console\Command;

class ExpireUnpaid extends Command
{
    protected $signature = 'musaf:expire-unpaid';
    protected $description = "Annule les commandes dont l'acompte n'est pas payé";

    public function handle(OrderWorkflow $workflow): int
    {
        $this->info($workflow->expireUnpaid() . ' commande(s) traitée(s).');
        return self::SUCCESS;
    }
}
