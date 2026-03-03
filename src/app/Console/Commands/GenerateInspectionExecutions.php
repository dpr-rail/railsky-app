<?php

namespace App\Console\Commands;

use App\Services\InfInspectionGeneratorService;
use Illuminate\Console\Command;

class GenerateInspectionExecutions extends Command
{
    protected $signature = 'inspections:generate';

    protected $description = 'Generate inspection execution records for all due infrastructure element inspections';

    public function handle(InfInspectionGeneratorService $service): int
    {
        $this->info('Generating inspection executions...');

        $result = $service->generateDueInspections();

        $this->info("Generated: {$result['generated']} executions");
        $this->info("Skipped:   {$result['skipped']} (already scheduled or not yet due)");

        return Command::SUCCESS;
    }
}
