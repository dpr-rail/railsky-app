<?php

namespace App\Services;

use App\Models\InfLevelCrossing;
use App\Models\InfLine;
use App\Models\InfSpeedChartVersion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * BÜV Ne Berechnungsservice
 *
 * Implementiert die Berechnungslogik nach BÜV NE 08/2020 (VDV-Schrift 363)
 * und Ril 815.
 *
 * Drei Berechnungspfade:
 *   - Öffentliche Straße / Wirtschaftsweg (BÜ-Straße_.xlt Logik)
 *   - Privatweg / Feldweg (BÜ-Privatweg_.xlt Logik)
 *   - Fußweg (BÜ-Fußweg_.xlt Logik)
 */
class InfBuVneCalculationService
{
    // ─── BÜV NE §7 Konstanten ─────────────────────────────────────────────

    /** Fahrzeuglänge LKW (öffentliche Straße) nach BÜV NE: 12 m */
    const VEHICLE_LENGTH_LKW = 12.0;

    /** Fahrzeuglänge Landmaschine (Privatweg/Feldweg) nach BÜV NE: 18 m */
    const VEHICLE_LENGTH_LANDMASCHINE = 18.0;

    /** Sehpunkt-Abstand KFZ/Landmaschine: 5 m seitlich vom Gleis */
    const SEHPUNKT_KFZ_M = 5.0;

    /** Sehpunkt-Abstand Fußweg: 1 m seitlich vom Gleis */
    const SEHPUNKT_FUSS_M = 1.0;

    /** Mindestgeschwindigkeit Privatweg / Feldweg [km/h] (Schritttempo) */
    const V_PRIVATWEG_KMH = 10.0;

    /** Räumgeschwindigkeit Fußgänger [km/h] nach BÜV NE §8(13) */
    const FUSSWEG_SPEED_KMH = 5.0;

    /** Längsneigungszuschlag (>7 %): Faktor 1,20 (+20 %) */
    const GRADE_SURCHARGE_FACTOR = 1.2;

    /** Reaktionszeit Straßenfahrzeugführer [s] (2 s nach BÜV NE Anlage 3) */
    const T_REACT_STRASSE_S = 2.0;

    /** Bremsverzögerung Straßenfahrzeug [m/s²] (4,0 nach BÜV NE Anlage 3) */
    const A_STRASSE_MS2 = 4.0;

    /** Längsneigungszuschlag auf la nach §8(6): ±5 m bei Neigung >7 % */
    const LA_GRADE_ADJUSTMENT_M = 5.0;

    /** Minimum la nach §8(6) (Bergauf-Abzug darf nicht unter 6 m) */
    const LA_MIN_M = 6.0;

    // ─── VEÜ-Stufen (zulässige Zuggeschwindigkeiten am BÜ nach BÜV NE) ───
    const VEUE_STEPS = [5, 10, 15, 20, 25, 30, 40, 50, 60, 70, 80];

    // ─── Bremstafeln nach BÜV NE Anlage 5 ────────────────────────────────
    // Lookup-Tabellen für sb [m] in Abhängigkeit von VE und VEÜ.
    // Format je Eintrag: [ve_kmh, veue_kmh, sb_m]
    // Zwischenwerte werden bilinear interpoliert (§7 Abs. 1: „geradlinig einschalten").
    // HINWEIS: Noch nicht vollständig – fehlende Werte aus Anlage 5 BÜV NE nachzutragen.
    /**
     * Anlage 5 BÜV NE: Lookup-Tabellen für sb [m].
     * Struktur: bremstafel_m → [ve_kmh → [veue_kmh → sb_m]]
     * Nur Einträge mit VEÜ < VE vorhanden (– bedeutet keine Reduzierung nötig).
     * Zwischenwerte werden bilinear interpoliert (§7 Abs. 1).
     */
    const BRAKING_TABLE_DATA = [
        700 => [
            80 => [70 => 170, 60 => 310, 50 => 430, 40 => 530, 30 => 610, 20 => 660, 10 => 690],
            75 => [70 => 100, 60 => 260, 50 => 390, 40 => 500, 30 => 590, 20 => 650, 10 => 690],
            70 => [60 => 190, 50 => 350, 40 => 480, 30 => 580, 20 => 650, 10 => 690],
            65 => [60 => 110, 50 => 290, 40 => 440, 30 => 550, 20 => 630, 10 => 690],
            60 => [50 => 220, 40 => 390, 30 => 530, 20 => 630, 10 => 680],
            55 => [50 => 120, 40 => 330, 30 => 490, 20 => 610, 10 => 670],
            50 => [40 => 260, 30 => 450, 20 => 590, 10 => 670],
            40 => [30 => 310, 20 => 530, 10 => 660],
            30 => [20 => 390, 10 => 630],
            20 => [10 => 530],
        ],
        400 => [
            80 => [70 => 110, 60 => 180, 50 => 240, 40 => 300, 30 => 340, 20 => 380, 10 => 390],
            75 => [70 => 60, 60 => 140, 50 => 220, 40 => 290, 30 => 330, 20 => 370, 10 => 390],
            70 => [60 => 110, 50 => 190, 40 => 270, 30 => 330, 20 => 370, 10 => 390],
            65 => [60 => 70, 50 => 170, 40 => 250, 30 => 310, 20 => 360, 10 => 380],
            60 => [50 => 130, 40 => 230, 30 => 300, 20 => 360, 10 => 380],
            55 => [50 => 70, 40 => 190, 30 => 280, 20 => 350, 10 => 380],
            50 => [40 => 150, 30 => 260, 20 => 340, 10 => 380],
            40 => [30 => 180, 20 => 300, 10 => 360],
            30 => [20 => 220, 10 => 350],
            20 => [10 => 300],
        ],
        200 => [
            60 => [50 => 65, 40 => 115, 30 => 150, 20 => 180, 10 => 190],
            55 => [50 => 35, 40 => 95, 30 => 140, 20 => 175, 10 => 190],
            50 => [40 => 75, 30 => 130, 20 => 170, 10 => 190],
            40 => [30 => 90, 20 => 150, 10 => 180],
            30 => [20 => 110, 10 => 175],
            20 => [10 => 150],
        ],
        100 => [
            40 => [30 => 45, 20 => 75, 10 => 90],
            30 => [20 => 55, 10 => 90],
            20 => [10 => 75],
        ],
    ];

