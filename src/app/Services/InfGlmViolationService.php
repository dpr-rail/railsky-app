<?php

namespace App\Services;

use App\Models\InfGlmMeasurement;
use App\Models\InfGlmMeasurementRow;
use App\Models\InfGlmSection;
use App\Models\InfGlmSensorThreshold;
use Illuminate\Support\Facades\Log;

/**
 * Computes GLM threshold violation sections and stores them in inf_glm_sections.
 *
 * Grouping strategy — sensor-section approach:
 *   - One open "section" per sensor while any threshold is violated.
 *   - The section tracks worst severity, all measured values, and km range.
 *   - When a row no longer violates any threshold for a sensor, the section is
 *     closed and written to inf_glm_sections.
 *   - This merges multiple consecutive bands (e.g. major → critical → major)
 *     for the same sensor into a single section showing the full extent.
 *
 * NOTE: This service does NOT create InfDefect records.
 * Use InfGlmSection::promote() via the visualization page to promote a specific
 * section to a formal InfDefect when the user requests it.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmViolationService
{
    private const ROW_CHUNK_SIZE = 1000;

    /** Severity priority (lower = worse). */
    private const SEVERITY_RANK = [
        InfGlmSensorThreshold::SEVERITY_CRITICAL => 0,
        InfGlmSensorThreshold::SEVERITY_WARNING => 1,
    ];

    /**
     * Compute violation sections for a measurement campaign.
     *
     * Clears previous sections first, then re-computes from scratch.
     *
     * @return array{sections_created: int, sensors_affected: array}
     */
    public function generateDefects(InfGlmMeasurement $measurement): array
    {
        // Only analyse sensors that are marked for defect analysis
        $sensors = $measurement->importModel
            ->sensors()
            ->where('include_in_defect_analysis', true)
            ->with([
                'thresholds' => fn ($q) => $q
                    ->where('severity', '!=', InfGlmSensorThreshold::SEVERITY_OK)
                    ->orderByRaw("CASE severity WHEN 'critical' THEN 0 WHEN 'warning' THEN 1 ELSE 2 END")
                    ->orderBy('sort_order'),
            ])
            ->get()
            ->keyBy('code');

        if ($sensors->isEmpty()) {
            return ['sections_created' => 0, 'sensors_affected' => []];
        }

        // Remove previously computed sections for this measurement
        InfGlmSection::where('measurement_id', $measurement->id)->delete();

        $fileIds = $measurement->files()->pluck('id');

        /** @var array<string, array> $openSections  One entry per sensor while violation is active */
        $openSections = [];
        $sectionsBuffer = [];          // batch-insert buffer
        $sensorsAffectedSet = [];

        InfGlmMeasurementRow::whereIn('measurement_file_id', $fileIds)
            ->orderBy('distance')
            ->chunkById(self::ROW_CHUNK_SIZE, function ($rows) use (
                $sensors,
                $measurement,
                &$openSections,
                &$sectionsBuffer,
                &$sensorsAffectedSet
            ) {
                foreach ($rows as $row) {
                    $values = is_array($row->values) ? $row->values : json_decode($row->values, true) ?? [];
                    $distance = (float) $row->distance;

                    foreach ($sensors as $sensorCode => $sensor) {
                        if (! isset($values[$sensorCode])) {
                            $this->closeSection($openSections, $sensorCode, $sectionsBuffer, $measurement->id);

                            continue;
                        }

                        $value = (float) $values[$sensorCode];
                        $matchedThreshold = null;

                        foreach ($sensor->thresholds as $threshold) {
                            if ($threshold->matches($value)) {
                                $matchedThreshold = $threshold;
                                break;  // worst-first order, first match wins
                            }
                        }

                        if ($matchedThreshold === null) {
                            $this->closeSection($openSections, $sensorCode, $sectionsBuffer, $measurement->id);

                            continue;
                        }

                        // A threshold is violated — extend or start a section
                        if (isset($openSections[$sensorCode])) {
                            $sec = &$openSections[$sensorCode];
                            $sec['km_to'] = $distance;
                            $sec['values'][] = $value;

                            $currentRank = self::SEVERITY_RANK[$sec['worst_severity']] ?? 99;
                            $newRank = self::SEVERITY_RANK[$matchedThreshold->severity] ?? 99;
                            if ($newRank < $currentRank) {
                                $sec['worst_severity'] = $matchedThreshold->severity;
                            }
                        } else {
                            $openSections[$sensorCode] = [
                                'sensor' => $sensor,
                                'km_from' => $distance,
                                'km_to' => $distance,
                                'worst_severity' => $matchedThreshold->severity,
                                'values' => [$value],
                                'gps_lat' => $row->gps_lat !== null ? (float) $row->gps_lat : null,
                                'gps_lng' => $row->gps_lng !== null ? (float) $row->gps_lng : null,
                            ];
                        }

                        $sensorsAffectedSet[$sensorCode] = true;
                    }

                    // Flush buffer every 500 records to avoid huge memory usage
                    if (count($sectionsBuffer) >= 500) {
                        InfGlmSection::insert($sectionsBuffer);
                        $sectionsBuffer = [];
                    }
                }
            }, 'id');

        // Close any sections still open after the last row
        foreach (array_keys($openSections) as $sensorCode) {
            $this->closeSection($openSections, $sensorCode, $sectionsBuffer, $measurement->id);
        }

        if (! empty($sectionsBuffer)) {
            InfGlmSection::insert($sectionsBuffer);
        }

        // Remove exact duplicates (same sensor + km range + severity) that can arise
        // when multiple files have overlapping or identical km ranges (e.g. due to
        // incorrect stationierung on some files). Keep the record with the lowest id.
        \DB::statement('
            DELETE FROM inf_glm_sections
            WHERE measurement_id = ?
              AND id NOT IN (
                  SELECT MIN(id)
                  FROM inf_glm_sections
                  WHERE measurement_id = ?
                  GROUP BY sensor_code, severity, km_from, km_to
              )
        ', [$measurement->id, $measurement->id]);

        $count = InfGlmSection::where('measurement_id', $measurement->id)->count();

        Log::info('GLM section analysis completed', [
            'measurement_id' => $measurement->id,
            'sections_created' => $count,
            'sensors_affected' => array_keys($sensorsAffectedSet),
        ]);

        return [
            'sections_created' => $count,
            'sensors_affected' => array_keys($sensorsAffectedSet),
        ];
    }

    // -----------------------------------------------------------------------

    private function closeSection(
        array &$openSections,
        string $sensorCode,
        array &$buffer,
        int $measurementId
    ): void {
        if (! isset($openSections[$sensorCode])) {
            return;
        }

        $sec = $openSections[$sensorCode];
        unset($openSections[$sensorCode]);

        $sensor = $sec['sensor'];
        $kmFrom = round($sec['km_from'], 3);
        $kmTo = round($sec['km_to'], 3);
        $values = $sec['values'];
        $lengthM = round(($kmTo - $kmFrom) * 1000, 1);

        // Map GLM threshold severities to InfDefect severities
        $severity = $sec['worst_severity'] === InfGlmSensorThreshold::SEVERITY_CRITICAL
            ? 'critical'
            : 'major';  // SEVERITY_WARNING → stored as 'major' for InfDefect compatibility

        $now = now()->toDateTimeString();

        $buffer[] = [
            'measurement_id' => $measurementId,
            'sensor_code' => $sensor->code,
            'sensor_name' => $sensor->name,
            'sensor_unit' => $sensor->unit,
            'severity' => $severity,
            'km_from' => $kmFrom,
            'km_to' => $kmTo,
            'section_length_m' => $lengthM,
            'value_min' => round(min($values), 4),
            'value_max' => round(max($values), 4),
            'gps_lat' => $sec['gps_lat'],
            'gps_lng' => $sec['gps_lng'],
            'inf_defect_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
