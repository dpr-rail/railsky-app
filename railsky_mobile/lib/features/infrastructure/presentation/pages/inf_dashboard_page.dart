import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../providers/inf_provider.dart';
import 'inf_element_list_page.dart';
import 'inf_defect_form_page.dart';
import 'inf_inspection_page.dart';
import '../../../modules/presentation/providers/module_provider.dart';
import '../../data/models/inf_defect_model.dart';
import '../../data/datasources/infrastructure_local_datasource.dart';
import '../../data/datasources/infrastructure_remote_datasource.dart';
import '../widgets/photo_picker_section.dart';

class InfDashboardPage extends ConsumerStatefulWidget {
  const InfDashboardPage({super.key});

  @override
  ConsumerState<InfDashboardPage> createState() => _InfDashboardPageState();
}

class _InfDashboardPageState extends ConsumerState<InfDashboardPage> {
  String? _severityFilter; // null = Alle, 'critical', 'major', 'minor'

  @override
  Widget build(BuildContext context) {
    final moduleState = ref.watch(moduleNotifierProvider);
    final selectedLineId = moduleState.selectedLineId;

    final inspectionsAsync = ref.watch(infPendingInspectionsProvider);
    final defectsAsync = ref.watch(infOpenDefectsProvider);
    final syncNotifier = ref.watch(infSyncNotifierProvider);

    // Load elements for line filtering if a line is selected
    final lineElementsAsync = selectedLineId != null
        ? ref.watch(infElementsProvider(lineId: selectedLineId))
        : null;

    var inspections = inspectionsAsync.valueOrNull ?? [];
    var defects = defectsAsync.valueOrNull ?? [];

    // Filter by selected line
    if (selectedLineId != null) {
      final lineElements = lineElementsAsync?.valueOrNull;
      if (lineElements != null) {
        final elementIds = lineElements.map((e) => e.elementId).toSet();
        inspections = inspections
            .where((i) => elementIds.contains(i.elementId))
            .toList();
      }
      defects = defects.where((d) => d.lineId == selectedLineId).toList();
    }

    // Apply severity filter
    final filteredDefects = _severityFilter == null
        ? defects
        : defects.where((d) => d.severity == _severityFilter).toList();

    return RefreshIndicator(
      onRefresh: () => ref.read(infSyncNotifierProvider.notifier).syncAll(),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          if (syncNotifier.hasError)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Material(
                color: Colors.red.shade50,
                borderRadius: BorderRadius.circular(8),
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Text(
                    'Sync-Fehler: ${syncNotifier.error}',
                    style: TextStyle(color: Colors.red.shade800, fontSize: 13),
                  ),
                ),
              ),
            ),