    // Labels je Bremstafel (für Dropdown Schritt 1)
    const BRAKING_TABLES = [
        700 => ['label' => '700 m (geringe Bremswirkung)'],
        400 => ['label' => '400 m (mittlere Bremswirkung)'],
        200 => ['label' => '200 m (gute Bremswirkung)'],
        100 => ['label' => '100 m (sehr gute Bremswirkung)'],
    ];

    // ─── Anlage 3 BÜV NE: Tabellenwerte ta und la ────────────────────────

    /**
     * Tabelle für ta [s] in Abhängigkeit von vSt [km/h] und Sperrstrecke dp [m].
     * Formel: ta = base + coeff × dp   (Anlage 3 BÜV NE)
     */
    const TA_TABLE = [
        50 => ['base' => 9.0, 'coeff' => 0.09],
        40 => ['base' => 9.0, 'coeff' => 0.09],
        30 => ['base' => 9.0, 'coeff' => 0.12],
        20 => ['base' => 10.0, 'coeff' => 0.18],
        10 => ['base' => 13.0, 'coeff' => 0.36],
        5 => ['base' => 19.0, 'coeff' => 0.72],
    ];

    /**
     * Anhalteweg la [m] je vSt [km/h] nach BÜV NE Anlage 3 (Tabellenwert).
     */
    const LA_TABLE = [
        50 => 41.0,
        40 => 41.0,
        30 => 22.0,
        20 => 16.0,
        10 => 6.0,
        5 => 4.0,
    ];

    /**
     * Gibt den Tabellen-Anhalteweg la [m] für die gegebene Straßengeschwindigkeit zurück.
     * Wählt den nächstniedrigeren Tabellenwert (konservative Seite).
     */
    public static function lookupLa(float $vstKmh): float
    {
        $keys = [50, 40, 30, 20, 10, 5];
        foreach ($keys as $key) {
            if ($vstKmh >= $key) {
                return self::LA_TABLE[$key];
            }
        }

        return self::LA_TABLE[5];
    }

    /**
     * Sperrstrecken-Kategorien nach Anlage 3 BÜV NE [m].
     * Der tatsächliche Wert dp wird auf die nächste Kategorie aufgerundet.
     */
    const DP_CATEGORIES = [6, 8, 10, 12, 14, 16, 18, 20];

    /**
     * Rundet dp auf die nächste Anlage-3-Kategorie auf.
     * dp ≤ 6 m → 6 m, dp ≤ 8 m → 8 m, …, dp > 20 m → 20 m (Obergrenze).
     */
    public static function categorizeDp(float $dpM): float
    {
        foreach (self::DP_CATEGORIES as $cat) {
            if ($dpM <= $cat) {
                return (float) $cat;
            }
        }

        return 20.0; // Obergrenze 20 m (end() on const not allowed by reference)
    }

    /**
     * Gibt ta [s] nach Anlage 3 zurück.
     * dp wird zuerst auf die Anlagen-3-Kategorie aufgerundet.
     * ta = base(vSt) + coeff(vSt) × dp_kategorie
     */
    public static function lookupTa(float $vstKmh, float $dpM): float
    {
        $dpCat = self::categorizeDp($dpM);

        $keys = [50, 40, 30, 20, 10, 5];
        $selectedKey = 5;
        foreach ($keys as $key) {
            if ($vstKmh >= $key) {
                $selectedKey = $key;
                break;
            }
        }
        $row = self::TA_TABLE[$selectedKey];

        return $row['base'] + $row['coeff'] * $dpCat;
    }

    /**
     * Liefert den Tabellen-Anhalteweg la [m] mit optionalem Längsneigungszuschlag.
     * Wrapper für Rückwärtskompatibilität (z. B. in PDF-Views).
     */
    public static function calcLa(float $vstKmh, bool $isDownhillOver7 = false, bool $isUphillOver7 = false): float
    {
        $la = self::lookupLa($vstKmh);

        if ($isDownhillOver7) {
            $la += self::LA_GRADE_ADJUSTMENT_M;
        } elseif ($isUphillOver7) {
            $la = max($la - self::LA_GRADE_ADJUSTMENT_M, self::LA_MIN_M);
        }

        return max($la, self::LA_MIN_M);
    }

