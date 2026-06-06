<?php

namespace App\Services;

use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfSpeedChartVersion;
use Barryvdh\DomPDF\Facade\Pdf;

class SpeedChartPdfService
{
    /**
     * Attribute codes critical for VzG logic (needed even if show_in_vzg is false).
     */
    protected const CRITICAL_ATTRIBUTE_CODES = [
        'signal_type',
        'sign_type',
        'signal_subtype',
        'is_level_crossing',
        'bu',
        'has_level_crossing',
        'direction_validity',
        'end_point_validity',
        'is_announcement',
        'is_immediate',
        'is_temporary',
        'activation',
        'applies',
        'length_m',
    ];

    /**
     * Generate raw VzG entries for a line on-the-fly (without persisting).
     * Extracts logic from InfSpeedChartVersion::generate().
     */
    public function generateEntriesForLine(InfLine $line): array
    {
        $elements = $line->elements()
            ->operational()
            ->validAt(now())
            ->with(['elementType', 'attributeValues.attribute'])
            ->orderBy('km_from')
            ->get();

        // Collect BÜ element IDs that have at least one Lf6/Lf7/Lf7+BÜ child element.
        // Signals belonging to a BÜ have parent_id = the BÜ's inf_element_id.
        $lf67TypeIds = \Illuminate\Support\Facades\DB::table('inf_element_types')
            ->whereIn('code', ['lf6_sign', 'lf7_sign', 'lf7_bue_sign'])
            ->pluck('id');

        $buElementIdsWithSignals = \Illuminate\Support\Facades\DB::table('inf_elements')
            ->where('line_id', $line->id)
            ->whereIn('element_type_id', $lf67TypeIds)
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->pluck('parent_id')
            ->unique()
            ->flip(); // flip to use as O(1) lookup set

        $entries = [];

        foreach ($elements as $element) {
            $vzgAttributes = $element->attributeValues()
                ->whereHas('attribute', fn ($q) => $q->where('show_in_vzg', true))
                ->with('attribute')
                ->get();

            $criticalAttributes = $element->attributeValues()
                ->whereHas('attribute', fn ($q) => $q->whereIn('attribute_code', self::CRITICAL_ATTRIBUTE_CODES))
                ->with('attribute')
                ->get();

            $allAttributes = $vzgAttributes->merge($criticalAttributes)->unique('id');

            if (! $element->elementType->show_in_vzg) {
                continue;
            }

            $entry = [
                'km' => $element->km_from,
                'km_to' => $element->km_to,
                'element_id' => $element->id,
                'element_code' => $element->code,
                'element_name' => $element->name,
                'element_type' => $element->elementType->name,
                'element_type_code' => $element->elementType->code,
                'has_lf_signal' => $buElementIdsWithSignals->has($element->id),
                'attributes' => [],
            ];

            foreach ($allAttributes as $attrValue) {
                $entry['attributes'][$attrValue->attribute->attribute_code] = [
                    'label' => $attrValue->attribute->label,
                    'value' => $attrValue->getValue(),
                    'display_value' => $attrValue->display_value,
                ];
            }

            $entries[] = $entry;
        }

        usort($entries, fn ($a, $b) => ($a['km'] ?? 0) <=> ($b['km'] ?? 0));

        return $entries;
    }

