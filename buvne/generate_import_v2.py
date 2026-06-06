#!/usr/bin/env python3
"""
Generate SQL import v2 for Bahnübergänge Strecke 5840 (Passau - Freyung).

Changes vs v1 (generate_import.py):
  - Each BÜ gets its own inf_element of type level_crossing (id=16)
  - Signal elements (Lf6, Lf7, Lf7+BÜ, Pfeiftafel) get parent_id = BÜ element id
  - EAV attributes: road_type + technical_security on BÜ element; direction_validity + speed_kmh on signals
  - Sight results include lf7_current_speed_kmh and lf7_bue_current_speed_kmh (new fields)
  - lf7_bue_current_km derived from km_position ± 0.010
  - Sight measurements: d_m from Sperrstrecke columns S/T (not la), vst_kmh derived from la position
  - Quadrant side: QI+QIV = r.d.B. (sperr_rdb), QII+QIII = l.d.B. (sperr_ldb)
  - veÜ defaults to 50 km/h if ODS column empty (Trassierungsgeschwindigkeit)
  - braking_table_m = 400 (global default for all BÜ on line 5840)

Column mapping (0-based physical indices, pandas ODS read):
  2  = BÜ Nr.
  3  = Art des Weges
  4  = Privatweg marker ('Pr')
  5  = Bezeichnung
  6  = Lage km
  7  = Technische Sicherung
  8  = Lf 6 km (Richtung)
  9  = Lf 7 km (Richtung)
  10 = Bü 4 fern km (Richtung)          → bue4_far_current_km  (ri)
  11 = Bü 4 nah km (Richtung)           → bue4_near_current_km (ri)
  12 = VEÜ am BÜ Richtung [km/h]
  13 = VEÜ am BÜ Gegenrichtung [km/h]
  14 = Bü 4 nah km (Gegenrichtung)      → bue4_near_current_km (geri)
  15 = Bü 4 fern km (Gegenrichtung)     → bue4_far_current_km  (geri)
  16 = Lf 7 km (Gegenrichtung)
  17 = Lf 6 km (Gegenrichtung)
  18 = Sperrstrecke l.d.B. [m]          → d_m for QII/QIII
  19 = Sperrstrecke r.d.B. [m]          → d_m for QI/QIV
  20-24 = Sicht Quadrant I  (Ri rechts,  r.d.B.): @4m,@6m,@16m,@22m,@41m
  25-29 = Sicht Quadrant II (Ri links,   l.d.B.): @4m,@6m,@16m,@22m,@41m
  30-34 = Sicht Quadrant III(Geri rechts,l.d.B.): @4m,@6m,@16m,@22m,@41m
  35-39 = Sicht Quadrant IV (Geri links, r.d.B.): @4m,@6m,@16m,@22m,@41m
  40 = Grund der Unübersichtlichkeit
  41 = Kfz-Verkehr Kennzahl (1/2/3)
"""

import pandas as pd
import math
from datetime import datetime

ODS_FILE = '/media/daniel/Volume/Gewerbe/CODING/railsky-app/buvne/Sichtflächen BU ITB.ods'
OUTPUT_FILE = '/media/daniel/Volume/Gewerbe/CODING/railsky-app/buvne/import_5840_bue_v2.sql'
TENANT_ID = 2            # EVU Zehnhausen
LINE_CODE = '5840'
LINE_NAME = 'Passau - Freyung'
BRAKING_TABLE_M = 400    # Bremstafel global für Strecke 5840
DEFAULT_VEUE = 50        # Trassierungsgeschwindigkeit Default

ROAD_TYPE_MAP = {
    'gemeindestraße': 'gemeindestrasse',
    'staatstraße':    'landesstrasse',
    'staatsstraße':   'landesstrasse',
    'kreisstraße':    'kreisstrasse',
    'bundesstraße':   'bundesstrasse',
    'landesstraße':   'landesstrasse',
    'feldweg':        'feldweg',
    'fußweg':         'fussweg',
    'privatweg':      'privatweg',
}

TECH_MAP = {
    'bli hs': 'halbschranken',
    'bli':    'lzg',
    'vs mb':  'schranken',
    'vs mB':  'schranken',
    'usp':    'sonstige',
}