    /**
     * @deprecated Verwende calcLa()
     */
    public static function calcIa(float $vstKmh, bool $isDownhillOver7 = false, bool $isUphillOver7 = false): float
    {
        return self::calcLa($vstKmh, $isDownhillOver7, $isUphillOver7);
    }

    /**
     * Sperrstrecke dp [m] je Quadrant aus BÜ-Stammdaten (gerundet auf volle Meter).
     *
     * QI/QIII  = rechts der Bahn → blocking_distance_rdb_m
     * QII/QIV  = links der Bahn  → blocking_distance_ldb_m
     *
     * Der Rückgabewert ist der TATSÄCHLICHE (nicht kategorisierte) Wert;
     * die Kategorisierung erfolgt in lookupTa() via categorizeDp().
     */
    private function getSperrstrecke(InfLevelCrossing $bu, ?string $quadrant = null): float
    {
        // QI/QIV → rdb,  QII/QIII → ldb  (in aufsteigender Kilometrierung)
        if ($quadrant !== null && in_array($quadrant, ['I', 'IV'])) {
            $dp = (float) ($bu->blocking_distance_rdb_m ?? 0);
        } else {
            $dp = (float) ($bu->blocking_distance_ldb_m ?? 0);
        }

        if ($dp > 0) {
            return ceil($dp); // auf volle Meter aufrunden (BÜV NE §)
        }

        return 6.0; // Standardwert Einspur
    }

    /** Gibt zurück ob die Seite bergab > 7 % fällt */
    private function isDownhillOver7(InfLevelCrossing $bu, string $quadrant): bool
    {
        $side = in_array($quadrant, ['I', 'III']) ? 'rdb' : 'ldb';
        $grade = $side === 'rdb' ? ($bu->grade_rdb_pct ?? 0) : ($bu->grade_ldb_pct ?? 0);

        // Negatives Vorzeichen = Gefälle richtung BÜ (konservative Annahme: absolut > 7 % und Richtung bergab)
        return abs($grade) > 7 && $grade < 0;
    }

    /** Gibt zurück ob die Seite bergauf > 7 % steigt */
    private function isUphillOver7(InfLevelCrossing $bu, string $quadrant): bool
    {
        $side = in_array($quadrant, ['I', 'III']) ? 'rdb' : 'ldb';
        $grade = $side === 'rdb' ? ($bu->grade_rdb_pct ?? 0) : ($bu->grade_ldb_pct ?? 0);

        return abs($grade) > 7 && $grade > 0;
    }

    // ─── Hauptmethode: VzG-Geschwindigkeit aus Speed Chart ────────────────

    /**
     * Ermittelt die Streckengeschwindigkeit aus der aktiven VzG an einer km-Position.
     */
    public function getVzgSpeedAt(InfLine $line, float $km): ?int
    {
        $version = InfSpeedChartVersion::forLine($line->id)
            ->active()
            ->currentlyValid()
            ->latest('generated_at')
            ->first();

        if (! $version || ! $version->has_generated_data) {
            return null;
        }

        $entries = $version->generated_data;
        if (empty($entries)) {
            return null;
        }

        // Suche nach dem gültigen Geschwindigkeitseintrag an der km-Position
        // generated_data ist ein Array von Einträgen (sortiert nach km)
        $speed = null;
        foreach ($entries as $entry) {
            $entryKm = (float) ($entry['km'] ?? $entry['km_from'] ?? 0);
            $entryKmTo = isset($entry['km_to']) ? (float) $entry['km_to'] : null;

            if ($entryKmTo !== null) {
                // Lineares Element: Bereich prüfen
                if ($km >= $entryKm && $km <= $entryKmTo) {
                    $speed = (int) ($entry['speed'] ?? $entry['v_max'] ?? $entry['speed_kmh'] ?? 0);
                }
            } else {
                // Punkt-Element: letzten passenden Eintrag vor km nehmen
                if ($entryKm <= $km) {
                    $s = (int) ($entry['speed'] ?? $entry['v_max'] ?? $entry['speed_kmh'] ?? 0);
                    if ($s > 0) {
                        $speed = $s;
                    }
                }
            }
        }

        return $speed > 0 ? $speed : null;
    }

    // ─── Berechnungspfad-Auswahl ──────────────────────────────────────────

    /**
     * Berechnet die Sollsichtweite, mögliche VEÜ und erforderliche Sicht für VEÜ.
     *
     * @param  InfLevelCrossing  $bu  BÜ-Datensatz
     * @param  float  $d_m  Abstand Fahrzeug vom Gleis [m]
     * @param  float  $vst_kmh  Straßenfahrzeuggeschwindigkeit [km/h]
     * @param  int  $veue_kmh  Geplante/tatsächliche VEÜ [km/h]
     * @param  string  $quadrant  I, II, III oder IV
     * @return array{sa_soll_m: float, veue_possible_kmh: int, erforderl_sa_m: float}
     */
    public function calculateSollSicht(
        InfLevelCrossing $bu,
        float $d_m,
        float $vst_kmh,
        int $veue_kmh,
        string $quadrant
    ): array {
        return match ($bu->calculation_type) {
            'fussweg' => $this->calcFussweg($bu, $d_m, $veue_kmh),
            'privatweg' => $this->calcPrivatweg($bu, $d_m, $vst_kmh, $veue_kmh, $quadrant),
            default => $this->calcStrasse($bu, $d_m, $vst_kmh, $veue_kmh, $quadrant),
        };
    }