    /**
     * Generate a PDF document for a line with both directions.
     */
    public function generateForLine(InfLine $line): \Barryvdh\DomPDF\PDF
    {
        $entries = $this->generateEntriesForLine($line);

        $operationalPoints = InfElement::where('line_id', $line->id)
            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->orderBy('km_from')
            ->get();

        $firstOp = $operationalPoints->first();
        $lastOp = $operationalPoints->last();

        $firstOpName = $firstOp?->name ?? $line->beginsInOperationalPoint?->name ?? '';
        $lastOpName = $lastOp?->name ?? $line->endsInOperationalPoint?->name ?? '';

        $directions = [];

        foreach (['ascending', 'descending'] as $direction) {
            $vzgEntries = $this->processEntriesForVzg($entries, $direction);

            if ($direction === 'ascending') {
                $directionLabel = $firstOpName.' - '.$lastOpName;
                $directionLetter = 'a';
            } else {
                $directionLabel = $lastOpName.' - '.$firstOpName;
                $directionLetter = 'b';
            }

            $directions[] = [
                'direction' => $direction,
                'directionLabel' => $directionLabel,
                'directionLetter' => $directionLetter,
                'entries' => $vzgEntries,
            ];
        }

        $data = [
            'line' => $line,
            'directions' => $directions,
            'generatedAt' => now(),
            'validFrom' => now(),
            'lineInfo' => $this->getLineInfo($line),
            'firstOp' => $firstOpName,
            'lastOp' => $lastOpName,
        ];

        $pdf = Pdf::loadView('pdf.speed-chart', $data);
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOption('isRemoteEnabled', true);
        $pdf->setOption('defaultFont', 'DejaVu Sans');

        return $pdf;
    }

    /**
     * Generate filename for the line PDF.
     */
    public function generateFilenameForLine(InfLine $line): string
    {
        return sprintf('VzG_%s_%s.pdf', $line->code, now()->format('Y-m-d'));
    }

    /**
     * Generate a PDF document for a speed chart version (VzG).
     */
    public function generateForVersion(InfSpeedChartVersion $version): \Barryvdh\DomPDF\PDF
    {
        $line = $version->line;
        $entries = $version->generated_data['entries'] ?? [];

        // Get operational points for header info
        $operationalPoints = InfElement::where('line_id', $line->id)
            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->orderBy('km_from')
            ->get();

        $firstOp = $operationalPoints->first();
        $lastOp = $operationalPoints->last();

        $firstOpName = $firstOp?->name ?? $line->beginsInOperationalPoint?->name ?? '';
        $lastOpName = $lastOp?->name ?? $line->endsInOperationalPoint?->name ?? '';

        // Process entries for VzG display
        $vzgEntries = $this->processEntriesForVzg($entries, $version->direction);

        // Build direction label
        if ($version->direction === 'ascending') {
            $directionLabel = $firstOpName.' - '.$lastOpName;
            $directionLetter = 'a';
        } else {
            $directionLabel = $lastOpName.' - '.$firstOpName;
            $directionLetter = 'b';
        }

        $directions = [[
            'direction' => $version->direction,
            'directionLabel' => $directionLabel,
            'directionLetter' => $directionLetter,
            'entries' => $vzgEntries,
        ]];

        $data = [
            'line' => $line,
            'directions' => $directions,
            'generatedAt' => $version->generated_at ?? now(),
            'validFrom' => $version->valid_from,
            'firstOp' => $firstOpName,
            'lastOp' => $lastOpName,
            'lineInfo' => $this->getLineInfo($line),
        ];

        $pdf = Pdf::loadView('pdf.speed-chart', $data);

        $pdf->setPaper('A4', 'portrait');
        $pdf->setOption('isRemoteEnabled', true);
        $pdf->setOption('defaultFont', 'DejaVu Sans');

        return $pdf;
    }

