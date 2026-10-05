<?php

namespace App\Reporting;

/** Dispatches a report definition to the service of its mode. */
class ReportEngine
{
    public function __construct(
        private readonly ReportDefinitionValidator $validator,
        private readonly PivotService $pivot,
        private readonly DetailService $detail,
        private readonly DistributionService $distribution,
        private readonly TimeSeriesService $timeSeries,
        private readonly KpiService $kpi,
    ) {}

    public function run(Dataset $dataset, array $definition): array
    {
        return match ($definition['mode'] ?? 'pivot') {
            'pivot' => $this->pivot->run($dataset, $definition),
            'detail' => $this->detail->run($dataset, $definition),
            'distribution' => $this->distribution->run($dataset, $definition),
            'timeseries' => $this->timeSeries->run($dataset, $definition),
            'kpi' => $this->kpi->run($dataset, $definition),
            // Unknown mode: the validator throws the proper ValidationException.
            default => $this->validator->validate($definition, $dataset),
        };
    }
}
