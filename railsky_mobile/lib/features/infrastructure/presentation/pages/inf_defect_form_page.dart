import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
import '../../data/datasources/infrastructure_local_datasource.dart';
import '../../data/datasources/infrastructure_remote_datasource.dart';
import '../../data/models/inf_defect_model.dart';
import '../../data/models/inf_element_model.dart';
import '../../data/models/inf_line_model.dart';
import '../providers/inf_provider.dart';
import '../../../modules/presentation/providers/module_provider.dart';
import '../widgets/photo_picker_section.dart';

// Location mode for the defect
enum _LocationMode { element, coordinates, kilometer }

class InfDefectFormPage extends ConsumerStatefulWidget {
  final int? inspectionExecutionId;
  final int? preselectedElementId;
  final String? preselectedElementName;

  const InfDefectFormPage({
    super.key,
    this.inspectionExecutionId,
    this.preselectedElementId,
    this.preselectedElementName,
  });

  @override
  ConsumerState<InfDefectFormPage> createState() => _InfDefectFormPageState();
}

class _InfDefectFormPageState extends ConsumerState<InfDefectFormPage> {
  final _formKey = GlobalKey<FormState>();
  final _titleCtrl = TextEditingController();
  final _descriptionCtrl = TextEditingController();
  final _kmCtrl = TextEditingController();

  String _severity = 'minor';
  bool _isSaving = false;
  List<String> _photos = [];

  // Location mode
  _LocationMode _locationMode = _LocationMode.element;

  // Element mode
  int? _selectedElementId;
  String? _selectedElementName;

  // Coordinates mode
  double? _latitude;
  double? _longitude;
  bool _loadingGps = false;

  // Kilometer mode
  int? _selectedLineId;
  String? _selectedLineName;

