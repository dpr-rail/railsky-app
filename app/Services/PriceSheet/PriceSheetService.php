<?php

namespace App\Services\PriceSheet;

use App\Models\InfDistanceTable;
use App\Models\InfElement;
use App\Models\InfPriceSheetVersion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Publishes immutable versions of the price sheet and renders them (optionally with tracked changes).
 */
class PriceSheetService
{
    public function __construct(
        private readonly PriceSheetBuilder $builder,
        private readonly PriceSheetRenderer $renderer,
        private readonly PriceSheetDiffService $differ,
    ) {}

    /**
     * Snapshot of everything valid on $validFrom as a new, immutable version.
     */
    public function publish(string $title, Carbon|string $validFrom, ?int $userId = null): InfPriceSheetVersion
    {
        $validFrom = Carbon::parse($validFrom);
        $content = $this->builder->build($validFrom);

        return InfPriceSheetVersion::create([
            'title' => $title,
            'valid_from' => $validFrom->toDateString(),
            'published_at' => now(),
            'content_json' => $content,
            'rendered_html' => $this->renderer->html($content, $title, 'de'),
            'published_by_id' => $userId,
        ]);
    }

    public function previousOf(InfPriceSheetVersion $version): ?InfPriceSheetVersion
    {
        return InfPriceSheetVersion::where('id', '<', $version->id)->orderByDesc('id')->first();
    }

    /**
     * @param  'html'|'markdown'  $format
     */
    public function render(InfPriceSheetVersion $version, string $format = 'html', string $locale = 'de', ?InfPriceSheetVersion $against = null): string
    {
        $diff = $against ? $this->differ->diff($against->content_json, $version->content_json) : null;
        $label = $against ? "#{$against->id} ({$against->title}, ".$against->valid_from->format('d.m.Y').')' : null;

        return $format === 'markdown'
            ? $this->renderer->markdown($version->content_json, $version->title, $locale, $diff, $label)
            : $this->renderer->html($version->content_json, $version->title, $locale, $diff, $label);
    }

    /**
     * Live preview of the currently configured prices (not yet published).
     */
    public function renderDraft(string $title, string $validFrom, string $format = 'html', string $locale = 'de', ?InfPriceSheetVersion $against = null): string
    {
        $content = $this->builder->build($validFrom);
        $diff = $against ? $this->differ->diff($against->content_json, $content) : null;
        $label = $against ? "#{$against->id} ({$against->title}, ".$against->valid_from->format('d.m.Y').')' : null;

        return $format === 'markdown'
            ? $this->renderer->markdown($content, $title, $locale, $diff, $label)
            : $this->renderer->html($content, $title, $locale, $diff, $label);
    }

    /**
     * Fills a distance table from the km positions of the operational points of its line.
     * Distances are symmetric and stored once (from < to by km).
     *
     * @return int number of rows written
     */
    public function generateDistances(InfDistanceTable $table): int
    {
        $points = InfElement::where('line_id', $table->line_id)
            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
            ->whereNotNull('km_from')->orderBy('km_from')->get();

        return DB::transaction(function () use ($table, $points) {
            $count = 0;
            for ($i = 0; $i < $points->count(); $i++) {
                for ($j = $i + 1; $j < $points->count(); $j++) {
                    $table->rows()->updateOrCreate(
                        ['from_element_id' => $points[$i]->id, 'to_element_id' => $points[$j]->id],
                        ['distance_km' => round(abs((float) $points[$j]->km_from - (float) $points[$i]->km_from), 3)]
                    );
                    $count++;
                }
            }

            return $count;
        });
    }
}
