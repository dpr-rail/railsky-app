<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;

class AddInfrastructureTranslations extends Command
{
    protected $signature = 'translations:add-infrastructure';

    protected $description = 'Add translations for infrastructure management module';

    public function handle()
    {
        $this->info('Adding infrastructure translations...');

        $translations = [
            // ==================== NAVIGATION ====================
            'railsky.navigation.groups.infrastructure' => [
                'en' => 'Infrastructure Management',
                'de' => 'Infrastrukturmanagement',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.infrastructure_core' => [
                'en' => 'Infrastructure Core',
                'de' => 'Infrastruktur Stammdaten',
                'group' => 'navigation',
            ],
            'railsky.navigation.groups.infrastructure_operations' => [
                'en' => 'Operations',
                'de' => 'Betrieb',
                'group' => 'navigation',
            ],

            // ==================== RESOURCES - Lines ====================
            'railsky.infrastructure.resources.line.navigation_label' => [
                'en' => 'Lines',
                'de' => 'Strecken',
                'group' => 'resources',
            ],
            'railsky.infrastructure.resources.line.label' => [
                'en' => 'Line',
                'de' => 'Strecke',
                'group' => 'resources',
            ],
            'railsky.infrastructure.resources.line.plural_label' => [
                'en' => 'Lines',
                'de' => 'Strecken',
                'group' => 'resources',
            ],

            // ==================== RESOURCES - Element Types ====================
            'railsky.infrastructure.resources.element_type.navigation_label' => [
                'en' => 'Element Types',
                'de' => 'Elementtypen',
                'group' => 'resources',
            ],
            'railsky.infrastructure.resources.element_type.label' => [
                'en' => 'Element Type',
                'de' => 'Elementtyp',
                'group' => 'resources',
            ],
            'railsky.infrastructure.resources.element_type.plural_label' => [
                'en' => 'Element Types',
                'de' => 'Elementtypen',
                'group' => 'resources',
            ],

            // ==================== ELEMENT TYPE TREE VIEW ====================
            'railsky.infrastructure.element_types.view_tree' => [
                'en' => 'Tree View',
                'de' => 'Baumansicht',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.tree_view' => [
                'en' => 'Element Types Tree',
                'de' => 'Elementtypen-Baum',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.tree_view_description' => [
                'en' => 'Hierarchical overview of all element types with attributes',
                'de' => 'Hierarchische Übersicht aller Elementtypen mit Attributen',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.all_types' => [
                'en' => 'All Element Types',
                'de' => 'Alle Elementtypen',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.attributes' => [
                'en' => 'Attributes',
                'de' => 'Attribute',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.required' => [
                'en' => 'Required',
                'de' => 'Pflichtfeld',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.system_type' => [
                'en' => 'System Type',
                'de' => 'Systemtyp',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.point_element' => [
                'en' => 'Point Element',
                'de' => 'Punktelement',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.inactive' => [
                'en' => 'Inactive',
                'de' => 'Inaktiv',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.expand_all' => [
                'en' => 'Expand All',
                'de' => 'Alle ausklappen',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.collapse_all' => [
                'en' => 'Collapse All',
                'de' => 'Alle einklappen',
                'group' => 'pages',
            ],
            'railsky.infrastructure.element_types.back_to_list' => [
                'en' => 'Back to List',
                'de' => 'Zurück zur Liste',
                'group' => 'pages',
            ],

            // ==================== RESOURCES - Elements ====================
            'railsky.infrastructure.resources.element.navigation_label' => [
                'en' => 'Elements',
                'de' => 'Elemente',
                'group' => 'resources',
            ],
            'railsky.infrastructure.resources.element.label' => [
                'en' => 'Element',
                'de' => 'Element',
                'group' => 'resources',
            ],
            'railsky.infrastructure.resources.element.plural_label' => [
                'en' => 'Elements',
                'de' => 'Elemente',
                'group' => 'resources',
            ],

            // ==================== RESOURCES - Speed Restrictions ====================
            'railsky.infrastructure.resources.speed_restriction.navigation_label' => [
                'en' => 'Speed Restrictions',
                'de' => 'Langsamfahrstellen',
                'group' => 'resources',
            ],
            'railsky.infrastructure.resources.speed_restriction.label' => [
                'en' => 'Speed Restriction',
                'de' => 'Langsamfahrstelle',
                'group' => 'resources',
            ],
            'railsky.infrastructure.resources.speed_restriction.plural_label' => [
                'en' => 'Speed Restrictions',
                'de' => 'Langsamfahrstellen',
                'group' => 'resources',
            ],

            // ==================== RESOURCES - Speed Chart ====================
            'railsky.infrastructure.resources.speed_chart.navigation_label' => [
                'en' => 'Speed Chart',
                'de' => 'Geschwindigkeitsverzeichnis',
                'group' => 'resources',
            ],
            'railsky.infrastructure.resources.speed_chart.label' => [
                'en' => 'Speed Chart Version',
                'de' => 'VzG-Version',
                'group' => 'resources',
            ],
            'railsky.infrastructure.resources.speed_chart.plural_label' => [
                'en' => 'Speed Chart Versions',
                'de' => 'VzG-Versionen',
                'group' => 'resources',
            ],

            // ==================== SECTIONS ====================
            'railsky.infrastructure.sections.line_details' => [
                'en' => 'Line Details',
                'de' => 'Streckendetails',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.technical_data' => [
                'en' => 'Technical Data',
                'de' => 'Technische Daten',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.endpoints' => [
                'en' => 'Endpoints',
                'de' => 'Streckenpunkte',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.element_type_details' => [
                'en' => 'Element Type Details',
                'de' => 'Elementtyp-Details',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.display_settings' => [
                'en' => 'Display Settings',
                'de' => 'Anzeigeeinstellungen',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.technical_settings' => [
                'en' => 'Technical Settings',
                'de' => 'Technische Einstellungen',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.system_info' => [
                'en' => 'System Information',
                'de' => 'Systeminformationen',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.element_details' => [
                'en' => 'Element Details',
                'de' => 'Elementdetails',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.position' => [
                'en' => 'Position',
                'de' => 'Position',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.status_validity' => [
                'en' => 'Status & Validity',
                'de' => 'Status & Gültigkeit',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.geo_coordinates' => [
                'en' => 'Geo Coordinates',
                'de' => 'Geokoordinaten',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.hierarchy' => [
                'en' => 'Hierarchy',
                'de' => 'Hierarchie',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.visibility_settings' => [
                'en' => 'Visibility Settings',
                'de' => 'Sichtbarkeitseinstellungen',
                'group' => 'sections',
            ],
            'railsky.infrastructure.sections.type_attributes' => [
                'en' => 'Type-specific Attributes',
                'de' => 'Typspezifische Attribute',
                'group' => 'sections',
            ],

            // ==================== LABELS ====================
            'railsky.infrastructure.labels.line' => [
                'en' => 'Line',
                'de' => 'Strecke',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.infrastructure_manager' => [
                'en' => 'Infrastructure Manager',
                'de' => 'Infrastrukturbetreiber',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.line_category' => [
                'en' => 'Line Category',
                'de' => 'Streckenkategorie',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.line_type' => [
                'en' => 'Line Type',
                'de' => 'Streckenart',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.length_km' => [
                'en' => 'Length (km)',
                'de' => 'Länge (km)',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.begins_in' => [
                'en' => 'Begins in',
                'de' => 'Anfang in',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.ends_in' => [
                'en' => 'Ends in',
                'de' => 'Ende in',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.element_type' => [
                'en' => 'Element Type',
                'de' => 'Elementtyp',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.parent_type' => [
                'en' => 'Parent Type',
                'de' => 'Übergeordneter Typ',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.parent_element' => [
                'en' => 'Parent Element',
                'de' => 'Übergeordnetes Element',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.railml_type' => [
                'en' => 'RailML Type',
                'de' => 'RailML-Typ',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.is_point_element' => [
                'en' => 'Point Element',
                'de' => 'Punktelement',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.point' => [
                'en' => 'Point',
                'de' => 'Punkt',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.system' => [
                'en' => 'System',
                'de' => 'System',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.system_type' => [
                'en' => 'System Type',
                'de' => 'Systemtyp',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.point_element' => [
                'en' => 'Point Element',
                'de' => 'Punktelement',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.linear_element' => [
                'en' => 'Linear Element',
                'de' => 'Lineares Element',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.show_in_vzg' => [
                'en' => 'Show in Speed Chart (VzG)',
                'de' => 'Im Geschwindigkeitsverzeichnis (VzG) anzeigen',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.show_in_timetable' => [
                'en' => 'Show in Timetable',
                'de' => 'Im Fahrplan anzeigen',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.vzg' => [
                'en' => 'VzG',
                'de' => 'VzG',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.timetable' => [
                'en' => 'Timetable',
                'de' => 'Fahrplan',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.elements' => [
                'en' => 'Elements',
                'de' => 'Elemente',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.elements_count' => [
                'en' => 'Elements Count',
                'de' => 'Anzahl Elemente',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.km_from' => [
                'en' => 'km from',
                'de' => 'km von',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.km_to' => [
                'en' => 'km to',
                'de' => 'km bis',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.km' => [
                'en' => 'Kilometer',
                'de' => 'Kilometer',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.latitude' => [
                'en' => 'Latitude',
                'de' => 'Breitengrad',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.longitude' => [
                'en' => 'Longitude',
                'de' => 'Längengrad',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.state' => [
                'en' => 'State',
                'de' => 'Zustand',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.geo' => [
                'en' => 'Geo',
                'de' => 'Geo',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.parent' => [
                'en' => 'Parent',
                'de' => 'Übergeordnet',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.has_coordinates' => [
                'en' => 'Has Coordinates',
                'de' => 'Hat Koordinaten',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.icon' => [
                'en' => 'Icon',
                'de' => 'Symbol',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.color' => [
                'en' => 'Color',
                'de' => 'Farbe',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.valid_from' => [
                'en' => 'Valid From',
                'de' => 'Gültig ab',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.valid_to' => [
                'en' => 'Valid To',
                'de' => 'Gültig bis',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.children' => [
                'en' => 'Children',
                'de' => 'Unterelemente',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.attributes' => [
                'en' => 'Attributes',
                'de' => 'Attribute',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.general_attributes' => [
                'en' => 'General Attributes',
                'de' => 'Allgemeine Attribute',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.direction' => [
                'en' => 'Direction',
                'de' => 'Richtung',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.speed_limit' => [
                'en' => 'Speed Limit',
                'de' => 'Geschwindigkeitsbegrenzung',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.reason' => [
                'en' => 'Reason',
                'de' => 'Grund',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.remarks' => [
                'en' => 'Remarks',
                'de' => 'Bemerkungen',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.workflow_state' => [
                'en' => 'Workflow State',
                'de' => 'Workflow-Status',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.user_assignments' => [
                'en' => 'User Assignments',
                'de' => 'Benutzerzuordnungen',
                'group' => 'labels',
            ],
            'railsky.labels.assigned_at' => [
                'en' => 'Assigned At',
                'de' => 'Zugewiesen am',
                'group' => 'labels',
            ],
            'railsky.labels.assigned_by' => [
                'en' => 'Assigned By',
                'de' => 'Zugewiesen von',
                'group' => 'labels',
            ],
            'railsky.labels.attribute' => [
                'en' => 'Attribute',
                'de' => 'Attribut',
                'group' => 'labels',
            ],
            'railsky.labels.type' => [
                'en' => 'Type',
                'de' => 'Typ',
                'group' => 'labels',
            ],
            'railsky.labels.value' => [
                'en' => 'Value',
                'de' => 'Wert',
                'group' => 'labels',
            ],
            'railsky.labels.updated_at' => [
                'en' => 'Updated At',
                'de' => 'Aktualisiert am',
                'group' => 'labels',
            ],

            // ==================== OPTIONS / ENUMS ====================
            // Line Types
            'railsky.infrastructure.options.line_type.main_line' => [
                'en' => 'Main Line',
                'de' => 'Hauptstrecke',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.line_type.branch_line' => [
                'en' => 'Branch Line',
                'de' => 'Nebenstrecke',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.line_type.connecting_line' => [
                'en' => 'Connecting Line',
                'de' => 'Verbindungsstrecke',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.line_type.industrial_line' => [
                'en' => 'Industrial Line',
                'de' => 'Anschlussbahn',
                'group' => 'options',
            ],

            // Element States
            'railsky.infrastructure.options.state.operational' => [
                'en' => 'Operational',
                'de' => 'In Betrieb',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.state.planned' => [
                'en' => 'Planned',
                'de' => 'Geplant',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.state.closed' => [
                'en' => 'Closed',
                'de' => 'Stillgelegt',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.state.dismantled' => [
                'en' => 'Dismantled',
                'de' => 'Abgebaut',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.state.under_construction' => [
                'en' => 'Under Construction',
                'de' => 'Im Bau',
                'group' => 'options',
            ],

            // Workflow States
            'railsky.infrastructure.options.workflow_state.draft' => [
                'en' => 'Draft',
                'de' => 'Entwurf',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.workflow_state.approved' => [
                'en' => 'Approved',
                'de' => 'Genehmigt',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.workflow_state.active' => [
                'en' => 'Active',
                'de' => 'Aktiv',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.workflow_state.lifted' => [
                'en' => 'Lifted',
                'de' => 'Aufgehoben',
                'group' => 'options',
            ],

            // Directions
            'railsky.infrastructure.options.direction.both' => [
                'en' => 'Both Directions',
                'de' => 'Beide Richtungen',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.direction.ascending' => [
                'en' => 'Ascending',
                'de' => 'Aufsteigend',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.direction.descending' => [
                'en' => 'Descending',
                'de' => 'Absteigend',
                'group' => 'options',
            ],

            // User Line Roles
            'railsky.infrastructure.options.line_role.admin' => [
                'en' => 'Administrator',
                'de' => 'Administrator',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.line_role.editor' => [
                'en' => 'Editor',
                'de' => 'Bearbeiter',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.line_role.inspector' => [
                'en' => 'Inspector',
                'de' => 'Prüfer',
                'group' => 'options',
            ],
            'railsky.infrastructure.options.line_role.viewer' => [
                'en' => 'Viewer',
                'de' => 'Betrachter',
                'group' => 'options',
            ],

            // ==================== HELP TEXTS ====================
            'railsky.infrastructure.help.line_category_en15528' => [
                'en' => 'Line category according to EN 15528',
                'de' => 'Streckenkategorie gemäß EN 15528',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.select_operational_point' => [
                'en' => 'Select operational point',
                'de' => 'Betriebsstelle auswählen',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.parent_type_hierarchy' => [
                'en' => 'Select the parent type for hierarchy',
                'de' => 'Übergeordneten Typ für Hierarchie auswählen',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.heroicon_name' => [
                'en' => 'Heroicon name (e.g., heroicon-o-signal)',
                'de' => 'Heroicon-Name (z.B. heroicon-o-signal)',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.map_marker_color' => [
                'en' => 'Color for map marker',
                'de' => 'Farbe für Kartenmarkierung',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.railml_mapping' => [
                'en' => 'RailML type for import/export',
                'de' => 'RailML-Typ für Import/Export',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.point_vs_linear' => [
                'en' => 'On = Point element (single km position), Off = Linear element (km range)',
                'de' => 'An = Punktelement (einzelne km-Position), Aus = Lineares Element (km-Bereich)',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.parent_element' => [
                'en' => 'Element this element belongs to (e.g., signal on a track)',
                'de' => 'Element, zu dem dieses Element gehört (z.B. Signal an einem Gleis)',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.km_to_for_linear' => [
                'en' => 'Only for linear elements (tunnels, bridges, etc.)',
                'de' => 'Nur für lineare Elemente (Tunnel, Brücken, etc.)',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.coordinate_format' => [
                'en' => 'Decimal format (e.g., 52.520008)',
                'de' => 'Dezimalformat (z.B. 52.520008)',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.show_in_vzg' => [
                'en' => 'Elements of this type will appear in the speed chart (VzG/Geschwindigkeitsverzeichnis)',
                'de' => 'Elemente dieses Typs erscheinen im Geschwindigkeitsverzeichnis (VzG)',
                'group' => 'help',
            ],
            'railsky.infrastructure.help.show_in_timetable' => [
                'en' => 'Elements of this type will appear in timetable/schedule views',
                'de' => 'Elemente dieses Typs erscheinen in Fahrplan-Ansichten',
                'group' => 'help',
            ],

            // ==================== MESSAGES ====================
            'railsky.infrastructure.messages.no_attributes_defined' => [
                'en' => 'No attributes defined for this element type.',
                'de' => 'Keine Attribute für diesen Elementtyp definiert.',
                'group' => 'messages',
            ],

            // ==================== INFO / HINTS ====================
            'railsky.infrastructure.info.system_type_yes' => [
                'en' => 'This is a system-provided type and cannot be deleted.',
                'de' => 'Dies ist ein System-Typ und kann nicht gelöscht werden.',
                'group' => 'info',
            ],
            'railsky.infrastructure.info.system_type_no' => [
                'en' => 'This is a custom type.',
                'de' => 'Dies ist ein benutzerdefinierter Typ.',
                'group' => 'info',
            ],
            'railsky.infrastructure.info.no_elements' => [
                'en' => 'No elements found for this line.',
                'de' => 'Keine Elemente für diese Strecke gefunden.',
                'group' => 'info',
            ],
            'railsky.infrastructure.info.select_line_first' => [
                'en' => 'Please select a line first.',
                'de' => 'Bitte wählen Sie zuerst eine Strecke aus.',
                'group' => 'info',
            ],

            // ==================== ACTIONS ====================
            'railsky.infrastructure.actions.switch_line' => [
                'en' => 'Switch Line',
                'de' => 'Strecke wechseln',
                'group' => 'actions',
            ],
            'railsky.infrastructure.actions.create_element' => [
                'en' => 'Create Element',
                'de' => 'Element erstellen',
                'group' => 'actions',
            ],
            'railsky.infrastructure.actions.view_on_map' => [
                'en' => 'View on Map',
                'de' => 'Auf Karte anzeigen',
                'group' => 'actions',
            ],
            'railsky.infrastructure.actions.export_vzg' => [
                'en' => 'Export Speed Chart',
                'de' => 'VzG exportieren',
                'group' => 'actions',
            ],
            'railsky.infrastructure.actions.export_la' => [
                'en' => 'Export Speed Restrictions',
                'de' => 'La exportieren',
                'group' => 'actions',
            ],

            // ==================== PAGES ====================
            'railsky.infrastructure.pages.map.title' => [
                'en' => 'Infrastructure Map',
                'de' => 'Infrastrukturkarte',
                'group' => 'pages',
            ],
            'railsky.infrastructure.pages.map.navigation_label' => [
                'en' => 'Map',
                'de' => 'Karte',
                'group' => 'pages',
            ],
            'railsky.infrastructure.pages.speed_chart.title' => [
                'en' => 'Speed Chart',
                'de' => 'Geschwindigkeitsverzeichnis',
                'group' => 'pages',
            ],
            'railsky.infrastructure.pages.speed_chart.navigation_label' => [
                'en' => 'Speed Chart (VzG)',
                'de' => 'VzG',
                'group' => 'pages',
            ],
            'railsky.infrastructure.pages.restrictions.title' => [
                'en' => 'Speed Restrictions',
                'de' => 'Langsamfahrstellen',
                'group' => 'pages',
            ],
            'railsky.infrastructure.pages.restrictions.navigation_label' => [
                'en' => 'Speed Restrictions (La)',
                'de' => 'La',
                'group' => 'pages',
            ],

            // ==================== LINE SWITCHER ====================
            'railsky.infrastructure.line_switcher.title' => [
                'en' => 'Active Line',
                'de' => 'Aktive Strecke',
                'group' => 'ui',
            ],
            'railsky.infrastructure.line_switcher.select_line' => [
                'en' => 'Select line...',
                'de' => 'Strecke auswählen...',
                'group' => 'ui',
            ],
            'railsky.infrastructure.line_switcher.no_lines' => [
                'en' => 'No lines available',
                'de' => 'Keine Strecken verfügbar',
                'group' => 'ui',
            ],
            'railsky.infrastructure.line_switcher.line_changed' => [
                'en' => 'Active line changed',
                'de' => 'Aktive Strecke geändert',
                'group' => 'ui',
            ],

            // ==================== ELEMENT TYPES (System Types) ====================
            'railsky.infrastructure.element_types.operational_point' => [
                'en' => 'Operational Point',
                'de' => 'Betriebsstelle',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.track' => [
                'en' => 'Track',
                'de' => 'Gleis',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.switch' => [
                'en' => 'Switch',
                'de' => 'Weiche',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.crossing' => [
                'en' => 'Crossing',
                'de' => 'Kreuzung',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.signal' => [
                'en' => 'Signal',
                'de' => 'Signal',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.civil_structure' => [
                'en' => 'Civil Structure',
                'de' => 'Ingenieurbauwerk',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.tunnel' => [
                'en' => 'Tunnel',
                'de' => 'Tunnel',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.bridge' => [
                'en' => 'Bridge',
                'de' => 'Brücke',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.level_crossing' => [
                'en' => 'Level Crossing',
                'de' => 'Bahnübergang',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.platform' => [
                'en' => 'Platform',
                'de' => 'Bahnsteig',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.buffer_stop' => [
                'en' => 'Buffer Stop',
                'de' => 'Prellbock',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.derailer' => [
                'en' => 'Derailer',
                'de' => 'Gleissperre',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.speed_change' => [
                'en' => 'Speed Change',
                'de' => 'Geschwindigkeitsänderung',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.gradient_change' => [
                'en' => 'Gradient Change',
                'de' => 'Neigungswechsel',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.radius_change' => [
                'en' => 'Radius Change',
                'de' => 'Radiuswechsel',
                'group' => 'element_types',
            ],
            'railsky.infrastructure.element_types.mileage_change' => [
                'en' => 'Mileage Change',
                'de' => 'Kilometrierungssprung',
                'group' => 'element_types',
            ],

            // ==================== EXTERNAL REFERENCE ====================
            'railsky.infrastructure.sections.external_reference' => [
                'en' => 'External Reference',
                'de' => 'Externe Referenz',
                'group' => 'sections',
            ],
            'railsky.infrastructure.labels.is_external_reference' => [
                'en' => 'External Reference',
                'de' => 'Externe Referenz',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.external_owner_name' => [
                'en' => 'External Owner',
                'de' => 'Fremder EIU',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.external' => [
                'en' => 'External',
                'de' => 'Fremd',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.external_owner' => [
                'en' => 'External Owner',
                'de' => 'Fremder EIU',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.ownership' => [
                'en' => 'Ownership',
                'de' => 'Zugehörigkeit',
                'group' => 'labels',
            ],
            'railsky.infrastructure.labels.own_infrastructure' => [
                'en' => 'Own Infrastructure',
                'de' => 'Eigene Infrastruktur',
                'group' => 'labels',
            ],
            'railsky.infrastructure.help.is_external_reference' => [
                'en' => 'Enable if this element belongs to another infrastructure manager (e.g., DB Netz)',
                'de' => 'Aktivieren, wenn dieses Element zu einem anderen EIU gehört (z.B. DB Netz)',
                'group' => 'help',
            ],
            'railsky.infrastructure.placeholders.external_owner_name' => [
                'en' => 'e.g., DB Netz AG',
                'de' => 'z.B. DB Netz AG',
                'group' => 'placeholders',
            ],
            'railsky.infrastructure.filters.all_elements' => [
                'en' => 'All Elements',
                'de' => 'Alle Elemente',
                'group' => 'filters',
            ],
            'railsky.infrastructure.filters.own_only' => [
                'en' => 'Own Only',
                'de' => 'Nur eigene',
                'group' => 'filters',
            ],
            'railsky.infrastructure.filters.external_only' => [
                'en' => 'External Only',
                'de' => 'Nur fremde',
                'group' => 'filters',
            ],
            'railsky.infrastructure.help.length_auto_calculated' => [
                'en' => 'Leave empty to calculate automatically from elements',
                'de' => 'Leer lassen für automatische Berechnung aus Elementen',
                'group' => 'help',
            ],

            // ==================== USER PROFILE ====================
            'railsky.pages.user_profile.active_line' => [
                'en' => 'Active Line',
                'de' => 'Aktive Strecke',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.active_line_description' => [
                'en' => 'Select the line you want to work with. Infrastructure data will be filtered accordingly.',
                'de' => 'Wählen Sie die Strecke, mit der Sie arbeiten möchten. Infrastrukturdaten werden entsprechend gefiltert.',
                'group' => 'pages',
            ],
            'railsky.pages.user_profile.active_line_helper' => [
                'en' => 'Select a line to filter infrastructure data',
                'de' => 'Wählen Sie eine Strecke zur Filterung der Infrastrukturdaten',
                'group' => 'pages',
            ],

            // ==================== ERRORS ====================
            'railsky.infrastructure.errors.line_not_found' => [
                'en' => 'The requested line was not found.',
                'de' => 'Die angeforderte Strecke wurde nicht gefunden.',
                'group' => 'errors',
            ],

            // ==================== WIDGETS ====================
            'railsky.infrastructure.widgets.element_type_tree' => [
                'en' => 'Element Type Hierarchy',
                'de' => 'Elementtyp-Hierarchie',
                'group' => 'widgets',
            ],
        ];

        $created = 0;
        $existing = 0;

        foreach ($translations as $key => $data) {
            foreach (['en', 'de'] as $locale) {
                $existingTranslation = Translation::where('key', $key)
                    ->where('locale', $locale)
                    ->first();

                if (! $existingTranslation) {
                    Translation::create([
                        'key' => $key,
                        'locale' => $locale,
                        'value' => $data[$locale],
                        'group' => $data['group'] ?? 'general',
                        'is_system' => true,
                    ]);
                    $created++;
                } else {
                    $existing++;
                }
            }
        }

        $this->info("Created: {$created} translations");
        $this->info("Already existing: {$existing} translations");
        $this->info('Total translations in system: '.Translation::count());

        return 0;
    }
}