  @override
  void initState() {
    super.initState();
    if (widget.preselectedElementId != null) {
      _selectedElementId = widget.preselectedElementId;
      _selectedElementName = widget.preselectedElementName;
      _locationMode = _LocationMode.element;
    }
    // Pre-fill globally selected line for km mode
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final moduleState = ref.read(moduleNotifierProvider);
      if (moduleState.selectedLineId != null) {
        setState(() {
          _selectedLineId = moduleState.selectedLineId;
          _selectedLineName = moduleState.selectedLineName;
        });
      }
    });
  }

  @override
  void dispose() {
    _titleCtrl.dispose();
    _descriptionCtrl.dispose();
    _kmCtrl.dispose();
    super.dispose();
  }

  // ── GPS ───────────────────────────────────────────────────────────────────

  Future<void> _captureGps() async {
    setState(() => _loadingGps = true);
    try {
      LocationPermission permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.deniedForever ||
          permission == LocationPermission.denied) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
                content: Text('GPS-Berechtigung verweigert'),
                backgroundColor: Colors.orange),
          );
        }
        return;
      }
      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 15),
        ),
      );
      setState(() {
        _latitude = pos.latitude;
        _longitude = pos.longitude;
      });
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text('GPS-Fehler: $e'), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _loadingGps = false);
    }
  }

  // ── Save ──────────────────────────────────────────────────────────────────

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;

    // Validate location fields
    if (_locationMode == _LocationMode.kilometer) {
      if (_selectedLineId == null) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
              content: Text('Bitte Strecke auswählen'),
              backgroundColor: Colors.orange),
        );
        return;
      }
      if (_kmCtrl.text.trim().isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
              content: Text('Bitte Kilometrierung eingeben'),
              backgroundColor: Colors.orange),
        );
        return;
      }
    }

    setState(() => _isSaving = true);

    try {
      final remote = ref.read(infrastructureRemoteDatasourceProvider);
      final local = ref.read(infrastructureLocalDatasourceProvider);

      // Convert local photos to base64 for upload
      final photoData = await Future.wait(
        _photos.map((path) async {
          try {
            final bytes = await File(path).readAsBytes();
            return 'data:image/jpeg;base64,${base64Encode(bytes)}';
          } catch (_) {
            return path; // keep as-is if read fails (might already be URL)
          }
        }),
      );

      final payload = {
        'title': _titleCtrl.text.trim(),
        if (_descriptionCtrl.text.trim().isNotEmpty)
          'description': _descriptionCtrl.text.trim(),
        'severity': _severity,
        if (widget.inspectionExecutionId != null)
          'inspection_execution_id': widget.inspectionExecutionId,
        if (_photos.isNotEmpty) 'photos': photoData,
        // Location fields by mode
        if (_locationMode == _LocationMode.element &&
            _selectedElementId != null)
          'element_id': _selectedElementId,
        if (_locationMode == _LocationMode.coordinates && _latitude != null)
          'latitude': _latitude,
        if (_locationMode == _LocationMode.coordinates && _longitude != null)
          'longitude': _longitude,
        if (_locationMode == _LocationMode.kilometer &&
            _selectedLineId != null)
          'line_id': _selectedLineId,
        if (_locationMode == _LocationMode.kilometer &&
            _kmCtrl.text.trim().isNotEmpty)
          'km_location':
              double.tryParse(_kmCtrl.text.trim().replaceAll(',', '.')),
      };

      try {
        final created = await remote.createDefect(payload);
        await local.saveDefect(created);
      } catch (_) {
        // Offline fallback
        final offline = InfDefectModel()
          ..title = _titleCtrl.text.trim()
          ..description = _descriptionCtrl.text.trim().isEmpty
              ? null
              : _descriptionCtrl.text.trim()
          ..severity = _severity
          ..status = 'open'
          ..needsUpload = true
          ..createdAt = DateTime.now()
          ..inspectionExecutionId = widget.inspectionExecutionId
          ..photos = _photos; // store file paths for later upload

        if (_locationMode == _LocationMode.element) {
          offline.elementId = _selectedElementId;
          offline.elementName = _selectedElementName;
        } else if (_locationMode == _LocationMode.coordinates) {
          offline.latitude = _latitude;
          offline.longitude = _longitude;
        } else if (_locationMode == _LocationMode.kilometer) {
          offline.lineId = _selectedLineId;
          offline.kmLocation = double.tryParse(
              _kmCtrl.text.trim().replaceAll(',', '.'));
        }

        await local.saveDefect(offline);
      }

      ref.invalidate(infOpenDefectsProvider);

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
              content: Text('Mangel erfasst'),
              backgroundColor: Colors.green),
        );
        Navigator.of(context).pop();
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text('Fehler: $e'), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  // ── Pickers ───────────────────────────────────────────────────────────────

  void _showElementPicker(List<InfElementModel> elements) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
      builder: (ctx) => _ElementPickerSheet(
        elements: elements,
        onSelected: (e) {
          setState(() {
            _selectedElementId = e.elementId;
            _selectedElementName = e.name;
          });
          Navigator.of(ctx).pop();
        },
      ),
    );
  }

  void _showLinePicker(List<InfLineModel> lines) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
      builder: (ctx) => ListView(
        shrinkWrap: true,
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
        children: [
          const Text('Strecke auswählen',
              style:
                  TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
          const SizedBox(height: 12),
          ...lines.map(
            (l) => ListTile(
              leading: const Icon(Icons.route),
              title: Text(l.name),
              subtitle: l.kmStart != null
                  ? Text('${l.kmStart!.toStringAsFixed(1)} km')
                  : null,
              onTap: () {
                setState(() {
                  _selectedLineId = l.lineId;
                  _selectedLineName = l.name;
                });
                Navigator.of(ctx).pop();
              },
            ),
          ),
        ],
      ),
    );
  }

  // ── Build ─────────────────────────────────────────────────────────────────

  @override
  Widget build(BuildContext context) {
    final elementsAsync = ref.watch(infElementsProvider());
    final linesAsync = ref.watch(infLinesProvider);
    final moduleState = ref.watch(moduleNotifierProvider);
    final selectedLineName = moduleState.selectedLineName;

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Mangel erfassen', style: TextStyle(fontSize: 16)),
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
      ),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            // ── Severity ─────────────────────────────────────────────────
            _SectionLabel('Schweregrad'),
            SegmentedButton<String>(
              segments: const [
                ButtonSegment(
                    value: 'minor',
                    label: Text('Leicht'),
                    icon: Icon(Icons.warning_amber_outlined)),
                ButtonSegment(
                    value: 'major',
                    label: Text('Schwer'),
                    icon: Icon(Icons.warning_outlined)),
                ButtonSegment(
                    value: 'critical',
                    label: Text('Kritisch'),
                    icon: Icon(Icons.error_outline)),
              ],
              selected: {_severity},
              onSelectionChanged: (v) => setState(() => _severity = v.first),
            ),
            const SizedBox(height: 20),

            // ── Title ─────────────────────────────────────────────────────
            TextFormField(
              controller: _titleCtrl,
              decoration: const InputDecoration(
                labelText: 'Bezeichnung *',
                border: OutlineInputBorder(),
              ),
              validator: (v) =>
                  (v == null || v.trim().isEmpty) ? 'Pflichtfeld' : null,
              textCapitalization: TextCapitalization.sentences,
            ),
            const SizedBox(height: 12),

            TextFormField(
              controller: _descriptionCtrl,
              decoration: const InputDecoration(
                labelText: 'Beschreibung',
                border: OutlineInputBorder(),
              ),
              maxLines: 3,
              textCapitalization: TextCapitalization.sentences,
            ),
            const SizedBox(height: 20),

            // ── Location mode selector ────────────────────────────────────
            _SectionLabel('Ortsangabe'),
            SegmentedButton<_LocationMode>(
              segments: const [
                ButtonSegment(
                    value: _LocationMode.element,
                    label: Text('Element'),
                    icon: Icon(Icons.account_tree_outlined)),
                ButtonSegment(
                    value: _LocationMode.coordinates,
                    label: Text('GPS'),
                    icon: Icon(Icons.gps_fixed)),
                ButtonSegment(
                    value: _LocationMode.kilometer,
                    label: Text('km'),
                    icon: Icon(Icons.pin_drop_outlined)),
              ],
              selected: {_locationMode},
              onSelectionChanged: (v) =>
                  setState(() => _locationMode = v.first),
            ),
            const SizedBox(height: 12),

            // ── Location input by mode ────────────────────────────────────
            AnimatedSwitcher(
              duration: const Duration(milliseconds: 200),
              child: switch (_locationMode) {
                _LocationMode.element => _ElementLocationWidget(
                    key: const ValueKey('element'),
                    selectedName: _selectedElementName,
                    elementsAsync: elementsAsync,
                    onTap: () => elementsAsync.valueOrNull != null
                        ? _showElementPicker(elementsAsync.valueOrNull!)
                        : null,
                    onClear: () => setState(() {
                          _selectedElementId = null;
                          _selectedElementName = null;
                        }),
                  ),
                _LocationMode.coordinates => _CoordinatesWidget(
                    key: const ValueKey('coords'),
                    latitude: _latitude,
                    longitude: _longitude,
                    isLoading: _loadingGps,
                    onCapture: _captureGps,
                    onClear: () => setState(() {
                          _latitude = null;
                          _longitude = null;
                        }),
                  ),
                _LocationMode.kilometer => _KilometerWidget(
                    key: const ValueKey('km'),
                    selectedLineName: _selectedLineName,
                    kmController: _kmCtrl,
                    linesAsync: linesAsync,
                    // Only allow changing line if no global selection
                    onLineTap: moduleState.selectedLineId != null
                        ? null
                        : () => linesAsync.valueOrNull != null
                            ? _showLinePicker(linesAsync.valueOrNull!)
                            : null,
                  ),
              },
            ),

            const SizedBox(height: 20),

            // ── Photos ───────────────────────────────────────────────────
            PhotoPickerSection(
              photos: _photos,
              onChanged: (p) => setState(() => _photos = p),
            ),

            const SizedBox(height: 24),

            FilledButton.icon(
              onPressed: _isSaving ? null : _save,
              icon: _isSaving
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child:
                          CircularProgressIndicator(strokeWidth: 2))
                  : const Icon(Icons.save),
              label: const Text('Mangel speichern'),
              style: FilledButton.styleFrom(
                  minimumSize: const Size(double.infinity, 48)),
            ),
          ],
        ),
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Location sub-widgets
// ─────────────────────────────────────────────────────────────────────────────