    /**
     * Process entries for VzG display format.
     * Creates a list of km points with speed changes and operational points.
     * Filters out announcement signals, only shows execution signals.
     */
    public function processEntriesForVzg(array $entries, string $direction): array
    {
        // Pre-compute gradient zones from raw entries (direction-independent).
        // Each zone has a physical km range where the gradient is active.
        $gradientZones = [];
        foreach ($entries as $entry) {
            if (($entry['element_type_code'] ?? '') !== 'gradient_change') {
                continue;
            }
            $attrs = $entry['attributes'] ?? [];
            $zoneKm = $entry['km'] ?? 0;
            $lengthM = (float) ($attrs['length_m']['value'] ?? 0);
            if ($lengthM <= 0) {
                continue;
            }
            $gradientPermille = $this->extractGradientPermille($entry);
            if ($gradientPermille === null) {
                continue;
            }
            $gradientZones[] = [
                'km_start' => $zoneKm,
                'km_end' => $zoneKm + ($lengthM / 1000),
                'permille' => $gradientPermille,
            ];
        }

        $vzgRows = [];
        $currentSpeed = null;

        // Sort entries by km (ascending or descending based on direction)
        usort($entries, function ($a, $b) use ($direction) {
            if ($direction === 'descending') {
                return ($b['km'] ?? 0) <=> ($a['km'] ?? 0);
            }

            return ($a['km'] ?? 0) <=> ($b['km'] ?? 0);
        });

        foreach ($entries as $entry) {
            $km = $entry['km'] ?? 0;
            $kmTo = $entry['km_to'] ?? $km;
            $elementType = $entry['element_type_code'] ?? '';
            $elementName = $entry['element_name'] ?? $entry['element_code'] ?? '';
            $attributes = $entry['attributes'] ?? [];

            // Filter by direction_validity
            // 'normal' = ascending (increasing km), 'reverse' = descending, 'both' or null = both
            $directionValidity = strtolower($attributes['direction_validity']['value'] ?? 'both');
            if ($directionValidity === 'normal' && $direction === 'descending') {
                continue;
            }
            if ($directionValidity === 'reverse' && $direction === 'ascending') {
                continue;
            }

            // Skip announcement/pre-signals - only show execution signals
            $isAnnouncementSignal = $this->isAnnouncementSignal($elementType, $attributes);
            if ($isAnnouncementSignal) {
                continue;
            }

            // Extract speed from attributes
            $speed = $this->extractSpeed($entry);
            $notes = $this->extractNotes($entry);

            // Check element types
            $isTunnel = in_array($elementType, ['tunnel', 'tunnel_portal']);
            $isLevelCrossing = in_array($elementType, ['level_crossing', 'bu']);
            $isOperationalPoint = in_array($elementType, ['operational_point', 'station', 'halt', 'passing_point']);
            $isGradientChange = $elementType === 'gradient_change';

            // Determine if speed applies immediately (sofort) or after passing (nach passieren)
            $isImmediate = $this->isImmediateSpeedChange($elementType, $attributes, $elementName);

            // Skip temporary speed restrictions in VzG (they go to La)
            $isTemporary = $attributes['is_temporary']['value'] ?? false;
            if ($isTemporary) {
                continue;
            }

            // Skip level crossings that have no Lf6/Lf7 child signal element.
            if ($isLevelCrossing && empty($entry['has_lf_signal'])) {
                continue;
            }

            // Determine zigzag count from pre-computed gradient zones
            $zigzagCount = $this->getZigzagCountAtKm($km, $gradientZones);

            // Extract gradient length for end-point calculation
            $gradientLengthM = $isGradientChange
                ? (float) ($attributes['length_m']['value'] ?? 0)
                : null;

            // Create entry row
            $speedChanged = $speed !== null && $speed !== $currentSpeed;
            $row = [
                'km' => $km,
                'km_to' => $kmTo,
                'element_id' => $entry['element_id'] ?? null,
                'element_code' => $entry['element_code'] ?? null,
                'speed' => $speed,
                'speed_changed' => $speedChanged,
                'element_name' => $elementName,
                'element_type' => $elementType,
                'is_operational_point' => $isOperationalPoint,
                'is_tunnel' => $isTunnel,
                'is_tunnel_start' => false,
                'is_tunnel_end' => false,
                'is_level_crossing' => $isLevelCrossing,
                'is_gradient_change' => $isGradientChange,
                'is_immediate' => $isImmediate,
                'zigzag_count' => $zigzagCount,
                'gradient_length_m' => $gradientLengthM,
                'notes' => $notes,
                'lage_km' => $isOperationalPoint || $isLevelCrossing || $isTunnel || $isGradientChange ? $km : null,
            ];

            // Update current speed if changed
            if ($speed !== null) {
                $currentSpeed = $speed;
            }

            // Handle tunnel with start and end points (direction-aware)
            if ($isTunnel && $km != $kmTo) {
                // Ascending: train enters at km (lower), exits at km_to (higher)
                // Descending: train enters at km_to (higher), exits at km (lower)
                if ($direction === 'ascending') {
                    // Main row at km = tunnel entrance (with name)
                    $row['is_tunnel_start'] = true;
                    $vzgRows[] = $row;

                    // Synthetic row at km_to = tunnel exit
                    $vzgRows[] = [
                        'km' => $kmTo,
                        'km_to' => $kmTo,
                        'speed' => null,
                        'speed_changed' => false,
                        'element_name' => '',
                        'element_type' => 'tunnel_end',
                        'is_operational_point' => false,
                        'is_tunnel' => true,
                        'is_tunnel_start' => false,
                        'is_tunnel_end' => true,
                        'is_level_crossing' => false,
                        'is_gradient_change' => false,
                        'is_immediate' => false,
                        'zigzag_count' => $this->getZigzagCountAtKm($kmTo, $gradientZones),
                        'notes' => null,
                        'lage_km' => $kmTo,
                    ];
                } else {
                    // Main row at km = tunnel exit (no name in descending)
                    $row['is_tunnel_end'] = true;
                    $row['element_name'] = '';
                    $vzgRows[] = $row;

                    // Synthetic row at km_to = tunnel entrance (with name, comes first in descending sort)
                    $vzgRows[] = [
                        'km' => $kmTo,
                        'km_to' => $kmTo,
                        'speed' => null,
                        'speed_changed' => false,
                        'element_name' => $elementName,
                        'element_type' => 'tunnel',
                        'is_operational_point' => false,
                        'is_tunnel' => true,
                        'is_tunnel_start' => true,
                        'is_tunnel_end' => false,
                        'is_level_crossing' => false,
                        'is_gradient_change' => false,
                        'is_immediate' => false,
                        'zigzag_count' => $this->getZigzagCountAtKm($kmTo, $gradientZones),
                        'notes' => null,
                        'lage_km' => $kmTo,
                    ];
                }
            } else {
                // Single-point tunnel or non-tunnel element
                if ($isTunnel) {
                    $row['is_tunnel_start'] = true;
                }
                $vzgRows[] = $row;
            }
        }

        // Add gradient end rows where gradient doesn't end at an existing element
        // Gradient end km = km_from + length_m / 1000 (physical position, direction-independent)
        $existingKms = array_map(fn ($r) => round($r['km'], 1), $vzgRows);
        $gradientEndRows = [];

        foreach ($vzgRows as $row) {
            if (! ($row['is_gradient_change'] ?? false)) {
                continue;
            }

            $lengthM = $row['gradient_length_m'] ?? null;
            if ($lengthM === null || $lengthM <= 0) {
                continue;
            }

            $gradientEndKm = $row['km'] + ($lengthM / 1000);
            $endKmRounded = round($gradientEndKm, 1);

            if (! in_array($endKmRounded, $existingKms)) {
                $gradientEndRows[] = [
                    'km' => $gradientEndKm,
                    'km_to' => $gradientEndKm,
                    'speed' => null,
                    'speed_changed' => false,
                    'element_name' => '',
                    'element_type' => 'gradient_end',
                    'is_operational_point' => false,
                    'is_tunnel' => false,
                    'is_tunnel_start' => false,
                    'is_tunnel_end' => false,
                    'is_level_crossing' => false,
                    'is_gradient_change' => false,
                    'is_gradient_end' => true,
                    'is_immediate' => false,
                    'zigzag_count' => $row['zigzag_count'],
                    'notes' => null,
                    'lage_km' => $gradientEndKm,
                ];
                $existingKms[] = $endKmRounded;
            }
        }

        $vzgRows = array_merge($vzgRows, $gradientEndRows);

        // Re-sort after adding tunnel ends and gradient ends
        usort($vzgRows, function ($a, $b) use ($direction) {
            if ($direction === 'descending') {
                return ($b['km'] ?? 0) <=> ($a['km'] ?? 0);
            }

            return ($a['km'] ?? 0) <=> ($b['km'] ?? 0);
        });

        // Assign tunnel_display to each row (start/middle/end/null)
        // After sorting, is_tunnel_start always comes before is_tunnel_end in traversal order
        $insideTunnel = false;
        foreach ($vzgRows as &$row) {
            $isTunnelStart = $row['is_tunnel_start'] ?? false;
            $isTunnelEnd = $row['is_tunnel_end'] ?? false;

            if ($isTunnelStart) {
                $row['tunnel_display'] = 'start';
                $insideTunnel = true;
            } elseif ($isTunnelEnd) {
                $row['tunnel_display'] = 'end';
                $insideTunnel = false;
            } elseif ($insideTunnel) {
                $row['tunnel_display'] = 'middle';
            } else {
                $row['tunnel_display'] = null;
            }
        }
        unset($row);

        return $vzgRows;
    }

