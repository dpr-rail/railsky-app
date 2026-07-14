# BÜV Ne (Bahnübergangs-Verwaltung)

Feature code: `inf_level_crossing` (under `infrastructure_module`).

Level-crossing register (Verzeichnis) with sight-distance calculations for three path
types — Straße (road, 12 m truck / 5 m sight point), Privatweg (farm vehicle, 18 m /
10 km/h), Fußweg (pedestrian, 5 km/h / 1 m sight point) — via a 5-step guided wizard
(`InfBuVneWizard`). Produces the BÜ register, BÜ-Pass, and Anlage 4-1/14 PDFs.

## Setting it up

1. **Enable the feature.** `infrastructure_module` must be on, then toggle
   `inf_level_crossing` underneath it.
2. **Create the level crossing record.** Sidebar → Infrastrukturmanagement → Bahnübergänge
   → New: assign it to a line and give it a position/name so it shows up in the register.
3. **Run the sight-distance wizard** from the level crossing's own page:
   - **Step 1 — Ausgangsdaten**: base data — speed (Vzul), which path type(s) apply
     (Straße/Privatweg/Fußweg), grade.
   - **Step 2 — Messungen**: enter the actual sight-distance measurements per quadrant
     (multiple measurement rows per quadrant are supported — take more than one if the
     terrain is irregular).
   - **Step 3 — Berechnungsergebnisse**: the wizard computes required vs. actual sight
     area (`sa_soll`/`sa_ist`) automatically from steps 1–2 — nothing to fill in, this is
     where you see whether the crossing passes.
   - **Step 4 — Nahe BÜ**: record nearby level crossings if relevant, or switch to
     "Variante B" (Lf7 + BÜ-Zusatzschild — reduced speed instead of full sight distance)
     if the calculated sight area doesn't pass and a speed restriction is the chosen
     mitigation instead.
   - **Step 5 — SVG-Daten**: generates the schematic diagram used in the BÜ-Pass PDF.
4. **Record traffic counts** (Verkehrszählung) on the crossing if you want the traffic-
   load category (used in some of the underlying formulas) computed from real counts
   rather than an assumed category.

## Reference

- **Formulas**: `sa_soll = (vZ/vS) × (d + lF + ds) × gradeFactor`,
  `K = (K1+K2+K3)/3`, `Ki = (M×0.5+PKW+LKW×2+Lkz×3.5)×1.1`
- **BÜ register** (Verzeichnis) shows every crossing's current sight status as a
  traffic-light indicator — sidebar → Infrastrukturmanagement → Bahnübergänge → Register.
- **PDFs**: BÜ-Verzeichnis (full register), BÜ-Pass (per crossing), Anlage 4-1, Anlage 14
  — all generated from the wizard's saved results, available from the crossing's page or
  the register.