    // ─── Pfad 1: Öffentliche Straße / Wirtschaftsweg ──────────────────────

    /**
     * Berechnungspfad nach BÜ-Straße_.xlt / BÜV NE Anlage 3
     *
     * sa_soll = ta × vZ / 3.6   (vZ in km/h → sa in m)
     * ta = base(vSt) + coeff(vSt) × dp   (dp = Sperrstrecke aus BÜ-Stammdaten)
     */
    private function calcStrasse(
        InfLevelCrossing $bu,
        float $d_m,       // Halteabstand [m] – wird hier nicht für sa_soll verwendet, bleibt als Messreferenz
        float $vst_kmh,
        int $veue_kmh,
        string $quadrant
    ): array {
        $dp = $this->getSperrstrecke($bu, $quadrant);
        $gradeFactor = $this->getGradeFactor($bu, $quadrant);

        $ta = self::lookupTa($vst_kmh, $dp);
        $sa_soll = round(($veue_kmh / 3.6) * $ta * $gradeFactor, 1);

        $veue_possible = $this->calcPossibleVeueByTa($sa_soll, $vst_kmh, $dp, $gradeFactor);
        $erforderl_sa = $this->calcSaForVeueByTa($veue_possible, $vst_kmh, $dp, $gradeFactor);

        return [
            'sa_soll_m' => $sa_soll,
            'veue_possible_kmh' => $veue_possible,
            'erforderl_sa_m' => round($erforderl_sa, 1),
        ];
    }

    // ─── Pfad 2: Privatweg / Feldweg ──────────────────────────────────────

    /**
     * Berechnungspfad nach BÜ-Privatweg_.xlt / BÜV NE Anlage 3
     *
     * Feste Straßengeschwindigkeit: 10 km/h (Schritttempo)
     * Gleiche ta-Formel wie Straße, aber vSt = 10 km/h (fest)
     */
    private function calcPrivatweg(
        InfLevelCrossing $bu,
        float $d_m,       // Halteabstand [m] – Messreferenz
        float $vst_kmh,
        int $veue_kmh,
        string $quadrant
    ): array {
        $vstKmh = self::V_PRIVATWEG_KMH;  // 10 km/h fest nach BÜV NE
        $dp = $this->getSperrstrecke($bu, $quadrant);
        $gradeFactor = $this->getGradeFactor($bu, $quadrant);

        $ta = self::lookupTa($vstKmh, $dp);
        $sa_soll = round(($veue_kmh / 3.6) * $ta * $gradeFactor, 1);

        $veue_possible = $this->calcPossibleVeueByTa($sa_soll, $vstKmh, $dp, $gradeFactor);
        $erforderl_sa = $this->calcSaForVeueByTa($veue_possible, $vstKmh, $dp, $gradeFactor);

        return [
            'sa_soll_m' => $sa_soll,
            'veue_possible_kmh' => $veue_possible,
            'erforderl_sa_m' => round($erforderl_sa, 1),
        ];
    }

    // ─── Pfad 3: Fußweg ───────────────────────────────────────────────────

    /**
     * Berechnungspfad nach BÜ-Fußweg_.xlt
     *
     * Keine Fahrzeuglänge, Sehpunkt 1m seitlich, Gehgeschwindigkeit 5 km/h
     * Fußgänger-Sichtdreieck
     */
    private function calcFussweg(
        InfLevelCrossing $bu,
        float $d_m,
        int $veue_kmh
    ): array {
        $ds = self::SEHPUNKT_FUSS_M;  // 1m seitlich vom Gleis
        $vs_ms = self::FUSSWEG_SPEED_KMH / 3.6;
        $vz_ms = $veue_kmh / 3.6;

        // Fußgänger: kein Fahrzeug, nur Personen-Überquerdauer
        // Überquerzeit: (d + ds + Personenbreite) / v_Fuss, vereinfacht: (d + ds) / v_Fuss
        $sa_soll = ($vz_ms / $vs_ms) * ($d_m + $ds);
        $sa_soll = round($sa_soll, 1);

        // Mögliche VEÜ (keine Längsneigungszuschlag bei Fußweg)
        $veue_possible = $this->calcPossibleVeue($sa_soll, $d_m, self::FUSSWEG_SPEED_KMH, 0, $ds, 1.0);
        $erforderl_sa = $this->calcSaForVeue($veue_possible, $d_m, self::FUSSWEG_SPEED_KMH, 0, $ds, 1.0);

        return [
            'sa_soll_m' => $sa_soll,
            'veue_possible_kmh' => $veue_possible,
            'erforderl_sa_m' => round($erforderl_sa, 1),
        ];
    }

    // ─── Hilfsmethoden ────────────────────────────────────────────────────

    private function getGradeFactor(InfLevelCrossing $bu, string $quadrant): float
    {
        // Quadrant-Seiten-Zuordnung (in aufsteigender Kilometrierung):
        // QI  = Richtung     / rdb   QII  = Richtung     / ldb
        // QIV = Gegenrichtung/ rdb   QIII = Gegenrichtung/ ldb
        $side = in_array($quadrant, ['I', 'IV']) ? 'rdb' : 'ldb';
        $grade = $side === 'rdb' ? abs($bu->grade_rdb_pct ?? 0) : abs($bu->grade_ldb_pct ?? 0);

        return $grade > 7 ? self::GRADE_SURCHARGE_FACTOR : 1.0;
    }

