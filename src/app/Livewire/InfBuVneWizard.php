<?php

namespace App\Livewire;

use App\Models\InfLevelCrossing;
use App\Models\InfLevelCrossingSightMeasurement;
use App\Models\InfLevelCrossingSightResult;
use App\Services\InfBuVneCalculationService;
use App\Services\InfBuVneRouteOptimizationService;
use Filament\Notifications\Notification;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Geführter Berechnungs-Wizard für BÜV NE
 *
 * 5 Schritte:
 * 1 – Ausgangsdaten
 * 2 – Messungen erfassen je Quadrant
 * 3 – Berechnungsergebnis
 * 4 – Nahe BÜ + Signalabstimmung
 * 5 – SVG-Vorschau + Übernehmen
 */
class InfBuVneWizard extends Component
{
    // ─── State ────────────────────────────────────────────────────────────

    public int $step = 1;

    public int $maxStep = 5;

    /** @var int BÜ-ID */
    public int $buId;

    // Step 1: Ausgangsdaten
    public ?int $veueRiKmh = null;

    public ?int $veueGeriKmh = null;

    public ?int $vstRdbKmh = null;  // Straßengeschwindigkeit rdb (QI + QIV)

    public ?int $vstLdbKmh = null;  // Straßengeschwindigkeit ldb (QII + QIII)

    public bool $gradeLdbOver7 = false;

    public bool $gradeRdbOver7 = false;

    public ?float $gradeLdbPct = null;

    public ?float $gradeRdbPct = null;

    public ?float $blockingDistanceLdb = null;  // Sperrstrecke ldb [m]

    public ?float $blockingDistanceRdb = null;  // Sperrstrecke rdb [m]

    public int $brakingTableM = 700;    // Bremstafel nach Anlage 5 (700/400/200/100 m)

    public float $crossingAngleDeg = 90.0; // Kreuzungswinkel Alpha im QI (10–90°)

    public bool $useSpeedRaise = false;  // Variante B: Lf7+BÜ-Zusatzschild (Step 4)

    // Effektive VEÜ je Richtung = min(veue_possible) aus Messungen, Fallback Nominalwert
    public ?int $veueEffectiveRi = null;

    public ?int $veueEffectiveGeri = null;

    // Effektive VEÜ nach Verbesserung (veue_possible_imp, Fallback auf veue_possible)
    public ?int $veueEffectiveRiImp = null;

    public ?int $veueEffectiveGeriImp = null;

    // BÜ4 Zweipunktzeichen-Option (nur aktivierbar wenn max(sa) ≤ 300 m)
    public bool $bue4SingleRi = false;

    public bool $bue4SingleGeri = false;

    // Step 2: Messungen (je Quadrant, mehrere Zeilen)
    // Format: quadrant → [{d_m, vst_kmh, ia_m, sa_ist_current_m, sa_ist_improved_m}, ...]
    public array $measurements = [
        'I' => [],
        'II' => [],
        'III' => [],
        'IV' => [],
    ];

    // Step 3: Berechnungsergebnisse (computed)
    public array $calcResults = [];

    // Step 4: Nahe BÜ
    public array $nearbyBue = [];

    public bool $hasOverlap = false;

    public array $signalPositions = [];

    public array $optimizationRecommendations = [];

    // Step 5: SVG-Daten
    public array $svgData = [];

    // ─── Init ─────────────────────────────────────────────────────────────

    public function mount(int $bu): void
    {
        $this->buId = $bu;

        $levelCrossing = InfLevelCrossing::findOrFail($bu);

        // Vorbelegung aus gespeicherten Daten
        $this->veueRiKmh = $levelCrossing->veue_ri_kmh;
        $this->veueGeriKmh = $levelCrossing->veue_geri_kmh;
        $this->gradeLdbPct = $levelCrossing->grade_ldb_pct;
        $this->gradeRdbPct = $levelCrossing->grade_rdb_pct;
        $this->gradeLdbOver7 = abs($levelCrossing->grade_ldb_pct ?? 0) > 7;
        $this->gradeRdbOver7 = abs($levelCrossing->grade_rdb_pct ?? 0) > 7;
        $this->blockingDistanceLdb = $levelCrossing->blocking_distance_ldb_m;
        $this->blockingDistanceRdb = $levelCrossing->blocking_distance_rdb_m;
        $this->brakingTableM = (int) ($levelCrossing->braking_table_m ?? 700);
        $this->crossingAngleDeg = (float) ($levelCrossing->crossing_angle_deg ?? 90.0);

        // Straßengeschwindigkeit je Seite aus bestehenden Messungen ableiten oder Default 50
        if ($levelCrossing->calculation_type === 'strasse') {
            $existingMeasurements = $levelCrossing->sightMeasurements;
            $rdbVst = $existingMeasurements->whereIn('quadrant', ['I', 'IV'])
                ->where('vst_kmh', '!=', 10)->max('vst_kmh');
            $ldbVst = $existingMeasurements->whereIn('quadrant', ['II', 'III'])
                ->where('vst_kmh', '!=', 10)->max('vst_kmh');
            $this->vstRdbKmh = $rdbVst ? (int) $rdbVst : 50;
            $this->vstLdbKmh = $ldbVst ? (int) $ldbVst : 50;
        }

        // VzG-Geschwindigkeit als Vorschlag für VEÜ (= VE an diesem Streckenabschnitt)
        if ($levelCrossing->line && ! $this->veueRiKmh) {
            $vzgSpeed = app(InfBuVneCalculationService::class)
                ->getVzgSpeedAt($levelCrossing->line, (float) $levelCrossing->km_position);
            if ($vzgSpeed) {
                $this->veueRiKmh = $vzgSpeed;
                $this->veueGeriKmh = $vzgSpeed;
            }
        }

        // Bestehende Messungen laden
        $existing = $levelCrossing->sightMeasurements;
        foreach (['I', 'II', 'III', 'IV'] as $q) {
            $rows = $existing->where('quadrant', $q)->sortBy('row_index')->values();
            $this->measurements[$q] = $rows->map(fn ($r) => [
                'vst_kmh' => $r->vst_kmh,
                'ia_m' => $r->ia_m,
                'sa_ist_current_m' => $r->sa_ist_current_m,
                'sa_ist_improved_m' => $r->sa_ist_improved_m,
                'sa_soll_m' => $r->sa_soll_m,
                'veue_current_kmh' => $r->veue_current_kmh,
                'erforderl_sa_m' => $r->erforderl_sa_current_m,
                'veue_improved_kmh' => null,  // wird via prefillSaSoll befüllt
                'erforderl_sa_imp_m' => null,
            ])->all();
        }

        // Vorbelegen mit Standard-vSt-Zeilen falls Quadrant noch leer
        foreach (['I', 'II', 'III', 'IV'] as $q) {
            if (empty($this->measurements[$q])) {
                $this->initDefaultRows($q);
            }
        }
    }

