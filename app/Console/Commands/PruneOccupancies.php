<?php

namespace App\Console\Commands;

use App\Models\InfElementOccupancy;
use Illuminate\Console\Command;

class PruneOccupancies extends Command
{
    protected $signature = 'occupancy:prune {--days=90 : Keep occupancy history this many days}';

    protected $description = 'Deletes old occupancy reports (the current state on the element is kept)';

    public function handle(): int
    {
        $deleted = InfElementOccupancy::where('measured_at', '<', now()->subDays((int) $this->option('days')))->delete();
        $this->line("Deleted {$deleted} occupancy reports.");

        return Command::SUCCESS;
    }
}
