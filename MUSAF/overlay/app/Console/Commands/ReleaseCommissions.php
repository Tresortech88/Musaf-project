<?php
namespace App\Console\Commands;

use App\Services\OrderWorkflow;
use Illuminate\Console\Command;

class ReleaseCommissions extends Command
{
    protected $signature = 'musaf:release-commissions';
    protected $description = "Rend disponibles les commissions dont le délai est écoulé";

    public function handle(OrderWorkflow $workflow): int
    {
        $this->info($workflow->releaseDueCommissions() . ' commande(s) traitée(s).');
        return self::SUCCESS;
    }
}
