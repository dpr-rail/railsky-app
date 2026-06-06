<?php

namespace App\Services;

use App\Models\InfLevelCrossing;
use App\Models\InfLevelCrossingSightResult;
use Illuminate\Support\Collection;

/**
 * BÜ-Streckenoptimierung nach BÜV NE Anlage 6
 *
 * Analysiert aufeinanderfolgende Bahnübergänge auf einer Strecke und
 * generiert konkrete Handlungsempfehlungen gemäß BÜV NE Anlage 6.
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
class InfBuVneRouteOptimizationService
{
    public function __construct(private InfBuVneCalculationService $calcService) {}

    // ─── Public API ───────────────────────────────────────────────────────

    /**
     * Analysiert alle BÜ auf einer Strecke.
     *
     * @param  Collection<InfLevelCrossing>  $crossings  Mit sightResults eager-geladen
     * @param  int  $groupRadiusM  Max. Abstand für Gruppenbildung [m]
     */
    public function analyzeRoute(Collection $crossings, int $groupRadiusM = 1000): array
    {
        $sorted = $crossings->sortBy('km_position')->values();
        $groups = $this->groupCrossings($sorted, $groupRadiusM);

        $groupResults = [];
        $allRecommendations = [];

        foreach ($groups as $group) {
            $recs = $this->analyzeGroup($group);
            if (! empty($recs)) {
                $groupResults[] = [
                    'crossings' => $group,
                    'recommendations' => $recs,
                ];
                $allRecommendations = array_merge($allRecommendations, $recs);
            }
        }

        $critical = count(array_filter($allRecommendations, fn ($r) => $r['severity'] === 'critical'));
        $warnings = count(array_filter($allRecommendations, fn ($r) => $r['severity'] === 'warning'));

        return [
            'crossings' => $sorted,
            'groups' => $groupResults,
            'statistics' => [
                'total_crossings' => $sorted->count(),
                'groups_with_issues' => count($groupResults),
                'total_recommendations' => count($allRecommendations),
                'critical' => $critical,
                'warnings' => $warnings,
                'info' => count($allRecommendations) - $critical - $warnings,
            ],
        ];
    }

    /**
     * Gruppiert BÜ per Greedy-Sliding-Window.
     * Gibt nur Gruppen mit ≥ 2 Einträgen zurück.
     */
    public function groupCrossings(Collection $sorted, int $radiusM): array
    {
        $groups = [];
        $currentGroup = [];

        foreach ($sorted as $bu) {
            if (empty($currentGroup)) {
                $currentGroup[] = $bu;
            } else {
                $last = end($currentGroup);
                $distM = abs((float) $bu->km_position - (float) $last->km_position) * 1000;
                if ($distM <= $radiusM) {
                    $currentGroup[] = $bu;
                } else {
                    if (count($currentGroup) >= 2) {
                        $groups[] = $currentGroup;
                    }
                    $currentGroup = [$bu];
                }
            }
        }

        if (count($currentGroup) >= 2) {
            $groups[] = $currentGroup;
        }

        return $groups;
    }

    // ─── Formatierungshilfen ─────────────────────────────────────────────

    public function formatKm(float $km): string
    {
        return 'km '.number_format($km, 3, ',', '.');
    }

    public function formatM(float $m): string
    {
        return number_format($m, 0, ',', '.').' m';
    }

    // ─── Gruppenanalyse ───────────────────────────────────────────────────

    private function analyzeGroup(array $crossings): array
    {
        $recommendations = [];

        foreach (['ri', 'geri'] as $direction) {
            // Regel 2: Gleiche VEÜ für gesamte Gruppe
            $sameSpeedRecs = $this->checkSameSpeedGroup($crossings, $direction);
            $recommendations = array_merge($recommendations, $sameSpeedRecs);

            // Pair-weise Regeln
            $count = count($crossings);
            for ($i = 0; $i < $count - 1; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    // A = erster BÜ in Fahrtrichtung, B = zweiter
                    // ri: aufsteigend km → A=kleiner, B=größer
                    // geri: absteigend km → A=größer, B=kleiner
                    [$a, $b] = $direction === 'ri'
                        ? [$crossings[$i], $crossings[$j]]
                        : [$crossings[$j], $crossings[$i]];

                    $rec = $this->checkBue4Overlap($a, $b, $direction);
                    if ($rec) {
                        $recommendations[] = $rec;
                    }

                    $rec = $this->checkIncreasingSpeed($a, $b, $direction);
                    if ($rec) {
                        $recommendations[] = $rec;
                    }

                    $rec = $this->checkDecreasingSpeedConflict($a, $b, $direction);
                    if ($rec) {
                        $recommendations[] = $rec;
                    }

                    $rec = $this->checkBuInApproachDistance($a, $b, $direction);
                    if ($rec) {
                        $recommendations[] = $rec;
                    }
                }
            }
        }

        return $recommendations;
    }

    // ─── Regel 1: Pfeiftafeln-Überschneidung ─────────────────────────────

    /**
     * BÜV NE §7 / vor Anlage 6:
     * Wenn Abstand zwischen zwei Pfeiftafeln < VE [m] (Straße) oder < 2×VE [m] (Fußweg):
     * Tafel für 2. BÜ kann entfallen wenn Abstand Tafelnposition→2.BÜ ≤ 400 m.
     *
     * A = zuerst angefahrener BÜ (für diese Richtung), B = danach.
     */
    private function checkBue4Overlap(InfLevelCrossing $a, InfLevelCrossing $b, string $direction): ?array
    {
        $aResult = $this->getSightResult($a, $direction);
        $bResult = $this->getSightResult($b, $direction);

        if (! $aResult || ! $bResult) {
            return null;
        }

        $bue4A = (float) ($aResult->bue4_far_current_km ?? 0);
        $bue4B = (float) ($bResult->bue4_far_current_km ?? 0);

        if ($bue4A == 0.0 || $bue4B == 0.0) {
            return null;
        }

        $distBetweenM = abs($bue4B - $bue4A) * 1000;

        // Threshold: Streckengeschwindigkeit für Straße, 2× für Fußweg
        $lineSpeed = $this->getLineSpeed($b) ?? ($this->getVeue($b, $direction) ?? 80);
        $calcType = $b->calculation_type ?? 'strasse';
        $thresholdM = $calcType === 'fussweg' ? 2 * $lineSpeed : $lineSpeed;

        if ($distBetweenM >= $thresholdM) {
            return null;  // Kein Konflikt
        }

        // Abstand von Bü4-B-Position bis km_B
        $kmB = (float) $b->km_position;
        $distBToCrossing = abs($bue4B - $kmB) * 1000;

        if ($distBToCrossing <= 400.0) {
            // Tafel für B kann entfallen
            return [
                'rule' => 'bue4_overlap',
                'regulation' => 'BÜV NE §7, Abs. 2',
                'severity' => 'info',
                'direction' => $direction,
                'bue_a' => $a,
                'bue_b' => $b,
                'title' => 'Pfeiftafel für zweiten BÜ kann entfallen',
                'text' => sprintf(
                    'Abstand zwischen Pfeiftafel von %s (%s) und Pfeiftafel von %s (%s) '
                    .'beträgt %d m < VE = %d m. '
                    .'Abstand Pfeiftafel %s → %s: %d m ≤ 400 m.',
                    $a->display_name, $this->formatKm($bue4A),
                    $b->display_name, $this->formatKm($bue4B),
                    (int) round($distBetweenM),
                    $lineSpeed,
                    $b->display_name, $this->formatKm($kmB),
                    (int) round($distBToCrossing)
                ),
                'action' => sprintf(
                    'Pfeiftafel für %s entfällt. '
                    .'Die Pfeiftafel von %s bei %s gilt für beide BÜ.',
                    $b->display_name,
                    $a->display_name,
                    $this->formatKm($bue4A)
                ),
                'data' => [
                    'bue4_a_km' => $bue4A,
                    'bue4_b_km' => $bue4B,
                    'dist_between_m' => (int) round($distBetweenM),
                    'threshold_m' => $thresholdM,
                    'dist_b_to_crossing_m' => (int) round($distBToCrossing),
                ],
            ];
        } else {
            // Tafel für B muss in erforderlichem Abstand verbleiben
            return [
                'rule' => 'bue4_overlap',
                'regulation' => 'BÜV NE §7, Abs. 2',
                'severity' => 'warning',
                'direction' => $direction,
                'bue_a' => $a,
                'bue_b' => $b,
                'title' => 'Pfeiftafel: Annäherungsstrecken überschneiden sich',
                'text' => sprintf(
                    'Abstand zwischen Pfeiftafel von %s (%s) und Pfeiftafel von %s (%s) '
                    .'beträgt %d m < VE = %d m. '
                    .'Abstand Pfeiftafel %s → %s: %d m > 400 m.',
                    $a->display_name, $this->formatKm($bue4A),
                    $b->display_name, $this->formatKm($bue4B),
                    (int) round($distBetweenM),
                    $lineSpeed,
                    $b->display_name, $this->formatKm($kmB),
                    (int) round($distBToCrossing)
                ),
                'action' => sprintf(
                    'Pfeiftafel für %s in erforderlichem Abstand vor dem BÜ aufstellen '
                    .'(aktuell bei %s, Abstand %d m > 400 m).',
                    $b->display_name,
                    $this->formatKm($bue4B),
                    (int) round($distBToCrossing)
                ),
                'data' => [
                    'bue4_a_km' => $bue4A,
                    'bue4_b_km' => $bue4B,
                    'dist_between_m' => (int) round($distBetweenM),
                    'threshold_m' => $thresholdM,
                    'dist_b_to_crossing_m' => (int) round($distBToCrossing),
                ],
            ];
        }
    }

    // ─── Regel 2: Gleiche ermäßigte Geschwindigkeit (Anlage 6, Abs. 1a) ──

    private function checkSameSpeedGroup(array $crossings, string $direction): array
    {
        if (count($crossings) < 2) {
            return [];
        }

        $veues = array_map(fn ($bu) => $this->getVeue($bu, $direction), $crossings);

        // Alle Werte vorhanden?
        if (in_array(null, $veues, true)) {
            return [];
        }

        // Sind alle gleich?
        if (count(array_unique($veues)) !== 1) {
            return [];
        }

        $veue = $veues[0];
        $first = $crossings[0];    // Kleinster km
        $last = $crossings[count($crossings) - 1]; // Größter km

        // In Fahrtrichtung: erster BÜ = A, letzter BÜ = Z
        $a = $direction === 'ri' ? $first : $last;
        $z = $direction === 'ri' ? $last : $first;

        $aResult = $this->getSightResult($a, $direction);
        $lf7DistM = $aResult?->lf7_current_dist_m;
        $lf7Km = $aResult?->lf7_current_km;

        $lf7Info = $lf7Km !== null
            ? ' bei '.$this->formatKm((float) $lf7Km)
            : '';

        $buNames = implode(', ', array_map(fn ($bu) => $bu->display_name, $crossings));

        return [[
            'rule' => 'same_speed',
            'regulation' => 'BÜV NE Anlage 6, Abs. 1a',
            'severity' => 'info',
            'direction' => $direction,
            'bue_a' => $a,
            'bue_b' => $z,
            'title' => 'Mehrere BÜ mit gleicher VEÜ – vereinfachte Signalanordnung möglich',
            'text' => sprintf(
                '%d BÜ (%s) folgen aufeinander und haben alle VEÜ %d km/h (%s).',
                count($crossings),
                $buNames,
                $veue,
                $direction === 'ri' ? 'Richtung' : 'Gegenrichtung'
            ),
            'action' => sprintf(
                'Lf 7 (%d km/h) vor %s aufstellen%s. '
                .'Lf 7 + Tafel „BÜ" unmittelbar bei %s aufstellen (%s). '
                .'Keine weiteren Lf 7 zwischen den BÜ erforderlich.',
                $veue,
                $a->display_name,
                $lf7Info,
                $z->display_name,
                $this->formatKm((float) $z->km_position)
            ),
            'data' => [
                'veue_kmh' => $veue,
                'lf7_a_km' => $lf7Km !== null ? (float) $lf7Km : null,
                'lf7_dist_m' => $lf7DistM,
                'km_last_bu' => (float) $z->km_position,
            ],
        ]];
    }

    // ─── Regel 3: Steigende Geschwindigkeit (Anlage 6, Abs. 1b) ──────────

    /**
     * A hat niedrigere VEÜ als B (nach A in Fahrtrichtung):
     * → Lf 7 + Tafel „BÜ" für höhere Geschwindigkeit direkt an A aufstellen.
     */
    private function checkIncreasingSpeed(InfLevelCrossing $a, InfLevelCrossing $b, string $direction): ?array
    {
        $veueA = $this->getVeue($a, $direction);
        $veueB = $this->getVeue($b, $direction);

        if ($veueA === null || $veueB === null) {
            return null;
        }

        if ($veueA >= $veueB) {
            return null;  // Keine Erhöhung
        }

        return [
            'rule' => 'increasing_speed',
            'regulation' => 'BÜV NE Anlage 6, Abs. 1b',
            'severity' => 'info',
            'direction' => $direction,
            'bue_a' => $a,
            'bue_b' => $b,
            'title' => 'Geschwindigkeitserhöhung nach BÜ – Lf 7 + BÜ am vorherigen BÜ',
            'text' => sprintf(
                'VEÜ steigt von %s (%d km/h) nach %s (%d km/h) in %s.',
                $a->display_name, $veueA,
                $b->display_name, $veueB,
                $direction === 'ri' ? 'Richtung' : 'Gegenrichtung'
            ),
            'action' => sprintf(
                'Lf 7 + Tafel „BÜ" für %d km/h unmittelbar bei %s (%s) aufstellen.',
                $veueB,
                $a->display_name,
                $this->formatKm((float) $a->km_position)
            ),
            'data' => [
                'veue_a_kmh' => $veueA,
                'veue_b_kmh' => $veueB,
                'km_a' => (float) $a->km_position,
            ],
        ];
    }

    // ─── Regel 4b: Absteigende VEÜ – beide vermindert (Anlage 6, Abs. 2b) ─

    /**
     * Beide BÜ mit verminderter Geschwindigkeit, A hat höhere VEÜ als B.
     * sbII = calcSb(VEÜ_A → VEÜ_B) (nicht von Streckengeschwindigkeit!).
     * Lf 6 II darf NICHT vor Lf 7 I liegen.
     *
     * Konflikterkennung basiert auf gespeicherten Signal-km-Positionen.
     * Bei Konflikt werden zwei Lösungsoptionen berechnet.
     */
    private function checkDecreasingSpeedConflict(InfLevelCrossing $a, InfLevelCrossing $b, string $direction): ?array
    {
        $veueA = $this->getVeue($a, $direction);
        $veueB = $this->getVeue($b, $direction);

        if ($veueA === null || $veueB === null) {
            return null;
        }

        // Nur wenn A höhere VEÜ als B hat (absteigende Geschwindigkeit)
        if ($veueA <= $veueB) {
            return null;
        }

        // Streckengeschwindigkeit für sbII ermitteln
        $lineSpeed = $this->getLineSpeed($a) ?? ($veueA + 20);

        // sbI = calcSb(VE → VEÜ_A): Bremsweg für Lf6/Lf7 I
        $sbI = (int) round($this->calcService->calcSb($lineSpeed, $veueA, (int) ($a->braking_table_m ?? 700)));
        // sbII = calcSb(VEÜ_A → VEÜ_B): Bremsweg für Lf6/Lf7 II (Schlüsselregel!)
        $sbII = (int) round($this->calcService->calcSb($veueA, $veueB, (int) ($b->braking_table_m ?? 700)));

        $kmA = (float) $a->km_position;
        $kmB = (float) $b->km_position;
        $distABm = abs($kmB - $kmA) * 1000;

        // Berechnete Positionen aus sbI und sbII
        $sign = $direction === 'ri' ? -1.0 : 1.0;  // ri: kleinere km; geri: größere km
        $lf7IKm = round($kmA, 3);  // Lf 7 I unmittelbar vor/nach BÜ A
        $lf6IKm = round($kmA + $sign * $sbI / 1000, 3);
        $lf7IIKm = round($kmB, 3);  // Lf 7 II unmittelbar vor/nach BÜ B
        $lf6IIKm = round($kmB + $sign * $sbII / 1000, 3);

        // Conflict: Lf6 II darf nicht "vor" Lf7 I liegen (d.h. noch weiter von B entfernt)
        $conflict = $this->isBeforeInDirection((float) $lf6IIKm, (float) $lf7IKm, $direction);

        $sameMast = ! $conflict && (abs($lf6IIKm - $lf7IKm) * 1000 < 5.0);

        // Gespeicherte Positionen aus DB (falls vorhanden)
        $aResult = $this->getSightResult($a, $direction);
        $bResult = $this->getSightResult($b, $direction);
        $lf6IKmDb = $aResult?->lf6_current_km !== null ? (float) $aResult->lf6_current_km : $lf6IKm;
        $lf7IKmDb = $aResult?->lf7_current_km !== null ? (float) $aResult->lf7_current_km : $lf7IKm;
        $lf6IIKmDb = $bResult?->lf6_current_km !== null ? (float) $bResult->lf6_current_km : $lf6IIKm;

        // Prüfe Konflikt auch anhand gespeicherter DB-Werte (falls vorhanden)
        if ($aResult && $bResult) {
            $conflict = $this->isBeforeInDirection((float) $lf6IIKmDb, (float) $lf7IKmDb, $direction);
        }

        if (! $conflict) {
            $action = sprintf(
                'Lf 6 I bei %s, Lf 7 I bei %s, Lf 6 II bei %s, Lf 7 II bei %s aufstellen.',
                $this->formatKm($lf6IKmDb),
                $this->formatKm($lf7IKmDb),
                $this->formatKm($lf6IIKmDb),
                $this->formatKm($lf7IKm)
            );
            if ($sameMast) {
                $action .= ' Lf 6 II und Lf 7 I können am gleichen Mast aufgestellt werden.';
            }

            return [
                'rule' => 'decreasing_speed_ok',
                'regulation' => 'BÜV NE Anlage 6, Abs. 2b',
                'severity' => 'info',
                'direction' => $direction,
                'bue_a' => $a,
                'bue_b' => $b,
                'title' => 'Absteigende VEÜ – Signalanordnung erforderlich',
                'text' => sprintf(
                    '%s (%d km/h) → %s (%d km/h). sbI = %d m (VE %d km/h → VEÜ %d km/h), sbII = %d m (VEÜ %d km/h → VEÜ %d km/h).',
                    $a->display_name, $veueA,
                    $b->display_name, $veueB,
                    $sbI, $lineSpeed, $veueA,
                    $sbII, $veueA, $veueB
                ),
                'action' => $action,
                'data' => [
                    'sb1_m' => $sbI,
                    'sbII_m' => $sbII,
                    'lf6_I_km' => $lf6IKmDb,
                    'lf7_I_km' => $lf7IKmDb,
                    'lf6_II_km' => $lf6IIKmDb,
                    'lf7_II_km' => $lf7IKm,
                    'same_mast' => $sameMast,
                ],
            ];
        }

        // Konflikt: Lf6 II liegt vor Lf7 I → zwei Optionen berechnen

        // Option A: Max. VEÜ_A sodass sbII ≤ Abstand A→B
        $veueANew = $this->findMaxVeueAForSbII($distABm, $veueB, (int) ($b->braking_table_m ?? 700));

        // Option B: Lf 6/7 I vorziehenauf Position lf6II (sbII wird ab hier eingehalten)
        $lf67CombinedKm = round($kmB + $sign * $sbII / 1000, 3);

        $distConflictM = abs($lf6IIKmDb - $lf7IKmDb) * 1000;

        return [
            'rule' => 'decreasing_speed_conflict',
            'regulation' => 'BÜV NE Anlage 6, Abs. 2b',
            'severity' => 'critical',
            'direction' => $direction,
            'bue_a' => $a,
            'bue_b' => $b,
            'title' => 'Lf 6 II darf nicht vor Lf 7 I liegen – Signalanordnung nicht zulässig!',
            'text' => sprintf(
                'Lf 6 II für %s (%s, sbII = %d m bei VEÜ %d → %d km/h) liegt %d m '
                .'vor Lf 7 I für %s (%s) – nach BÜV NE Anlage 6 nicht zulässig.',
                $b->display_name, $this->formatKm($lf6IIKmDb), $sbII, $veueA, $veueB,
                (int) round($distConflictM),
                $a->display_name, $this->formatKm($lf7IKmDb)
            ),
            'action' => implode(' ', array_filter([
                sprintf('Option A: VEÜ an %s auf %d km/h reduzieren '
                    .'(sbII = %d m, Lf 6 II rückt an Lf 7 I heran oder dahinter).',
                    $a->display_name,
                    $veueANew ?? $veueB + 5,
                    $veueANew ? (int) round($this->calcService->calcSb($veueANew, $veueB, (int) ($b->braking_table_m ?? 700))) : 0
                ),
                sprintf('Option B: Lf 6/7 I gemeinsam nach %s vorziehen '
                    .'(sbII = %d m wird ab hier eingehalten).',
                    $this->formatKm($lf67CombinedKm),
                    $sbII
                ),
            ])),
            'data' => [
                'sb1_m' => $sbI,
                'sbII_m' => $sbII,
                'lf6_I_km' => $lf6IKmDb,
                'lf7_I_km' => $lf7IKmDb,
                'lf6_II_km' => $lf6IIKmDb,
                'lf7_II_km' => $lf7IKm,
                'veue_a_new_kmh' => $veueANew,
                'lf67_combined_km' => $lf67CombinedKm,
                'dist_conflict_m' => (int) round($distConflictM),
                'line_speed_kmh' => $lineSpeed,
            ],
        ];
    }

    // ─── Regel 4c: BÜ I in Annäherungsstrecke von BÜ II (Anlage 6, Abs. 3) ─

    /**
     * Wenn BÜ A (zuerst angefahren) innerhalb der Annäherungsstrecke Sa von BÜ B liegt:
     * → Lf 7 vor BÜ A im Abstand Sa von BÜ II aufstellen.
     * → Lf 7 + Tafel „BÜ" unmittelbar bei BÜ II.
     */
    private function checkBuInApproachDistance(InfLevelCrossing $a, InfLevelCrossing $b, string $direction): ?array
    {
        $bResult = $this->getSightResult($b, $direction);
        if (! $bResult || $bResult->lf7_current_dist_m === null) {
            return null;
        }

        $saB = (float) $bResult->lf7_current_dist_m;  // Annäherungsstrecke Sa von B
        $kmA = (float) $a->km_position;
        $kmB = (float) $b->km_position;
        $sign = $direction === 'ri' ? -1.0 : 1.0;

        // Position, an der Lf7 (im Abstand Sa von B) stehen würde
        $lf7AtSaFromBKm = round($kmB + $sign * $saB / 1000, 3);

        // Liegt BÜ A innerhalb Sa von B?
        // ri: km_A > lf7AtSaFromBKm (A liegt zwischen Lf7-Position und B)
        // geri: km_A < lf7AtSaFromBKm
        $aInApproach = $direction === 'ri'
            ? ($kmA > $lf7AtSaFromBKm && $kmA < $kmB)
            : ($kmA < $lf7AtSaFromBKm && $kmA > $kmB);

        if (! $aInApproach) {
            return null;
        }

        return [
            'rule' => 'bu_in_approach_distance',
            'regulation' => 'BÜV NE Anlage 6, Abs. 3',
            'severity' => 'warning',
            'direction' => $direction,
            'bue_a' => $a,
            'bue_b' => $b,
            'title' => 'BÜ liegt in der Annäherungsstrecke des folgenden BÜ',
            'text' => sprintf(
                '%s (%s) liegt in der Annäherungsstrecke Sa = %d m von %s (%s). '
                .'Lf 7 ist bei %s aufzustellen (Abstand Sa = %d m von %s).',
                $a->display_name, $this->formatKm($kmA),
                (int) round($saB),
                $b->display_name, $this->formatKm($kmB),
                $this->formatKm($lf7AtSaFromBKm),
                (int) round($saB),
                $b->display_name
            ),
            'action' => sprintf(
                'Lf 7 bei %s aufstellen (vor %s, im Abstand Sa = %d m von %s). '
                .'Lf 7 + Tafel „BÜ" unmittelbar bei %s (%s) aufstellen.',
                $this->formatKm($lf7AtSaFromBKm),
                $a->display_name,
                (int) round($saB),
                $b->display_name,
                $b->display_name,
                $this->formatKm($kmB)
            ),
            'data' => [
                'sa_b_m' => (int) round($saB),
                'lf7_at_sa_km' => $lf7AtSaFromBKm,
                'km_a' => $kmA,
                'km_b' => $kmB,
            ],
        ];
    }

    // ─── Hilfsmethoden ────────────────────────────────────────────────────

    private function getSightResult(InfLevelCrossing $bu, string $direction): ?InfLevelCrossingSightResult
    {
        // Prüfe ob eager-loaded
        if ($bu->relationLoaded('sightResults')) {
            return $bu->sightResults->firstWhere('direction', $direction);
        }

        return $bu->sightResults()->where('direction', $direction)->first();
    }

    /**
     * Gibt die effektive VEÜ (reduzierte Geschwindigkeit am BÜ) zurück.
     * Bevorzugt veue_current_kmh aus sightResult, Fallback auf Modellfelder.
     */
    private function getVeue(InfLevelCrossing $bu, string $direction): ?int
    {
        $result = $this->getSightResult($bu, $direction);
        if ($result?->veue_current_kmh !== null) {
            return (int) $result->veue_current_kmh;
        }
        $raw = $direction === 'ri' ? $bu->veue_ri_kmh : $bu->veue_geri_kmh;

        return $raw !== null ? (int) $raw : null;
    }

    /**
     * Ermittelt Streckengeschwindigkeit (VE) für diesen BÜ.
     * Nutzt Geschwindigkeitsverzeichnis über InfBuVneCalculationService.
     */
    private function getLineSpeed(InfLevelCrossing $bu): ?int
    {
        if (! $bu->line) {
            return null;
        }
        $speed = $this->calcService->getVzgSpeedAt($bu->line, (float) $bu->km_position);

        return $speed ? (int) $speed : null;
    }

    /**
     * Findet das maximale VEÜ_A, für das sbII ≤ distABm gilt.
     * Hilfe für Konflikt-Option A (Regel 4b).
     */
    private function findMaxVeueAForSbII(float $distABm, int $veueB, int $brakingTable): ?int
    {
        $maxVeueA = null;
        for ($v = $veueB + 5; $v <= 120; $v += 5) {
            $sbII = $this->calcService->calcSb($v, $veueB, $brakingTable);
            if ($sbII <= $distABm) {
                $maxVeueA = $v;
            }
        }

        return $maxVeueA;
    }

    /**
     * Prüft ob km1 in Fahrtrichtung "vor" km2 liegt
     * (ri: kleinere km = weiter vorne; geri: größere km = weiter vorne).
     */
    private function isBeforeInDirection(float $km1, float $km2, string $direction): bool
    {
        return $direction === 'ri' ? $km1 < $km2 : $km1 > $km2;
    }
}
