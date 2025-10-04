-- Enumeration Lookup Tables for RailML 3.3 Interlocking Module
-- This migration creates lookup tables for all enumeration types found in the interlocking3.xsd
-- Each table supports multilingual descriptions and extensibility

SET search_path TO railml_interlocking, public;

-- ============================================================================
-- INTERLOCKING TECHNOLOGY AND SYSTEM TYPES
-- ============================================================================

CREATE TABLE enum_ixl_technology_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Extensibility
    is_extension BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_ixl_technology_type IS 'Interlocking technology types (source: interlocking3.xsd tIxlTechnologyTypeList)';

INSERT INTO enum_ixl_technology_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('digital', 'Digital', 'Digital', 'The signal box/interlocking is operated by digital technology.', 'Das Stellwerk wird mit digitaler Technik (DSTW) betrieben.', 1),
('electromechanical', 'Electromechanical', 'Elektromechanisch', 'The signal box/interlocking is operated by electromechanical devices.', 'Das Stellwerk wird mit elektromechanischen Einrichtungen betrieben.', 2),
('electronic', 'Electronic', 'Elektronisch', 'The signal box/interlocking is operated by electronic equipment.', 'Das Stellwerk wird mit elektronischer Technik (ESTW) betrieben.', 3),
('manual', 'Manual', 'Manuell', 'The signal box/interlocking is operated manually without any or limited technical support.', 'Das Stellwerk wird manuell ohne oder mit begrenzter technischer Unterstützung betrieben.', 4),
('mechanical', 'Mechanical', 'Mechanisch', 'The signal box/interlocking is operated by mechanical devices.', 'Das Stellwerk wird mit mechanischen Einrichtungen betrieben.', 5),
('relay', 'Relay', 'Relais', 'The signal box/interlocking is operated with relay technology.', 'Das Stellwerk wird mit Relais-Technik betrieben.', 6);

-- ============================================================================
-- ROUTE TYPES AND CHARACTERISTICS
-- ============================================================================

CREATE TABLE enum_generic_route_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Extensibility
    is_extension BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_generic_route_type IS 'Generic route types (source: interlocking3.xsd tGenericRouteTypeList)';

INSERT INTO enum_generic_route_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('auxilliary', 'Auxiliary', 'Hilfszugfahrt', 'Route used for auxiliary purpose as part of a complete route, often at interfaces between signalboxes.', 'Fahrstraße für Hilfszwecke als Teil einer vollständigen Fahrstraße, oft an Schnittstellen zwischen Stellwerken.', 1),
('block', 'Block', 'Block', 'Route type used only on open line, often automatically handled by the interlocking.', 'Fahrstraßentyp nur für die freie Strecke, oft automatisch vom Stellwerk behandelt.', 2),
('callOn', 'Call-On', 'Hilfssignal', 'Special route type where interlocking cannot fully secure the route, safety established by operator rules.', 'Besonderer Fahrstraßentyp, bei dem das Stellwerk die Fahrstraße nicht vollständig sichern kann, Sicherheit durch Betriebsregeln.', 3),
('nonElectrified', 'Non-Electrified', 'Nicht elektrifiziert', 'Route for non-electrified running path, for diesel or battery trains only.', 'Fahrstraße für nicht elektrifizierte Fahrwege, nur für Diesel- oder Batteriezüge.', 4),
('normal', 'Normal', 'Normal', 'Standard route type for securing train paths in the standard way.', 'Standard-Fahrstraßentyp für die normale Sicherung von Zugfahrten.', 5),
('occupied', 'Occupied', 'Besetzt', 'Route leads to an already occupied TVD section.', 'Fahrstraße führt zu einem bereits besetzten Gleisabschnitt.', 6),
('shunting', 'Shunting', 'Rangieren', 'Routes for splitting or merging formations with reduced safety at low speed.', 'Fahrstraßen zum Trennen oder Zusammenstellen von Zugverbänden mit reduzierter Sicherheit bei geringer Geschwindigkeit.', 7),
('siding', 'Siding', 'Anschlussgleis', 'Special route type for exit routes to sidings on open line.', 'Besonderer Fahrstraßentyp für Ausfahrten zu Anschlussgleisen auf freier Strecke.', 8),
('tunnel', 'Tunnel', 'Tunnel', 'Route leads to tunnel section with vehicle restrictions.', 'Fahrstraße führt zu einem Tunnelabschnitt mit Fahrzeugbeschränkungen.', 9);

-- ============================================================================
-- SIGNAL AND LAMP TYPES
-- ============================================================================