KFZ_MAP = {1: 'gering', 2: 'mittel', 3: 'hoch'}

# la-Positionen [m] und zugehörige vST [km/h] (inverse LA_TABLE aus InfBuVneCalculationService)
DISTANCES = [4, 6, 16, 22, 41]
LA_TO_VST = {4: 5, 6: 10, 16: 20, 22: 30, 41: 50}

QUADRANTS = ['I', 'II', 'III', 'IV']
QUAD_OFFSET = [20, 25, 30, 35]

# Quadrant → welche Sperrstrecke als d_m verwenden
# QI/QIV = r.d.B. → sperr_rdb; QII/QIII = l.d.B. → sperr_ldb
QUAD_SIDE = {'I': 'rdb', 'II': 'ldb', 'III': 'ldb', 'IV': 'rdb'}

# Für Berechungstyp aus Wegklasse
def calc_type(road_type):
    if road_type in ('privatweg', 'feldweg'):
        return 'privatweg'
    if road_type == 'fussweg':
        return 'fussweg'
    return 'strasse'


# ─── Hilfsroutinen ────────────────────────────────────────────────────────────

def isval(v):
    """True wenn nicht leer/NaN/Platzhalter."""
    if v is None:
        return False
    if isinstance(v, float) and math.isnan(v):
        return False
    s = str(v).strip()
    return s not in ('', 'nan', 'None', '-', 'n.n.', 'nicht notwendig, Sicht vorhanden')


def fval(v, default=None):
    if not isval(v):
        return default
    try:
        return float(str(v).strip().replace(',', '.'))
    except ValueError:
        return default


def ival(v, default=None):
    f = fval(v)
    return int(f) if f is not None else default


def sql_str(v):
    if v is None or (isinstance(v, float) and math.isnan(v)):
        return 'NULL'
    s = str(v).strip()
    if s in ('', 'nan', 'None', '-', 'n.n.'):
        return 'NULL'
    return "'" + s.replace("'", "''") + "'"


def km_sql(v):
    f = fval(v)
    return f'{f:.3f}' if f is not None else 'NULL'


def bool_sql(b):
    return 'true' if b else 'false'


# ─── Hauptprogramm ────────────────────────────────────────────────────────────