    /**
     * Get zigzag count for a given km position based on pre-computed gradient zones.
     * Direction-independent: checks if km falls within any gradient zone.
     */
    protected function getZigzagCountAtKm(float $km, array $gradientZones): int
    {
        $maxAbsGradient = 0;
        foreach ($gradientZones as $zone) {
            if ($km >= $zone['km_start'] && $km <= $zone['km_end']) {
                $maxAbsGradient = max($maxAbsGradient, abs($zone['permille']));
            }
        }

        if ($maxAbsGradient >= 10 && $maxAbsGradient <= 20) {
            return 1;
        } elseif ($maxAbsGradient > 20) {
            return 2;
        }

        return 0;
    }

    /**
     * Check if this is an announcement signal (Vorsignal/Ankündigung) that should be skipped.
     * Only execution signals (Ausführung) are shown in VzG.
     *
     * German railway signaling:
     * - Lf6 = Anfangstafel (announcement) - driver starts braking here → SKIP
     * - Zs3v = Geschwindigkeitsvoranzeiger (announcement) → SKIP
     * - Lf7 = Geschwindigkeitstafel (execution) - speed applies after passing → SHOW
     * - Zs3 = Geschwindigkeitsanzeiger at signal - speed applies immediately → SHOW
     */
    protected function isAnnouncementSignal(string $elementType, array $attributes): bool
    {
        // Announcement signal types (Ankündesignale)
        $announcementTypes = [
            'distant_signal',
            'pre_signal',
            'vorsignal',
            'announcement_signal',
            'speed_announcement',
            'zs3v',                         // Zs3v = Geschwindigkeitsvoranzeiger
            'lf6',                          // Lf6 = Anfangstafel (Ankündigung)
            'anfangstafel',
            'speed_restriction_start',      // Beginning of restriction zone (announcement)
        ];

        if (in_array(strtolower($elementType), $announcementTypes)) {
            return true;
        }

        // Check signal_type attribute for Lf6
        $signalType = $attributes['signal_type']['value'] ?? null;
        if ($signalType && in_array(strtolower($signalType), ['lf6', 'anfangstafel', 'zs3v'])) {
            return true;
        }

        // Check signal_function attribute
        $signalFunction = $attributes['signal_function']['value'] ?? null;
        if ($signalFunction && in_array(strtolower($signalFunction), ['announcement', 'distant', 'pre', 'anfang'])) {
            return true;
        }

        // Check is_announcement attribute
        if (isset($attributes['is_announcement']['value']) && $attributes['is_announcement']['value']) {
            return true;
        }

        return false;
    }

