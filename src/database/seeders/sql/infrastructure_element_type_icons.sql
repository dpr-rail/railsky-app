-- SVG Icons für Infrastruktur-Elementtypen
-- Basierend auf deutschen Eisenbahn-Symbolen
-- Für Nutzung in inf_element_types.symbol_map_svg

-- ============================================
-- SIGNALE
-- ============================================

-- Hauptsignal (Hp) - Rot/Grün/Gelb Lichtsignal
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 24 40" xmlns="http://www.w3.org/2000/svg">
    <rect x="8" y="0" width="8" height="40" fill="#333" rx="1"/>
    <circle cx="12" cy="8" r="5" fill="#e00000"/>
    <circle cx="12" cy="20" r="5" fill="#00aa00"/>
    <circle cx="12" cy="32" r="5" fill="#ffcc00"/>
</svg>' WHERE code = 'main_signal';

-- Vorsignal (Vr) - Gelbe Doppellampe
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 30 36" xmlns="http://www.w3.org/2000/svg">
    <rect x="11" y="12" width="8" height="24" fill="#333" rx="1"/>
    <circle cx="8" cy="8" r="6" fill="#ffcc00" stroke="#333" stroke-width="1"/>
    <circle cx="22" cy="8" r="6" fill="#ffcc00" stroke="#333" stroke-width="1"/>
</svg>' WHERE code = 'distant_signal';

-- Rangiersignal (Ra) - Weißes Signal
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 20 32" xmlns="http://www.w3.org/2000/svg">
    <rect x="7" y="8" width="6" height="24" fill="#333" rx="1"/>
    <circle cx="10" cy="6" r="5" fill="#fff" stroke="#333" stroke-width="1"/>
    <circle cx="10" cy="6" r="2" fill="#333"/>
</svg>' WHERE code = 'shunting_signal';

-- Sonstiges Signal
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 20 28" xmlns="http://www.w3.org/2000/svg">
    <rect x="6" y="8" width="8" height="20" fill="#333" rx="1"/>
    <circle cx="10" cy="14" r="4" fill="#fff" stroke="#333" stroke-width="1"/>
    <text x="10" y="17" text-anchor="middle" font-size="8" fill="#333">?</text>
</svg>' WHERE code = 'other_signal';

-- Signaltechnik (Kategorie)
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 24 32" xmlns="http://www.w3.org/2000/svg">
    <rect x="6" y="8" width="12" height="24" fill="#333" rx="2"/>
    <circle cx="12" cy="14" r="4" fill="#e00000"/>
    <circle cx="12" cy="26" r="4" fill="#00aa00"/>
    <rect x="10" y="0" width="4" height="8" fill="#666"/>
</svg>' WHERE code = 'signaling';

-- Geschwindigkeitstafel (Lf7)
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 24 32" xmlns="http://www.w3.org/2000/svg">
    <polygon points="12,0 24,8 24,24 12,32 0,24 0,8" fill="#fff" stroke="#333" stroke-width="2"/>
    <text x="12" y="20" text-anchor="middle" font-size="12" font-weight="bold" fill="#333">80</text>
</svg>' WHERE code = 'speed_sign';

-- Pfeiftafel (Bü)
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 20 28" xmlns="http://www.w3.org/2000/svg">
    <rect x="8" y="12" width="4" height="16" fill="#333"/>
    <polygon points="10,0 20,12 0,12" fill="#fff" stroke="#333" stroke-width="2"/>
</svg>' WHERE code = 'whistle_board';

-- Kilometertafel
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 28 20" xmlns="http://www.w3.org/2000/svg">
    <rect x="0" y="0" width="28" height="20" fill="#fff" stroke="#333" stroke-width="2" rx="2"/>
    <text x="14" y="14" text-anchor="middle" font-size="10" font-weight="bold" fill="#333">km</text>
</svg>' WHERE code = 'milepost';

-- ============================================
-- GLEISANLAGEN
-- ============================================

-- Weiche
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 40 24" xmlns="http://www.w3.org/2000/svg">
    <line x1="0" y1="12" x2="40" y2="12" stroke="#333" stroke-width="3"/>
    <line x1="20" y1="12" x2="38" y2="4" stroke="#333" stroke-width="3"/>
    <circle cx="20" cy="12" r="4" fill="#fff" stroke="#333" stroke-width="2"/>