    /**
     * Maximal mögliche VEÜ [km/h] für eine gemessene Istsicht sa_ist [m].
     * sa_ist = ta(vSt,dp) × vZ / 3.6  →  vZ_max = sa_ist × 3.6 / (ta × gradeFactor)
     * Gibt die nächstniedrigere VEÜ-Stufe zurück.
     *
     * PUBLIC — wird auch direkt aus dem Wizard für die Zeilen-Live-Berechnung verwendet.
     */
    public function calcPossibleVeueFromIst(
        float $saIstM,
        float $vstKmh,
        float $dpM,
        float $gradeFactor = 1.0
    ): int {
        $ta = self::lookupTa($vstKmh, $dpM);
        if ($ta <= 0 || $gradeFactor <= 0 || $saIstM <= 0) {
            return self::VEUE_STEPS[0];
        }

        $vzMaxKmh = $saIstM * 3.6 / ($ta * $gradeFactor);

        foreach (array_reverse(self::VEUE_STEPS) as $veue) {
            if ($veue <= $vzMaxKmh) {
                return $veue;
            }
        }

        return self::VEUE_STEPS[0];
    }

    /**
     * Erforderliche Sicht für eine bestimmte VEÜ (Anlage-3-Formel).
     * sa = ta(vSt,dp) × vZ / 3.6
     */
    public function calcSaForVeueByTa(
        int $veueKmh,
        float $vstKmh,
        float $dpM,
        float $gradeFactor = 1.0
    ): float {
        $ta = self::lookupTa($vstKmh, $dpM);

        return round(($veueKmh / 3.6) * $ta * $gradeFactor, 1);
    }

    /** @internal Alias für calcStrasse/calcPrivatweg intern — nicht mehr verwendet */
    private function calcPossibleVeueByTa(float $sa_soll, float $vst_kmh, float $dp, float $gradeFactor): int
    {
        // Zirkuläre Nutzung vermeiden: wird nicht mehr mit sa_soll, sondern sa_ist gerufen
        return $this->calcPossibleVeueFromIst($sa_soll, $vst_kmh, $dp, $gradeFactor);
    }

    /**
     * Mögliche VEÜ für Fußweg (keine ta-Tabelle, direktes Verhältnis).
     *
     * @deprecated Nur noch für calcFussweg verwendet.
     */
    private function calcPossibleVeue(
        float $sa_soll,
        float $d_m,
        float $vst_kmh,
        float $lf,
        float $ds,
        float $gradeFactor
    ): int {
        $vs_ms = $vst_kmh > 0 ? $vst_kmh / 3.6 : 1;

        foreach (array_reverse(self::VEUE_STEPS) as $veue) {
            $vz_ms = $veue / 3.6;
            $sa_calc = ($vz_ms / $vs_ms) * ($d_m + $lf + $ds) * $gradeFactor;
            if ($sa_calc <= $sa_soll) {
                return $veue;
            }
        }

        return self::VEUE_STEPS[0];
    }

    /** @deprecated Nur noch für calcFussweg verwendet. */
    private function calcSaForVeue(
        int $veue_kmh,
        float $d_m,
        float $vst_kmh,
        float $lf,
        float $ds,
        float $gradeFactor
    ): float {
        $vs_ms = $vst_kmh > 0 ? $vst_kmh / 3.6 : 1;
        $vz_ms = $veue_kmh / 3.6;

        return round(($vz_ms / $vs_ms) * ($d_m + $lf + $ds) * $gradeFactor, 1);
    }

    // ─── Signalpositionen berechnen ───────────────────────────────────────

