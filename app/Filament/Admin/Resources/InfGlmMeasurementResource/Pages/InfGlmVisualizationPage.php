<?php

namespace App\Filament\Admin\Resources\InfGlmMeasurementResource\Pages;

use App\Filament\Admin\Resources\InfDefectResource;
use App\Filament\Admin\Resources\InfGlmMeasurementResource;
use App\Models\InfDefect;
use App\Models\InfGlmMeasurement;
use App\Models\InfGlmMeasurementFile;
use App\Models\InfGlmMeasurementRow;
use App\Models\InfGlmSection;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

/**
 * GLM Visualization Page — Synchronized sensor charts + GPS map.
 *
 * When accessed without ?file_id=X, shows all files of the measurement
 * campaign combined in the same charts (ordered by distance).
 * When ?file_id=X is set, shows only that single file.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmVisualizationPage extends Page
{
    protected static string $resource = InfGlmMeasurementResource::class;

    protected string $view = 'filament.admin.pages.inf-glm-visualization';

    /** Maximum data points per sensor chart (downsampled if needed). */
    private const MAX_POINTS = 2000;

    public InfGlmMeasurement $record;

    public array $chartData = [];

    public ?int $fileId = null;

    /** Metadata for all files of this measurement (used by the tab bar). */
    public array $files = [];

    /** Base URL of this page without query string (for tab links). */
    public string $baseUrl = '';

    public function mount(InfGlmMeasurement $record): void
    {
        $this->record = $record;
        $this->fileId = request()->integer('file_id') ?: null;
        $this->chartData = $this->getChartData();
        $this->baseUrl = static::getUrl(['record' => $record]);

        // Use the dynamically corrected km ranges computed during getChartData().
        // Fallback to stored km_from/km_to only when no row data was processed.
        $correctedRanges = $this->chartData['files_km_ranges'] ?? [];

        $this->files = $this->record->files
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->map(fn ($f) => [
                'id' => $f->id,
                'name' => $f->file_name,
                'km_from' => isset($correctedRanges[$f->id])
                    ? $correctedRanges[$f->id][0]
                    : ($f->km_from !== null ? (float) $f->km_from : null),
                'km_to' => isset($correctedRanges[$f->id])
                    ? $correctedRanges[$f->id][1]
                    : ($f->km_to !== null ? (float) $f->km_to : null),
            ])
            ->values()
            ->toArray();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(InfGlmMeasurementResource::getUrl('edit', ['record' => $this->record]))
                ->color('gray'),
        ];
    }

    /**
     * Promote a single GLM section to a formal InfDefect.
     * Called via wire:click from the section table.
     */
    public function promoteToDefect(int $sectionId): void
    {
        $section = InfGlmSection::find($sectionId);

        if (! $section || $section->measurement_id !== $this->record->id) {
            return;
        }

        if ($section->isPromoted()) {
            Notification::make()
                ->warning()
                ->title(__('railsky.track_geometry.messages.already_promoted'))
                ->send();

            return;
        }

        $unit = $section->sensor_unit ? " {$section->sensor_unit}" : '';
        $kmFrom = number_format((float) $section->km_from, 3, ',', '.');
        $kmTo = number_format((float) $section->km_to, 3, ',', '.');
        $lengthM = number_format((float) $section->section_length_m, 0, ',', '.');

        $defect = InfDefect::create([
            'line_id' => $this->record->line_id,
            'glm_measurement_id' => $this->record->id,
            'reported_by_id' => auth()->id(),
            'status' => InfDefect::STATUS_OPEN,
            'severity' => $section->severity,
            'sensor_code' => $section->sensor_code,
            'km_location' => round(((float) $section->km_from + (float) $section->km_to) / 2, 3),
            'km_from' => $section->km_from,
            'km_to' => $section->km_to,
            'section_length_m' => $section->section_length_m,
            'value_min' => $section->value_min,
            'value_max' => $section->value_max,
            'latitude' => $section->gps_lat,
            'longitude' => $section->gps_lng,
            'title' => "{$section->sensor_name}: Grenzwertüberschreitung km {$kmFrom}–{$kmTo}",
            'description' => "Sensor: {$section->sensor_code}{$unit} | Abschnitt: {$lengthM} m"
                ." | Min: {$section->value_min}{$unit}, Max: {$section->value_max}{$unit}",
        ]);

        $section->update(['inf_defect_id' => $defect->id]);

        Notification::make()
            ->success()
            ->title(__('railsky.track_geometry.messages.promoted_to_defect'))
            ->body(__('railsky.track_geometry.messages.promoted_to_defect_body'))
            ->send();
    }

    /** URL to the InfDefectResource edit page for a given defect. */
    public function defectManageUrl(int $defectId): string
    {
        return InfDefectResource::getUrl('edit', ['record' => $defectId]);
    }

    public function getTitle(): string
    {
        $base = __('railsky.track_geometry.actions.visualization').': '.$this->record->name;

        if ($this->fileId) {
            $file = InfGlmMeasurementFile::find($this->fileId);
            if ($file) {
                $base .= ' — '.$file->file_name;
            }
        }

        return $base;
    }

    // -----------------------------------------------------------------------

    private function getChartData(): array
    {
        $measurement = $this->record->load(['importModel.sensors.thresholds', 'files']);
        $importModel = $measurement->importModel;

        if (! $importModel) {
            return ['sensors' => [], 'gps_points' => [], 'km_from' => null, 'km_to' => null];
        }

        // Determine which file IDs to query
        if ($this->fileId) {
            $file = InfGlmMeasurementFile::find($this->fileId);
            $fileIds = $file ? [$file->id] : [];
            $totalRows = (int) ($file?->row_count ?? 0);
            $measurementName = $file?->file_name ?? $measurement->name;
        } else {
            $fileIds = $measurement->files->pluck('id')->toArray();
            $totalRows = (int) $measurement->files->sum('row_count');
            $measurementName = $measurement->name;
        }

        if (empty($fileIds)) {
            return ['sensors' => [], 'gps_points' => [], 'gaps' => [], 'files_km_ranges' => [],
                'km_from' => null, 'km_to' => null];
        }

        $sensors = $importModel->sensors;

        // ----------------------------------------------------------------
        // km ranges from the stored `distance` column.
        //
        // The `distance` column is maintained by the correct_stationierung
        // action and always contains the corrected km value.  Using it
        // directly is simpler and more reliable than re-deriving from
        // distance_raw + km_correction_offset at query time.
        // ----------------------------------------------------------------
        $edgeAgg = InfGlmMeasurementRow::selectRaw(
            'measurement_file_id, MIN(distance) AS km_from, MAX(distance) AS km_to'
        )
            ->whereIn('measurement_file_id', $fileIds)
            ->groupBy('measurement_file_id')
            ->get()
            ->keyBy('measurement_file_id');

        $fileKmRanges = [];
        $kmFrom = null;
        $kmTo = null;

        foreach ($fileIds as $fid) {
            $edge = $edgeAgg->get($fid);
            if (! $edge) {
                continue;
            }
            $fMin = round((float) $edge->km_from, 3);
            $fMax = round((float) $edge->km_to, 3);
            $fileKmRanges[$fid] = [$fMin, $fMax];

            if ($kmFrom === null || $fMin < $kmFrom) {
                $kmFrom = $fMin;
            }
            if ($kmTo === null || $fMax > $kmTo) {
                $kmTo = $fMax;
            }
        }

        // Downsample
        $sampleEveryN = $totalRows > self::MAX_POINTS
            ? (int) ceil($totalRows / self::MAX_POINTS)
            : 1;

        // Fetch rows for chart plotting (downsampled).
        // Use the stored `distance` column directly — it is already corrected.
        $rows = InfGlmMeasurementRow::whereIn('measurement_file_id', $fileIds)
            ->when($sampleEveryN > 1, fn ($q) => $q->whereRaw('row_number % ? = 0', [$sampleEveryN]))
            ->orderBy('distance')
            ->get(['measurement_file_id', 'row_number', 'distance',
                'gps_lat', 'gps_lng', 'values', 'event_label', 'event_comment', 'event_status']);

        // Build chart groups (same logic as before)
        $chartGroups = [];

        foreach ($sensors as $sensor) {
            $divisor = max(1e-6, (float) ($sensor->scale_divisor ?? 1.0));
            $negate = (bool) ($sensor->display_negate ?? false);

            $groupKey = $sensor->chart_group
                ? ('group_'.$sensor->chart_group)
                : ('solo_'.$sensor->code);

            $traceData = [];
            foreach ($rows as $row) {
                $values = is_array($row->values) ? $row->values : (json_decode($row->values, true) ?? []);
                if (isset($values[$sensor->code])) {
                    $raw = (float) $values[$sensor->code];
                    $val = $raw / $divisor;
                    if ($negate) {
                        $val = -$val;
                    }
                    $traceData[] = [round((float) $row->distance, 3), round($val, 4)];
                }
            }

            $thresholds = $sensor->thresholds->map(fn ($t) => [
                'label' => $t->label,
                'color' => $t->color,
                'severity' => $t->severity,
                'min_value' => $t->min_value !== null ? (float) $t->min_value : null,
                'max_value' => $t->max_value !== null ? (float) $t->max_value : null,
            ])->values()->toArray();

            if (! isset($chartGroups[$groupKey])) {
                $chartGroups[$groupKey] = [
                    'code' => $sensor->chart_group ?? $sensor->code,
                    'title' => $sensor->chart_group ?? $sensor->name,
                    'unit' => $sensor->unit ?? '',
                    'thresholds' => $thresholds,
                    'default_visible' => (bool) ($sensor->default_visible ?? true),
                    'display_min' => $sensor->display_min !== null ? (float) $sensor->display_min : null,
                    'display_max' => $sensor->display_max !== null ? (float) $sensor->display_max : null,
                    'traces' => [],
                ];
            } else {
                // Expand display range to cover all sensors in the group
                if ($sensor->display_min !== null) {
                    $cur = $chartGroups[$groupKey]['display_min'];
                    $chartGroups[$groupKey]['display_min'] = $cur === null
                        ? (float) $sensor->display_min
                        : min($cur, (float) $sensor->display_min);
                }
                if ($sensor->display_max !== null) {
                    $cur = $chartGroups[$groupKey]['display_max'];
                    $chartGroups[$groupKey]['display_max'] = $cur === null
                        ? (float) $sensor->display_max
                        : max($cur, (float) $sensor->display_max);
                }
            }

            $chartGroups[$groupKey]['traces'][] = [
                'code' => $sensor->code,
                'name' => $sensor->name,
                'unit' => $sensor->unit ?? '',
                'data' => $traceData,
            ];
        }

        $sensorData = array_values($chartGroups);

        // Detect km-gaps between files using the dynamically corrected km ranges.
        $gaps = [];
        if (! $this->fileId && count($fileKmRanges) > 1) {
            $sortedRanges = collect($fileKmRanges)
                ->map(fn ($r, $id) => ['km_from' => $r[0], 'km_to' => $r[1]])
                ->sortBy('km_from')
                ->values();

            for ($i = 0; $i < $sortedRanges->count() - 1; $i++) {
                $gapStart = $sortedRanges[$i]['km_to'];
                $gapEnd = $sortedRanges[$i + 1]['km_from'];
                if ($gapEnd - $gapStart > 0.001) {
                    $gaps[] = [round($gapStart, 3), round($gapEnd, 3)];
                }
            }
        }

        // GPS points
        $gpsPoints = [];
        foreach ($rows as $row) {
            if ($row->gps_lat === null || $row->gps_lng === null) {
                continue;
            }

            $values = is_array($row->values) ? $row->values : (json_decode($row->values, true) ?? []);
            $worstColor = '#6B7280';
            $worstSeverity = 'ok';
            $deviations = [];

            foreach ($sensors as $sensor) {
                if (! isset($values[$sensor->code])) {
                    continue;
                }
                $rawVal = (float) $values[$sensor->code];
                $divisor = max(1e-6, (float) ($sensor->scale_divisor ?? 1.0));
                $negate = (bool) ($sensor->display_negate ?? false);
                $dispVal = $rawVal / $divisor;
                if ($negate) {
                    $dispVal = -$dispVal;
                }

                $threshold = $sensor->getThresholdForValue($rawVal);
                $severity = $threshold ? $threshold->severity : 'ok';
                $color = $threshold ? $threshold->color : '#6B7280';

                if ($severity !== 'ok') {
                    if ($severity === 'critical') {
                        $worstColor = $color;
                        $worstSeverity = 'critical';
                    } elseif ($worstSeverity !== 'critical') {
                        $worstColor = $color;
                        $worstSeverity = 'warning';
                    }
                }

                // [name, display_value, unit, severity, color]
                $deviations[] = [
                    $sensor->name,
                    round($dispVal, 4),
                    $sensor->unit ?? '',
                    $severity,
                    $color,
                ];
            }

            $gpsPoints[] = [
                round((float) $row->gps_lat, 7),
                round((float) $row->gps_lng, 7),
                $worstColor,
                round((float) $row->distance, 3),
                $deviations,  // index 4: sensor deviations for tooltip
            ];
        }

        // Events (all rows, not downsampled) – use corrected `distance` column directly.
        $eventRows = InfGlmMeasurementRow::whereIn('measurement_file_id', $fileIds)
            ->whereNotNull('event_label')
            ->orderBy('distance')
            ->get(['distance', 'event_label', 'event_comment', 'event_status']);

        $events = [];
        foreach ($eventRows as $er) {
            $events[] = [round((float) $er->distance, 3), $er->event_label ?? '', $er->event_comment ?? '', $er->event_status];
        }

        return [
            'sensors' => $sensorData,
            'gps_points' => $gpsPoints,
            'events' => $events,
            'gaps' => $gaps,
            'files_km_ranges' => $fileKmRanges,   // [file_id => [corrected_min, corrected_max]]
            'km_from' => $kmFrom,
            'km_to' => $kmTo,
            'measurement_name' => $measurementName,
            'measurement_date' => $measurement->measurement_date?->format('d.m.Y'),
            'row_count' => $totalRows,
            'sampled_count' => count($rows),
            'file_count' => count($fileIds),
        ];
    }
}