          // Quick actions
          Row(
            children: [
              Expanded(
                child: _QuickActionCard(
                  icon: Icons.add_alert,
                  label: 'Mangel erfassen',
                  color: Colors.orange,
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute(
                        builder: (_) => const InfDefectFormPage()),
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _QuickActionCard(
                  icon: Icons.map_outlined,
                  label: 'Elemente',
                  color: Colors.blue,
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute(
                        builder: (_) =>
                            InfElementListPage(lineId: selectedLineId)),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),

          // Pending inspections header
          _SectionHeader(title: 'Anstehende Prüfungen', asyncValue: inspectionsAsync),
          if (inspectionsAsync.isLoading)
            const Center(child: CircularProgressIndicator())
          else if (inspectionsAsync.hasError)
            Text('Fehler: ${inspectionsAsync.error}',
                style: TextStyle(color: Colors.red.shade700))
          else if (inspections.isEmpty)
            const _EmptyCard(message: 'Keine anstehenden Prüfungen')
          else
            ...inspections.take(5).map((i) => _InspectionCard(
                  inspection: i,
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) =>
                          InfInspectionPage(executionId: i.executionId),
                    ),
                  ),
                )),

          const SizedBox(height: 20),

          // Open defects header + severity filter chips
          _SectionHeader(title: 'Offene Mängel', asyncValue: defectsAsync),
          if (!defectsAsync.isLoading && !defectsAsync.hasError && defects.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    _SeverityChip(
                      label: 'Alle',
                      color: Colors.grey,
                      selected: _severityFilter == null,
                      onTap: () => setState(() => _severityFilter = null),
                    ),
                    const SizedBox(width: 6),
                    _SeverityChip(
                      label: 'Kritisch',
                      color: Colors.red,
                      selected: _severityFilter == 'critical',
                      onTap: () => setState(() => _severityFilter =
                          _severityFilter == 'critical' ? null : 'critical'),
                    ),
                    const SizedBox(width: 6),
                    _SeverityChip(
                      label: 'Schwer',
                      color: Colors.orange,
                      selected: _severityFilter == 'major',
                      onTap: () => setState(() => _severityFilter =
                          _severityFilter == 'major' ? null : 'major'),
                    ),
                    const SizedBox(width: 6),
                    _SeverityChip(
                      label: 'Leicht',
                      color: Colors.yellow.shade800,
                      selected: _severityFilter == 'minor',
                      onTap: () => setState(() => _severityFilter =
                          _severityFilter == 'minor' ? null : 'minor'),
                    ),
                  ],
                ),
              ),
            ),
          if (defectsAsync.isLoading)
            const Center(child: CircularProgressIndicator())
          else if (defectsAsync.hasError)
            Text('Fehler: ${defectsAsync.error}',
                style: TextStyle(color: Colors.red.shade700))
          else if (filteredDefects.isEmpty)
            _EmptyCard(
              message: _severityFilter != null
                  ? 'Keine Mängel mit diesem Schweregrad'
                  : 'Keine offenen Mängel',
            )
          else
            ...filteredDefects.take(10).map((d) => _DefectCard(defect: d)),

          const SizedBox(height: 16),
        ],
      ),
    );
  }
}

class _SectionHeader extends StatelessWidget {
  final String title;
  final AsyncValue<dynamic> asyncValue;

  const _SectionHeader({required this.title, required this.asyncValue});

  @override
  Widget build(BuildContext context) {
    final count = asyncValue.valueOrNull is List
        ? (asyncValue.valueOrNull as List).length
        : null;

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          Text(title,
              style:
                  const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
          if (count != null) ...[
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
              decoration: BoxDecoration(
                color: Theme.of(context).primaryColor,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Text(
                '$count',
                style: const TextStyle(color: Colors.white, fontSize: 12),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _EmptyCard extends StatelessWidget {
  final String message;
  const _EmptyCard({required this.message});

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Center(
          child: Text(message,
              style: TextStyle(color: Colors.grey.shade600, fontSize: 14)),
        ),
      ),
    );
  }
}

class _QuickActionCard extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color color;
  final VoidCallback onTap;

  const _QuickActionCard({
    required this.icon,
    required this.label,
    required this.color,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      elevation: 2,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 12),
          child: Column(
            children: [
              Icon(icon, size: 32, color: color),
              const SizedBox(height: 8),
              Text(label,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.w500)),
            ],
          ),
        ),
      ),
    );
  }
}

class _SeverityChip extends StatelessWidget {
  final String label;
  final Color color;
  final bool selected;
  final VoidCallback onTap;

  const _SeverityChip({
    required this.label,
    required this.color,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 150),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: selected ? color : color.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: color, width: selected ? 0 : 1),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w600,
            color: selected ? Colors.white : color,
          ),
        ),
      ),
    );
  }
}

class _InspectionCard extends StatelessWidget {
  final dynamic inspection;
  final VoidCallback onTap;

  const _InspectionCard({required this.inspection, required this.onTap});