class _SectionLabel extends StatelessWidget {
  final String text;
  const _SectionLabel(this.text);

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 8),
        child: Text(text,
            style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: Colors.grey.shade700)),
      );
}

class _LocationTile extends StatelessWidget {
  final IconData icon;
  final String text;
  final bool filled;
  final VoidCallback? onTap;
  final VoidCallback? onClear;

  const _LocationTile({
    required this.icon,
    required this.text,
    required this.filled,
    this.onTap,
    this.onClear,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding:
            const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
        decoration: BoxDecoration(
          border: Border.all(
              color: filled
                  ? Theme.of(context).colorScheme.primary
                  : Colors.grey.shade400),
          borderRadius: BorderRadius.circular(12),
          color: filled
              ? Theme.of(context).colorScheme.primary.withValues(alpha: 0.05)
              : null,
        ),
        child: Row(
          children: [
            Icon(icon,
                size: 20,
                color: filled
                    ? Theme.of(context).colorScheme.primary
                    : Colors.grey),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                text,
                style: TextStyle(
                    fontSize: 15,
                    color: filled ? Colors.black87 : Colors.grey.shade500),
              ),
            ),
            if (filled && onClear != null)
              IconButton(
                icon: const Icon(Icons.clear, size: 18),
                padding: EdgeInsets.zero,
                constraints: const BoxConstraints(),
                onPressed: onClear,
              )
            else if (onTap != null)
              Icon(Icons.arrow_drop_down, color: Colors.grey.shade400),
          ],
        ),
      ),
    );
  }
}