CREATE TABLE enum_lamp_colour (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- RGB color values for UI display
    rgb_hex VARCHAR(7),

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_lamp_colour IS 'Signal lamp colours (source: interlocking3.xsd LampColourList)';

INSERT INTO enum_lamp_colour (code, name_en, name_de, rgb_hex, sort_order) VALUES
('blue', 'Blue', 'Blau', '#0000FF', 1),
('green', 'Green', 'Grün', '#00FF00', 2),
('magenta', 'Magenta', 'Magenta', '#FF00FF', 3),
('orange', 'Orange', 'Orange', '#FFA500', 4),
('red', 'Red', 'Rot', '#FF0000', 5),
('violet', 'Violet', 'Violett', '#8A2BE2', 6),
('white', 'White', 'Weiß', '#FFFFFF', 7),
('yellow', 'Yellow', 'Gelb', '#FFFF00', 8);

CREATE TABLE enum_lamp_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Extensibility
    is_extension BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_lamp_type IS 'Signal lamp types (source: interlocking3.xsd LampTypeList)';

INSERT INTO enum_lamp_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('doubleFilamentBulb', 'Double Filament Bulb', 'Zweiwendel-Glühlampe', 'Lamp with one bulb containing two filaments (main+auxiliary), which can be switched independently.', 'Lampe mit einer Glühbirne mit zwei Wendeln (Haupt + Hilfs), die unabhängig geschaltet werden können.', 1),
('LED', 'LED', 'LED', 'Light Emitting Diode assembly, may be equal to a single filament bulb.', 'Leuchtdioden-Baugruppe, kann einer Einwendel-Glühlampe entsprechen.', 2),
('singleFilamentBulb', 'Single Filament Bulb', 'Einwendel-Glühlampe', 'Lamp with one bulb containing one filament.', 'Lampe mit einer Glühbirne mit einer Wendel.', 3),
('twoSingleFilamentBulbs', 'Two Single Filament Bulbs', 'Zwei Einwendel-Glühlampen', 'Lamp with two bulbs each containing one filament used as main and auxiliary, which can be switched independently.', 'Lampe mit zwei Glühbirnen mit je einer Wendel als Haupt- und Hilfslicht, die unabhängig geschaltet werden können.', 4),
('virtual', 'Virtual', 'Virtuell', 'A lamp-like connection to Line Encoding Unit for driving a virtual aspect via balise or similar device.', 'Eine lampenähnliche Verbindung zur Liniencodierungseinheit für virtuelle Signalbilder über Balisen oder ähnliche Geräte.', 5);

-- ============================================================================
-- DETECTOR AND SENSOR TYPES
-- ============================================================================

CREATE TABLE enum_detector_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Extensibility
    is_extension BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_detector_type IS 'Train detection system types (source: interlocking3.xsd tDetectorTypeList)';

INSERT INTO enum_detector_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('axleCounter', 'Axle Counter', 'Achszähler', 'Train detection by counting axles entering and leaving a section.', 'Zugdetektion durch Zählung der in einen Abschnitt ein- und ausfahrenden Achsen.', 1),
('jointlessTrackCircuit', 'Jointless Track Circuit', 'Isolierstöße-loser Gleisstromkreis', 'Track circuit without insulated joints for train detection.', 'Gleisstromkreis ohne Isolierstöße zur Zugdetektion.', 2),
('trackCircuit', 'Track Circuit', 'Gleisstromkreis', 'Train detection using electrical current through rails.', 'Zugdetektion mittels elektrischem Strom durch die Schienen.', 3),
('other', 'Other', 'Sonstige', 'Other train detection technology not specified above.', 'Andere, oben nicht spezifizierte Zugdetektionstechnik.', 4);

-- ============================================================================
-- INTERFACE AND COMMUNICATION TYPES
-- ============================================================================

CREATE TABLE enum_ixl_interface_location_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Extensibility
    is_extension BOOLEAN DEFAULT FALSE,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_ixl_interface_location_type IS 'Interlocking interface location types (source: interlocking3.xsd tIxlInterfaceLocationTypeList)';

INSERT INTO enum_ixl_interface_location_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('block', 'Block', 'Block', 'Interface at block section boundary on open line.', 'Schnittstelle an Blockabschnittsgrenze auf freier Strecke.', 1),
('station', 'Station', 'Bahnhof', 'Interface at station boundary.', 'Schnittstelle an Bahnhofsgrenze.', 2),
('lineStation', 'Line-Station', 'Strecke-Bahnhof', 'Interface between open line and station.', 'Schnittstelle zwischen freier Strecke und Bahnhof.', 3);

-- ============================================================================
-- SECURITY AND SAFETY LEVELS
-- ============================================================================

CREATE TABLE enum_security_level (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Security classification
    security_rating INTEGER, -- numerical security level for comparison

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_security_level IS 'Security levels for interlocking systems (source: interlocking3.xsd tSecurityLevelList)';

INSERT INTO enum_security_level (code, name_en, name_de, description_en, description_de, security_rating, sort_order) VALUES
('SIL0', 'SIL 0', 'SIL 0', 'Safety Integrity Level 0 - No safety requirements.', 'Sicherheits-Integritätslevel 0 - Keine Sicherheitsanforderungen.', 0, 1),
('SIL1', 'SIL 1', 'SIL 1', 'Safety Integrity Level 1 - Low safety requirements.', 'Sicherheits-Integritätslevel 1 - Geringe Sicherheitsanforderungen.', 1, 2),
('SIL2', 'SIL 2', 'SIL 2', 'Safety Integrity Level 2 - Medium safety requirements.', 'Sicherheits-Integritätslevel 2 - Mittlere Sicherheitsanforderungen.', 2, 3),
('SIL3', 'SIL 3', 'SIL 3', 'Safety Integrity Level 3 - High safety requirements.', 'Sicherheits-Integritätslevel 3 - Hohe Sicherheitsanforderungen.', 3, 4),
('SIL4', 'SIL 4', 'SIL 4', 'Safety Integrity Level 4 - Very high safety requirements.', 'Sicherheits-Integritätslevel 4 - Sehr hohe Sicherheitsanforderungen.', 4, 5);

-- ============================================================================
-- END OF TRACK AND OPERATIONAL TYPES
-- ============================================================================

CREATE TABLE enum_end_of_track_type (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_end_of_track_type IS 'End of track supervision types (source: interlocking3.xsd EndOfTrackTypeList)';

INSERT INTO enum_end_of_track_type (code, name_en, name_de, description_en, description_de, sort_order) VALUES
('endOfSupervision', 'End of Supervision', 'Ende der Überwachung', 'Virtual end of track where signalbox supervision ends. No controlled assets beyond this point.', 'Virtuelles Gleisende, wo die Stellwerksüberwachung endet. Keine kontrollierten Anlagen jenseits dieses Punktes.', 1),
('physicalEnd', 'Physical End', 'Physisches Ende', 'Physical end of track with buffer stop. Used as route exit for dead end tracks.', 'Physisches Gleisende mit Prellbock. Wird als Fahrstraßenziel für Stumpfgleise verwendet.', 2);

-- ============================================================================
-- SIGNAL FUNCTION AND INDICATOR TYPES
-- ============================================================================

CREATE TABLE enum_signal_function (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,

    -- Multilingual support
    name_en VARCHAR(100) NOT NULL,
    name_de VARCHAR(100),
    description_en TEXT,
    description_de TEXT,

    -- Functional classification
    signal_category VARCHAR(50), -- main, distant, shunting, etc.

    -- Sort order
    sort_order INTEGER,

    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

COMMENT ON TABLE enum_signal_function IS 'Signal function types (source: interlocking3.xsd tSignalFunctionList)';

INSERT INTO enum_signal_function (code, name_en, name_de, description_en, description_de, signal_category, sort_order) VALUES
('entry', 'Entry Signal', 'Einfahrsignal', 'Signal at station entry controlling train access to station area.', 'Signal am Bahnhofseingang zur Kontrolle der Zugeinfahrt in den Bahnhofsbereich.', 'main', 1),
('exit', 'Exit Signal', 'Ausfahrsignal', 'Signal at station exit controlling train departure from station area.', 'Signal am Bahnhofsausgang zur Kontrolle der Zugausfahrt aus dem Bahnhofsbereich.', 'main', 2),
('intermediate', 'Intermediate Signal', 'Zwischensignal', 'Signal between entry and exit within station area.', 'Signal zwischen Ein- und Ausfahrt innerhalb des Bahnhofsbereichs.', 'main', 3),
('block', 'Block Signal', 'Blocksignal', 'Signal on open line controlling block sections.', 'Signal auf freier Strecke zur Kontrolle von Blockabschnitten.', 'main', 4),
('distant', 'Distant Signal', 'Vorsignal', 'Signal showing aspect of next main signal in advance.', 'Signal, das den Signalbegriff des nächsten Hauptsignals im Voraus zeigt.', 'distant', 5),
('shunting', 'Shunting Signal', 'Rangiersignal', 'Signal controlling shunting movements.', 'Signal zur Kontrolle von Rangierbewegungen.', 'shunting', 6),
('protection', 'Protection Signal', 'Schutzsignal', 'Signal providing protection for specific areas or movements.', 'Signal zum Schutz bestimmter Bereiche oder Bewegungen.', 'protection', 7);

-- Grant appropriate permissions
GRANT SELECT ON ALL TABLES IN SCHEMA railml_interlocking TO PUBLIC;

-- ============================================================================
-- COMPLETION
-- ============================================================================

-- Migration completion log
INSERT INTO migration_log (migration_name, executed_at, description)
VALUES ('022_interlocking_enumeration_lookup_tables.sql', NOW(), 'Created enumeration lookup tables for interlocking module with German translations');