    /**
     * Berechnet Signal-Positionen (Lf 6, Lf 7, Lf 7+BÜ-Zusatzschild)
     *
     * Lf 7 (Geschwindigkeitsbeginnsignal): Abstand vom BÜ = max(sa) aus den
     *        Berechnungsergebnissen für die jeweilige Fahrtrichtung.
     *        Wird als $saMaxM übergeben (größter erforderlicher Annäherungsabstand,
     *        Spalte 9 BÜV NE Formblatt).
     *
     * Lf 6 (Geschwindigkeitsankündesignal): Abstand Lf6→Lf7 = sb nach Anlage 5
     *        (Bremsweg von Streckengeschwindigkeit auf VEÜ).
     *
     * @param  float|null  $saMaxM  Max. erforderliche Annäherungsstrecke sa [m] für diese Richtung
     * @param  bool  $useSpeedRaiseVariant  true → Variante mit Lf7+Zusatzschild BÜ
     * @return array{lf7_km, lf7_dist_m, lf6_km, lf6_dist_m, sb_m, lf6_speed_kmh, lf7_bue_km, no_signals_needed, line_speed_kmh}
     */
    public function calcSignalPositions(
        InfLevelCrossing $bu,
        string $direction,
        bool $useSpeedRaiseVariant = false,
        ?float $saMaxM = null,
        ?int $lineSpeedKmh = null
    ): array {
        $buKm = (float) $bu->km_position;

        $veueKmh = $direction === 'ri'
            ? ($bu->veue_ri_kmh ?? 0)
            : ($bu->veue_geri_kmh ?? 0);

        if ($veueKmh <= 0) {
            return $this->emptySignalResult();
        }

        // Streckengeschwindigkeit: expliziter Übergabewert > VzG-Lookup > Fallback
        $lineSpeed = $lineSpeedKmh
            ?? ($bu->line ? $this->getVzgSpeedAt($bu->line, $buKm) : null)
            ?? 120;

        // Wenn VEÜ = Streckengeschwindigkeit → keine Signale erforderlich
        if ($veueKmh >= $lineSpeed) {
            return array_merge($this->emptySignalResult(), ['no_signals_needed' => true]);
        }

        // ── Lf 7: Abstand vom BÜ = max(sa) für diese Fahrtrichtung ──────────
        // sa ist der erforderliche Annäherungsabstand des Zuges (Spalte 9 BÜV NE).
        // Falls kein sa-Wert vorliegt (z. B. keine Messungen), Fallback auf Bremsweg.
        $brakingTableM = (int) ($bu->braking_table_m ?? 700);
        $sbM = $this->calcSb($lineSpeed, $veueKmh, $brakingTableM); // Bremsweg Lf6→Lf7 (Anlage 5)

        $lf7DistM = $saMaxM !== null && $saMaxM > 0
            ? (float) $saMaxM
            : $sbM;  // Fallback wenn kein sa verfügbar

        // ── Lf 6: Abstand vom BÜ = Lf7-Abstand + sb ─────────────────────────
        $lf6DistM = $lf7DistM + $sbM;

        // Positionen (vorzeichenrichtig je Richtung)
        // In Richtung (steigende km): Signal vor BÜ liegt bei kleinerer km-Zahl → sign = -1
        // In Gegenrichtung (fallende km): Signal vor BÜ liegt bei größerer km-Zahl → sign = +1
        $sign = $direction === 'ri' ? -1 : 1;

        $lf7Km = round($buKm + $sign * ($lf7DistM / 1000), 3);
        $lf6Km = round($buKm + $sign * ($lf6DistM / 1000), 3);
        $lf7BueKm = null;

        if ($useSpeedRaiseVariant) {
            // Lf 7 + Zusatzschild BÜ unmittelbar vor dem BÜ
            // → Geschwindigkeit darf am BÜ wieder auf Liniengeschwindigkeit erhöht werden
            $lf7BueKm = round($buKm + $sign * (50 / 1000), 3);
        }

        return [
            'lf7_km' => $lf7Km,
            'lf7_dist_m' => (int) round($lf7DistM),
            'lf7_speed_kmh' => $veueKmh,
            'lf6_km' => $lf6Km,
            'lf6_dist_m' => (int) round($lf6DistM),
            'lf6_speed_kmh' => $veueKmh,
            'sb_m' => (int) round($sbM),
            'lf7_bue_km' => $lf7BueKm,
            'lf7_bue_speed_kmh' => $lineSpeed,
            'bue4_positions' => [],   // wird im Wizard befüllt (je vSt aus calcResults)
            'no_signals_needed' => false,
            'line_speed_kmh' => $lineSpeed,
        ];
    }

    /**
     * sb – Bremsweg Lf6→Lf7 nach BÜV NE Anlage 5 [m].
     *
     * Sucht in der Lookup-Tabelle der gewählten Bremstafel nach den nächstliegenden
     * Einträgen und interpoliert linear (§7 Abs. 1: „geradlinig einschalten").
     * Fallback: Formel sb = (VE²-VEÜ²)/(3,6²×2×bm) mit implizitem bm aus nächstem Punkt.
     *
     * @param  int  $brakingTableM  700|400|200|100 [m]
     */
    public function calcSb(int $lineSpeedKmh, int $veueKmh, int $brakingTableM = 700): float
    {
        $tableData = self::BRAKING_TABLE_DATA[$brakingTableM]
            ?? self::BRAKING_TABLE_DATA[700];

        // Exakter Treffer direkt aus der 2D-Tabelle
        if (isset($tableData[$lineSpeedKmh][$veueKmh])) {
            return max(50.0, (float) $tableData[$lineSpeedKmh][$veueKmh]);
        }

        // 2D-Tabelle in flache Liste von [$ve, $veue, $sb] Tupeln umwandeln
        $entries = [];
        foreach ($tableData as $ve => $veueMap) {
            foreach ($veueMap as $veue => $sb) {
                $entries[] = [(int) $ve, (int) $veue, (int) $sb];
            }
        }

        $sb = $this->interpolateSb($lineSpeedKmh, $veueKmh, $entries);

        return max(50.0, round($sb));
    }