</svg>' WHERE code = 'switch';

-- Kreuzung
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
    <line x1="0" y1="16" x2="32" y2="16" stroke="#333" stroke-width="3"/>
    <line x1="16" y1="0" x2="16" y2="32" stroke="#333" stroke-width="3"/>
    <circle cx="16" cy="16" r="4" fill="#fff" stroke="#333" stroke-width="2"/>
</svg>' WHERE code = 'crossing';

-- Prellbock
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 24 20" xmlns="http://www.w3.org/2000/svg">
    <rect x="2" y="4" width="4" height="12" fill="#cc0000"/>
    <line x1="6" y1="10" x2="22" y2="10" stroke="#333" stroke-width="3"/>
    <line x1="2" y1="4" x2="2" y2="16" stroke="#333" stroke-width="2"/>
</svg>' WHERE code = 'buffer_stop';

-- Gleis/Strecke
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 48 12" xmlns="http://www.w3.org/2000/svg">
    <line x1="0" y1="2" x2="48" y2="2" stroke="#333" stroke-width="2"/>
    <line x1="0" y1="10" x2="48" y2="10" stroke="#333" stroke-width="2"/>
    <line x1="4" y1="0" x2="4" y2="12" stroke="#8B4513" stroke-width="2"/>
    <line x1="12" y1="0" x2="12" y2="12" stroke="#8B4513" stroke-width="2"/>
    <line x1="20" y1="0" x2="20" y2="12" stroke="#8B4513" stroke-width="2"/>
    <line x1="28" y1="0" x2="28" y2="12" stroke="#8B4513" stroke-width="2"/>
    <line x1="36" y1="0" x2="36" y2="12" stroke="#8B4513" stroke-width="2"/>
    <line x1="44" y1="0" x2="44" y2="12" stroke="#8B4513" stroke-width="2"/>
</svg>' WHERE code = 'track';

-- Gleisinfrastruktur (Kategorie)
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 16" xmlns="http://www.w3.org/2000/svg">
    <line x1="0" y1="4" x2="32" y2="4" stroke="#333" stroke-width="2"/>
    <line x1="0" y1="12" x2="32" y2="12" stroke="#333" stroke-width="2"/>
    <rect x="4" y="2" width="2" height="12" fill="#8B4513"/>
    <rect x="14" y="2" width="2" height="12" fill="#8B4513"/>
    <rect x="24" y="2" width="2" height="12" fill="#8B4513"/>
</svg>' WHERE code = 'track_infrastructure';

-- Bahnübergang (BÜ) - Andreaskreuz
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
    <circle cx="16" cy="16" r="14" fill="#fff" stroke="#cc0000" stroke-width="2"/>
    <line x1="6" y1="6" x2="26" y2="26" stroke="#cc0000" stroke-width="3"/>
    <line x1="26" y1="6" x2="6" y2="26" stroke="#cc0000" stroke-width="3"/>
</svg>' WHERE code = 'level_crossing';

-- ============================================
-- BETRIEBSSTELLEN
-- ============================================

-- Betriebsstelle/Station
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
    <rect x="4" y="8" width="24" height="20" fill="#fff" stroke="#333" stroke-width="2"/>
    <rect x="12" y="20" width="8" height="8" fill="#333"/>
    <line x1="4" y1="4" x2="16" y2="0" stroke="#333" stroke-width="2"/>
    <line x1="28" y1="4" x2="16" y2="0" stroke="#333" stroke-width="2"/>
</svg>' WHERE code = 'operational_point';

-- Bahnsteig
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 48 16" xmlns="http://www.w3.org/2000/svg">
    <rect x="0" y="4" width="48" height="8" fill="#888" stroke="#555" stroke-width="1" rx="1"/>
    <line x1="4" y1="8" x2="44" y2="8" stroke="#666" stroke-width="1" stroke-dasharray="2,2"/>
</svg>' WHERE code = 'platform';

-- ============================================
-- INGENIEURBAUWERKE
-- ============================================

-- Brücke
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 40 24" xmlns="http://www.w3.org/2000/svg">
    <line x1="0" y1="8" x2="40" y2="8" stroke="#0066cc" stroke-width="3"/>
    <line x1="8" y1="8" x2="8" y2="24" stroke="#0066cc" stroke-width="2"/>
    <line x1="32" y1="8" x2="32" y2="24" stroke="#0066cc" stroke-width="2"/>
    <line x1="0" y1="24" x2="40" y2="24" stroke="#0066cc" stroke-width="2"/>
