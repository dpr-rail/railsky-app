import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
import 'package:intl/intl.dart';
import 'package:latlong2/latlong.dart';
import '../providers/inf_provider.dart';
import '../../../modules/presentation/providers/module_provider.dart';
import '../../data/datasources/infrastructure_local_datasource.dart';
import '../../data/datasources/infrastructure_remote_datasource.dart';
import '../../data/models/inf_defect_model.dart';
import '../../data/models/inf_element_model.dart';
import '../../data/models/inf_inspection_execution_model.dart';
import 'inf_defect_form_page.dart';
import 'inf_inspection_page.dart';
import '../widgets/photo_picker_section.dart';

// Maps element type code → Material icon
IconData _typeIcon(String? code) => switch (code) {
      'switch' => Icons.alt_route,
      'track' => Icons.remove,
      'main_signal' ||
      'distant_signal' ||
      'shunting_signal' ||
      'other_signal' ||
      'signaling' =>
        Icons.traffic,
      'platform' => Icons.people_outline,
      'level_crossing' => Icons.warning_amber,
      'buffer_stop' => Icons.stop,
      'bridge' => Icons.foundation,
      'tunnel' => Icons.circle_outlined,
      'crossing' => Icons.add,
      'operational_point' => Icons.location_on_outlined,
      'speed_sign' => Icons.speed,
      'whistle_board' => Icons.campaign_outlined,
      'milepost' => Icons.pin,
      _ => Icons.account_tree_outlined,
    };

Color _stateColor(String? state) => switch (state) {
      'operational' => Colors.green,
      'planned' => Colors.blue,
      'closed' => Colors.orange,
      'dismantled' => Colors.red,
      _ => Colors.grey,
    };

String _stateLabel(String? state) => switch (state) {
      'operational' => 'In Betrieb',
      'planned' => 'Geplant',
      'closed' => 'Gesperrt',
      'dismantled' => 'Abgebaut',
      _ => state ?? '',
    };

class InfElementListPage extends ConsumerStatefulWidget {
  final int? lineId;
  const InfElementListPage({super.key, this.lineId});

  @override
  ConsumerState<InfElementListPage> createState() => _InfElementListPageState();
}

class _InfElementListPageState extends ConsumerState<InfElementListPage>
    with SingleTickerProviderStateMixin {
  late final TabController _tabController;
  String? _selectedTypeCode;
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final moduleState = ref.watch(moduleNotifierProvider);
    final selectedLineName = moduleState.selectedLineName;
    final elementsAsync = ref.watch(infElementsProvider(lineId: widget.lineId));

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Infrastruktur-Elemente',
                style: TextStyle(fontSize: 16)),
            if (selectedLineName != null)
              Text(
                selectedLineName,
                style: TextStyle(
                  fontSize: 12,
                  color: Theme.of(context)
                      .colorScheme
                      .onSurface
                      .withValues(alpha: 0.6),
                ),
              ),
          ],
        ),
        bottom: TabBar(
          controller: _tabController,
          tabs: const [
            Tab(icon: Icon(Icons.list), text: 'Liste'),
            Tab(icon: Icon(Icons.map_outlined), text: 'Karte'),
          ],
        ),
      ),
      body: elementsAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(
          child: Text('Fehler: $e',
              style: TextStyle(color: Colors.red.shade700)),
        ),
        data: (allElements) {
          // Build unique type list for filter chips
          final types = <String, String>{};
          for (final e in allElements) {
            if (e.typeCode != null) {
              types[e.typeCode!] = e.typeDisplayName;
            }
          }
          final sortedTypes = types.entries.toList()
            ..sort((a, b) => a.value.compareTo(b.value));

          // Filter by type + search
          final filtered = allElements.where((e) {
            if (_selectedTypeCode != null &&
                e.typeCode != _selectedTypeCode) return false;
            if (_searchQuery.isNotEmpty) {
              final q = _searchQuery.toLowerCase();
              return e.name.toLowerCase().contains(q) ||
                  e.code.toLowerCase().contains(q);
            }
            return true;
          }).toList();

          final defectsAsync = ref.watch(infOpenDefectsProvider);
          final allDefects = defectsAsync.valueOrNull ?? [];
          // Only defects for this line with valid coords
          final geoDefects = allDefects.where((d) {
            if (widget.lineId != null && d.lineId != widget.lineId) {
              return false;
            }
            final lat = d.latitude;
            final lng = d.longitude;
            if (lat == null || lng == null) return false;
            return lat.isFinite && lng.isFinite && !(lat == 0.0 && lng == 0.0);
          }).toList();

          return TabBarView(
            controller: _tabController,
            children: [
              _ListView(
                elements: filtered,
                types: sortedTypes,
                selectedTypeCode: _selectedTypeCode,
                searchQuery: _searchQuery,
                onTypeSelected: (code) =>
                    setState(() => _selectedTypeCode = code),
                onSearchChanged: (q) => setState(() => _searchQuery = q),
              ),
              _MapView(elements: filtered, defects: geoDefects),
            ],
          );
        },
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// List tab
// ─────────────────────────────────────────────────────────────────────────────

