<?php

namespace App\Services\PriceSheet;

/**
 * Compares two price sheet contents structurally (by section and row key, cell by cell).
 *
 * Result: [sectionId => ['added' => [key => row], 'removed' => [key => row],
 *                        'changed' => [key => [cellId => ['old' => mixed, 'new' => mixed]]]]]
 */
class PriceSheetDiffService
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array<string, array{added: array, removed: array, changed: array}>
     */
    public function diff(array $old, array $new): array
    {
        $oldSections = $this->indexSections($old);
        $newSections = $this->indexSections($new);
        $result = [];

        foreach (array_unique(array_merge(array_keys($oldSections), array_keys($newSections))) as $sectionId) {
            $oldRows = $this->indexRows($oldSections[$sectionId] ?? []);
            $newRows = $this->indexRows($newSections[$sectionId] ?? []);

            $added = array_diff_key($newRows, $oldRows);
            $removed = array_diff_key($oldRows, $newRows);
            $changed = [];

            foreach (array_intersect_key($newRows, $oldRows) as $key => $row) {
                $cells = [];
                foreach (array_unique(array_merge(array_keys($row['cells']), array_keys($oldRows[$key]['cells']))) as $cell) {
                    $o = $oldRows[$key]['cells'][$cell] ?? null;
                    $n = $row['cells'][$cell] ?? null;
                    if ($this->normalize($o) !== $this->normalize($n)) {
                        $cells[$cell] = ['old' => $o, 'new' => $n];
                    }
                }
                if ($cells) {
                    $changed[$key] = $cells;
                }
            }

            if ($added || $removed || $changed) {
                $result[$sectionId] = ['added' => $added, 'removed' => $removed, 'changed' => $changed];
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, array<string, mixed>>
     */
    private function indexSections(array $content): array
    {
        $out = [];
        foreach ($content['sections'] ?? [] as $section) {
            $out[$section['id']] = $section;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, array<string, mixed>>
     */
    private function indexRows(array $section): array
    {
        $out = [];
        foreach ($section['rows'] ?? [] as $row) {
            $out[$row['key']] = $row;
        }

        return $out;
    }

    private function normalize(mixed $value): string
    {
        return json_encode($this->canonical($value), JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }

    private function canonical(mixed $value): mixed
    {
        if (is_array($value)) {
            $value = array_map(fn ($v) => $this->canonical($v), $value);
            if (! array_is_list($value)) {
                ksort($value);
            }

            return $value;
        }

        return is_numeric($value) && ! is_string($value) ? (float) $value : $value;
    }
}