    /**
     * Bilineare Interpolation (geradlinig nach §7 Abs. 1) für sb aus der Lookup-Tabelle.
     * Wenn weniger als 2 Einträge vorhanden: Formel-Fallback mit implizitem bm des nächsten Punkts.
     *
     * @param  array  $entries  Liste von [ve, veue, sb] Tupeln
     */
    private function interpolateSb(int $ve, int $veue, array $entries): float
    {
        if (empty($entries)) {
            // Keine Tabellenwerte: Fallback-Formel mit bm = 0.35 m/s² (grobe Schätzung)
            return max(50.0, ($ve ** 2 - $veue ** 2) / (3.6 ** 2 * 2 * 0.35));
        }

        // Exakter Treffer
        foreach ($entries as [$ve0, $veue0, $sb0]) {
            if ($ve0 === $ve && $veue0 === $veue) {
                return (float) $sb0;
            }
        }

        // Nächste Nachbarn nach kombiniertem Abstand im (VE, VEÜ)-Raum
        usort($entries, fn ($a, $b) => (($a[0] - $ve) ** 2 + ($a[1] - $veue) ** 2)
            <=> (($b[0] - $ve) ** 2 + ($b[1] - $veue) ** 2)
        );

        if (count($entries) === 1) {
            // Nur ein Punkt: implizites bm zurückrechnen, dann Formel anwenden
            [$ve0, $veue0, $sb0] = $entries[0];
            $bm = ($ve0 ** 2 - $veue0 ** 2) / (3.6 ** 2 * 2 * $sb0);

            return max(50.0, ($ve ** 2 - $veue ** 2) / (3.6 ** 2 * 2 * $bm));
        }

        // Lineare Interpolation zwischen den zwei nächsten Punkten
        [$ve1, $veue1, $sb1] = $entries[0];
        [$ve2, $veue2, $sb2] = $entries[1];

        $dist1 = sqrt(($ve1 - $ve) ** 2 + ($veue1 - $veue) ** 2);
        $dist2 = sqrt(($ve2 - $ve) ** 2 + ($veue2 - $veue) ** 2);
        $total = $dist1 + $dist2;

        if ($total < 0.001) {
            return (float) $sb1;
        }

        // Gewichtung: nähere Punkte bekommen mehr Gewicht
        return ($sb1 * $dist2 + $sb2 * $dist1) / $total;
    }

    private function emptySignalResult(): array
    {
        return [
            'lf7_km' => null,
            'lf7_dist_m' => null,
            'lf7_speed_kmh' => null,
            'lf6_km' => null,
            'lf6_dist_m' => null,
            'lf6_speed_kmh' => null,
            'sb_m' => null,
            'lf7_bue_km' => null,
            'lf7_bue_speed_kmh' => null,
            'bue4_positions' => [],
            'no_signals_needed' => false,
            'line_speed_kmh' => null,
        ];
    }

    // ─── Nahe-BÜ-Optimierung ─────────────────────────────────────────────

    /**
     * Findet BÜ in der Signalreichweite (Lf6-Abstand + Puffer)
     */
    public function findNearbyBue(InfLevelCrossing $bu, float $radiusM = 500): Collection
    {
        $buKm = (float) $bu->km_position;
        $radiusKm = $radiusM / 1000;

        return InfLevelCrossing::where('inf_line_id', $bu->inf_line_id)
            ->where('id', '!=', $bu->id)
            ->where('is_active', true)
            ->whereBetween('km_position', [$buKm - $radiusKm, $buKm + $radiusKm])
            ->orderBy('km_position')
            ->get();
    }

    /**
     * Optimiert Signalstaffelung für mehrere aufeinanderfolgende BÜ
     *
     * Wenn zwei BÜ so nah beieinander liegen, dass sich die Lf6/Lf7-Bereiche
     * überlappen, werden gemeinsame/optimierte Positionen berechnet.
     */
    public function optimizeSignalsForNearbyBue(Collection $bueList): array
    {
        $results = [];
        $buArr = $bueList->sortBy('km_position')->values()->all();

        foreach ($buArr as $i => $bu) {
            foreach (['ri', 'geri'] as $direction) {
                $pos = $this->calcSignalPositions($bu, $direction, false);

                // Prüfe Überlappung mit vorherigem/nächstem BÜ
                foreach ($buArr as $j => $otherBu) {
                    if ($i === $j) {
                        continue;
                    }
                    $otherPos = $this->calcSignalPositions($otherBu, $direction, false);

                    // Lf6-Bereiche überlappen → gemeinsame Lf6, kein Lf7+BÜ-Zusatzschild
                    if ($pos['lf6_km'] !== null && $otherPos['lf7_km'] !== null) {
                        $lf6Km = (float) $pos['lf6_km'];
                        $otherLf7 = (float) $otherPos['lf7_km'];

                        $overlapM = abs($lf6Km - $otherLf7) * 1000;
                        if ($overlapM < 100) { // Überlappung < 100m
                            $pos['overlap_with'] = $otherBu->id;
                            $pos['overlap_dist_m'] = (int) round($overlapM);
                            $pos['lf7_bue_km'] = null; // Höhersignalisierung nicht möglich
                            $pos['overlap_warning'] = true;
                        }
                    }
                }

                $results[$bu->id][$direction] = $pos;
            }
        }

        return $results;
    }

    // ─── Signale als InfElemente speichern ────────────────────────────────