class _ListView extends StatelessWidget {
  final List<InfElementModel> elements;
  final List<MapEntry<String, String>> types;
  final String? selectedTypeCode;
  final String searchQuery;
  final ValueChanged<String?> onTypeSelected;
  final ValueChanged<String> onSearchChanged;

  const _ListView({
    required this.elements,
    required this.types,
    required this.selectedTypeCode,
    required this.searchQuery,
    required this.onTypeSelected,
    required this.onSearchChanged,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        // Search
        Padding(
          padding: const EdgeInsets.fromLTRB(12, 8, 12, 4),
          child: TextField(
            decoration: InputDecoration(
              hintText: 'Suche nach Name oder Code…',
              prefixIcon: const Icon(Icons.search, size: 20),
              suffixIcon: searchQuery.isNotEmpty
                  ? IconButton(
                      icon: const Icon(Icons.clear, size: 18),
                      onPressed: () => onSearchChanged(''),
                    )
                  : null,
              isDense: true,
              contentPadding:
                  const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              border:
                  OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
            ),
            onChanged: onSearchChanged,
          ),
        ),
        // Type filter chips
        if (types.isNotEmpty)
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
            child: Row(
              children: [
                FilterChip(
                  label: const Text('Alle Typen'),
                  selected: selectedTypeCode == null,
                  onSelected: (_) => onTypeSelected(null),
                ),
                ...types.map(
                  (entry) => Padding(
                    padding: const EdgeInsets.only(left: 8),
                    child: FilterChip(
                      avatar: Icon(_typeIcon(entry.key), size: 16),
                      label: Text(entry.value),
                      selected: selectedTypeCode == entry.key,
                      onSelected: (_) => onTypeSelected(
                          selectedTypeCode == entry.key ? null : entry.key),
                    ),
                  ),
                ),
              ],
            ),
          ),
        const Divider(height: 1),
        // Element list
        Expanded(
          child: elements.isEmpty
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.search_off,
                          size: 48, color: Colors.grey.shade400),
                      const SizedBox(height: 8),
                      Text('Keine Elemente gefunden',
                          style: TextStyle(color: Colors.grey.shade600)),
                    ],
                  ),
                )
              : ListView.builder(
                  itemCount: elements.length,
                  itemBuilder: (_, i) => _ElementTile(element: elements[i]),
                ),
        ),
      ],
    );
  }
}

class _ElementTile extends StatelessWidget {
  final InfElementModel element;
  const _ElementTile({required this.element});

