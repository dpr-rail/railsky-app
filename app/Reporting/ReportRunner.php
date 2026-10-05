<?php

namespace App\Reporting;

use App\Models\SavedReport;
use Illuminate\Validation\ValidationException;

/**
 * Runs a report definition for the current user and never throws: callers
 * (designer, dashboard widget, export, scheduler) get either a pivot result or
 * a user-presentable error. The dataset is resolved through the registry, so the
 * viewer's own permissions, module switches and division scope always apply —
 * a shared report can never reveal data its viewer may not see.
 *
 * @phpstan-type RunResult array{result: array}|array{error: string}
 */
class ReportRunner
{
    public function __construct(
        private readonly DatasetRegistry $datasets,
        private readonly ReportEngine $engine,
    ) {}

    public function run(string $datasetKey, array $definition): array
    {
        $dataset = $this->datasets->find($datasetKey);

        if (! $dataset) {
            return ['error' => __('railsky.pages.report_builder.unknown_dataset')];
        }

        try {
            return ['result' => $this->engine->run($dataset, $definition)];
        } catch (ValidationException $e) {
            return ['error' => (string) collect($e->errors())->flatten()->first()];
        } catch (\Throwable $e) {
            report($e);

            return ['error' => __('railsky.pages.report_builder.run_failed')];
        }
    }

    public function runSaved(SavedReport $report): array
    {
        return $this->run($report->dataset, $report->definition ?? []);
    }
}