def main():
    df = pd.read_excel(ODS_FILE, sheet_name='Nachweis', header=None, engine='odf')
    print(f"Loaded ODS: {df.shape[0]} rows x {df.shape[1]} cols")

    crossings = []

    for r in range(7, len(df)):
        row = df.iloc[r]

        bue_nr_raw = row[2]
        if not isval(bue_nr_raw):
            continue
        try:
            bue_nr = int(float(str(bue_nr_raw)))
        except (ValueError, TypeError):
            continue
        if not (1 <= bue_nr <= 200):
            continue

        art_raw    = str(row[3]).strip() if isval(row[3]) else ''
        pr_marker  = str(row[4]).strip().lower() if isval(row[4]) else ''
        bezeichnung = str(row[5]).strip() if isval(row[5]) else None
        km_pos     = fval(row[6])
        tech_raw   = str(row[7]).strip() if isval(row[7]) else ''

        # --- road_type / is_private -----------------------------------------
        is_private = (pr_marker == 'pr')
        if is_private:
            road_type = 'privatweg'
        elif art_raw.lower() in ROAD_TYPE_MAP:
            road_type = ROAD_TYPE_MAP[art_raw.lower()]
        elif art_raw == '':
            road_type = 'sonstiger'
        else:
            road_type = ROAD_TYPE_MAP.get(art_raw.lower(), 'sonstiger')

        # --- technical_security ---------------------------------------------
        tech_key = tech_raw.lower().replace('  ', ' ').strip()
        tech_sec = TECH_MAP.get(tech_key, 'ntg')

        # --- Signal-Positionen und VEÜ ---------------------------------------
        lf6_ri       = fval(row[8])
        lf7_ri       = fval(row[9])
        bue4_far_ri  = fval(row[10])   # fern (vSt=50)
        bue4_near_ri = fval(row[11])   # nah  (vSt=10)
        veue_ri      = ival(row[12], DEFAULT_VEUE)
        veue_geri    = ival(row[13], DEFAULT_VEUE)
        bue4_near_geri = fval(row[14])  # nah  (vSt=10)
        bue4_far_geri  = fval(row[15])  # fern (vSt=50)
        lf7_geri     = fval(row[16])
        lf6_geri     = fval(row[17])

        # --- Sperrstrecken ---------------------------------------------------
        sperr_ldb = fval(row[18])
        sperr_rdb = fval(row[19])

        # --- Sichtmessungen je Quadrant (Istsicht) ---------------------------
        # d_m = Sperrstrecke (nicht la!), vst aus la-Position via LA_TO_VST
        sight_data = {}
        for qi, quad in enumerate(QUADRANTS):
            base   = QUAD_OFFSET[qi]
            d_side = QUAD_SIDE[quad]
            d_m    = sperr_rdb if d_side == 'rdb' else sperr_ldb
            rows   = []
            ri     = 0
            for di, dist in enumerate(DISTANCES):
                v = fval(row[base + di])
                if v is not None:
                    rows.append({
                        'row_index':          ri,
                        'd_m':                d_m,
                        'vst_kmh':            LA_TO_VST[dist],
                        'ia_m':               dist,   # la value (Abstand vom Andreaskreuz in m)
                        'sa_ist_current_m':   v,
                        'calc_type':          calc_type(road_type),
                    })
                    ri += 1
            sight_data[quad] = rows

        # --- Sonstige Felder -------------------------------------------------
        visibility_reason = str(row[40]).strip() if isval(row[40]) else None
        kfz_raw = fval(row[41])
        kfz_cat = KFZ_MAP.get(int(kfz_raw) if kfz_raw is not None else 0, None)

        crossings.append({
            'bue_nr':            bue_nr,
            'km_pos':            km_pos,
            'road_type':         road_type,
            'is_private':        is_private,
            'bezeichnung':       bezeichnung,
            'tech_sec':          tech_sec,
            'kfz_cat':           kfz_cat,
            'visibility_reason': visibility_reason,
            'lf6_ri':   lf6_ri,   'lf7_ri':   lf7_ri,
            'bue4_near_ri':  bue4_near_ri,  'bue4_far_ri':  bue4_far_ri,
            'veue_ri':   veue_ri,   'veue_geri':   veue_geri,
            'bue4_near_geri': bue4_near_geri, 'bue4_far_geri': bue4_far_geri,
            'lf7_geri':  lf7_geri,  'lf6_geri':  lf6_geri,
            'sperr_ldb': sperr_ldb, 'sperr_rdb': sperr_rdb,
            'sight_data': sight_data,
        })

    crossings.sort(key=lambda x: x['km_pos'] or 0)
    print(f"Crossings found: {len(crossings)}")

    now_str = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    out = []

    # ── Header ────────────────────────────────────────────────────────────────
    out.append('-- ================================================================')
    out.append('-- Import v2: Bahnübergänge Strecke 5840 (Passau - Freyung)')
    out.append(f'-- Tenant: EVU Zehnhausen (tenant_id={TENANT_ID})')
    out.append(f'-- Generated: {now_str}')
    out.append(f'-- Source: Sichtflächen BU ITB.ods / Nachweis')
    out.append(f'-- Crossings: {len(crossings)}')
    out.append('--')
    out.append('-- Neuerungen vs v1:')
    out.append('--   * inf_element (type=level_crossing) pro BÜ')
    out.append('--   * Signal-inf_elements mit parent_id = BÜ-Element')
    out.append('--   * EAV: road_type + technical_security auf BÜ-Element')
    out.append('--   * EAV: direction_validity + speed_kmh auf Signal-Elementen')
    out.append('--   * lf7_current_speed_kmh + lf7_bue_current_speed_kmh in sight_results')
    out.append('--   * d_m = Sperrstrecke (aus Spalte S/T), vst_kmh aus la-Position')
    out.append('-- ================================================================')
    out.append('')
    out.append('\\c railsky_evuzehnhausen')
    out.append('')

    # ── Strecke anlegen ───────────────────────────────────────────────────────
    out.append('-- Strecke 5840 anlegen (falls noch nicht vorhanden)')
    out.append(f"INSERT INTO inf_lines (code, name, description, is_active, created_at, updated_at)")
    out.append(f"VALUES ('{LINE_CODE}', '{LINE_NAME}', 'Eingleisige Nebenbahn, Passau Hbf – Freyung', true, NOW(), NOW())")
    out.append("ON CONFLICT (code) DO NOTHING;")
    out.append('')

    # ── Vorhandene BÜ-Daten löschen ──────────────────────────────────────────
    out.append('-- Vorhandene Daten löschen (Signal-Elemente, BÜ-Elemente, Kreuzungsdaten)')
    out.append("-- Signal-inf_elements (Lf6, Lf7, Lf7+BÜ, Pfeiftafeln)")
    out.append("DELETE FROM inf_elements")
    out.append("WHERE line_id = (SELECT id FROM inf_lines WHERE code = '5840')")
    out.append("  AND element_type_id IN (")
    out.append("      SELECT id FROM inf_element_types")
    out.append("      WHERE code IN ('lf6_sign','lf7_sign','lf7_bue_sign','whistle_board')")
    out.append("  );")
    out.append('')
    out.append("-- BÜ-inf_elements (nullOnDelete → inf_level_crossings.inf_element_id wird NULL)")
    out.append("DELETE FROM inf_elements")
    out.append("WHERE line_id = (SELECT id FROM inf_lines WHERE code = '5840')")
    out.append("  AND element_type_id = 16;")
    out.append('')
    out.append("-- Kreuzungsdatensätze (cascades: sight_results, measurements, signs, traffic_counts)")
    out.append("DELETE FROM inf_level_crossings")
    out.append("WHERE inf_line_id = (SELECT id FROM inf_lines WHERE code = '5840');")
    out.append('')

    # ── DO-Block ──────────────────────────────────────────────────────────────
    out.append('BEGIN;')
    out.append('')
    out.append('DO $$')
    out.append('DECLARE')
    out.append('    v_line_id              bigint;')
    out.append('    -- BÜ-Laufvariablen')
    out.append('    v_bue_elem_id          bigint;')
    out.append('    v_lc_id                bigint;')
    out.append('    v_sig_id               bigint;')
    out.append('    -- Element-Typ IDs')
    out.append('    v_lc_type_id           bigint := 16;')
    out.append('    v_lf6_type_id          bigint;')
    out.append('    v_lf7_type_id          bigint;')
    out.append('    v_lf7_bue_type_id      bigint;')
    out.append('    v_whistle_type_id      bigint;')
    out.append('    -- EAV-Attribut IDs (auf BÜ-Element)')
    out.append('    v_road_type_attr_id    bigint;')
    out.append('    v_tech_sec_attr_id     bigint;')
    out.append('    -- EAV-Attribut IDs (auf Signal-Elementen)')
    out.append('    v_dir_attr_lf6         bigint;')
    out.append('    v_dir_attr_lf7         bigint;')
    out.append('    v_dir_attr_lf7bue      bigint;')
    out.append('    v_dir_attr_whistle     bigint;')
    out.append('    v_spd_attr_lf6         bigint;')
    out.append('    v_spd_attr_lf7         bigint;')
    out.append('    v_spd_attr_lf7bue      bigint;')
    out.append('BEGIN')
    out.append('')
    out.append(f"    SELECT id INTO v_line_id FROM inf_lines WHERE code = '{LINE_CODE}';")
    out.append('')
    out.append('    -- Typ-Lookups')
    out.append("    SELECT id INTO v_lf6_type_id      FROM inf_element_types WHERE code = 'lf6_sign';")
    out.append("    SELECT id INTO v_lf7_type_id      FROM inf_element_types WHERE code = 'lf7_sign';")
    out.append("    SELECT id INTO v_lf7_bue_type_id  FROM inf_element_types WHERE code = 'lf7_bue_sign';")
    out.append("    SELECT id INTO v_whistle_type_id  FROM inf_element_types WHERE code = 'whistle_board';")
    out.append('')
    out.append('    -- EAV-Attribut-IDs für BÜ-Stammelement (element_type_id=16)')
    out.append("    SELECT id INTO v_road_type_attr_id FROM inf_element_type_attributes")
    out.append("        WHERE element_type_id = 16 AND attribute_code = 'road_type';")
    out.append("    SELECT id INTO v_tech_sec_attr_id FROM inf_element_type_attributes")
    out.append("        WHERE element_type_id = 16 AND attribute_code = 'technical_security';")
    out.append('')
    out.append('    -- EAV-Attribut-IDs für Signal-Elemente (direction_validity, speed_kmh)')
    out.append("    SELECT id INTO v_dir_attr_lf6    FROM inf_element_type_attributes WHERE element_type_id = v_lf6_type_id     AND attribute_code = 'direction_validity';")
    out.append("    SELECT id INTO v_dir_attr_lf7    FROM inf_element_type_attributes WHERE element_type_id = v_lf7_type_id     AND attribute_code = 'direction_validity';")
    out.append("    SELECT id INTO v_dir_attr_lf7bue FROM inf_element_type_attributes WHERE element_type_id = v_lf7_bue_type_id AND attribute_code = 'direction_validity';")
    out.append("    SELECT id INTO v_dir_attr_whistle FROM inf_element_type_attributes WHERE element_type_id = v_whistle_type_id AND attribute_code = 'direction_validity';")
    out.append("    SELECT id INTO v_spd_attr_lf6    FROM inf_element_type_attributes WHERE element_type_id = v_lf6_type_id     AND attribute_code = 'speed_kmh';")
    out.append("    SELECT id INTO v_spd_attr_lf7    FROM inf_element_type_attributes WHERE element_type_id = v_lf7_type_id     AND attribute_code = 'speed_kmh';")
    out.append("    SELECT id INTO v_spd_attr_lf7bue FROM inf_element_type_attributes WHERE element_type_id = v_lf7_bue_type_id AND attribute_code = 'speed_kmh';")
    out.append('')

    # ── Pro BÜ ────────────────────────────────────────────────────────────────
    for c in crossings:
        n           = c['bue_nr']
        km          = c['km_pos']
        km_f        = f'{km:.3f}' if km is not None else 'NULL'
        road_type   = c['road_type']
        tech_sec    = c['tech_sec']
        veue_ri     = c['veue_ri']
        veue_geri   = c['veue_geri']
        sperr_ldb   = c['sperr_ldb']
        sperr_rdb   = c['sperr_rdb']
        sperr_l_sql = f'{sperr_ldb:.1f}' if sperr_ldb is not None else 'NULL'
        sperr_r_sql = f'{sperr_rdb:.1f}' if sperr_rdb is not None else 'NULL'
        veue_ri_sql   = str(veue_ri)   if veue_ri   is not None else 'NULL'
        veue_geri_sql = str(veue_geri) if veue_geri is not None else 'NULL'
        kfz_sql     = sql_str(c['kfz_cat'])
        vis_sql     = sql_str(c['visibility_reason'])
        bez_sql     = sql_str(c['bezeichnung'])
        lf7_bue_ri_km   = f'{km - 0.010:.3f}' if km is not None and c['lf7_ri'] is not None else 'NULL'
        lf7_bue_geri_km = f'{km + 0.010:.3f}' if km is not None and c['lf7_geri'] is not None else 'NULL'

        out.append(f'    -- ── BÜ {n} ({c["bezeichnung"] or "–"}, km {km_f}) ──────────')
        out.append('')

        # Schritt 1: inf_element (level_crossing)
        bue_code = f'BUE_{n}_5840'
        bue_name = f'BÜ {n} km {km_f}'
        if c['bezeichnung']:
            bue_name += f' {c["bezeichnung"]}'

        out.append(f"    INSERT INTO inf_elements")
        out.append(f"        (line_id, element_type_id, code, name, km_from, km_to, state, created_at, updated_at)")
        out.append(f"    VALUES")
        out.append(f"        (v_line_id, v_lc_type_id, '{bue_code}', '{bue_name.replace(chr(39), chr(39)+chr(39))}',")
        out.append(f"         {km_f}, {km_f}, 'operational', NOW(), NOW())")
        out.append(f"    RETURNING id INTO v_bue_elem_id;")
        out.append('')

        # Schritt 2: EAV auf BÜ-Element
        out.append(f"    -- EAV: road_type = {road_type}")
        out.append(f"    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)")
        out.append(f"    VALUES (v_bue_elem_id, v_road_type_attr_id, '{road_type}', NOW(), NOW())")
        out.append(f"    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;")
        out.append('')
        out.append(f"    -- EAV: technical_security = {tech_sec}")
        out.append(f"    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)")
        out.append(f"    VALUES (v_bue_elem_id, v_tech_sec_attr_id, '{tech_sec}', NOW(), NOW())")
        out.append(f"    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;")
        out.append('')

        # Schritt 3: inf_level_crossings
        out.append(f"    INSERT INTO inf_level_crossings (")
        out.append(f"        tenant_id, inf_line_id, inf_element_id, bu_number, sort_order, designation,")
        out.append(f"        is_private_way, km_position,")
        out.append(f"        veue_ri_kmh, veue_geri_kmh,")
        out.append(f"        blocking_distance_ldb_m, blocking_distance_rdb_m,")
        out.append(f"        braking_table_m, traffic_load_category, visibility_reason,")
        out.append(f"        is_active, created_at, updated_at)")
        out.append(f"    VALUES (")
        out.append(f"        {TENANT_ID}, v_line_id, v_bue_elem_id, '{n}', {n}, {bez_sql},")
        out.append(f"        {bool_sql(c['is_private'])}, {km_f},")
        out.append(f"        {veue_ri_sql}, {veue_geri_sql},")
        out.append(f"        {sperr_l_sql}, {sperr_r_sql},")
        out.append(f"        {BRAKING_TABLE_M}, {kfz_sql}, {vis_sql},")
        out.append(f"        true, NOW(), NOW())")
        out.append(f"    RETURNING id INTO v_lc_id;")
        out.append('')

        # Schritt 4: sight_results Richtung
        out.append(f"    INSERT INTO inf_level_crossing_sight_results (")
        out.append(f"        inf_level_crossing_id, direction,")
        out.append(f"        veue_current_kmh,")
        out.append(f"        lf6_current_km, lf6_current_speed_kmh,")
        out.append(f"        lf7_current_km, lf7_current_speed_kmh,")
        out.append(f"        lf7_bue_current_km, lf7_bue_current_speed_kmh,")
        out.append(f"        bue4_near_current_km, bue4_far_current_km,")
        out.append(f"        created_at, updated_at)")
        out.append(f"    VALUES (")
        out.append(f"        v_lc_id, 'ri',")
        out.append(f"        {veue_ri_sql},")
        out.append(f"        {km_sql(c['lf6_ri'])}, {veue_ri_sql},")
        out.append(f"        {km_sql(c['lf7_ri'])}, {veue_ri_sql},")
        out.append(f"        {lf7_bue_ri_km}, {DEFAULT_VEUE},")
        out.append(f"        {km_sql(c['bue4_near_ri'])}, {km_sql(c['bue4_far_ri'])},")
        out.append(f"        NOW(), NOW())")
        out.append(f"    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET")
        out.append(f"        veue_current_kmh = EXCLUDED.veue_current_kmh,")
        out.append(f"        lf6_current_km = EXCLUDED.lf6_current_km,")
        out.append(f"        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,")
        out.append(f"        lf7_current_km = EXCLUDED.lf7_current_km,")
        out.append(f"        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,")
        out.append(f"        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,")
        out.append(f"        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,")
        out.append(f"        bue4_near_current_km = EXCLUDED.bue4_near_current_km,")
        out.append(f"        bue4_far_current_km = EXCLUDED.bue4_far_current_km;")
        out.append('')

        out.append(f"    INSERT INTO inf_level_crossing_sight_results (")
        out.append(f"        inf_level_crossing_id, direction,")
        out.append(f"        veue_current_kmh,")
        out.append(f"        lf6_current_km, lf6_current_speed_kmh,")
        out.append(f"        lf7_current_km, lf7_current_speed_kmh,")
        out.append(f"        lf7_bue_current_km, lf7_bue_current_speed_kmh,")
        out.append(f"        bue4_near_current_km, bue4_far_current_km,")
        out.append(f"        created_at, updated_at)")
        out.append(f"    VALUES (")
        out.append(f"        v_lc_id, 'geri',")
        out.append(f"        {veue_geri_sql},")
        out.append(f"        {km_sql(c['lf6_geri'])}, {veue_geri_sql},")
        out.append(f"        {km_sql(c['lf7_geri'])}, {veue_geri_sql},")
        out.append(f"        {lf7_bue_geri_km}, {DEFAULT_VEUE},")
        out.append(f"        {km_sql(c['bue4_near_geri'])}, {km_sql(c['bue4_far_geri'])},")
        out.append(f"        NOW(), NOW())")
        out.append(f"    ON CONFLICT (inf_level_crossing_id, direction) DO UPDATE SET")
        out.append(f"        veue_current_kmh = EXCLUDED.veue_current_kmh,")
        out.append(f"        lf6_current_km = EXCLUDED.lf6_current_km,")
        out.append(f"        lf6_current_speed_kmh = EXCLUDED.lf6_current_speed_kmh,")
        out.append(f"        lf7_current_km = EXCLUDED.lf7_current_km,")
        out.append(f"        lf7_current_speed_kmh = EXCLUDED.lf7_current_speed_kmh,")
        out.append(f"        lf7_bue_current_km = EXCLUDED.lf7_bue_current_km,")
        out.append(f"        lf7_bue_current_speed_kmh = EXCLUDED.lf7_bue_current_speed_kmh,")
        out.append(f"        bue4_near_current_km = EXCLUDED.bue4_near_current_km,")
        out.append(f"        bue4_far_current_km = EXCLUDED.bue4_far_current_km;")
        out.append('')

        # Schritt 5: sight_measurements
        for quad in QUADRANTS:
            rows = c['sight_data'].get(quad, [])
            for m in rows:
                d_sql  = f'{m["d_m"]:.1f}' if m['d_m'] is not None else 'NULL'
                sa_sql = f'{m["sa_ist_current_m"]:.1f}'
                out.append(f"    INSERT INTO inf_level_crossing_sight_measurements")
                out.append(f"        (inf_level_crossing_id, quadrant, row_index, d_m, vst_kmh, ia_m,")
                out.append(f"         sa_ist_current_m, calculation_type, created_at, updated_at)")
                out.append(f"    VALUES (v_lc_id, '{quad}', {m['row_index']}, {d_sql}, {m['vst_kmh']}, {m['ia_m']:.1f},")
                out.append(f"            {sa_sql}, '{m['calc_type']}', NOW(), NOW());")
            if rows:
                out.append('')

        # Schritt 6: Signal-inf_elements
        def insert_signal(code, type_var, km_val, direction, dir_attr_var, spd_attr_var, speed_val):
            """Erzeugt INSERT für ein Signal-Element und seine EAV-Attribute."""
            if km_val is None:
                return
            km_f2 = f'{km_val:.3f}'
            direction_str = 'normal' if direction == 'ri' else 'reverse'
            out.append(f"    -- Signal {code} ({direction})")
            out.append(f"    INSERT INTO inf_elements")
            out.append(f"        (line_id, element_type_id, parent_id, code, name, km_from, km_to, state, created_at, updated_at)")
            out.append(f"    VALUES")
            out.append(f"        (v_line_id, {type_var}, v_bue_elem_id, '{code}', '{code}',")
            out.append(f"         {km_f2}, {km_f2}, 'operational', NOW(), NOW())")
            out.append(f"    RETURNING id INTO v_sig_id;")
            out.append(f"    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_string, created_at, updated_at)")
            out.append(f"    VALUES (v_sig_id, {dir_attr_var}, '{direction_str}', NOW(), NOW())")
            out.append(f"    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_string = EXCLUDED.value_string;")
            if speed_val is not None and spd_attr_var is not None:
                out.append(f"    INSERT INTO inf_element_attribute_values (element_id, attribute_id, value_integer, created_at, updated_at)")
                out.append(f"    VALUES (v_sig_id, {spd_attr_var}, {speed_val}, NOW(), NOW())")
                out.append(f"    ON CONFLICT (element_id, attribute_id) DO UPDATE SET value_integer = EXCLUDED.value_integer;")
            out.append('')

        # Richtung
        insert_signal(f'LF6_RI_BUE{n}',     'v_lf6_type_id',     c['lf6_ri'],        'ri',   'v_dir_attr_lf6',    'v_spd_attr_lf6',    veue_ri)
        insert_signal(f'LF7_RI_BUE{n}',     'v_lf7_type_id',     c['lf7_ri'],        'ri',   'v_dir_attr_lf7',    'v_spd_attr_lf7',    veue_ri)
        lf7_bue_ri_f = (km - 0.010) if km is not None and c['lf7_ri'] is not None else None
        insert_signal(f'LF7NAH_RI_BUE{n}',  'v_lf7_bue_type_id', lf7_bue_ri_f,      'ri',   'v_dir_attr_lf7bue', 'v_spd_attr_lf7bue', DEFAULT_VEUE)
        insert_signal(f'BUE4F_RI_BUE{n}',   'v_whistle_type_id', c['bue4_far_ri'],  'ri',   'v_dir_attr_whistle', None,               None)
        insert_signal(f'BUE4N_RI_BUE{n}',   'v_whistle_type_id', c['bue4_near_ri'], 'ri',   'v_dir_attr_whistle', None,               None)

        # Gegenrichtung
        insert_signal(f'LF6_GERI_BUE{n}',   'v_lf6_type_id',     c['lf6_geri'],      'geri', 'v_dir_attr_lf6',    'v_spd_attr_lf6',    veue_geri)
        insert_signal(f'LF7_GERI_BUE{n}',   'v_lf7_type_id',     c['lf7_geri'],      'geri', 'v_dir_attr_lf7',    'v_spd_attr_lf7',    veue_geri)
        lf7_bue_geri_f = (km + 0.010) if km is not None and c['lf7_geri'] is not None else None
        insert_signal(f'LF7NAH_GERI_BUE{n}','v_lf7_bue_type_id', lf7_bue_geri_f,    'geri', 'v_dir_attr_lf7bue', 'v_spd_attr_lf7bue', DEFAULT_VEUE)
        insert_signal(f'BUE4F_GERI_BUE{n}', 'v_whistle_type_id', c['bue4_far_geri'], 'geri', 'v_dir_attr_whistle', None,               None)
        insert_signal(f'BUE4N_GERI_BUE{n}', 'v_whistle_type_id', c['bue4_near_geri'],'geri', 'v_dir_attr_whistle', None,               None)

    out.append('END $$;')
    out.append('')
    out.append('COMMIT;')
    out.append('')
    out.append(f'-- Import v2 complete: {len(crossings)} Bahnübergänge auf Strecke {LINE_CODE}')
    out.append('')

    with open(OUTPUT_FILE, 'w', encoding='utf-8') as f:
        f.write('\n'.join(out))

    print(f"Written: {OUTPUT_FILE}")

    has_lf6  = sum(1 for c in crossings if c['lf6_ri'])
    has_lf7  = sum(1 for c in crossings if c['lf7_ri'])
    has_bue4 = sum(1 for c in crossings if c['bue4_near_ri'])
    has_veue_custom = sum(1 for c in crossings if c['veue_ri'] != DEFAULT_VEUE or c['veue_geri'] != DEFAULT_VEUE)
    has_sight = sum(1 for c in crossings if any(c['sight_data'].get(q) for q in QUADRANTS))
    print(f"  mit Lf6:              {has_lf6}")
    print(f"  mit Lf7:              {has_lf7}")
    print(f"  mit Bü4-Positionen:   {has_bue4}")
    print(f"  mit abw. VEÜ:         {has_veue_custom}")
    print(f"  mit Sichtweiten:      {has_sight}")


if __name__ == '__main__':
    main()
