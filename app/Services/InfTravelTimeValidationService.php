<?php

namespace App\Services;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfTrainPath;
use App\Models\InfVehicleType;

/**
 * Compares the actual (planner- or Besteller-entered) elapsed time between stops of a train
 * path against the travel time resolved via InfTravelTimeResolverService (fixed template or
 * physics, per the line's configuration), and persists the result as a table hint —
 * 'underrun' (faster than physically/nominally possible, critical) or 'overrun' (extra
 * buffer, unkritisch). No notifications are sent; this is a pure at-a-glance flag for the
 * InfTrainPathResource table, mirroring the same live comparison already shown inline in the
 * Haltetabelle (see stops-table.blade.php).
 *
 * Runs identically regardless of the train path's origin — manually created/edited in
 * Railsky, or imported from Reservail/TrassenFlix.
 */
class InfTravelTimeValidationService
{
    public function __construct(
        private readonly InfTravelTimeResolverService $resolver,
    ) {}

    public function validateAndFlag(InfTrainPath $trainPath): void
    {
        $trainPath->loadMissing(['line', 'vehicleType']);
        $line = $trainPath->line;

        if (! $line) {
            return;
        }

        $stops = $trainPath->stops()->orderBy('sort_order')->get();

        if ($stops->count() < 2) {
            $this->clearWarning($trainPath);

            return;
        }

        $vehicle = $trainPath->vehicleType;
        $deviations = [];

        for ($i = 1; $i < $stops->count(); $i++) {
            $prevStop = $stops[$i - 1];
            $currStop = $stops[$i];

            $baseTime = $prevStop->departure_time ?: $prevStop->arrival_time;
            $targetTime = $currStop->arrival_time;

            if (! $baseTime || ! $targetTime) {
                continue;
            }

            $requiredMinutes = $this->sumRequiredMinutes($line, (int) $prevStop->element_id, (int) $currStop->element_id, $vehicle);

            if ($requiredMinutes === null) {
                continue;
            }

            $actualMinutes = $this->minutesBetween((string) $baseTime, (string) $targetTime);
            $delta = $actualMinutes - $requiredMinutes;

            if ($delta === 0) {
                continue;
            }

            $fromLabel = $prevStop->element?->name ?? "#{$prevStop->element_id}";
            $toLabel = $currStop->element?->name ?? "#{$currStop->element_id}";
            $sign = $delta > 0 ? '+' : '';

            $deviations[] = [
                'type' => $delta < 0 ? 'underrun' : 'overrun',
                'note' => "{$fromLabel} → {$toLabel}: eingetragen {$actualMinutes} Min, benötigt {$requiredMinutes} Min ({$sign}{$delta} Min)",
            ];
        }

        if (empty($deviations)) {
            $this->clearWarning($trainPath);

            return;
        }

        // Underrun (critical, potentially not achievable) always wins over overrun (unkritisch).
        $overall = collect($deviations)->contains(fn ($d) => $d['type'] === 'underrun') ? 'underrun' : 'overrun';
        $notes = collect($deviations)->pluck('note')->implode("\n");

        $trainPath->updateQuietly([
            'travel_time_warning' => $overall,
            'travel_time_warning_notes' => $notes,
        ]);
    }

    private function clearWarning(InfTrainPath $trainPath): void
    {
        if ($trainPath->travel_time_warning !== null || $trainPath->travel_time_warning_notes !== null) {
            $trainPath->updateQuietly([
                'travel_time_warning' => null,
                'travel_time_warning_notes' => null,
            ]);
        }
    }

    /**
     * Sum of resolved minutes across every intermediate operational point between
     * $fromElementId and $toElementId on $line. When the two stops are geographically
     * adjacent (the normal case), this is a single resolveSegmentMinutes() call; when they
     * are not (e.g. a Reservail start/end-only fallback with only 2 stops total), it sums
     * across all intervening stations — the same ordering logic used by
     * InfTrainPathResource's calculate_stops action.
     */
    private function sumRequiredMinutes(InfLine $line, int $fromElementId, int $toElementId, ?InfVehicleType $vehicle): ?int
    {
        $stations = InfElement::where('line_id', $line->id)
            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
            ->whereNotNull('km_from')
            ->orderBy('km_from')
            ->get(['id', 'km_from']);

        $fromIdx = $stations->search(fn ($e) => $e->id === $fromElementId);
        $toIdx = $stations->search(fn ($e) => $e->id === $toElementId);

        if ($fromIdx === false || $toIdx === false || $fromIdx === $toIdx) {
            return null;
        }

        $direction = $fromIdx <= $toIdx ? 'ascending' : 'descending';
        $minIdx = min($fromIdx, $toIdx);
        $maxIdx = max($fromIdx, $toIdx);
        $slice = $stations->slice($minIdx, $maxIdx - $minIdx + 1)->values();

        if ($direction === 'descending') {
            $slice = $slice->sortByDesc('km_from')->values();
        }

        $total = 0;
        for ($i = 1; $i < $slice->count(); $i++) {
            $total += $this->resolver->resolveSegmentMinutes($line, $slice[$i - 1], $slice[$i], $direction, $vehicle);
        }

        return $total;
    }

    /**
     * Elapsed minutes between two "H:i[:s]" times, wrapping past midnight (operating day).
     */
    private function minutesBetween(string $fromTime, string $toTime): int
    {
        [$fh, $fm] = array_map('intval', explode(':', substr($fromTime, 0, 5)));
        [$th, $tm] = array_map('intval', explode(':', substr($toTime, 0, 5)));

        $diff = ($th * 60 + $tm) - ($fh * 60 + $fm);

        if ($diff < 0) {
            $diff += 1440;
        }

        return $diff;
    }
}