  @override
  Widget build(BuildContext context) {
    final color = _stateColor(element.status);
    final kmStr = element.kmLocation != null
        ? 'km ${element.kmLocation!.toStringAsFixed(3)}'
        : null;
    final subtitle = [element.typeDisplayName, kmStr]
        .where((s) => s != null && s.isNotEmpty)
        .join(' · ');

    return ListTile(
      leading: CircleAvatar(
        backgroundColor: color.withValues(alpha: 0.15),
        child: Icon(_typeIcon(element.typeCode), color: color, size: 20),
      ),
      title: Text(element.name,
          style: const TextStyle(fontWeight: FontWeight.w500)),
      subtitle: Text(subtitle, style: const TextStyle(fontSize: 12)),
      trailing: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          Text(element.code,
              style: TextStyle(
                  fontSize: 11,
                  color: Colors.grey.shade600,
                  fontFamily: 'monospace')),
          if (element.status != null)
            Text(_stateLabel(element.status),
                style: TextStyle(fontSize: 10, color: color)),
        ],
      ),
      onTap: () => Navigator.of(context).push(
        MaterialPageRoute(
            builder: (_) => _ElementDetailPage(element: element)),
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Map tab
// ─────────────────────────────────────────────────────────────────────────────

class _MapView extends StatefulWidget {
  final List<InfElementModel> elements;
  final List<InfDefectModel> defects;
  const _MapView({required this.elements, required this.defects});

  @override
  State<_MapView> createState() => _MapViewState();
}

class _MapViewState extends State<_MapView> {
  final _mapController = MapController();
  bool _locating = false;

  List<InfElementModel> get _geoElements =>
      widget.elements.where((e) {
        if (e.latitude == null || e.longitude == null) return false;
        final lat = e.latitude!;
        final lng = e.longitude!;
        return lat.isFinite && lng.isFinite && !(lat == 0.0 && lng == 0.0);
      }).toList();

  LatLngBounds? _bounds() {
    final pts = [
      ..._geoElements.map((e) => LatLng(e.latitude!, e.longitude!)),
      ...widget.defects.map((d) => LatLng(d.latitude!, d.longitude!)),
    ];
    if (pts.isEmpty) return null;
    if (pts.length == 1) {
      final p = pts.first;
      return LatLngBounds(
        LatLng(p.latitude - 0.002, p.longitude - 0.002),
        LatLng(p.latitude + 0.002, p.longitude + 0.002),
      );
    }
    return LatLngBounds.fromPoints(pts);
  }

  Future<void> _centerOnLocation() async {
    setState(() => _locating = true);
    try {
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Standortzugriff verweigert')),
          );
        }
        return;
      }
      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 10),
        ),
      );
      _mapController.move(
        LatLng(pos.latitude, pos.longitude),
        _mapController.camera.zoom,
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Standort nicht verfügbar: $e')),
        );
      }
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  void _fitToBounds() {
    final b = _bounds();
    if (b == null) return;
    _mapController.fitCamera(
      CameraFit.bounds(bounds: b, padding: const EdgeInsets.all(48)),
    );
  }

  @override
  Widget build(BuildContext context) {
    final geo = _geoElements;

    if (geo.isEmpty && widget.defects.isEmpty) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.location_off, size: 48, color: Colors.grey.shade400),
            const SizedBox(height: 8),
            Text('Keine Koordinaten verfügbar',
                style: TextStyle(color: Colors.grey.shade600)),
          ],
        ),
      );
    }

    final bounds = _bounds()!;

    return Stack(
      children: [
        FlutterMap(
          mapController: _mapController,
          options: MapOptions(
            initialCameraFit: CameraFit.bounds(
              bounds: bounds,
              padding: const EdgeInsets.all(48),
            ),
            initialRotation: 0, // north-up
          ),
          children: [
            TileLayer(
              urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
              userAgentPackageName: 'de.railsky.mobile',
            ),
            // Element markers
            MarkerLayer(
              markers: geo
                  .map(
                    (e) => Marker(
                      point: LatLng(e.latitude!, e.longitude!),
                      width: 36,
                      height: 36,
                      child: GestureDetector(
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(
                              builder: (_) =>
                                  _ElementDetailPage(element: e)),
                        ),
                        child: Tooltip(
                          message: '${e.name}\n${e.code}',
                          child: CircleAvatar(
                            radius: 14,
                            backgroundColor:
                                _stateColor(e.status).withValues(alpha: 0.9),
                            child: Icon(_typeIcon(e.typeCode),
                                color: Colors.white, size: 14),
                          ),
                        ),
                      ),
                    ),
                  )
                  .toList(),
            ),
            // Defect markers
            MarkerLayer(
              markers: widget.defects
                  .map(
                    (d) {
                      final severityColor = switch (d.severity) {
                        'critical' => Colors.red,
                        'major' => Colors.orange,
                        _ => Colors.yellow.shade700,
                      };
                      final severityLabel = switch (d.severity) {
                        'critical' => 'Kritisch',
                        'major' => 'Schwer',
                        _ => 'Leicht',
                      };
                      return Marker(
                        point: LatLng(d.latitude!, d.longitude!),
                        width: 32,
                        height: 40,
                        alignment: Alignment.topCenter,
                        child: GestureDetector(
                          onTap: () => showModalBottomSheet(
                            context: context,
                            isScrollControlled: true,
                            builder: (_) => _DefectEditSheet(defect: d),
                          ),
                          child: Tooltip(
                            message:
                                '${d.title}\n$severityLabel',
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Container(
                                  width: 28,
                                  height: 28,
                                  decoration: BoxDecoration(
                                    color: severityColor,
                                    shape: BoxShape.circle,
                                    border: Border.all(
                                        color: Colors.white, width: 2),
                                    boxShadow: [
                                      BoxShadow(
                                        color: Colors.black
                                            .withValues(alpha: 0.3),
                                        blurRadius: 4,
                                        offset: const Offset(0, 2),
                                      ),
                                    ],
                                  ),
                                  child: const Icon(
                                      Icons.warning_amber,
                                      color: Colors.white,
                                      size: 16),
                                ),
                                // Pin tail
                                Container(
                                  width: 3,
                                  height: 8,
                                  color: severityColor,
                                ),
                              ],
                            ),
                          ),
                        ),
                      );
                    },
                  )
                  .toList(),
            ),
          ],
        ),

        // Map action buttons (bottom-right)
        Positioned(
          right: 12,
          bottom: 24,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Fit all elements
              FloatingActionButton.small(
                heroTag: 'fit_bounds',
                tooltip: 'Alle Elemente anzeigen',
                onPressed: _fitToBounds,
                child: const Icon(Icons.fit_screen),
              ),
              const SizedBox(height: 8),
              // Center on current location
              FloatingActionButton.small(
                heroTag: 'my_location',
                tooltip: 'Mein Standort',
                onPressed: _locating ? null : _centerOnLocation,
                child: _locating
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Icon(Icons.my_location),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Element detail page — tabbed: Details / Prüfungen / Mängel
// ─────────────────────────────────────────────────────────────────────────────

class _ElementDetailPage extends ConsumerStatefulWidget {
  final InfElementModel element;
  const _ElementDetailPage({required this.element});

  @override
  ConsumerState<_ElementDetailPage> createState() =>
      _ElementDetailPageState();
}

class _ElementDetailPageState extends ConsumerState<_ElementDetailPage>
    with SingleTickerProviderStateMixin {
  late final TabController _tab;
  late Future<List<InfInspectionExecutionModel>> _inspectionsFuture;
  late Future<List<InfDefectModel>> _defectsFuture;

  @override
  void initState() {
    super.initState();
    _tab = TabController(length: 3, vsync: this);
    _loadData();
  }

  void _loadData() {
    final local = ref.read(infrastructureLocalDatasourceProvider);
    _inspectionsFuture =
        local.getInspectionsForElement(widget.element.elementId);
    _defectsFuture =
        local.getDefectsForElement(widget.element.elementId);
  }

  void _refreshDefects() {
    setState(() {
      final local = ref.read(infrastructureLocalDatasourceProvider);
      _defectsFuture =
          local.getDefectsForElement(widget.element.elementId);
    });
  }

  Future<void> _editDefect(BuildContext ctx, InfDefectModel defect) async {
    final result = await showModalBottomSheet<bool>(
      context: ctx,
      isScrollControlled: true,
      builder: (_) => _DefectEditSheet(defect: defect),
    );
    if (result == true) _refreshDefects();
  }

  @override
  void dispose() {
    _tab.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final element = widget.element;
    final color = _stateColor(element.status);

    // Pending inspections for this element → "Prüfung starten" button
    final pendingAsync = ref.watch(infPendingInspectionsProvider);
    final elementInspections = pendingAsync.valueOrNull
            ?.where((i) => i.elementId == element.elementId)
            .toList() ??
        [];

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(element.name, style: const TextStyle(fontSize: 16)),
            Text(element.code,
                style: TextStyle(
                    fontSize: 12,
                    color: Theme.of(context)
                        .colorScheme
                        .onSurface
                        .withValues(alpha: 0.6))),
          ],
        ),
        bottom: TabBar(
          controller: _tab,
          tabs: const [
            Tab(icon: Icon(Icons.info_outline), text: 'Details'),
            Tab(icon: Icon(Icons.checklist), text: 'Prüfungen'),
            Tab(icon: Icon(Icons.warning_amber_outlined), text: 'Mängel'),
          ],
        ),
      ),
      floatingActionButton: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          if (elementInspections.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: FloatingActionButton.extended(
                heroTag: 'start_inspection',
                icon: const Icon(Icons.play_circle_outline),
                label: Text(elementInspections.first.status == 'in_progress'
                    ? 'Prüfung fortsetzen'
                    : 'Prüfung starten'),
                backgroundColor: Colors.blue,
                onPressed: () => Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) => InfInspectionPage(
                        executionId: elementInspections.first.executionId),
                  ),
                ),
              ),
            ),
          FloatingActionButton.extended(
            heroTag: 'add_defect',
            icon: const Icon(Icons.add_alert),
            label: const Text('Mangel erfassen'),
            backgroundColor: Colors.orange,
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => InfDefectFormPage(
                  preselectedElementId: element.elementId,
                  preselectedElementName: element.name,
                ),
              ),
            ),
          ),
        ],
      ),
      body: TabBarView(
        controller: _tab,
        children: [
          // ── Details tab ─────────────────────────────────────────────────
          ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Container(
                padding: const EdgeInsets.symmetric(
                    horizontal: 16, vertical: 10),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(8),
                  border:
                      Border.all(color: color.withValues(alpha: 0.3)),
                ),
                child: Row(
                  children: [
                    Icon(_typeIcon(element.typeCode), color: color),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(element.typeDisplayName,
                              style: TextStyle(
                                  fontSize: 13,
                                  color: Colors.grey.shade700)),
                          Text(_stateLabel(element.status),
                              style: TextStyle(
                                  fontWeight: FontWeight.w600,
                                  color: color)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              _InfoRow('Code', element.code),
              if (element.kmLocation != null)
                _InfoRow('km-Lage',
                    element.kmLocation!.toStringAsFixed(3)),
              if (element.latitude != null && element.longitude != null)
                _InfoRow(
                    'Koordinaten',
                    '${element.latitude!.toStringAsFixed(6)}, '
                        '${element.longitude!.toStringAsFixed(6)}'),
              if (element.parentElementId != null)
                _InfoRow('Übergeordnet',
                    'Element #${element.parentElementId}'),
            ],
          ),

          // ── Inspections tab ─────────────────────────────────────────────
          FutureBuilder<List<InfInspectionExecutionModel>>(
            future: _inspectionsFuture,
            builder: (ctx, snap) {
              if (snap.connectionState == ConnectionState.waiting) {
                return const Center(child: CircularProgressIndicator());
              }
              final items = snap.data ?? [];
              if (items.isEmpty) {
                return Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.checklist,
                          size: 48, color: Colors.grey.shade400),
                      const SizedBox(height: 8),
                      Text('Keine Prüfungen vorhanden',
                          style:
                              TextStyle(color: Colors.grey.shade600)),
                      if (elementInspections.isNotEmpty) ...[
                        const SizedBox(height: 16),
                        FilledButton.icon(
                          icon: const Icon(Icons.play_circle_outline),
                          label: const Text('Prüfung starten'),
                          onPressed: () => Navigator.of(context).push(
                            MaterialPageRoute(
                              builder: (_) => InfInspectionPage(
                                  executionId: elementInspections
                                      .first.executionId),
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                );
              }
              return ListView.builder(
                itemCount: items.length,
                itemBuilder: (_, i) {
                  final ins = items[i];
                  final dateStr = ins.plannedDate != null
                      ? DateFormat('dd.MM.yyyy')
                          .format(ins.plannedDate!)
                      : '—';
                  final isPending = ins.status == 'scheduled' ||
                      ins.status == 'in_progress';
                  final statusColor = switch (ins.status) {
                    'completed' => Colors.green,
                    'in_progress' => Colors.orange,
                    _ => Colors.blue,
                  };
                  final statusLabel = switch (ins.status) {
                    'completed' => 'Abgeschlossen',
                    'in_progress' => 'In Bearbeitung',
                    'scheduled' => 'Geplant',
                    _ => ins.status,
                  };
                  return ListTile(
                    leading: Icon(Icons.checklist, color: statusColor),
                    title: Text(ins.inspectionEventName ??
                        'Prüfung vom $dateStr'),
                    subtitle: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Datum: $dateStr'),
                        if (ins.result != null)
                          Text('Ergebnis: ${ins.result}'),
                      ],
                    ),
                    isThreeLine: ins.result != null,
                    trailing: Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 8, vertical: 4),
                      decoration: BoxDecoration(
                        color: statusColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(statusLabel,
                          style: TextStyle(
                              fontSize: 11, color: statusColor)),
                    ),
                    onTap: isPending
                        ? () => Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (_) => InfInspectionPage(
                                    executionId: ins.executionId),
                              ),
                            )
                        : null,
                  );
                },
              );
            },
          ),

          // ── Defects tab ──────────────────────────────────────────────────
          FutureBuilder<List<InfDefectModel>>(
            future: _defectsFuture,
            builder: (ctx, snap) {
              if (snap.connectionState == ConnectionState.waiting) {
                return const Center(child: CircularProgressIndicator());
              }
              final items = snap.data ?? [];
              if (items.isEmpty) {
                return const Center(
                    child: Text('Keine Mängel vorhanden'));
              }
              return ListView.builder(
                itemCount: items.length,
                itemBuilder: (_, i) {
                  final d = items[i];
                  final severityColor = switch (d.severity) {
                    'critical' => Colors.red,
                    'major' => Colors.orange,
                    _ => Colors.yellow.shade800,
                  };
                  final severityLabel = switch (d.severity) {
                    'critical' => 'Kritisch',
                    'major' => 'Schwer',
                    _ => 'Leicht',
                  };
                  final statusLabel = switch (d.status) {
                    'resolved' => 'Behoben',
                    'in_progress' => 'In Bearbeitung',
                    'verified' => 'Verifiziert',
                    _ => 'Offen',
                  };
                  return ListTile(
                    leading: Icon(Icons.warning_amber,
                        color: severityColor),
                    title: Text(d.title,
                        style: const TextStyle(
                            fontWeight: FontWeight.w500)),
                    subtitle: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (d.description != null &&
                            d.description!.isNotEmpty)
                          Text(d.description!,
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(fontSize: 12)),
                        if (d.createdAt != null)
                          Text(
                            DateFormat('dd.MM.yyyy')
                                .format(d.createdAt!),
                            style: TextStyle(
                                fontSize: 11,
                                color: Colors.grey.shade600),
                          ),
                      ],
                    ),
                    trailing: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Text(severityLabel,
                            style: TextStyle(
                                fontSize: 11,
                                color: severityColor,
                                fontWeight: FontWeight.w600)),
                        Text(statusLabel,
                            style: TextStyle(
                                fontSize: 10,
                                color: Colors.grey.shade600)),
                      ],
                    ),
                    isThreeLine: d.description != null,
                    onTap: () => _editDefect(context, d),
                  );
                },
              );
            },
          ),
        ],
      ),
    );
  }
}