    /**
     * Erstellt oder aktualisiert Kind-InfElemente für die berechneten Signale.
     *
     * Verwendet inf_elements.parent_id = BÜ-InfElement-ID
     */
    public function applySignalsToElements(
        InfLevelCrossing $bu,
        array $signalPositions,
        string $direction
    ): void {
        if (! $bu->inf_element_id) {
            Log::warning("InfBuVneCalculationService: BÜ {$bu->id} hat kein zugeordnetes InfElement.");

            return;
        }

        $buElement = $bu->element;
        if (! $buElement) {
            return;
        }

        // Signaltypen aus dem Seeder holen
        $lf6Type = \App\Models\InfElementType::where('code', 'lf6_sign')->first();
        $lf7Type = \App\Models\InfElementType::where('code', 'lf7_sign')->first();
        $lf7BueType = \App\Models\InfElementType::where('code', 'lf7_bue_sign')->first();

        $this->upsertSignalElement(
            $bu, $buElement, $lf6Type, $direction.'_lf6',
            $signalPositions['lf6_km'],
            "Lf 6 ({$direction}) {$bu->bu_number}"
        );

        $this->upsertSignalElement(
            $bu, $buElement, $lf7Type, $direction.'_lf7',
            $signalPositions['lf7_km'],
            "Lf 7 ({$direction}) {$bu->bu_number}"
        );

        if ($signalPositions['lf7_bue_km'] !== null) {
            $this->upsertSignalElement(
                $bu, $buElement, $lf7BueType, $direction.'_lf7bue',
                $signalPositions['lf7_bue_km'],
                "Lf 7 + BÜ ({$direction}) {$bu->bu_number}"
            );
        }
    }

    private function upsertSignalElement(
        InfLevelCrossing $bu,
        \App\Models\InfElement $parent,
        ?\App\Models\InfElementType $type,
        string $codeKey,
        ?float $kmPos,
        string $name
    ): void {
        if ($type === null || $kmPos === null) {
            return;
        }

        $code = "bue_{$bu->id}_{$codeKey}";

        \App\Models\InfElement::updateOrCreate(
            [
                'line_id' => $bu->inf_line_id,
                'code' => $code,
            ],
            [
                'element_type_id' => $type->id,
                'parent_id' => $parent->id,
                'name' => $name,
                'km_from' => $kmPos,
                'state' => \App\Models\InfElement::STATE_OPERATIONAL,
            ]
        );
    }

    // ─── Verkehrszählung ──────────────────────────────────────────────────

    /**
     * Berechnet den mittleren K-Wert aus allen Zähltagen und speichert ihn.
     */
    public function calculateKValue(InfLevelCrossing $bu): float
    {
        $k = $bu->calculateAverageKValue();
        if ($k !== null) {
            $bu->vehicle_traffic_k = $k;
            $bu->save();
        }

        return $k ?? 0.0;
    }

    // ─── SVG-Daten ────────────────────────────────────────────────────────

    /**
     * Generiert strukturierte Daten für SVG-Rendering der BÜ-Grafik.
     *
     * @return array{
     *   crossing_km: float,
     *   track_width_m: int,
     *   road_angle_deg: int,
     *   quadrants: array,
     *   signals: array,
     *   scale_m_per_px: float
     * }
     */
    public function buildSvgData(InfLevelCrossing $bu): array
    {
        $buKm = (float) $bu->km_position;

        // Signaldaten je Richtung
        $riPos = $this->calcSignalPositions($bu, 'ri');
        $geriPos = $this->calcSignalPositions($bu, 'geri');

        // Sichtflächendaten je Quadrant
        $quadrantData = [];
        foreach (['I', 'II', 'III', 'IV'] as $q) {
            $rows = $bu->sightMeasurements()->where('quadrant', $q)->get();
            $minIst = $rows->min('sa_ist_current_m');
            $maxSoll = $rows->max('sa_soll_m');
            $maxLa = $rows->map(fn ($r) => self::lookupLa((float) ($r->vst_kmh ?? 50)))->max();
            $quadrantData[$q] = [
                'sa_ist_m' => $minIst ? (float) $minIst : null,
                'sa_soll_m' => $maxSoll ? (float) $maxSoll : null,
                'la_m' => $maxLa ?? 12.0,
                'status' => $this->getQuadrantStatus($rows),
                'min_ist_improved' => $rows->min('sa_ist_improved_m'),
            ];
        }

        // Gesamtreichweite für SVG-Achse
        $allKmValues = array_filter([
            $buKm,
            $riPos['lf6_km'],
            $riPos['lf7_km'],
            $geriPos['lf6_km'],
            $geriPos['lf7_km'],
        ]);
        $minKm = min($allKmValues);
        $maxKm = max($allKmValues);
        $rangeKm = max($maxKm - $minKm, 0.5); // mindestens 500m

        return [
            'crossing_km' => $buKm,
            'min_km' => round($minKm - 0.1, 3),
            'max_km' => round($maxKm + 0.1, 3),
            'range_km' => $rangeKm,
            'road_type' => $bu->road_type,
            'calc_type' => $bu->calculation_type,
            'quadrants' => $quadrantData,
            'signals_ri' => $riPos,
            'signals_geri' => $geriPos,
            'veue_ri_kmh' => $bu->veue_ri_kmh,
            'veue_geri_kmh' => $bu->veue_geri_kmh,
            'designation' => $bu->display_name,
        ];
    }

    private function getQuadrantStatus(Collection $rows): string
    {
        if ($rows->isEmpty()) {
            return 'gray';
        }
        foreach ($rows as $row) {
            if ($row->sa_ist_current_m !== null && $row->sa_soll_m !== null) {
                if ((float) $row->sa_ist_current_m < (float) $row->sa_soll_m) {
                    // Prüfe ob Sichtverbesserung hilft
                    if ($row->sa_ist_improved_m !== null && (float) $row->sa_ist_improved_m >= (float) $row->sa_soll_m) {
                        return 'yellow';
                    }

                    return 'red';
                }
            }
        }

        return 'green';
    }
}
