<?php

namespace App\Jobs;

use App\Models\InfGlmMeasurement;
use App\Services\InfGlmViolationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Generate InfDefects from GLM threshold violations in the background.
 *
 * Dispatched instead of running InfGlmViolationService synchronously to
 * prevent HTTP request timeouts on large measurement campaigns (many files).
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class GenerateGlmDefectsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Allow generous time for large campaigns (≥13 files). */
    public int $timeout = 600;

    /** No retry on failure — generation is idempotent (old defects are deleted first). */
    public int $tries = 1;

    public function __construct(
        public readonly InfGlmMeasurement $measurement
    ) {}

    public function handle(InfGlmViolationService $service): void
    {
        Log::info('GenerateGlmDefectsJob: starting', ['measurement_id' => $this->measurement->id]);

        $result = $service->generateDefects($this->measurement);

        Log::info('GenerateGlmDefectsJob: completed', [
            'measurement_id' => $this->measurement->id,
            'defects_created' => $result['defects_created'],
        ]);
    }
}