    // ─── Computed ─────────────────────────────────────────────────────────

    #[Computed]
    public function levelCrossing(): InfLevelCrossing
    {
        return InfLevelCrossing::with(['line', 'element'])->findOrFail($this->buId);
    }

    // ─── Step navigation ──────────────────────────────────────────────────

    public function nextStep(): void
    {
        $this->validateCurrentStep();
        if ($this->step < $this->maxStep) {
            $this->step++;
            $this->onStepEnter();
        }
    }

    public function prevStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function goToStep(int $step): void
    {
        if ($step >= 1 && $step <= $this->maxStep) {
            $this->step = $step;
            $this->onStepEnter();
        }
    }

    private function onStepEnter(): void
    {
        if ($this->step === 2) {
            $this->prefillSaSoll();
        }
        if ($this->step === 3) {
            $this->runCalculations();
        }
        if ($this->step === 4) {
            $this->findNearbyBue();
            $this->calcSignals();
        }
        if ($this->step === 5) {
            $this->buildSvgData();
        }
    }

    // ─── Step 1 validation ────────────────────────────────────────────────

    private function validateCurrentStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'veueRiKmh' => 'required|integer|min:1',
                'veueGeriKmh' => 'required|integer|min:1',
            ]);
        }
    }

    // ─── Step 2: Measurements ─────────────────────────────────────────────

    /**
     * Berechnet sa_soll und ia_m für alle Zeilen aller Quadranten vor (nur Sollwerte,
     * unabhängig von sa_ist). Wird beim Betreten von Schritt 2 aufgerufen.
     */
    private function prefillSaSoll(): void
    {
        $bu = $this->levelCrossing;
        $bu->blocking_distance_ldb_m = $this->blockingDistanceLdb;
        $bu->blocking_distance_rdb_m = $this->blockingDistanceRdb;
        $service = app(InfBuVneCalculationService::class);

        foreach (['I', 'II', 'III', 'IV'] as $q) {
            $veue = in_array($q, ['I', 'II']) ? ($this->veueRiKmh ?? 0) : ($this->veueGeriKmh ?? 0);
            if ($veue <= 0) {
                continue;
            }

            $dpRaw = in_array($q, ['I', 'IV'])
                ? (float) ($this->blockingDistanceRdb ?? 6.0)
                : (float) ($this->blockingDistanceLdb ?? 6.0);
            $dp = max(6.0, $dpRaw);

            $gradeFactor = in_array($q, ['I', 'IV'])
                ? ($this->gradeRdbOver7 ? InfBuVneCalculationService::GRADE_SURCHARGE_FACTOR : 1.0)
                : ($this->gradeLdbOver7 ? InfBuVneCalculationService::GRADE_SURCHARGE_FACTOR : 1.0);

            foreach ($this->measurements[$q] as $idx => $row) {
                $vst = (float) ($row['vst_kmh'] ?? 50);
                $result = $service->calculateSollSicht($bu, 0, $vst, $veue, $q);
                $this->measurements[$q][$idx]['sa_soll_m'] = $result['sa_soll_m'];
                $this->measurements[$q][$idx]['ia_m'] = InfBuVneCalculationService::lookupLa($vst);

                $saIst = (float) ($row['sa_ist_current_m'] ?? 0);
                if ($saIst > 0) {
                    $veuePossible = $service->calcPossibleVeueFromIst($saIst, $vst, $dp, $gradeFactor);
                    $this->measurements[$q][$idx]['veue_current_kmh'] = $veuePossible;
                    $this->measurements[$q][$idx]['erforderl_sa_m'] = $service->calcSaForVeueByTa($veuePossible, $vst, $dp, $gradeFactor);
                }
                $saIstImp = (float) ($row['sa_ist_improved_m'] ?? 0);
                if ($saIstImp > 0) {
                    $veueImp = $service->calcPossibleVeueFromIst($saIstImp, $vst, $dp, $gradeFactor);
                    $this->measurements[$q][$idx]['veue_improved_kmh'] = $veueImp;
                    $this->measurements[$q][$idx]['erforderl_sa_imp_m'] = $service->calcSaForVeueByTa($veueImp, $vst, $dp, $gradeFactor);
                }
            }
        }
    }

    /**
     * Legt die Standard-Messzeilen je Berechnungstyp an (eine Zeile pro vSt-Stufe).
     * Straße: 50, 40, 30, 20, 10 km/h | Privatweg: 10 km/h | Fußweg: 5 km/h
     */
    private function initDefaultRows(string $quadrant): void
    {
        $bu = $this->levelCrossing;
        if ($bu->calculation_type === 'strasse') {
            // Nur die tatsächliche Straßengeschwindigkeit der jeweiligen Seite + 10 km/h.
            // Cap bei 50 km/h: ta(vSt ≥ 50) = ta(50) nach BÜV NE Anlage 3.
            $vstSide = in_array($quadrant, ['I', 'IV'])
                ? ($this->vstRdbKmh ?? 50)
                : ($this->vstLdbKmh ?? 50);
            $vstSide = min(50, max(10, (int) $vstSide));
            $vstList = $vstSide > 10 ? [$vstSide, 10] : [10];
        } else {
            $vstList = match ($bu->calculation_type) {
                'privatweg' => [10],
                default => [5],  // Fußweg
            };
        }
        foreach ($vstList as $vst) {
            $this->measurements[$quadrant][] = $this->makeRow($vst);
        }
    }

    /** Aktualisiert leere rdb-Quadranten wenn Straßengeschwindigkeit rdb geändert wird. */
    public function updatedVstRdbKmh(): void
    {
        if ($this->levelCrossing->calculation_type !== 'strasse') {
            return;
        }
        foreach (['I', 'IV'] as $q) {
            $hasData = collect($this->measurements[$q])->contains(fn ($r) => ! empty($r['sa_ist_current_m']));
            if (! $hasData) {
                $this->measurements[$q] = [];
                $this->initDefaultRows($q);
            }
        }
        $this->prefillSaSoll();
    }

    /** Aktualisiert leere ldb-Quadranten wenn Straßengeschwindigkeit ldb geändert wird. */
    public function updatedVstLdbKmh(): void
    {
        if ($this->levelCrossing->calculation_type !== 'strasse') {
            return;
        }
        foreach (['II', 'III'] as $q) {
            $hasData = collect($this->measurements[$q])->contains(fn ($r) => ! empty($r['sa_ist_current_m']));
            if (! $hasData) {
                $this->measurements[$q] = [];
                $this->initDefaultRows($q);
            }
        }
        $this->prefillSaSoll();
    }

    /** Erstellt eine leere Messzeile für einen fixen vSt-Wert. */
    private function makeRow(int $vstKmh): array
    {
        return [
            'vst_kmh' => $vstKmh,
            'ia_m' => \App\Services\InfBuVneCalculationService::lookupLa((float) $vstKmh),
            'sa_ist_current_m' => null,
            'sa_ist_improved_m' => null,
            'sa_soll_m' => null,
            'veue_current_kmh' => null,
            'erforderl_sa_m' => null,
            'veue_improved_kmh' => null,
            'erforderl_sa_imp_m' => null,
        ];
    }

    /** Fügt eine zusätzliche Zeile für 5 km/h (optional nach §8(5)) hinzu. */
    public function addVst5Row(string $quadrant): void
    {
        // Nur hinzufügen wenn noch nicht vorhanden
        $existing = collect($this->measurements[$quadrant])->pluck('vst_kmh');
        if (! $existing->contains(5)) {
            $this->measurements[$quadrant][] = $this->makeRow(5);
        }
    }

    public function removeMeasurementRow(string $quadrant, int $index): void
    {
        // Schutz: vSt-5-Zeile kann entfernt werden, andere nicht
        $row = $this->measurements[$quadrant][$index] ?? null;
        if ($row && (int) ($row['vst_kmh'] ?? 0) === 5) {
            array_splice($this->measurements[$quadrant], $index, 1);
        }
    }

    public function calcRowLive(string $quadrant, int $index): void
    {
        $row = $this->measurements[$quadrant][$index] ?? null;
        if (! $row) {
            return;
        }

        $bu = $this->levelCrossing;
        $bu->blocking_distance_ldb_m = $this->blockingDistanceLdb;
        $bu->blocking_distance_rdb_m = $this->blockingDistanceRdb;

        $vst = (float) ($row['vst_kmh'] ?? 50);
        $veue = in_array($quadrant, ['I', 'II'])
            ? ($this->veueRiKmh ?? 0)
            : ($this->veueGeriKmh ?? 0);

        if ($veue <= 0) {
            return;
        }

        $service = app(InfBuVneCalculationService::class);

        // sa_soll hängt nur von vSt, VEÜ und dp ab (nicht von sa_ist)
        $result = $service->calculateSollSicht($bu, 0, $vst, $veue, $quadrant);
        $this->measurements[$quadrant][$index]['sa_soll_m'] = $result['sa_soll_m'];
        $this->measurements[$quadrant][$index]['ia_m'] = InfBuVneCalculationService::lookupLa($vst);

        // dp + gradeFactor (Basis für beide Varianten)
        $dpRaw = in_array($quadrant, ['I', 'IV'])
            ? (float) ($this->blockingDistanceRdb ?? 6.0)
            : (float) ($this->blockingDistanceLdb ?? 6.0);
        $dp = max(6.0, $dpRaw);

        $gradeFactor = in_array($quadrant, ['I', 'IV'])
            ? ($this->gradeRdbOver7 ? InfBuVneCalculationService::GRADE_SURCHARGE_FACTOR : 1.0)
            : ($this->gradeLdbOver7 ? InfBuVneCalculationService::GRADE_SURCHARGE_FACTOR : 1.0);

        // Mögliche VEÜ aus gemessener Istsicht (aktuell)
        $saIst = (float) ($row['sa_ist_current_m'] ?? 0);
        if ($saIst > 0) {
            $veuePossible = $service->calcPossibleVeueFromIst($saIst, $vst, $dp, $gradeFactor);
            $this->measurements[$quadrant][$index]['veue_current_kmh'] = $veuePossible;
            $this->measurements[$quadrant][$index]['erforderl_sa_m'] = $service->calcSaForVeueByTa($veuePossible, $vst, $dp, $gradeFactor);
        } else {
            $this->measurements[$quadrant][$index]['veue_current_kmh'] = null;
            $this->measurements[$quadrant][$index]['erforderl_sa_m'] = null;
        }

        // Mögliche VEÜ aus Istsicht nach Verbesserung
        $saIstImp = (float) ($row['sa_ist_improved_m'] ?? 0);
        if ($saIstImp > 0) {
            $veueImp = $service->calcPossibleVeueFromIst($saIstImp, $vst, $dp, $gradeFactor);
            $this->measurements[$quadrant][$index]['veue_improved_kmh'] = $veueImp;
            $this->measurements[$quadrant][$index]['erforderl_sa_imp_m'] = $service->calcSaForVeueByTa($veueImp, $vst, $dp, $gradeFactor);
        } else {
            $this->measurements[$quadrant][$index]['veue_improved_kmh'] = null;
            $this->measurements[$quadrant][$index]['erforderl_sa_imp_m'] = null;
        }
    }

    // ─── Step 3: Run calculations ─────────────────────────────────────────

    public function runCalculations(): void
    {
        $service = app(InfBuVneCalculationService::class);
        $bu = $this->levelCrossing;
        // Wizard-Sperrstrecken-Werte temporär einsetzen
        $bu->blocking_distance_ldb_m = $this->blockingDistanceLdb;
        $bu->blocking_distance_rdb_m = $this->blockingDistanceRdb;

        $this->calcResults = [];

        foreach (['I', 'II', 'III', 'IV'] as $q) {
            $veue = in_array($q, ['I', 'II']) ? $this->veueRiKmh : $this->veueGeriKmh;
            $rows = $this->measurements[$q] ?? [];
            $qResults = [];

            // dp und gradeFactor je Quadrant (identisch mit Service-Logik)
            $dpRaw = in_array($q, ['I', 'IV'])
                ? (float) ($this->blockingDistanceRdb ?? 6.0)
                : (float) ($this->blockingDistanceLdb ?? 6.0);
            $dp = max(6.0, $dpRaw);

            $gradeFactor = in_array($q, ['I', 'IV'])
                ? ($this->gradeRdbOver7 ? InfBuVneCalculationService::GRADE_SURCHARGE_FACTOR : 1.0)
                : ($this->gradeLdbOver7 ? InfBuVneCalculationService::GRADE_SURCHARGE_FACTOR : 1.0);

            foreach ($rows as $row) {
                $d = (float) ($row['d_m'] ?? 0);
                $vst = match ($bu->calculation_type) {
                    'fussweg' => 5.0,
                    'privatweg' => 10.0,
                    default => (float) ($row['vst_kmh'] ?? 50),
                };

                $needsD = ($bu->calculation_type === 'fussweg');
                if (($needsD && $d <= 0) || $veue <= 0) {
                    continue;
                }

                $result = $service->calculateSollSicht($bu, $d, $vst, (int) $veue, $q);

                $saSoll = $result['sa_soll_m'];
                $saIst = (float) ($row['sa_ist_current_m'] ?? 0);

                // Mögliche VEÜ korrekt aus sa_ist ableiten (nicht circular aus sa_soll)
                $veuePossible = null;
                $erfOrderlSa = null;
                $veuePossibleImp = null;
                $erfOrderlSaImp = null;
                if ($saIst > 0) {
                    $veuePossible = $service->calcPossibleVeueFromIst($saIst, $vst, $dp, $gradeFactor);
                    $erfOrderlSa = $service->calcSaForVeueByTa($veuePossible, $vst, $dp, $gradeFactor);
                }
                $saIstImp = (float) ($row['sa_ist_improved_m'] ?? 0);
                if ($saIstImp > 0) {
                    $veuePossibleImp = $service->calcPossibleVeueFromIst($saIstImp, $vst, $dp, $gradeFactor);
                    $erfOrderlSaImp = $service->calcSaForVeueByTa($veuePossibleImp, $vst, $dp, $gradeFactor);
                }

                $status = 'gray';
                if ($saIst > 0 && $saSoll > 0) {
                    if ($saIst >= $saSoll) {
                        $status = 'green';  // Istsicht erfüllt Sollsicht bei Nenn-VEÜ
                    } elseif ($saIstImp > 0 && $erfOrderlSaImp !== null && $saIstImp >= $erfOrderlSaImp) {
                        $status = 'green';  // Verbesserung erfüllt Soll für erreichbare (reduzierte) VEÜ
                    } elseif ($saIstImp > 0) {
                        $status = 'yellow'; // Verbesserung vorhanden, aber Anforderung nicht vollständig erfüllt
                    } else {
                        $status = 'red';    // Defizit, keine Verbesserungsangabe
                    }
                }

                $qResults[] = array_merge($row, [
                    'sa_soll_m' => $saSoll,
                    'veue_possible' => $veuePossible,
                    'erforderl_sa_m' => $erfOrderlSa,
                    'veue_possible_imp' => $veuePossibleImp,
                    'erforderl_sa_imp_m' => $erfOrderlSaImp,
                    'status' => $status,
                ]);
            }

            $this->calcResults[$q] = $qResults;
        }

        // Effektive VEÜ = kleinste mögliche VEÜ aus Messungen je Richtung (Ist-Zustand)
        $this->veueEffectiveRi = $this->calcEffectiveVeue(['I', 'II'], $this->veueRiKmh ?? 0);
        $this->veueEffectiveGeri = $this->calcEffectiveVeue(['III', 'IV'], $this->veueGeriKmh ?? 0);
        // Effektive VEÜ nach Verbesserung (veue_possible_imp wenn vorhanden, sonst veue_possible)
        $this->veueEffectiveRiImp = $this->calcEffectiveVeueImp(['I', 'II'], $this->veueRiKmh ?? 0);
        $this->veueEffectiveGeriImp = $this->calcEffectiveVeueImp(['III', 'IV'], $this->veueGeriKmh ?? 0);
    }

    /**
     * Kleinste mögliche VEÜ [km/h] aus den Messergebnissen für die übergebenen Quadranten.
     * Fallback auf $nominalVeue wenn keine Messungen vorliegen.
     */
    private function calcEffectiveVeue(array $quadrants, int $nominalVeue): int
    {
        $minVeue = null;
        foreach ($quadrants as $q) {
            foreach ($this->calcResults[$q] ?? [] as $row) {
                $v = $row['veue_possible'] ?? null;
                if ($v !== null) {
                    $minVeue = $minVeue === null ? (int) $v : min($minVeue, (int) $v);
                }
            }
        }

        return $minVeue ?? $nominalVeue;
    }

    /**
     * Kleinste mögliche VEÜ nach Verbesserung: nutzt veue_possible_imp wenn vorhanden,
     * sonst veue_possible. Damit fließen Verbesserungsmaßnahmen in die Signalberechnung ein.
     */
    private function calcEffectiveVeueImp(array $quadrants, int $nominalVeue): int
    {
        $minVeue = null;
        foreach ($quadrants as $q) {
            foreach ($this->calcResults[$q] ?? [] as $row) {
                $v = $row['veue_possible_imp'] ?? $row['veue_possible'] ?? null;
                if ($v !== null) {
                    $minVeue = $minVeue === null ? (int) $v : min($minVeue, (int) $v);
                }
            }
        }

        return $minVeue ?? $nominalVeue;
    }

    // ─── Step 4: Signal positions ─────────────────────────────────────────

    /**
     * Gibt den größten erforderlichen Annäherungsabstand sa [m] für die übergebenen
     * Quadranten zurück (Spalte 9 BÜV NE – maßgebend für Lf7-Abstand vom BÜ).
     */
    private function maxSaForDirection(array $quadrants): float
    {
        $max = 0.0;
        foreach ($quadrants as $q) {
            foreach ($this->calcResults[$q] ?? [] as $row) {
                // Bevorzuge verbesserten erforderl. sa (nach Verbesserungsmaßnahmen)
                $sa = (float) ($row['erforderl_sa_imp_m'] ?? $row['erforderl_sa_m'] ?? 0);
                if ($sa > $max) {
                    $max = $sa;
                }
            }
        }

        return $max;
    }

    private function findNearbyBue(): void
    {
        $bu = $this->levelCrossing;
        $nearby = app(InfBuVneCalculationService::class)->findNearbyBue($bu);
        $this->nearbyBue = $nearby->map(fn ($b) => [
            'id' => $b->id,
            'bu_number' => $b->bu_number,
            'designation' => $b->designation,
            'km' => $b->km_position,
            'dist_m' => abs((float) $b->km_position - (float) $bu->km_position) * 1000,
        ])->all();

        $this->buildWizardRecommendations();
    }

    /**
     * Analysiert den aktuellen BÜ gegen nahe BÜ nach BÜV NE Anlage 6
     * und befüllt $optimizationRecommendations mit konkreten Handlungsempfehlungen.
     */
    private function buildWizardRecommendations(): void
    {
        $this->optimizationRecommendations = [];

        if (empty($this->nearbyBue)) {
            return;
        }

        $nearbyModels = InfLevelCrossing::with(['sightResults', 'element'])
            ->whereIn('id', array_column($this->nearbyBue, 'id'))
            ->get();

        // Live-VEÜ-Werte des aktuellen Wizards einspeisen (noch nicht in DB gespeichert)
        $bu = clone $this->levelCrossing;
        if ($this->veueEffectiveRi !== null || $this->veueRiKmh !== null) {
            $bu->veue_ri_kmh = $this->veueEffectiveRi ?? $this->veueRiKmh;
        }
        if ($this->veueEffectiveGeri !== null || $this->veueGeriKmh !== null) {
            $bu->veue_geri_kmh = $this->veueEffectiveGeri ?? $this->veueGeriKmh;
        }

        $allBue = collect([$bu])->merge($nearbyModels)->sortBy('km_position');

        $result = app(InfBuVneRouteOptimizationService::class)->analyzeRoute($allBue, 500);

        $currentId = $this->levelCrossing->id;
        $this->optimizationRecommendations = collect($result['groups'])
            ->flatMap(fn ($g) => $g['recommendations'])
            ->filter(fn ($r) => $r['bue_a']->id === $currentId || $r['bue_b']->id === $currentId)
            ->values()
            ->toArray();
    }

    /**
     * Berechnet die BÜ4-Tafel (Pfeiftafel) Standorte nach BÜV NE §7(2).
     *
     * Standort je vSt = erforderliche Annäherungsstrecke sa (Spalte 9), max. 400 m.
     * Wenn max(sa) ≤ 300 m → nur eine Tafel (mit Zweipunktzeichen), Fahrer wiederholt
     * Pfeifsignal in der Mitte zwischen Tafel und BÜ.
     * Wenn max(sa) > 300 m → je vSt eine eigene Tafel.
     *
     * @param  string[]  $quadrants  Quadranten für diese Fahrtrichtung
     * @param  string  $direction  'ri' oder 'geri'
     * @return array{positions: array, single_tafel: bool}
     */
    private function calcBue4Positions(array $quadrants, string $direction): array
    {
        // Nach §8(5) BÜV NE: maßgebende vSt-Werte je Berechnungspfad.
        // Für Straße: tatsächliche Straßengeschwindigkeit je Seite, maximal 50 km/h
        // (da ta(vSt ≥ 50) = ta(50) nach BÜV NE Anlage 3 – gleiche Bremstafel-Zeile).
        $bu = $this->levelCrossing;
        if ($bu->calculation_type === 'privatweg') {
            $relevantVst = [10];
        } elseif ($bu->calculation_type === 'fussweg') {
            $relevantVst = [5];
        } else {
            $vsts = [10]; // immer vSt=10 (Lkz/Landmaschinen)
            foreach ($quadrants as $q) {
                $side = in_array($q, ['I', 'IV'])
                    ? (int) ($this->vstRdbKmh ?? 50)
                    : (int) ($this->vstLdbKmh ?? 50);
                if ($side > 10) {
                    $vsts[] = min(50, $side); // cap bei 50: ta(vSt≥50) = ta(50)
                }
            }
            $relevantVst = array_values(array_unique($vsts));
        }

        // Effektive VEÜ für diese Richtung: bevorzuge verbesserten Wert (nach Maßnahmen),
        // Fallback auf Ist-VEÜ, dann auf Nominalwert aus Schritt 1
        $effectiveVeue = (int) ($direction === 'ri'
            ? ($this->veueEffectiveRiImp ?? $this->veueEffectiveRi ?? $this->veueRiKmh ?? 0)
            : ($this->veueEffectiveGeriImp ?? $this->veueEffectiveGeri ?? $this->veueGeriKmh ?? 0));

        if ($effectiveVeue <= 0) {
            return ['positions' => [], 'single_tafel' => false, 'can_use_single' => false, 'max_sa_m' => 0];
        }

        $service = app(InfBuVneCalculationService::class);

        // sa je vSt: direkt aus effektiver VEÜ berechnen, Maximum über alle Quadranten
        // (maßgebend für dp und Neigungszuschlag)
        $saPerVst = [];
        foreach ($relevantVst as $vst) {
            $maxSa = 0.0;
            foreach ($quadrants as $q) {
                $dpRaw = in_array($q, ['I', 'IV'])
                    ? (float) ($this->blockingDistanceRdb ?? 6.0)
                    : (float) ($this->blockingDistanceLdb ?? 6.0);
                $dp = max(6.0, $dpRaw);

                $gradeFactor = in_array($q, ['I', 'IV'])
                    ? ($this->gradeRdbOver7 ? InfBuVneCalculationService::GRADE_SURCHARGE_FACTOR : 1.0)
                    : ($this->gradeLdbOver7 ? InfBuVneCalculationService::GRADE_SURCHARGE_FACTOR : 1.0);

                $sa = $service->calcSaForVeueByTa($effectiveVeue, $vst, $dp, $gradeFactor);
                $maxSa = max($maxSa, $sa);
            }
            if ($maxSa > 0) {
                $saPerVst[$vst] = $maxSa;
            }
        }

        if (empty($saPerVst)) {
            return ['positions' => [], 'single_tafel' => false, 'can_use_single' => false, 'max_sa_m' => 0];
        }

        arsort($saPerVst); // Größte sa zuerst (vSt=50 vor vSt=10)
        $maxSa = (float) reset($saPerVst);

        // Zweipunktoption nur nutzen wenn User es gewählt hat UND Bedingung (≤300m) erfüllt ist
        $canUseSingle = $maxSa > 0 && $maxSa <= 300.0;
        $useSingle = $canUseSingle && ($direction === 'ri' ? $this->bue4SingleRi : $this->bue4SingleGeri);

        $buKm = (float) $bu->km_position;
        $sign = $direction === 'ri' ? -1 : 1;

        $positions = [];
        foreach ($saPerVst as $vst => $sa) {
            $saActual = min($sa, 400.0); // max. 400 m nach §7(2)
            $positions[] = [
                'vst_kmh' => $vst,
                'sa_m' => (int) round($saActual),
                'km' => round($buKm + $sign * ($saActual / 1000), 3),
                'two_dots' => $useSingle,
            ];

            if ($useSingle) {
                break; // Zweipunktoption aktiv → nur die erste (größte) Tafel
            }
        }

        return ['positions' => $positions, 'single_tafel' => $useSingle, 'can_use_single' => $canUseSingle, 'max_sa_m' => (int) round($maxSa)];
    }

    public function updatedUseSpeedRaise(): void
    {
        $this->calcSignals();
    }

    public function updatedBue4SingleRi(): void
    {
        $this->calcSignals();
    }

    public function updatedBue4SingleGeri(): void
    {
        $this->calcSignals();
    }

    private function calcSignals(): void
    {
        $service = app(InfBuVneCalculationService::class);
        $bu = $this->levelCrossing;

        // Effektive VEÜ (min aus Messungen) = reduzierte Geschwindigkeit am BÜ
        // veueRiKmh/veueGeriKmh aus Schritt 1 = VE (Streckengeschwindigkeit vor dem BÜ)
        $bu->veue_ri_kmh = $this->veueEffectiveRi ?? $this->veueRiKmh;
        $bu->veue_geri_kmh = $this->veueEffectiveGeri ?? $this->veueGeriKmh;
        $bu->braking_table_m = $this->brakingTableM;
        // Streckengeschwindigkeit je Richtung aus den in Schritt 1 eingegebenen VEÜ-Werten
        $lineSpeedRi = $this->veueRiKmh ?? null;
        $lineSpeedGeri = $this->veueGeriKmh ?? null;

        // Max(erforderl. sa) je Fahrtrichtung aus Berechnungsergebnissen (Spalte 9 BÜV NE)
        // Richtung    = Quadranten I + II
        // Gegenrichtung = Quadranten III + IV
        $saMaxRi = $this->maxSaForDirection(['I', 'II']);
        $saMaxGeri = $this->maxSaForDirection(['III', 'IV']);

        foreach (['ri' => ['I', 'II'], 'geri' => ['III', 'IV']] as $dir => $quadrants) {
            // BÜ4 zuerst berechnen – max_sa_m davon bestimmt Lf7-Position
            $bue4 = $this->calcBue4Positions($quadrants, $dir);
            // Lf7 steht an der gleichen Stelle wie die weitest entfernte BÜ4-Tafel
            $lf7Sa = $bue4['max_sa_m'] > 0
                ? (float) $bue4['max_sa_m']
                : ($dir === 'ri' ? $saMaxRi : $saMaxGeri);

            $lineSpeed = $dir === 'ri' ? $lineSpeedRi : $lineSpeedGeri;
            $pos = $service->calcSignalPositions($bu, $dir, $this->useSpeedRaise, $lf7Sa ?: null, $lineSpeed ?: null);
            $pos['bue4_positions'] = $bue4;
            $this->signalPositions[$dir] = $pos;
        }

        // Prüfe Überlappung
        $this->hasOverlap = false;
        if (! empty($this->nearbyBue)) {
            foreach ($this->signalPositions as $dir => $pos) {
                if ($pos['lf6_km'] !== null) {
                    foreach ($this->nearbyBue as $nearby) {
                        $dist = abs((float) $pos['lf6_km'] - (float) $nearby['km']) * 1000;
                        if ($dist < 100) {
                            $this->hasOverlap = true;
                        }
                    }
                }
            }
        }
    }

    // ─── Step 5: SVG data ─────────────────────────────────────────────────

    private function buildSvgData(): void
    {
        $bu = $this->levelCrossing;
        $buKm = (float) $bu->km_position;

        // Build quadrant data from live wizard measurements (not saved DB rows)
        $quadrantData = [];
        foreach (['I', 'II', 'III', 'IV'] as $q) {
            $rows = $this->measurements[$q] ?? [];
            $calcRows = $this->calcResults[$q] ?? [];

            $saIstValues = array_values(array_filter(array_column($rows, 'sa_ist_current_m'), fn ($v) => $v !== null && $v !== ''));
            $saImpValues = array_values(array_filter(array_column($rows, 'sa_ist_improved_m'), fn ($v) => $v !== null && $v !== ''));
            $saSollValues = array_values(array_filter(
                array_map(fn ($cr) => $cr['sa_soll_m'] ?? null, $calcRows),
                fn ($v) => $v !== null
            ));

            $minIst = $saIstValues ? min($saIstValues) : null;
            $maxSoll = $saSollValues ? max($saSollValues) : null;
            $minImp = $saImpValues ? min($saImpValues) : null;

            // la from vst_kmh of measurement rows
            $maxLa = 12.0;
            foreach ($rows as $row) {
                $vst = $row['vst_kmh'] ?? null;
                if ($vst) {
                    $maxLa = max($maxLa, InfBuVneCalculationService::lookupLa((float) $vst));
                }
            }

            // BÜ4 positions for this quadrant's direction (ri=QI/QII, geri=QIII/QIV)
            // Sichtpunkt auf Strecke = BÜ4-Tafel-Standort je vSt
            $isRiQ = in_array($q, ['I', 'II']);
            $qDir = $isRiQ ? 'ri' : 'geri';
            $bue4Pos = collect($this->signalPositions[$qDir]['bue4_positions']['positions'] ?? []);

            // Per-row data for separate vSt sight triangles in the SVG
            // Use the pre-computed status from calcResults (correctly uses erforderl_sa_m logic)
            $perRows = [];
            foreach ($rows as $idx => $row) {
                $saIst = isset($row['sa_ist_current_m']) && $row['sa_ist_current_m'] !== ''
                    ? (float) $row['sa_ist_current_m'] : null;
                $saSoll = isset($calcRows[$idx]['sa_soll_m']) ? (float) $calcRows[$idx]['sa_soll_m'] : null;
                $vst = isset($row['vst_kmh']) && $row['vst_kmh'] !== '' ? (int) $row['vst_kmh'] : null;

                if (! $vst || $saIst === null) {
                    continue;
                }

                $la = InfBuVneCalculationService::lookupLa((float) $vst);
                $rowSt = $calcRows[$idx]['status'] ?? 'gray';

                // Sichtpunkt = BÜ4-Tafel km für diesen vSt (exakter Standort auf Strecke)
                $bue4Entry = $bue4Pos->firstWhere('vst_kmh', $vst)
                    ?? $bue4Pos->first(); // Fallback: Einzeltafel (Zweipunktoption)
                $bue4Km = $bue4Entry ? (float) $bue4Entry['km'] : null;

                $perRows[] = [
                    'vst_kmh' => $vst,
                    'sa_ist_m' => $saIst,
                    'sa_soll_m' => $saSoll,
                    'la_m' => $la,
                    'status' => $rowSt,
                    'bue4_km' => $bue4Km,   // km-Position der BÜ4-Tafel = Sichtpunkt
                    'direction' => $qDir,
                ];
            }

            // Quadrant-level status: worst of per-row statuses
            $status = 'gray';
            if (! empty($perRows)) {
                $rowStatuses = array_column($perRows, 'status');
                if (in_array('red', $rowStatuses)) {
                    $status = 'red';
                } elseif (in_array('yellow', $rowStatuses)) {
                    $status = 'yellow';
                } elseif (in_array('green', $rowStatuses)) {
                    $status = 'green';
                }
            }

            $quadrantData[$q] = [
                'sa_ist_m' => $minIst !== null ? (float) $minIst : null,
                'sa_soll_m' => $maxSoll !== null ? (float) $maxSoll : null,
                'la_m' => $maxLa,
                'status' => $status,
                'min_ist_improved' => $minImp !== null ? (float) $minImp : null,
                'rows' => $perRows,
            ];
        }

        // km range: BÜ + all signal positions + BÜ4 positions
        $allKmValues = [$buKm];
        foreach (['ri', 'geri'] as $dir) {
            $pos = $this->signalPositions[$dir] ?? [];
            foreach (['lf6_km', 'lf7_km', 'lf7_bue_km'] as $k) {
                if (! empty($pos[$k])) {
                    $allKmValues[] = (float) $pos[$k];
                }
            }
            foreach ($pos['bue4_positions']['positions'] ?? [] as $b4) {
                if (! empty($b4['km'])) {
                    $allKmValues[] = (float) $b4['km'];
                }
            }
        }
        $minKm = min($allKmValues);
        $maxKm = max($allKmValues);
        $rangeKm = max($maxKm - $minKm, 0.5);

        // Nearby BÜ: load saved signal positions from DB
        $nearbyBueSvgData = [];
        foreach ($this->nearbyBue as $nb) {
            $results = InfLevelCrossingSightResult::where('inf_level_crossing_id', $nb['id'])
                ->get()->keyBy('direction');
            $riRes = $results->get('ri');
            $geriRes = $results->get('geri');
            $nearbyBueSvgData[] = [
                'km' => (float) $nb['km'],
                'designation' => ! empty($nb['bu_number'])
                    ? ('BÜ '.$nb['bu_number'])
                    : ('km '.number_format((float) $nb['km'], 3, ',', '.')),
                'ri' => $riRes ? [
                    'lf6_km' => $riRes->lf6_current_km ? (float) $riRes->lf6_current_km : null,
                    'lf7_km' => $riRes->lf7_current_km ? (float) $riRes->lf7_current_km : null,
                    'lf7_bue_km' => $riRes->lf7_bue_current_km ? (float) $riRes->lf7_bue_current_km : null,
                ] : [],
                'geri' => $geriRes ? [
                    'lf6_km' => $geriRes->lf6_current_km ? (float) $geriRes->lf6_current_km : null,
                    'lf7_km' => $geriRes->lf7_current_km ? (float) $geriRes->lf7_current_km : null,
                    'lf7_bue_km' => $geriRes->lf7_bue_current_km ? (float) $geriRes->lf7_bue_current_km : null,
                ] : [],
            ];
        }

        // Station names from line operational points (Betriebsstellen)
        // Priority: 1) FK-based begins/endsInOperationalPoint
        //           2) Computed first/last_operational_point from line elements
        //           3) Line name/code as last resort
        $line = $bu->line;
        $stationStart = $line?->beginsInOperationalPoint?->name
            ?? $line?->first_operational_point?->name
            ?? ($line ? ($line->name ?: $line->code) : null);
        $stationEnd = $line?->endsInOperationalPoint?->name
            ?? $line?->last_operational_point?->name
            ?? null;

        $this->svgData = [
            'crossing_km' => $buKm,
            'min_km' => round($minKm - 0.05, 3),
            'max_km' => round($maxKm + 0.05, 3),
            'range_km' => $rangeKm + 0.1,
            'road_type' => $bu->road_type,
            'calc_type' => $bu->calculation_type,
            'quadrants' => $quadrantData,
            'signals_ri' => $this->signalPositions['ri'] ?? [],
            'signals_geri' => $this->signalPositions['geri'] ?? [],
            'veue_ri_kmh' => $this->veueRiKmh,
            'veue_geri_kmh' => $this->veueGeriKmh,
            'designation' => $bu->display_name,
            'nearby_bue' => $nearbyBueSvgData,
            'station_start' => $stationStart,
            'station_end' => $stationEnd,
            'crossing_angle_deg' => (float) ($this->crossingAngleDeg ?? 90.0),
        ];
    }

    // ─── Save all results ─────────────────────────────────────────────────

    public function saveAll(): void
    {
        $bu = $this->levelCrossing;

        // Update BÜ stammdaten
        $bu->veue_ri_kmh = $this->veueRiKmh;
        $bu->veue_geri_kmh = $this->veueGeriKmh;
        $bu->grade_ldb_pct = $this->gradeLdbPct;
        $bu->grade_rdb_pct = $this->gradeRdbPct;
        $bu->blocking_distance_ldb_m = $this->blockingDistanceLdb;
        $bu->blocking_distance_rdb_m = $this->blockingDistanceRdb;
        $bu->braking_table_m = $this->brakingTableM;
        $bu->crossing_angle_deg = $this->crossingAngleDeg;
        $bu->save();

        // Save measurements
        InfLevelCrossingSightMeasurement::where('inf_level_crossing_id', $bu->id)->delete();

        foreach (['I', 'II', 'III', 'IV'] as $q) {
            foreach ($this->measurements[$q] as $idx => $row) {
                $calcRow = $this->calcResults[$q][$idx] ?? [];
                InfLevelCrossingSightMeasurement::create([
                    'inf_level_crossing_id' => $bu->id,
                    'quadrant' => $q,
                    'row_index' => $idx,
                    'd_m' => $row['d_m'] ?? null,
                    'vst_kmh' => $row['vst_kmh'] ?? null,
                    'ia_m' => $row['ia_m'] ?? null,
                    'sa_soll_m' => $calcRow['sa_soll_m'] ?? null,
                    'sa_ist_current_m' => $row['sa_ist_current_m'] ?? null,
                    'veue_current_kmh' => $calcRow['veue_possible'] ?? null,
                    'erforderl_sa_current_m' => $calcRow['erforderl_sa_m'] ?? null,
                    'sa_ist_improved_m' => $row['sa_ist_improved_m'] ?? null,
                    'veue_improved_kmh' => $calcRow['veue_possible_imp'] ?? null,
                    'erforderl_sa_improved_m' => $calcRow['erforderl_sa_imp_m'] ?? null,
                    'calculation_type' => $bu->calculation_type,
                    'measured_at' => now()->toDateString(),
                ]);
            }
        }

        // Save signal results
        foreach (['ri', 'geri'] as $dir) {
            $pos = $this->signalPositions[$dir] ?? [];
            // Extract Bü4 Pfeiftafel positions (sorted: far first = largest sa, near second)
            $bue4Positions = $pos['bue4_positions']['positions'] ?? [];
            // After arsort: positions[0] = largest sa (vSt=10, farthest), positions[1] = vSt=50 (near)
            // For Privatweg/Fußweg: only positions[0] (single Tafel → near)
            $bue4Far = count($bue4Positions) >= 2 ? ($bue4Positions[0]['km'] ?? null) : null;
            $bue4Near = count($bue4Positions) >= 2
                ? ($bue4Positions[1]['km'] ?? null)
                : ($bue4Positions[0]['km'] ?? null);

            InfLevelCrossingSightResult::updateOrCreate(
                ['inf_level_crossing_id' => $bu->id, 'direction' => $dir],
                [
                    // Effective VEÜ = minimum possible from sight measurements (may be lower than nominal)
                    'veue_current_kmh' => $dir === 'ri'
                        ? ($this->veueEffectiveRi ?? $this->veueRiKmh)
                        : ($this->veueEffectiveGeri ?? $this->veueGeriKmh),
                    'lf7_current_km' => $pos['lf7_km'] ?? null,
                    'lf7_current_dist_m' => $pos['lf7_dist_m'] ?? null,
                    'lf6_current_km' => $pos['lf6_km'] ?? null,
                    'lf6_current_speed_kmh' => $pos['lf6_speed_kmh'] ?? null,
                    'lf7_bue_current_km' => $pos['lf7_bue_km'] ?? null,
                    'bue4_near_current_km' => $bue4Near,
                    'bue4_far_current_km' => $bue4Far,
                    'road_speed_rdb_kmh' => $this->vstRdbKmh,
                    'road_speed_ldb_kmh' => $this->vstLdbKmh,
                ]
            );

            // Signale als InfElemente speichern
            app(InfBuVneCalculationService::class)->applySignalsToElements($bu, $pos, $dir);
        }

        Notification::make()
            ->success()
            ->title(__('railsky.infrastructure.level_crossing.wizard.saved_success'))
            ->send();
    }

    // ─── Render ───────────────────────────────────────────────────────────

    public function render()
    {
        return view('livewire.inf-bu-vne-wizard', [
            'bu' => $this->levelCrossing,
            'calcType' => $this->levelCrossing->calculation_type,
        ])->layout('filament-panels::components.layout.simple');
    }
}
