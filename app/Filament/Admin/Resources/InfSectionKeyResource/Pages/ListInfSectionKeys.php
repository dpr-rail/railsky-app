<?php

namespace App\Filament\Admin\Resources\InfSectionKeyResource\Pages;

use App\Filament\Admin\Resources\InfSectionKeyResource;
use App\Models\InfElement;
use App\Models\InfSectionKey;
use App\Services\InfLineAccessService;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;

class ListInfSectionKeys extends ListRecords
{
    protected static string $resource = InfSectionKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.admin.components.inf-section-key-line-diagram')
                ->viewData($this->getLineDiagramData()),
            $this->getTabsContentComponent(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }

    /**
     * Build the coordinates for a schematic line diagram: the line's operational points
     * (stations) evenly spaced along a black base line, plus one colored track per
     * section key spanning the sections it covers, with its home station marked.
     *
     * @return array<string, mixed>
     */
    protected function getLineDiagramData(): array
    {
        $line = app(InfLineAccessService::class)->getActiveLine();

        if (! $line) {
            return ['line' => null];
        }

        $stationRecords = InfElement::where('line_id', $line->id)
            ->whereHas('elementType', fn ($query) => $query->where('code', 'operational_point'))
            ->orderBy('km_from')
            ->get();

        if ($stationRecords->count() < 2) {
            return ['line' => $line, 'stations' => [], 'keys' => []];
        }

        $marginX = 60;
        $width = max(640, $marginX * 2 + ($stationRecords->count() - 1) * 140);
        $baseY = 50;
        $spacing = ($width - $marginX * 2) / ($stationRecords->count() - 1);

        $positionByElementId = [];
        $stations = [];

        foreach ($stationRecords->values() as $index => $station) {
            $x = $marginX + $index * $spacing;
            $positionByElementId[$station->id] = $x;
            $stations[] = ['x' => $x, 'label' => $station->name];
        }

        $sectionKeys = InfSectionKey::where('line_id', $line->id)
            ->with(['lineSections', 'homeStation'])
            ->orderBy('code')
            ->get();

        $keys = [];

        foreach ($sectionKeys->values() as $index => $sectionKey) {
            $xPositions = $sectionKey->lineSections
                ->flatMap(fn ($section) => [$section->from_element_id, $section->to_element_id])
                ->map(fn ($elementId) => $positionByElementId[$elementId] ?? null)
                ->filter(fn ($x) => $x !== null);

            if ($xPositions->isEmpty()) {
                continue;
            }

            $keys[] = [
                'code' => $sectionKey->code,
                'color' => sprintf('hsl(%d, 70%%, 45%%)', (int) fmod($index * 137.508, 360)),
                'x1' => $xPositions->min(),
                'x2' => $xPositions->max(),
                'y' => $baseY + 26 + $index * 26,
                'homeX' => $positionByElementId[$sectionKey->home_station_element_id] ?? null,
            ];
        }

        return [
            'line' => $line,
            'width' => $width,
            'height' => $baseY + 40 + count($keys) * 26,
            'baseY' => $baseY,
            'stations' => $stations,
            'keys' => $keys,
        ];
    }
}