    /**
     * Determine if speed change applies immediately (sofort) or after passing (nach passieren).
     *
     * German railway signaling:
     * - Lf7 (ohne BÜ): Always solid line (Zugspitze for down, Zugschluss for up - both solid)
     * - Lf7 BÜ: Dashed line (sofort/Zugspitze)
     * - Zs3: Dashed line (sofort)
     *
     * Note: Lf6 is filtered out as announcement signal
     */
    protected function isImmediateSpeedChange(string $elementType, array $attributes, string $elementName = ''): bool
    {
        $elementTypeLower = strtolower($elementType);

        // Check end_point_validity attribute first (RailML SpeedSection.endPointValidity)
        // This is the most authoritative source for immediate vs. after passing
        $endPointValidity = $attributes['end_point_validity']['value'] ?? null;
        if ($endPointValidity !== null) {
            return strtolower($endPointValidity) === 'immediate';
        }

        // Zs3 = Geschwindigkeitsanzeiger at signal - speed applies immediately
        $immediateTypes = [
            'zs3',
            'speed_indicator',
            'geschwindigkeitsanzeiger',
        ];

        if (in_array($elementTypeLower, $immediateTypes)) {
            return true;
        }

        // Check signal_type attribute for Zs3
        $signalType = $attributes['signal_type']['value']
            ?? $attributes['type']['value']
            ?? $attributes['sign_type']['value']
            ?? $attributes['signal_code']['value']
            ?? null;
        if ($signalType && in_array(strtolower($signalType), ['zs3', 'zs 3', 'geschwindigkeitsanzeiger'])) {
            return true;
        }

        // Check element name for Zs3
        if (stripos($elementName, 'Zs3') !== false || stripos($elementName, 'Zs 3') !== false) {
            return true;
        }

        // Check code attribute for Zs3
        $code = $attributes['code']['value'] ?? $attributes['signal_code']['value'] ?? null;
        if ($code && (stripos($code, 'zs3') !== false || stripos($code, 'Zs3') !== false)) {
            return true;
        }

        // Check for Lf7 (Geschwindigkeitstafel)
        $isLf7 = in_array($elementTypeLower, ['lf7', 'geschwindigkeitstafel', 'speed_sign'])
            || ($signalType && strtolower($signalType) === 'lf7');

        if ($isLf7) {
            // Check for BÜ (Bahnübergang) - only Lf7 BÜ is immediate (dashed)
            $hasBu = $attributes['is_level_crossing']['value'] ?? false;
            $hasBu = $hasBu || ($attributes['bu']['value'] ?? false);
            $hasBu = $hasBu || ($attributes['has_level_crossing']['value'] ?? false);

            // Check if element name contains BÜ
            $hasBu = $hasBu || (stripos($elementName, 'BÜ') !== false);
            $hasBu = $hasBu || (stripos($elementName, 'BU') !== false);

            if ($hasBu) {
                return true; // Lf7 BÜ = sofort (dashed line)
            }

            // Lf7 without BÜ = always solid line (durchgezogen)
            return false;
        }

        // Check activation attribute for explicit immediate setting
        $activation = $attributes['activation']['value']
            ?? $attributes['applies']['value']
            ?? $attributes['application']['value']
            ?? null;
        if ($activation && in_array(strtolower($activation), ['immediate', 'sofort', 'at_signal', 'ab_standort'])) {
            return true;
        }

        // Check is_immediate attribute
        if (isset($attributes['is_immediate']['value']) && $attributes['is_immediate']['value']) {
            return true;
        }

        // Default: after passing (solid line)
        return false;
    }

