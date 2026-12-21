<?php

namespace App\Console\Commands;

use App\Actions\ProposeClassTransitions;
use Illuminate\Console\Command;

/**
 * Daily sweep that builds class transition proposals for children who have
 * outgrown their current class, ready for staff review.
 */
class ReconcileClassTransitions extends Command
{
    /**
     * @var string
     */
    protected $signature = 'classes:reconcile-transitions';

    /**
     * @var string
     */
    protected $description = 'Build class transition proposals for children who have outgrown their class';

    /**
     * Run the sweep and report how many proposals were created.
     */
    public function handle(ProposeClassTransitions $propose): int
    {
        $created = $propose->handle();

        $this->info("Created {$created} class transition proposal(s).");

        return self::SUCCESS;
    }
}
