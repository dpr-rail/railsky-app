#!/usr/bin/env python3
"""
Generate SQL import file for Bahnübergänge Strecke 5840 (Passau - Freyung)
Target: railsky_evuzehnhausen (tenant_id=2)
Source: Sichtflächen BU ITB.ods, Sheet "Nachweis"

Column mapping (0-based):
  2  = BÜ Nr.
  3  = Art des Weges
  4  = Privatweg marker ('Pr')
  5  = Bezeichnung
  6  = Lage km
  7  = Technische Sicherung
  8  = Lf6 Richtung km
  9  = Lf7 Richtung km
  10 = Bü4 near Richtung km
  11 = Bü4 far Richtung km
  12 = VEÜ Ri km/h
  13 = VEÜ Geri km/h
  14 = Bü4 near Gegenrichtung km
  15 = Bü4 far Gegenrichtung km
  16 = Lf7 Gegenrichtung km
  17 = Lf6 Gegenrichtung km
  18 = Sperrstrecke l.d.B. [m]
  19 = Sperrstrecke r.d.B. [m]
  20-24 = Sicht Quadrant I  (Ri rechts):  @4m,@6m,@16m,@22m,@41m
  25-29 = Sicht Quadrant II (Ri links):   @4m,@6m,@16m,@22m,@41m
  30-34 = Sicht Quadrant III(Geri rechts):@4m,@6m,@16m,@22m,@41m
  35-39 = Sicht Quadrant IV (Geri links): @4m,@6m,@16m,@22m,@41m
  40 = Grund der Unübersichtlichkeiten
  41 = Kfz-Verkehr Kennzahl (1/2/3)
  42 = Bild 201 r.d.B.   43 = Bild 201 l.d.B.
  44 = Bild 150/151 r.d.B. 45 = Bild 150/151 l.d.B.
  46 = Bild 276 r.d.B.   47 = Bild 276 l.d.B.
  48 = Bild 274 r.d.B.   49 = Bild 274 l.d.B.
  50 = Sonstige r.d.B.   51 = Sonstige l.d.B.
  52 = Warnbaken 75m (einstr.)
  53 = Warnbaken 125m (zweistr.)
  54 = Warnbaken 175m (dreistr.)
"""

import pandas as pd
import math
from datetime import datetime

ODS_FILE = '/media/daniel/Volume/Gewerbe/CODING/railsky-app/buvne/Sichtflächen BU ITB.ods'
OUTPUT_FILE = '/media/daniel/Volume/Gewerbe/CODING/railsky-app/buvne/import_5840_bue.sql'
TENANT_ID = 2
LINE_CODE = '5840'
LINE_NAME = 'Passau - Freyung'

ROAD_TYPE_MAP = {
    'gemeindestraße': 'gemeindestrasse',
    'staatstraße': 'landesstrasse',
    'staatsstraße': 'landesstrasse',
    'kreisstraße': 'kreisstrasse',
    'bundesstraße': 'bundesstrasse',
    'landesstraße': 'landesstrasse',
    'feldweg': 'feldweg',
    'fußweg': 'fussweg',
    'privatweg': 'privatweg',
}

TECH_MAP = {
    'bli hs': 'halbschranken',
    'bli': 'lzg',
    'vs mb': 'schranken',
    'vs mb': 'schranken',
    'usp': 'sonstige',
}

KFZ_MAP = {1: 'gering', 2: 'mittel', 3: 'hoch'}

DISTANCES = [4, 6, 16, 22, 41]
QUADRANTS = ['I', 'II', 'III', 'IV']
QUAD_OFFSET = [20, 25, 30, 35]


def isval(v):
    """True if value is non-empty (string or number, not NaN/None/placeholder)."""
    if v is None:
        return False
    if isinstance(v, float) and math.isnan(v):
        return False
    s = str(v).strip()
    return s not in ('', 'nan', 'None', '-', 'n.n.', 'nicht notwendig, Sicht vorhanden')


def fval(v, default=None):
    """Parse numeric value, handling German comma notation."""
    if not isval(v):
        return default
    try:
        return float(str(v).strip().replace(',', '.'))
    except ValueError:
        return default


def ival(v, default=None):
    """Parse integer value."""
    f = fval(v)
    return int(f) if f is not None else default


def sql_str(v):
    if v is None or (isinstance(v, float) and math.isnan(v)):
        return 'NULL'
    s = str(v).strip()
    if s in ('', 'nan', 'None', '-', 'n.n.'):
        return 'NULL'
    return "'" + s.replace("'", "''") + "'"


def sql_num(v):
    f = fval(v)
    return str(f) if f is not None else 'NULL'


def sql_int(v):
    i = ival(v)
    return str(i) if i is not None else 'NULL'