    /**
     * Extract speed value from entry attributes.
     * Checks multiple possible attribute names.
     */
    protected function extractSpeed(array $entry): ?int
    {
        $attributes = $entry['attributes'] ?? [];

        // Check all possible speed attribute names
        $speedKeys = [
            'speed_value_kmh',      // Speed Sign
            'max_speed_kmh',        // Bridge, Tunnel
            'branch_speed_kmh',     // Switch
            'speed_kmh',            // Generic
        ];

        foreach ($speedKeys as $key) {
            if (isset($attributes[$key]['value']) && $attributes[$key]['value'] !== null) {
                return (int) $attributes[$key]['value'];
            }
        }

        return null;
    }

    /**
     * Extract gradient value in permille as numeric from entry attributes.
     * Returns the absolute maximum gradient value found.
     */
    protected function extractGradientPermille(array $entry): ?float
    {
        $attributes = $entry['attributes'] ?? [];

        $gradientStart = $attributes['gradient_start_permille']['value'] ?? null;
        $gradientEnd = $attributes['gradient_end_permille']['value'] ?? null;

        if ($gradientStart !== null || $gradientEnd !== null) {
            return (float) ($gradientStart ?? $gradientEnd);
        }

        $ascending = $attributes['gradient_ascending_permille']['value'] ?? null;
        $descending = $attributes['gradient_descending_permille']['value'] ?? null;

        if ($ascending !== null && $descending !== null) {
            // Return the one with greater absolute value
            return abs((float) $ascending) >= abs((float) $descending)
                ? (float) $ascending
                : -(float) abs($descending);
        }

        if ($ascending !== null) {
            return (float) $ascending;
        }

        if ($descending !== null) {
            return -(float) abs($descending);
        }

        return null;
    }