</svg>' WHERE code = 'bridge';

-- Tunnel
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 28" xmlns="http://www.w3.org/2000/svg">
    <path d="M4 28 L4 12 Q4 4 16 4 Q28 4 28 12 L28 28" fill="#444" stroke="#333" stroke-width="2"/>
    <ellipse cx="16" cy="20" rx="8" ry="10" fill="#000"/>
</svg>' WHERE code = 'tunnel';

-- Durchlass
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 20" xmlns="http://www.w3.org/2000/svg">
    <rect x="0" y="0" width="32" height="20" fill="#0066cc" fill-opacity="0.3"/>
    <line x1="0" y1="0" x2="32" y2="0" stroke="#0066cc" stroke-width="3"/>
    <line x1="0" y1="20" x2="32" y2="20" stroke="#0066cc" stroke-width="3"/>
    <path d="M8 10 Q16 4 24 10" fill="none" stroke="#0066cc" stroke-width="2"/>
</svg>' WHERE code = 'culvert';

-- Stützbauwerk
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 24" xmlns="http://www.w3.org/2000/svg">
    <polygon points="0,24 4,0 28,0 32,24" fill="#999" stroke="#666" stroke-width="2"/>
    <line x1="8" y1="24" x2="10" y2="4" stroke="#666" stroke-width="1"/>
    <line x1="16" y1="24" x2="16" y2="4" stroke="#666" stroke-width="1"/>
    <line x1="24" y1="24" x2="22" y2="4" stroke="#666" stroke-width="1"/>
</svg>' WHERE code = 'retaining_wall';

-- Damm/Einschnitt
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 40 20" xmlns="http://www.w3.org/2000/svg">
    <polygon points="0,20 8,0 32,0 40,20" fill="#8B4513" fill-opacity="0.5" stroke="#8B4513" stroke-width="2"/>
    <line x1="8" y1="0" x2="32" y2="0" stroke="#333" stroke-width="2"/>
</svg>' WHERE code = 'embankment';

-- Ingenieurbauwerke (Kategorie)
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 28" xmlns="http://www.w3.org/2000/svg">
    <rect x="2" y="8" width="28" height="16" fill="#fff" stroke="#0066cc" stroke-width="2"/>
    <line x1="2" y1="16" x2="30" y2="16" stroke="#0066cc" stroke-width="1"/>
    <circle cx="16" cy="4" r="3" fill="#0066cc"/>
</svg>' WHERE code = 'civil_structures';

-- ============================================
-- ELEKTRIFIZIERUNG
-- ============================================

-- Fahrleitungsabschnitt
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 24 28" xmlns="http://www.w3.org/2000/svg">
    <line x1="12" y1="0" x2="12" y2="28" stroke="#333" stroke-width="2"/>
    <line x1="4" y1="4" x2="20" y2="4" stroke="#333" stroke-width="2"/>
    <path d="M8 8 L16 8 L10 16 L14 16 L8 28 L10 18 L6 18 Z" fill="#ffcc00" stroke="#333" stroke-width="1"/>
</svg>' WHERE code = 'catenary_section';

-- Schutzstrecke
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 40 16" xmlns="http://www.w3.org/2000/svg">
    <rect x="0" y="4" width="40" height="8" fill="#ffcc00" fill-opacity="0.5" stroke="#cc0000" stroke-width="2" stroke-dasharray="4,2"/>
    <line x1="0" y1="8" x2="40" y2="8" stroke="#cc0000" stroke-width="1"/>
</svg>' WHERE code = 'neutral_section';

-- Systemtrennstelle
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 24" xmlns="http://www.w3.org/2000/svg">
    <line x1="0" y1="4" x2="14" y2="4" stroke="#cc0000" stroke-width="3"/>
    <line x1="18" y1="4" x2="32" y2="4" stroke="#0066cc" stroke-width="3"/>
    <rect x="12" y="0" width="8" height="8" fill="#fff" stroke="#333" stroke-width="2"/>
    <line x1="16" y1="8" x2="16" y2="24" stroke="#333" stroke-width="2"/>