def km_sql(v):
    """Format km value for SQL (3 decimal places)."""
    f = fval(v)
    if f is None:
        return 'NULL'
    return f'{f:.3f}'


def main():
    df = pd.read_excel(ODS_FILE, sheet_name='Nachweis', header=None, engine='odf')
    print(f"Loaded ODS: {df.shape[0]} rows x {df.shape[1]} cols")

    crossings = []

    for r in range(7, len(df)):
        row = df.iloc[r]

        # BÜ Nr (col2)
        bue_nr_raw = row[2]
        if not isval(bue_nr_raw):
            continue
        try:
            bue_nr = int(float(str(bue_nr_raw)))
        except (ValueError, TypeError):
            continue
        if not (1 <= bue_nr <= 200):
            continue

        art_raw = str(row[3]).strip() if isval(row[3]) else ''
        pr_marker = str(row[4]).strip().lower() if isval(row[4]) else ''
        bezeichnung = str(row[5]).strip() if isval(row[5]) else None
        km_pos = fval(row[6])
        tech_raw = str(row[7]).strip() if isval(row[7]) else ''

        # Road type
        is_private = (pr_marker == 'pr')
        if is_private:
            road_type = 'privatweg'
        elif art_raw.lower() in ROAD_TYPE_MAP:
            road_type = ROAD_TYPE_MAP[art_raw.lower()]
        elif art_raw == '':
            road_type = 'sonstiger'
        else:
            road_type = ROAD_TYPE_MAP.get(art_raw.lower(), 'sonstiger')

        # Technical security
        tech_key = tech_raw.lower().replace('  ', ' ').strip()
        tech_sec = TECH_MAP.get(tech_key, 'ntg')

        # Traffic load
        kfz_raw = fval(row[41])
        kfz_cat = KFZ_MAP.get(int(kfz_raw) if kfz_raw else 1, 'gering')

        # Visibility reason
        visibility_reason = str(row[40]).strip() if isval(row[40]) else None

        # Signal positions and VEÜ speeds
        lf6_ri = fval(row[8])
        lf7_ri = fval(row[9])
        bue4_near_ri = fval(row[10])
        bue4_far_ri = fval(row[11])
        veue_ri = ival(row[12])
        veue_geri = ival(row[13])
        bue4_near_geri = fval(row[14])
        bue4_far_geri = fval(row[15])
        lf7_geri_raw = row[16]
        lf6_geri_raw = row[17]
        lf7_geri = fval(lf7_geri_raw)  # 'n.n.' → None
        lf6_geri = fval(lf6_geri_raw)

        # Blocking distances
        sperr_ldb = fval(row[18])
        sperr_rdb = fval(row[19])

        # Sight measurements per quadrant
        # col[q_base+0]: @4m (Soll for Privatweg/Feldweg, or missing for Gemeindestraße)
        # col[q_base+1]: @6m (Ist measured)
        # col[q_base+2]: @16m
        # col[q_base+3]: @22m
        # col[q_base+4]: @41m
        sight_data = {}
        for qi, quad in enumerate(QUADRANTS):
            base = QUAD_OFFSET[qi]
            quad_rows = []
            for di, dist in enumerate(DISTANCES):
                v = fval(row[base + di])
                if v is not None:
                    # col at d=4m: treat as sa_soll_m (Sollwert); others as sa_ist_current_m
                    if di == 0:
                        quad_rows.append({'d_m': dist, 'sa_soll_m': v, 'sa_ist_current_m': None})
                    else:
                        quad_rows.append({'d_m': dist, 'sa_soll_m': None, 'sa_ist_current_m': v})
            sight_data[quad] = quad_rows

        # Signs (StVO)
        signs = []
        sign_cols = [
            ('bild_201',   42, 43),
            ('bild_150',   44, 45),
            ('bild_276',   46, 47),
            ('bild_274',   48, 49),
            ('sonstige',   50, 51),
        ]
        for sign_type, col_r, col_l in sign_cols:
            cnt_r = ival(row[col_r], 0) if df.shape[1] > col_r else 0
            cnt_l = ival(row[col_l], 0) if df.shape[1] > col_l else 0
            if cnt_r or cnt_l:
                signs.append({'type': sign_type, 'rdb': cnt_r or 0, 'ldb': cnt_l or 0})

        # Warnbaken
        wb_75  = ival(row[52], 0) if df.shape[1] > 52 else 0
        wb_125 = ival(row[53], 0) if df.shape[1] > 53 else 0
        wb_175 = ival(row[54], 0) if df.shape[1] > 54 else 0
        if wb_75:
            signs.append({'type': 'warnbake_einstr',  'rdb': wb_75,  'ldb': 0})
        if wb_125:
            signs.append({'type': 'warnbake_zweistr', 'rdb': wb_125, 'ldb': 0})
        if wb_175:
            signs.append({'type': 'warnbake_dreistr', 'rdb': wb_175, 'ldb': 0})

        crossings.append({
            'bue_nr': bue_nr,
            'km_pos': km_pos,
            'road_type': road_type,
            'is_private': is_private,
            'bezeichnung': bezeichnung,
            'tech_sec': tech_sec,
            'kfz_cat': kfz_cat,
            'visibility_reason': visibility_reason,
            'lf6_ri': lf6_ri, 'lf7_ri': lf7_ri,
            'bue4_near_ri': bue4_near_ri, 'bue4_far_ri': bue4_far_ri,
            'veue_ri': veue_ri,
            'veue_geri': veue_geri,
            'bue4_near_geri': bue4_near_geri, 'bue4_far_geri': bue4_far_geri,
            'lf7_geri': lf7_geri, 'lf6_geri': lf6_geri,
            'sperr_ldb': sperr_ldb, 'sperr_rdb': sperr_rdb,
            'sight_data': sight_data,
            'signs': signs,
        })

    crossings.sort(key=lambda x: x['km_pos'] or 0)
    print(f"Crossings: {len(crossings)}")

    now = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    out = []
    out.append('-- ============================================================')
    out.append('-- SQL Import: Bahnübergänge Strecke 5840 (Passau - Freyung)')
    out.append(f'-- Tenant: EVU Zehnhausen (tenant_id={TENANT_ID})')
    out.append(f'-- Generated: {now}')
    out.append(f'-- Source: Sichtflächen BU ITB.ods / Nachweis-Sheet')
    out.append(f'-- Crossings: {len(crossings)}')
    out.append('-- ============================================================')
    out.append('')
    out.append('\\c railsky_evuzehnhausen')
    out.append('')
    out.append('BEGIN;')
    out.append('')

    # 1. inf_lines
    out.append('-- 1. Strecke 5840 anlegen')
    out.append('INSERT INTO inf_lines (code, name, description, is_active, created_at, updated_at)')
    out.append(f"VALUES ('{LINE_CODE}', '{LINE_NAME}', 'Eingleisige Nebenbahn, Passau Hbf - Freyung', true, NOW(), NOW())")
    out.append("ON CONFLICT (code) DO NOTHING;")
    out.append('')

    out.append('DO $$')
    out.append('DECLARE')
    out.append('    v_line_id bigint;')
    out.append('    v_bue_id  bigint;')
    out.append('BEGIN')
    out.append(f"    SELECT id INTO v_line_id FROM inf_lines WHERE code = '{LINE_CODE}';")
    out.append('')

    # 2. inf_level_crossings
    out.append('    -- 2. Bahnübergänge')
    for i, c in enumerate(crossings):
        sort_order = i + 1
        sperr_l = f'{c["sperr_ldb"]:.1f}' if c['sperr_ldb'] is not None else 'NULL'
        sperr_r = f'{c["sperr_rdb"]:.1f}' if c['sperr_rdb'] is not None else 'NULL'
        out.append(f"    INSERT INTO inf_level_crossings (")
        out.append(f"        tenant_id, inf_line_id, bu_number, sort_order, designation,")
        out.append(f"        road_type, is_private_way, km_position, technical_security,")
        out.append(f"        traffic_load_category, visibility_reason,")
        out.append(f"        blocking_distance_ldb_m, blocking_distance_rdb_m,")
        out.append(f"        is_active, created_at, updated_at)")
        out.append(f"    VALUES (")
        out.append(f"        {TENANT_ID}, v_line_id, {sql_str(str(c['bue_nr']))}, {sort_order}, {sql_str(c['bezeichnung'])},")
        out.append(f"        '{c['road_type']}', {'true' if c['is_private'] else 'false'}, {km_sql(c['km_pos'])}, '{c['tech_sec']}',")
        out.append(f"        '{c['kfz_cat']}', {sql_str(c['visibility_reason'])},")
        out.append(f"        {sperr_l}, {sperr_r},")
        out.append(f"        true, NOW(), NOW())")
        out.append(f"    RETURNING id INTO v_bue_id;")
        out.append('')

        # 3a. sight results ri
        ri_vals = []
        ri_vals.append(f"veue_current_kmh = {sql_int(c['veue_ri'])}" if c['veue_ri'] else None)
        ri_vals.append(f"lf6_current_km = {km_sql(c['lf6_ri'])}" if c['lf6_ri'] else None)
        ri_vals.append(f"lf7_current_km = {km_sql(c['lf7_ri'])}" if c['lf7_ri'] else None)
        ri_vals.append(f"bue4_near_current_km = {km_sql(c['bue4_near_ri'])}" if c['bue4_near_ri'] else None)
        ri_vals.append(f"bue4_far_current_km = {km_sql(c['bue4_far_ri'])}" if c['bue4_far_ri'] else None)
        ri_vals = [v for v in ri_vals if v]

        geri_vals = []
        geri_vals.append(f"veue_current_kmh = {sql_int(c['veue_geri'])}" if c['veue_geri'] else None)
        geri_vals.append(f"lf6_current_km = {km_sql(c['lf6_geri'])}" if c['lf6_geri'] else None)
        geri_vals.append(f"lf7_current_km = {km_sql(c['lf7_geri'])}" if c['lf7_geri'] else None)
        geri_vals.append(f"bue4_near_current_km = {km_sql(c['bue4_near_geri'])}" if c['bue4_near_geri'] else None)
        geri_vals.append(f"bue4_far_current_km = {km_sql(c['bue4_far_geri'])}" if c['bue4_far_geri'] else None)
        geri_vals = [v for v in geri_vals if v]

        ri_set = (', '.join(ri_vals)) if ri_vals else None
        geri_set = (', '.join(geri_vals)) if geri_vals else None

        out.append(f"    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)")
        out.append(f"    VALUES (v_bue_id, 'ri', NOW(), NOW())")
        out.append(f"    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;")
        if ri_set:
            out.append(f"    UPDATE inf_level_crossing_sight_results SET {ri_set}")
            out.append(f"    WHERE inf_level_crossing_id = v_bue_id AND direction = 'ri';")
        out.append('')

        out.append(f"    INSERT INTO inf_level_crossing_sight_results (inf_level_crossing_id, direction, created_at, updated_at)")
        out.append(f"    VALUES (v_bue_id, 'geri', NOW(), NOW())")
        out.append(f"    ON CONFLICT (inf_level_crossing_id, direction) DO NOTHING;")
        if geri_set:
            out.append(f"    UPDATE inf_level_crossing_sight_results SET {geri_set}")
            out.append(f"    WHERE inf_level_crossing_id = v_bue_id AND direction = 'geri';")
        out.append('')

        # 3b. sight measurements
        for quad in QUADRANTS:
            rows = c['sight_data'].get(quad, [])
            for m in rows:
                soll = f'{m["sa_soll_m"]:.1f}' if m['sa_soll_m'] is not None else 'NULL'
                ist  = f'{m["sa_ist_current_m"]:.1f}' if m['sa_ist_current_m'] is not None else 'NULL'
                out.append(f"    INSERT INTO inf_level_crossing_sight_measurements")
                out.append(f"        (inf_level_crossing_id, quadrant, row_index, d_m, sa_soll_m, sa_ist_current_m, created_at, updated_at)")
                out.append(f"    VALUES (v_bue_id, '{quad}', 0, {m['d_m']}, {soll}, {ist}, NOW(), NOW());")
            if rows:
                out.append('')

        # 3c. signs
        for s in c['signs']:
            out.append(f"    INSERT INTO inf_level_crossing_signs")
            out.append(f"        (inf_level_crossing_id, sign_type, count_rdb, count_ldb, created_at, updated_at)")
            out.append(f"    VALUES (v_bue_id, '{s['type']}', {s['rdb']}, {s['ldb']}, NOW(), NOW());")
        if c['signs']:
            out.append('')

    out.append('END $$;')
    out.append('')
    out.append('COMMIT;')
    out.append('')
    out.append(f'-- Import complete: {len(crossings)} Bahnübergänge auf Strecke {LINE_CODE}')
    out.append('')

    with open(OUTPUT_FILE, 'w', encoding='utf-8') as f:
        f.write('\n'.join(out))

    print(f"Written: {OUTPUT_FILE}")

    # Summary
    has_veue = sum(1 for c in crossings if c['veue_ri'] or c['veue_geri'])
    has_lf = sum(1 for c in crossings if c['lf6_ri'] or c['lf7_ri'])
    has_bue4 = sum(1 for c in crossings if c['bue4_near_ri'])
    has_sperr = sum(1 for c in crossings if c['sperr_ldb'])
    has_sight = sum(1 for c in crossings if any(c['sight_data'].get(q) for q in QUADRANTS))
    print(f"  with VEÜ speeds:      {has_veue}")
    print(f"  with Lf6/Lf7 km:      {has_lf}")
    print(f"  with Bü4 positions:   {has_bue4}")
    print(f"  with Sperrstrecken:   {has_sperr}")
    print(f"  with Sichtweiten:     {has_sight}")


if __name__ == '__main__':
    main()