    /**
     * Extract notes from entry.
     */
    protected function extractNotes(array $entry): ?string
    {
        $notes = [];
        $attributes = $entry['attributes'] ?? [];

        // Check for various note-worthy attributes
        if (isset($attributes['notes']['value'])) {
            $notes[] = $attributes['notes']['value'];
        }

        if (isset($attributes['remarks']['value'])) {
            $notes[] = $attributes['remarks']['value'];
        }

        // Check for special conditions
        if (isset($attributes['halt_required']['value']) && $attributes['halt_required']['value']) {
            $notes[] = 'Halt';
        }

        if (isset($attributes['whistle_required']['value']) && $attributes['whistle_required']['value']) {
            $notes[] = 'Pf';
        }

        return ! empty($notes) ? implode(', ', $notes) : null;
    }

    /**
     * Get line info text for header.
     */
    protected function getLineInfo(InfLine $line): string
    {
        $parts = [];

        // Line number and name
        $parts[] = $line->code;
        if ($line->name) {
            $parts[] = $line->name;
        }

        // Line category/type if available
        if ($line->line_category) {
            $parts[] = $line->line_category;
        }

        return implode(' - ', $parts);
    }

    /**
     * Generate filename for the PDF.
     */
    public function generateFilename(InfSpeedChartVersion $version): string
    {
        return sprintf(
            'VzG_%s_%s_%s.pdf',
            $version->line->code,
            $version->direction === 'ascending' ? 'a' : 'b',
            $version->valid_from?->format('Y-m-d') ?? now()->format('Y-m-d')
        );
    }

    /**
     * Build a speed map for a line in the given travel direction.
     *
     * Returns an array of ['km' => float, 'speed' => int] pairs sorted in
     * travel-direction order (ascending km for 'ascending', descending km
     * for 'descending').  Each entry represents a speed-change point; the
     * speed value is the new running speed that applies from that km onwards
     * (in travel direction).
     *
     * Use this in the Buchfahrplan service to look up the VzG speed for
     * each stop without having to re-implement the element-attribute logic.
     */
    public function buildSpeedMap(InfLine $line, string $direction = 'ascending'): array
    {
        $rawEntries = $this->generateEntriesForLine($line);
        $processedEntries = $this->processEntriesForVzg($rawEntries, $direction);

        $map = [];
        $currentSpeed = null;

        foreach ($processedEntries as $entry) {
            $speed = $entry['speed'] ?? null;
            if ($speed !== null) {
                $currentSpeed = $speed;
            }
            if (($entry['speed_changed'] ?? false) && $currentSpeed !== null) {
                $map[] = ['km' => (float) $entry['km'], 'speed' => $currentSpeed];
            }
        }

        return $map;
    }
}