</svg>' WHERE code = 'system_separation';

-- Elektrifizierung (Kategorie)
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 24 28" xmlns="http://www.w3.org/2000/svg">
    <line x1="12" y1="0" x2="12" y2="28" stroke="#333" stroke-width="2"/>
    <line x1="4" y1="4" x2="20" y2="4" stroke="#333" stroke-width="2"/>
    <path d="M8 8 L16 8 L10 16 L14 16 L8 28 L10 18 L6 18 Z" fill="#ffcc00" stroke="#333" stroke-width="1"/>
</svg>' WHERE code = 'electrification';

-- ============================================
-- GLEISGEOMETRIE
-- ============================================

-- Neigungsänderung
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 24" xmlns="http://www.w3.org/2000/svg">
    <line x1="0" y1="20" x2="16" y2="12" stroke="#333" stroke-width="2"/>
    <line x1="16" y1="12" x2="32" y2="4" stroke="#333" stroke-width="2"/>
    <circle cx="16" cy="12" r="4" fill="#fff" stroke="#333" stroke-width="2"/>
</svg>' WHERE code = 'gradient_change';

-- Bogenanfang
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 28 28" xmlns="http://www.w3.org/2000/svg">
    <path d="M4 24 Q4 4 24 4" fill="none" stroke="#333" stroke-width="2"/>
    <circle cx="4" cy="24" r="4" fill="#00aa00" stroke="#333" stroke-width="1"/>
    <text x="20" y="20" font-size="10" fill="#333">R</text>
</svg>' WHERE code = 'curve_start';

-- Bogenende
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 28 28" xmlns="http://www.w3.org/2000/svg">
    <path d="M4 4 Q24 4 24 24" fill="none" stroke="#333" stroke-width="2"/>
    <circle cx="24" cy="24" r="4" fill="#cc0000" stroke="#333" stroke-width="1"/>
    <text x="8" y="20" font-size="10" fill="#333">R</text>
</svg>' WHERE code = 'curve_end';

-- Übergangsbogeananfang
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 28 28" xmlns="http://www.w3.org/2000/svg">
    <path d="M4 24 C8 24 12 16 24 4" fill="none" stroke="#333" stroke-width="2" stroke-dasharray="4,2"/>
    <circle cx="4" cy="24" r="4" fill="#00aa00" stroke="#333" stroke-width="1"/>
</svg>' WHERE code = 'transition_curve_start';

-- Übergangsbogende
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 28 28" xmlns="http://www.w3.org/2000/svg">
    <path d="M4 4 C16 12 20 24 24 24" fill="none" stroke="#333" stroke-width="2" stroke-dasharray="4,2"/>
    <circle cx="24" cy="24" r="4" fill="#cc0000" stroke="#333" stroke-width="1"/>
</svg>' WHERE code = 'transition_curve_end';

-- Ausrundungsanfang
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 28 20" xmlns="http://www.w3.org/2000/svg">
    <path d="M0 16 Q14 16 14 4 L28 4" fill="none" stroke="#333" stroke-width="2"/>
    <circle cx="14" cy="10" r="3" fill="#00aa00" stroke="#333" stroke-width="1"/>
</svg>' WHERE code = 'vertical_curve_start';

-- Ausrundungsende
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 28 20" xmlns="http://www.w3.org/2000/svg">
    <path d="M0 4 L14 4 Q14 16 28 16" fill="none" stroke="#333" stroke-width="2"/>
    <circle cx="14" cy="10" r="3" fill="#cc0000" stroke="#333" stroke-width="1"/>
</svg>' WHERE code = 'vertical_curve_end';

-- Gleisgeometrie (Kategorie)
UPDATE inf_element_types SET symbol_map_svg = '<svg viewBox="0 0 32 24" xmlns="http://www.w3.org/2000/svg">
    <line x1="0" y1="12" x2="32" y2="12" stroke="#333" stroke-width="2"/>
    <circle cx="8" cy="12" r="3" fill="#fff" stroke="#333" stroke-width="1"/>
    <circle cx="16" cy="12" r="3" fill="#fff" stroke="#333" stroke-width="1"/>
    <circle cx="24" cy="12" r="3" fill="#fff" stroke="#333" stroke-width="1"/>
</svg>' WHERE code = 'track_geometry';