class _ElementLocationWidget extends StatelessWidget {
  final String? selectedName;
  final AsyncValue<List<InfElementModel>> elementsAsync;
  final VoidCallback? onTap;
  final VoidCallback onClear;

  const _ElementLocationWidget({
    super.key,
    required this.selectedName,
    required this.elementsAsync,
    required this.onTap,
    required this.onClear,
  });

  @override
  Widget build(BuildContext context) {
    if (elementsAsync.isLoading) {
      return const LinearProgressIndicator();
    }
    return _LocationTile(
      icon: selectedName != null
          ? Icons.account_tree
          : Icons.account_tree_outlined,
      text: selectedName ?? 'Element auswählen…',
      filled: selectedName != null,
      onTap: onTap,
      onClear: selectedName != null ? onClear : null,
    );
  }
}

class _CoordinatesWidget extends StatelessWidget {
  final double? latitude;
  final double? longitude;
  final bool isLoading;
  final VoidCallback onCapture;
  final VoidCallback onClear;

  const _CoordinatesWidget({
    super.key,
    required this.latitude,
    required this.longitude,
    required this.isLoading,
    required this.onCapture,
    required this.onClear,
  });

  @override
  Widget build(BuildContext context) {
    final hasCoords = latitude != null && longitude != null;

    return Column(
      children: [
        _LocationTile(
          icon: Icons.gps_fixed,
          text: hasCoords
              ? '${latitude!.toStringAsFixed(6)}, ${longitude!.toStringAsFixed(6)}'
              : 'Koordinaten noch nicht erfasst',
          filled: hasCoords,
          onClear: hasCoords ? onClear : null,
        ),
        const SizedBox(height: 8),
        OutlinedButton.icon(
          onPressed: isLoading ? null : onCapture,
          icon: isLoading
              ? const SizedBox(
                  width: 16,
                  height: 16,
                  child: CircularProgressIndicator(strokeWidth: 2))
              : const Icon(Icons.my_location, size: 18),
          label:
              Text(hasCoords ? 'Koordinaten aktualisieren' : 'GPS erfassen'),
          style: OutlinedButton.styleFrom(
              minimumSize: const Size(double.infinity, 44)),
        ),
      ],
    );
  }
}

