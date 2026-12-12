<?php

namespace App\Services;

use App\Models\InfElement;
use App\Models\InfElementOccupancy;
use App\Models\InfElementTypeAttribute;
use App\Models\InfIntegrationClient;
use App\Models\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Stores occupancy reports of external systems (track sensors, ...) for tracks and service facilities.
 */
class OccupancyService
{
    /**
     * @param  array<string, mixed>  $report  element_id|code|external_ref, state, occupied_length_m?, occupied_percent?, measured_at?, source?
     */
    public function record(array $report, ?InfIntegrationClient $client = null): InfElementOccupancy
    {
        $element = $this->resolveElement($report);
        $measuredAt = isset($report['measured_at']) ? Carbon::parse($report['measured_at']) : now();

        if ($measuredAt->gt(now()->addMinutes(5))) {
            throw ValidationException::withMessages(['measured_at' => 'measured_at must not be in the future.']);
        }

        [$state, $length, $percent] = $this->normalize($element, $report);

        $row = DB::transaction(function () use ($element, $state, $length, $percent, $measuredAt, $report, $client) {
            $row = InfElementOccupancy::create([
                'element_id' => $element->id,
                'state' => $state,
                'occupied_length_m' => $length,
                'occupied_percent' => $percent,
                'measured_at' => $measuredAt,
                'source' => $report['source'] ?? $client?->name,
                'external_ref' => $report['external_ref'] ?? null,
                'raw_payload' => $report,
                'client_id' => $client?->id,
            ]);

            // An older report never overwrites a newer current state.
            if (! $element->occupancy_updated_at || $measuredAt->gte($element->occupancy_updated_at)) {
                $element->forceFill([
                    'current_occupancy_state' => $state,
                    'current_occupied_length_m' => $length,
                    'current_occupied_percent' => $percent,
                    'occupancy_updated_at' => $measuredAt,
                ])->saveQuietly();
            }

            return $row;
        });

        $this->forwardToReservail($element);

        return $row;
    }

    /**
     * Passes the current occupancy of a service facility on to Reservail (as a hint for customers).
     * Runs after the response and at most once a minute per facility, so sensor floods stay cheap.
     */
    private function forwardToReservail(InfElement $element): void
    {
        if (! $element->reservail_service_id || ! $element->isServiceFacility()) {
            return;
        }
        if (! Cache::add('occupancy-forward:'.$element->id, 1, 60)) {
            return;
        }

        dispatch(function () use ($element) {
            try {
                app(ReservailSyncService::class)->syncServiceFacility($element->fresh(), Settings::current());
            } catch (\Throwable $e) {
                Log::warning('Occupancy forward to Reservail failed', ['element' => $element->id, 'error' => $e->getMessage()]);
            }
        })->afterResponse();
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function resolveElement(array $report): InfElement
    {
        $query = InfElement::query();
        if (! empty($report['element_id'])) {
            $query->where('id', $report['element_id']);
        } elseif (! empty($report['external_ref'])) {
            $query->where('external_ref', $report['external_ref']);
        } elseif (! empty($report['code'])) {
            $query->where('code', $report['code']);
            if (! empty($report['line_id'])) {
                $query->where('line_id', $report['line_id']);
            }
        } else {
            throw ValidationException::withMessages(['element' => 'element_id, external_ref or code is required.']);
        }

        $matches = $query->limit(2)->get();
        if ($matches->count() !== 1) {
            throw ValidationException::withMessages(['element' => $matches->isEmpty() ? 'Element not found.' : 'Element is ambiguous, use element_id or external_ref.']);
        }

        return $matches->first();
    }

    /**
     * Derives length and percent from each other (via the usable length) and validates the state.
     *
     * @param  array<string, mixed>  $report
     * @return array{0: string, 1: float|null, 2: float|null}
     */
    private function normalize(InfElement $element, array $report): array
    {
        $state = $report['state'] ?? null;
        if (! in_array($state, InfElementOccupancy::STATES, true)) {
            throw ValidationException::withMessages(['state' => 'state must be one of: '.implode(', ', InfElementOccupancy::STATES).'.']);
        }

        $usable = $this->usableLength($element);
        $length = isset($report['occupied_length_m']) ? (float) $report['occupied_length_m'] : null;
        $percent = isset($report['occupied_percent']) ? (float) $report['occupied_percent'] : null;

        if ($percent !== null && ($percent < 0 || $percent > 100)) {
            throw ValidationException::withMessages(['occupied_percent' => 'occupied_percent must be between 0 and 100.']);
        }
        if ($length !== null && $length < 0) {
            throw ValidationException::withMessages(['occupied_length_m' => 'occupied_length_m must not be negative.']);
        }
        if ($length !== null && $usable && $length > $usable + 0.01) {
            throw ValidationException::withMessages(['occupied_length_m' => "occupied_length_m exceeds the usable length ({$usable} m)."]);
        }

        if ($state === 'free') {
            $length = 0.0;
            $percent = 0.0;
        } elseif ($state === 'occupied' && $length === null && $percent === null) {
            $percent = 100.0;
        }

        if ($usable) {
            if ($length === null && $percent !== null) {
                $length = round($usable * $percent / 100, 2);
            } elseif ($percent === null && $length !== null) {
                $percent = round($length / $usable * 100, 2);
            }
        }

        if ($state === 'partial' && $length === null && $percent === null) {
            throw ValidationException::withMessages(['state' => 'partial requires occupied_length_m or occupied_percent.']);
        }

        return [$state, $length, $percent];
    }

    private function usableLength(InfElement $element): ?float
    {
        $attr = InfElementTypeAttribute::where('element_type_id', $element->element_type_id)
            ->where('attribute_code', 'usable_length_m')->first();
        $value = $attr ? $element->attributeValues()->where('attribute_id', $attr->id)->value('value_decimal') : null;

        if ($value) {
            return (float) $value;
        }

        return $element->km_from !== null && $element->km_to !== null && (float) $element->km_to !== (float) $element->km_from
            ? abs((float) $element->km_to - (float) $element->km_from) * 1000
            : null;
    }
}
