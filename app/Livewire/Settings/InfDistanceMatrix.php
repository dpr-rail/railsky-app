<?php

namespace App\Livewire\Settings;

use App\Models\InfDistanceTable;
use App\Models\InfElement;
use App\Models\InfLine;
use App\Services\PriceSheet\PriceSheetService;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Distance table of one line as a matrix: operational points as rows and as columns.
 * The matrix is symmetric; a value is stored once per point pair (earlier point → later point).
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfDistanceMatrix extends Component
{
    public ?int $lineId = null;

    /** @var array<int, array<int, string|null>> [fromId][toId] => km */
    public array $matrix = [];

    public function mount(): void
    {
        $this->lineId = InfLine::orderBy('name')->value('id');
        $this->load();
    }

    public function updatedLineId(): void
    {
        $this->load();
    }

    /**
     * @return Collection<int, InfElement>
     */
    public function points(): Collection
    {
        if (! $this->lineId) {
            return collect();
        }

        return InfElement::where('line_id', $this->lineId)
            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
            ->orderByRaw('km_from asc nulls last')->orderBy('name')->get();
    }

    private function table(bool $create = false): ?InfDistanceTable
    {
        if (! $this->lineId) {
            return null;
        }

        $table = InfDistanceTable::where('line_id', $this->lineId)->orderByDesc('is_active')->orderByDesc('valid_from')->first();

        if (! $table && $create) {
            $table = InfDistanceTable::create([
                'name' => InfLine::find($this->lineId)?->name ?? 'Distances',
                'line_id' => $this->lineId,
                'valid_from' => now()->toDateString(),
                'is_active' => true,
            ]);
        }

        return $table;
    }

    public function load(): void
    {
        $this->matrix = [];
        $ids = $this->points()->pluck('id')->all();
        $rows = $this->table()?->rows()->get() ?? collect();

        foreach ($rows as $row) {
            if (! in_array($row->from_element_id, $ids, true) || ! in_array($row->to_element_id, $ids, true)) {
                continue;
            }
            $value = rtrim(rtrim(number_format((float) $row->distance_km, 3, '.', ''), '0'), '.');
            $this->matrix[$row->from_element_id][$row->to_element_id] = $value;
            $this->matrix[$row->to_element_id][$row->from_element_id] = $value;
        }
    }

    /** Keep the matrix symmetric while typing. */
    public function updatedMatrix($value, string $key): void
    {
        [$from, $to] = array_map('intval', explode('.', $key));
        $this->matrix[$to][$from] = $value;
    }

    public function calculate(): void
    {
        $table = $this->table(true);
        if (! $table) {
            return;
        }

        $count = app(PriceSheetService::class)->generateDistances($table);
        $this->load();
        Notification::make()->success()->title(__('railsky.infrastructure.pricing.messages.distance_generated', ['count' => $count]))->send();
    }

    public function save(): void
    {
        $table = $this->table(true);
        if (! $table) {
            return;
        }

        $order = $this->points()->pluck('id')->values()->flip();
        $keep = [];

        foreach ($order as $fromId => $i) {
            foreach ($order as $toId => $j) {
                if ($i >= $j) {
                    continue;
                }
                // Either triangle may have been edited — the upper one wins unless only the lower one is filled.
                $raw = $this->matrix[$fromId][$toId] ?? $this->matrix[$toId][$fromId] ?? null;
                $raw = $raw === null ? null : str_replace(',', '.', trim((string) $raw));
                if ($raw === null || $raw === '' || ! is_numeric($raw) || (float) $raw < 0) {
                    continue;
                }
                $table->rows()->updateOrCreate(
                    ['from_element_id' => $fromId, 'to_element_id' => $toId],
                    ['distance_km' => round((float) $raw, 3)]
                );
                $keep[] = "$fromId:$toId";
            }
        }

        // Remove pairs that were cleared (including legacy reverse-direction rows).
        foreach ($table->rows()->get() as $row) {
            if (! in_array("{$row->from_element_id}:{$row->to_element_id}", $keep, true)) {
                $row->delete();
            }
        }

        $this->load();
        Notification::make()->success()->title(__('railsky.infrastructure.pricing.messages.matrix_saved'))->send();
    }

    public function render()
    {
        return view('livewire.settings.inf-distance-matrix', [
            'lines' => InfLine::orderBy('name')->pluck('name', 'id'),
            'points' => $this->points(),
        ]);
    }
}