class _KilometerWidget extends StatelessWidget {
  final String? selectedLineName;
  final TextEditingController kmController;
  final AsyncValue<List<InfLineModel>> linesAsync;
  final VoidCallback? onLineTap;

  const _KilometerWidget({
    super.key,
    required this.selectedLineName,
    required this.kmController,
    required this.linesAsync,
    required this.onLineTap,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        // Line selector
        if (linesAsync.isLoading)
          const LinearProgressIndicator()
        else
          _LocationTile(
            icon: Icons.route,
            text: selectedLineName ?? 'Strecke auswählen…',
            filled: selectedLineName != null,
            onTap: onLineTap,
          ),
        const SizedBox(height: 12),
        // km input
        TextFormField(
          controller: kmController,
          keyboardType:
              const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(
            labelText: 'Kilometrierung (z.B. 123,456)',
            border: const OutlineInputBorder(),
            prefixIcon: const Icon(Icons.pin_drop_outlined, size: 20),
            suffixText: 'km',
            suffixStyle:
                TextStyle(color: Colors.grey.shade600),
          ),
        ),
      ],
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Element picker bottom sheet
// ─────────────────────────────────────────────────────────────────────────────

class _ElementPickerSheet extends StatefulWidget {
  final List<InfElementModel> elements;
  final ValueChanged<InfElementModel> onSelected;

  const _ElementPickerSheet(
      {required this.elements, required this.onSelected});

  @override
  State<_ElementPickerSheet> createState() => _ElementPickerSheetState();
}

class _ElementPickerSheetState extends State<_ElementPickerSheet> {
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final filtered = widget.elements.where((e) {
      if (_query.isEmpty) return true;
      final q = _query.toLowerCase();
      return e.name.toLowerCase().contains(q) ||
          e.code.toLowerCase().contains(q) ||
          e.typeDisplayName.toLowerCase().contains(q);
    }).toList();

    return DraggableScrollableSheet(
      expand: false,
      initialChildSize: 0.6,
      maxChildSize: 0.9,
      minChildSize: 0.4,
      builder: (_, sc) => Column(
        children: [
          const SizedBox(height: 8),
          Container(
            width: 40,
            height: 4,
            decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(2)),
          ),
          const SizedBox(height: 12),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: TextField(
              autofocus: true,
              decoration: InputDecoration(
                hintText: 'Element suchen…',
                prefixIcon: const Icon(Icons.search, size: 20),
                isDense: true,
                contentPadding: const EdgeInsets.symmetric(
                    horizontal: 12, vertical: 10),
                border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8)),
              ),
              onChanged: (v) => setState(() => _query = v),
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: filtered.isEmpty
                ? Center(
                    child: Text('Keine Elemente gefunden',
                        style: TextStyle(color: Colors.grey.shade600)))
                : ListView.builder(
                    controller: sc,
                    itemCount: filtered.length,
                    itemBuilder: (_, i) {
                      final e = filtered[i];
                      return ListTile(
                        leading: const Icon(Icons.account_tree_outlined,
                            size: 20),
                        title: Text(e.name),
                        subtitle: Text(
                          [e.typeDisplayName, e.code]
                              .where((s) => s.isNotEmpty)
                              .join(' · '),
                          style: const TextStyle(fontSize: 12),
                        ),
                        onTap: () => widget.onSelected(e),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }
}