class _InfoRow extends StatelessWidget {
  final String label;
  final String value;
  const _InfoRow(this.label, this.value);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 120,
            child: Text(label,
                style: TextStyle(
                    fontSize: 13,
                    color: Colors.grey.shade600,
                    fontWeight: FontWeight.w500)),
          ),
          Expanded(
            child: Text(value, style: const TextStyle(fontSize: 13)),
          ),
        ],
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Defect edit bottom sheet
// ─────────────────────────────────────────────────────────────────────────────

class _DefectEditSheet extends ConsumerStatefulWidget {
  final InfDefectModel defect;
  const _DefectEditSheet({required this.defect});

  @override
  ConsumerState<_DefectEditSheet> createState() => _DefectEditSheetState();
}

class _DefectEditSheetState extends ConsumerState<_DefectEditSheet> {
  late String _status;
  late String _severity;
  final _notesCtrl = TextEditingController();
  bool _saving = false;
  late List<String> _photos;

  @override
  void initState() {
    super.initState();
    _status = widget.defect.status;
    _severity = widget.defect.severity;
    _notesCtrl.text = widget.defect.userNotes ?? '';
    _photos = List<String>.from(widget.defect.photos);
  }

  @override
  void dispose() {
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    setState(() => _saving = true);
    try {
      final local = ref.read(infrastructureLocalDatasourceProvider);
      final defect = widget.defect;

      // Update locally first
      defect
        ..status = _status
        ..severity = _severity
        ..userNotes = _notesCtrl.text.trim().isEmpty
            ? null
            : _notesCtrl.text.trim()
        ..photos = _photos
        ..needsUpload = true;
      await local.saveDefect(defect);

      // Try to sync immediately if defect has server ID
      if (defect.defectId != null) {
        try {
          final remote = ref.read(infrastructureRemoteDatasourceProvider);
          await remote.updateDefect(defect.defectId!, {
            'status': _status,
            'severity': _severity,
            if (_notesCtrl.text.trim().isNotEmpty)
              'user_notes': _notesCtrl.text.trim(),
          });
          defect.needsUpload = false;
          await local.saveDefect(defect);
        } catch (_) {
          // Keep needsUpload = true for background sync
        }
      }

      ref.invalidate(infOpenDefectsProvider);
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text('Fehler: $e'), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.of(context).viewInsets.bottom;
    final d = widget.defect;
    final severityColor = switch (d.severity) {
      'critical' => Colors.red,
      'major' => Colors.orange,
      _ => Colors.yellow.shade800,
    };

    return Padding(
      padding: EdgeInsets.fromLTRB(16, 16, 16, 16 + bottom),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Title row
          Row(
            children: [
              Icon(Icons.warning_amber, color: severityColor),
              const SizedBox(width: 8),
              Expanded(
                child: Text(d.title,
                    style: const TextStyle(
                        fontSize: 16, fontWeight: FontWeight.w600)),
              ),
              IconButton(
                icon: const Icon(Icons.close),
                onPressed: () => Navigator.of(context).pop(false),
              ),
            ],
          ),
          const SizedBox(height: 16),

          // Status selector
          Text('Status',
              style: TextStyle(
                  fontSize: 12,
                  color: Colors.grey.shade600,
                  fontWeight: FontWeight.w500)),
          const SizedBox(height: 6),
          SegmentedButton<String>(
            segments: const [
              ButtonSegment(value: 'open', label: Text('Offen')),
              ButtonSegment(
                  value: 'in_progress', label: Text('In Bearb.')),
              ButtonSegment(value: 'resolved', label: Text('Behoben')),
            ],
            selected: {_status},
            onSelectionChanged: (s) => setState(() => _status = s.first),
          ),
          const SizedBox(height: 16),

          // Severity selector
          Text('Schweregrad',
              style: TextStyle(
                  fontSize: 12,
                  color: Colors.grey.shade600,
                  fontWeight: FontWeight.w500)),
          const SizedBox(height: 6),
          SegmentedButton<String>(
            segments: const [
              ButtonSegment(value: 'minor', label: Text('Leicht')),
              ButtonSegment(value: 'major', label: Text('Schwer')),
              ButtonSegment(value: 'critical', label: Text('Kritisch')),
            ],
            selected: {_severity},
            onSelectionChanged: (s) =>
                setState(() => _severity = s.first),
          ),
          const SizedBox(height: 16),

          // Notes
          TextField(
            controller: _notesCtrl,
            decoration: const InputDecoration(
              labelText: 'Notizen / Maßnahmen',
              border: OutlineInputBorder(),
            ),
            maxLines: 3,
          ),
          const SizedBox(height: 16),

          PhotoPickerSection(
            photos: _photos,
            onChanged: (p) => setState(() => _photos = p),
          ),
          const SizedBox(height: 16),

          // Save button
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              icon: _saving
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(
                          strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.save),
              label: const Text('Speichern'),
              onPressed: _saving ? null : _save,
            ),
          ),
        ],
      ),
    );
  }
}