  @override
  Widget build(BuildContext context) {
    final isOverdue = inspection.plannedDate != null &&
        inspection.plannedDate!.isBefore(DateTime.now());
    final dateStr = inspection.plannedDate != null
        ? DateFormat('dd.MM.yyyy').format(inspection.plannedDate!)
        : '-';

    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: ListTile(
        leading: Icon(
          Icons.checklist,
          color: isOverdue ? Colors.red : Colors.blue,
        ),
        title: Text(inspection.elementName ?? 'Element ${inspection.elementId}',
            style: const TextStyle(fontWeight: FontWeight.w500)),
        subtitle: Text('Geplant: $dateStr'),
        trailing: Container(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
          decoration: BoxDecoration(
            color: inspection.status == 'in_progress'
                ? Colors.orange.shade100
                : Colors.blue.shade100,
            borderRadius: BorderRadius.circular(8),
          ),
          child: Text(
            inspection.status == 'in_progress' ? 'In Bearbeitung' : 'Geplant',
            style: TextStyle(
              fontSize: 11,
              color: inspection.status == 'in_progress'
                  ? Colors.orange.shade800
                  : Colors.blue.shade800,
            ),
          ),
        ),
        onTap: onTap,
      ),
    );
  }
}

class _DefectCard extends ConsumerWidget {
  final InfDefectModel defect;
  const _DefectCard({required this.defect});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final severityColor = switch (defect.severity) {
      'critical' => Colors.red,
      'major' => Colors.orange,
      _ => Colors.yellow.shade800,
    };
    final severityLabel = switch (defect.severity) {
      'critical' => 'Kritisch',
      'major' => 'Schwer',
      _ => 'Leicht',
    };
    final statusLabel = switch (defect.status) {
      'in_progress' => 'In Bearbeitung',
      'resolved' => 'Behoben',
      _ => 'Offen',
    };

    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: ListTile(
        leading: Icon(Icons.warning_amber, color: severityColor),
        title: Text(defect.title,
            style: const TextStyle(fontWeight: FontWeight.w500)),
        subtitle: Text(defect.elementName ?? ''),
        trailing: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            Text(severityLabel,
                style: TextStyle(
                    fontSize: 12,
                    color: severityColor,
                    fontWeight: FontWeight.w600)),
            Text(statusLabel,
                style: TextStyle(
                    fontSize: 11, color: Colors.grey.shade600)),
          ],
        ),
        onTap: () async {
          final result = await showModalBottomSheet<bool>(
            context: context,
            isScrollControlled: true,
            builder: (_) => _DefectEditSheet(defect: defect),
          );
          if (result == true) {
            ref.invalidate(infOpenDefectsProvider);
          }
        },
      ),
    );
  }
}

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
      final local = ref.read(
          infrastructureLocalDatasourceProvider);
      final defect = widget.defect
        ..status = _status
        ..severity = _severity
        ..userNotes = _notesCtrl.text.trim().isEmpty
            ? null
            : _notesCtrl.text.trim()
        ..photos = _photos
        ..needsUpload = true;
      await local.saveDefect(defect);

      if (defect.defectId != null) {
        try {
          final remote = ref.read(
              infrastructureRemoteDatasourceProvider);
          await remote.updateDefect(defect.defectId!, {
            'status': _status,
            'severity': _severity,
            if (_notesCtrl.text.trim().isNotEmpty)
              'user_notes': _notesCtrl.text.trim(),
          });
          defect.needsUpload = false;
          await local.saveDefect(defect);
        } catch (_) {}
      }

      ref.invalidate(infOpenDefectsProvider);
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text('Fehler: $e'),
              backgroundColor: Colors.red),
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
          if (d.elementName != null) ...[
            const SizedBox(height: 4),
            Text(d.elementName!,
                style: TextStyle(
                    fontSize: 13, color: Colors.grey.shade600)),
          ],
          const SizedBox(height: 16),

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
            onSelectionChanged: (s) =>
                setState(() => _status = s.first),
          ),
          const SizedBox(height: 16),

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
