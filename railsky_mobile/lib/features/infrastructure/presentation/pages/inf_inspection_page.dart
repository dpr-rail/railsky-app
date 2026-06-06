import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../data/datasources/infrastructure_local_datasource.dart';
import '../../data/datasources/infrastructure_remote_datasource.dart';
import '../../data/models/inf_checklist_cache_model.dart';
import '../../data/models/inf_checklist_draft_model.dart';
import '../../data/models/inf_checklist_models.dart';
import '../../data/models/inf_inspection_execution_model.dart';
import '../providers/inf_provider.dart';

class InfInspectionPage extends ConsumerStatefulWidget {
  final int executionId;
  const InfInspectionPage({super.key, required this.executionId});

  @override
  ConsumerState<InfInspectionPage> createState() => _InfInspectionPageState();
}

class _InfInspectionPageState extends ConsumerState<InfInspectionPage> {
  final _observationsCtrl = TextEditingController();
  final _notesCtrl = TextEditingController();

  ChecklistData? _checklist;
  bool _checklistLoading = true;
  String? _checklistError;
  bool _isOffline = false;

  // Draft results keyed by "{itemId}_{elementId}"
  final Map<String, DraftResult> _drafts = {};

  bool _isSaving = false;
  bool _isCompleting = false;

  @override
  void initState() {
    super.initState();
    _loadChecklist();
  }

  @override
  void dispose() {
    _observationsCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  String _draftKey(int itemId, int elementId) => '${itemId}_$elementId';

  DraftResult _draft(int itemId, int elementId) {
    final k = _draftKey(itemId, elementId);
    return _drafts.putIfAbsent(k, DraftResult.new);
  }

  // ── Load checklist: cache-first, then refresh from API ────────────────────

  Future<void> _loadChecklist() async {
    setState(() {
      _checklistLoading = true;
      _checklistError = null;
    });

    final local = ref.read(infrastructureLocalDatasourceProvider);

    // 1. Try Isar cache first (works offline)
    final cached = await local.getCachedChecklist(widget.executionId);
    if (cached != null) {
      final cl = ChecklistData.fromJson(cached);
      if (mounted) {
        setState(() {
          _checklist = cl.isEmpty ? null : cl;
          _checklistLoading = false;
        });
        _prefillDraftsFromServer(cl);
        await _loadLocalDrafts(); // local drafts override server state
      }
    }

    // 2. Try API in background to refresh cache
    try {
      final remote = ref.read(infrastructureRemoteDatasourceProvider);
      final raw = await remote.fetchExecutionChecklistRaw(widget.executionId);
      if (raw != null) {
        await local.cacheChecklist(widget.executionId, raw);
        final cl = ChecklistData.fromJson(raw);
        if (mounted) {
          setState(() {
            _checklist = cl.isEmpty ? null : cl;
            _isOffline = false;
            if (cached == null) _checklistLoading = false;
          });
          if (cached == null) {
            _prefillDraftsFromServer(cl);
            await _loadLocalDrafts();
          }
        }
      } else if (cached == null && mounted) {
        setState(() => _checklistLoading = false);
      }
    } on DioException catch (e) {
      if (mounted) {
        setState(() {
          _isOffline = _isConnectionError(e);
          if (cached == null) {
            _checklistError = _isOffline
                ? 'Offline – keine Checkliste im Cache'
                : 'Fehler: ${e.message}';
            _checklistLoading = false;
          } else {
            _checklistLoading = false;
          }
        });
      }
    } catch (e) {
      if (mounted && cached == null) {
        setState(() {
          _checklistError = e.toString();
          _checklistLoading = false;
        });
      } else if (mounted) {
        setState(() => _checklistLoading = false);
      }
    }
  }

  void _prefillDraftsFromServer(ChecklistData cl) {
    for (final section in cl.sections) {
      if (section.type == 'parent') {
        final elementId = section.elementId;
        if (elementId == null) continue;
        for (final item in section.items) {
          final r = item.existingResult;
          if (r != null) {
            final d = _draft(item.id, elementId);
            // Only prefill if no local draft exists yet
            if (d.result == null && d.measurementValue == null) {
              d.result = r.result;
              d.measurementValue = r.measurementValue?.toString();
              d.comment = r.comment;
            }
          }
        }
      } else {
        for (final inst in section.instances) {
          for (final item in inst.items) {
            final r = item.existingResult;
            if (r != null) {
              final d = _draft(item.id, inst.elementId);
              if (d.result == null && d.measurementValue == null) {
                d.result = r.result;
                d.measurementValue = r.measurementValue?.toString();
                d.comment = r.comment;
              }
            }
          }
        }
      }
    }
    setState(() {});
  }

  Future<void> _loadLocalDrafts() async {
    final local = ref.read(infrastructureLocalDatasourceProvider);
    final localDrafts = await local.getDrafts(widget.executionId);
    for (final ld in localDrafts) {
      final k = _draftKey(ld.checklistItemId, ld.elementId);
      // Local draft always wins over server prefill
      final d = _drafts.putIfAbsent(k, DraftResult.new);
      d.result = ld.result;
      d.measurementValue = ld.measurementValue;
      d.comment = ld.comment;
    }
    if (mounted) setState(() {});
  }

  // ── Save draft: write to Isar immediately, try API ────────────────────────

  Future<void> _saveDraft() async {
    setState(() => _isSaving = true);
    try {
      final local = ref.read(infrastructureLocalDatasourceProvider);
      final isarDrafts = _buildIsarDrafts(needsUpload: true);
      await local.saveDrafts(isarDrafts);

      // Try to push to API
      final payload = _buildApiPayload();
      if (payload.isNotEmpty) {
        try {
          final remote = ref.read(infrastructureRemoteDatasourceProvider);
          await remote.saveChecklistResults(widget.executionId, payload);
          // Mark as uploaded
          final saved = await local.getDrafts(widget.executionId);
          for (final d in saved) {
            if (d.needsUpload) await local.markDraftUploaded(d);
          }
          setState(() => _isOffline = false);
        } on DioException catch (e) {
          if (_isConnectionError(e)) setState(() => _isOffline = true);
        }
      }

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(_isOffline
              ? 'Lokal gespeichert – wird synchronisiert wenn online'
              : 'Entwurf gespeichert'),
          duration: const Duration(seconds: 2),
        ));
      }
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  // ── Complete: online → immediate; offline → queue ─────────────────────────

  Future<void> _complete(InfInspectionExecutionModel execution) async {
    setState(() => _isCompleting = true);
    try {
      final local = ref.read(infrastructureLocalDatasourceProvider);

      // Always persist drafts locally first
      final isarDrafts = _buildIsarDrafts(needsUpload: true);
      await local.saveDrafts(isarDrafts);

      final observations = _observationsCtrl.text.trim().isEmpty
          ? null
          : _observationsCtrl.text.trim();
      final notes =
          _notesCtrl.text.trim().isEmpty ? null : _notesCtrl.text.trim();

      try {
        final remote = ref.read(infrastructureRemoteDatasourceProvider);

        // Upload drafts
        final payload = _buildApiPayload();
        if (payload.isNotEmpty) {
          await remote.saveChecklistResults(widget.executionId, payload);
          final saved = await local.getDrafts(widget.executionId);
          for (final d in saved) {
            if (d.needsUpload) await local.markDraftUploaded(d);
          }
        }

        // Try complete
        final findings = await remote.completeExecution(
          widget.executionId,
          observations: observations,
          notes: notes,
        );

        if (!mounted) return;

        if (findings != null && findings.isNotEmpty) {
          final decisions = await showDialog<List<DefectDecision>>(
            context: context,
            barrierDismissible: false,
            builder: (_) => _DefectDecisionDialog(findings: findings),
          );
          if (!mounted) return;
          if (decisions == null) {
            setState(() => _isCompleting = false);
            return;
          }
          await remote.completeExecution(
            widget.executionId,
            observations: observations,
            notes: notes,
            defectDecisions: decisions.map((d) => d.toJson()).toList(),
          );
          if (!mounted) return;
        }

        // Online success
        execution
          ..status = 'completed'
          ..completedAt = DateTime.now()
          ..observations = observations
          ..notes = notes
          ..pendingComplete = false;
        await local.saveInspection(execution);
        _finishComplete();
      } on DioException catch (e) {
        if (!_isConnectionError(e)) rethrow;

        // Offline: queue the complete action
        execution
          ..pendingComplete = true
          ..pendingCompleteObservations = observations
          ..pendingCompleteNotes = notes;
        await local.saveInspection(execution);

        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
            content: Text(
                'Offline – Prüfung wird abgeschlossen sobald wieder online'),
            backgroundColor: Colors.orange,
            duration: Duration(seconds: 4),
          ));
          Navigator.of(context).pop();
        }
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text('Fehler: $e'), backgroundColor: Colors.red));
        setState(() => _isCompleting = false);
      }
    }
  }

  void _finishComplete() {
    ref.invalidate(infPendingInspectionsProvider);
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Prüfung abgeschlossen'),
          backgroundColor: Colors.green));
      Navigator.of(context).pop();
    }
  }

  // ── Helpers ───────────────────────────────────────────────────────────────

  List<InfChecklistDraftModel> _buildIsarDrafts({required bool needsUpload}) {
    final result = <InfChecklistDraftModel>[];
    _drafts.forEach((key, draft) {
      final parts = key.split('_');
      final itemId = int.tryParse(parts[0]);
      final elementId = int.tryParse(parts[1]);
      if (itemId == null || elementId == null) return;
      if (draft.result == null && draft.measurementValue == null) return;
      result.add(InfChecklistDraftModel()
        ..executionId = widget.executionId
        ..checklistItemId = itemId
        ..elementId = elementId
        ..result = draft.result
        ..measurementValue = draft.measurementValue
        ..comment = draft.comment
        ..needsUpload = needsUpload);
    });
    return result;
  }

  List<Map<String, dynamic>> _buildApiPayload() {
    final result = <Map<String, dynamic>>[];
    _drafts.forEach((key, draft) {
      final parts = key.split('_');
      final itemId = int.tryParse(parts[0]);
      final elementId = int.tryParse(parts[1]);
      if (itemId == null || elementId == null) return;
      if (draft.result == null && draft.measurementValue == null) return;
      result.add({
        'checklist_item_id': itemId,
        'element_id': elementId,
        if (draft.result != null) 'result': draft.result,
        if (draft.measurementValue != null)
          'measurement_value': double.tryParse(draft.measurementValue!),
        if (draft.comment != null && draft.comment!.isNotEmpty)
          'comment': draft.comment,
      });
    });
    return result;
  }

  bool _isConnectionError(DioException e) =>
      e.type == DioExceptionType.connectionError ||
      e.type == DioExceptionType.connectionTimeout ||
      e.type == DioExceptionType.sendTimeout ||
      e.type == DioExceptionType.receiveTimeout;

  // ── Build ─────────────────────────────────────────────────────────────────

  @override
  Widget build(BuildContext context) {
    final inspectionsAsync = ref.watch(infPendingInspectionsProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Prüfung durchführen'),
        actions: [
          if (_isOffline)
            const Padding(
              padding: EdgeInsets.symmetric(horizontal: 8),
              child: Icon(Icons.cloud_off, color: Colors.orange),
            ),
          if (_checklist != null)
            TextButton.icon(
              onPressed: _isSaving ? null : _saveDraft,
              icon: _isSaving
                  ? const SizedBox(
                      width: 14,
                      height: 14,
                      child: CircularProgressIndicator(strokeWidth: 2))
                  : const Icon(Icons.save_outlined),
              label: const Text('Entwurf'),
            ),
        ],
      ),
      body: inspectionsAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Text('Fehler: $e')),
        data: (inspections) {
          final execution = inspections
              .where((i) => i.executionId == widget.executionId)
              .firstOrNull;

          if (execution == null) {
            return const Center(child: Text('Prüfung nicht gefunden'));
          }

          // Show pending-complete banner
          final pendingBanner = execution.pendingComplete
              ? _OfflinePendingBanner(
                  onRetry: () => _complete(execution),
                )
              : null;

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (pendingBanner != null) ...[pendingBanner, const SizedBox(height: 12)],
              _HeaderCard(execution: execution),
              const SizedBox(height: 16),

              // Checklist sections
              if (_checklistLoading)
                const Center(
                  child: Padding(
                    padding: EdgeInsets.symmetric(vertical: 24),
                    child: CircularProgressIndicator(),
                  ),
                )
              else if (_checklistError != null)
                _ChecklistErrorCard(
                  error: _checklistError!,
                  onRetry: _loadChecklist,
                )
              else if (_checklist == null)
                const SizedBox.shrink()
              else
                ..._checklist!.sections.map(
                  (section) => _ChecklistSectionCard(
                    section: section,
                    drafts: _drafts,
                    onDraftChanged: (itemId, elementId, update) {
                      setState(() => update(_draft(itemId, elementId)));
                    },
                  ),
                ),

              const SizedBox(height: 16),
              _ObservationsSection(
                observationsCtrl: _observationsCtrl,
                notesCtrl: _notesCtrl,
              ),
              const SizedBox(height: 24),

              FilledButton.icon(
                onPressed: _isCompleting ? null : () => _complete(execution),
                icon: _isCompleting
                    ? const SizedBox(
                        width: 16,
                        height: 16,
                        child: CircularProgressIndicator(
                            strokeWidth: 2, color: Colors.white))
                    : const Icon(Icons.check_circle_outline),
                label: Text(execution.pendingComplete
                    ? 'Erneut versuchen'
                    : 'Prüfung abschließen'),
                style: FilledButton.styleFrom(
                  backgroundColor: Colors.green,
                  minimumSize: const Size(double.infinity, 48),
                ),
              ),
              const SizedBox(height: 24),
            ],
          );
        },
      ),
    );
  }
}

// ── Offline pending banner ────────────────────────────────────────────────────

class _OfflinePendingBanner extends StatelessWidget {
  final VoidCallback onRetry;
  const _OfflinePendingBanner({required this.onRetry});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.orange.shade50,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.orange.shade300),
      ),
      child: Row(
        children: [
          const Icon(Icons.cloud_off, color: Colors.orange, size: 18),
          const SizedBox(width: 8),
          const Expanded(
            child: Text(
              'Abschluss ausstehend – wird beim nächsten Sync übermittelt',
              style: TextStyle(fontSize: 13),
            ),
          ),
          TextButton(onPressed: onRetry, child: const Text('Jetzt')),
        ],
      ),
    );
  }
}

// ── Header card ───────────────────────────────────────────────────────────────

class _HeaderCard extends StatelessWidget {
  final InfInspectionExecutionModel execution;
  const _HeaderCard({required this.execution});

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              execution.elementName ?? 'Element ${execution.elementId}',
              style:
                  const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            if (execution.inspectionEventName != null) ...[
              const SizedBox(height: 4),
              Text(execution.inspectionEventName!,
                  style: TextStyle(color: Colors.grey.shade600)),
            ],
            if (execution.plannedDate != null) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  const Icon(Icons.event, size: 16, color: Colors.blue),
                  const SizedBox(width: 4),
                  Text(
                    'Geplant: ${execution.plannedDate!.day.toString().padLeft(2, '0')}.${execution.plannedDate!.month.toString().padLeft(2, '0')}.${execution.plannedDate!.year}',
                    style: const TextStyle(fontSize: 13),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

// ── Checklist error card ──────────────────────────────────────────────────────

class _ChecklistErrorCard extends StatelessWidget {
  final String error;
  final VoidCallback onRetry;
  const _ChecklistErrorCard({required this.error, required this.onRetry});

  @override
  Widget build(BuildContext context) {
    return Card(
      color: Colors.red.shade50,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            const Icon(Icons.error_outline, color: Colors.red),
            const SizedBox(width: 8),
            Expanded(
                child:
                    Text(error, style: const TextStyle(color: Colors.red))),
            TextButton(onPressed: onRetry, child: const Text('Neu laden')),
          ],
        ),
      ),
    );
  }
}

// ── Checklist section card ────────────────────────────────────────────────────

class _ChecklistSectionCard extends StatelessWidget {
  final ChecklistSectionData section;
  final Map<String, DraftResult> drafts;
  final void Function(int itemId, int elementId, void Function(DraftResult))
      onDraftChanged;

  const _ChecklistSectionCard({
    required this.section,
    required this.drafts,
    required this.onDraftChanged,
  });

  @override
  Widget build(BuildContext context) {
    if (section.type == 'parent') {
      final elementId = section.elementId ?? 0;
      return Card(
        margin: const EdgeInsets.only(bottom: 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _SectionHeader(
              title:
                  section.checklistName ?? section.elementName ?? 'Checkliste',
              subtitle: section.elementName,
            ),
            ...section.items
                .map((item) => _itemTile(item, elementId)),
          ],
        ),
      );
    } else {
      return Card(
        margin: const EdgeInsets.only(bottom: 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _SectionHeader(
              title: section.elementTypeName ?? 'Kindelemente',
              subtitle: '${section.instances.length}×',
            ),
            ...section.instances.map((inst) => Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
                      child: Text(
                        inst.elementCode != null
                            ? '${inst.elementName} (${inst.elementCode})'
                            : inst.elementName,
                        style: const TextStyle(
                            fontWeight: FontWeight.w600, fontSize: 14),
                      ),
                    ),
                    ...inst.items.map((item) => _itemTile(item, inst.elementId)),
                    const Divider(height: 1),
                  ],
                )),
          ],
        ),
      );
    }
  }

  Widget _itemTile(ChecklistItemData item, int elementId) {
    final draftKey = '${item.id}_$elementId';
    final draft = drafts[draftKey] ?? DraftResult();
    if (item.isMeasurement) {
      return _MeasurementItemTile(
        item: item,
        elementId: elementId,
        draft: draft,
        onChanged: onDraftChanged,
      );
    }
    return _CheckItemTile(
      item: item,
      elementId: elementId,
      draft: draft,
      onChanged: onDraftChanged,
    );
  }
}

class _SectionHeader extends StatelessWidget {
  final String title;
  final String? subtitle;
  const _SectionHeader({required this.title, this.subtitle});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
      decoration: BoxDecoration(
        color: Theme.of(context)
            .colorScheme
            .primaryContainer
            .withValues(alpha: 0.4),
        borderRadius: const BorderRadius.vertical(top: Radius.circular(12)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title,
              style:
                  const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
          if (subtitle != null)
            Text(subtitle!,
                style:
                    TextStyle(fontSize: 12, color: Colors.grey.shade600)),
        ],
      ),
    );
  }
}

// ── Check item (OK / NOK / N/A) ───────────────────────────────────────────────

class _CheckItemTile extends StatelessWidget {
  final ChecklistItemData item;
  final int elementId;
  final DraftResult draft;
  final void Function(int, int, void Function(DraftResult)) onChanged;

  const _CheckItemTile({
    required this.item,
    required this.elementId,
    required this.draft,
    required this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  item.code != null
                      ? '${item.code} · ${item.name}'
                      : item.name,
                  style: const TextStyle(fontSize: 14),
                ),
              ),
              if (item.isRequired)
                const Text('*',
                    style: TextStyle(color: Colors.red, fontSize: 16)),
            ],
          ),
          const SizedBox(height: 6),
          SegmentedButton<String>(
            segments: const [
              ButtonSegment(
                  value: 'ok',
                  label: Text('OK'),
                  icon: Icon(Icons.check, size: 16)),
              ButtonSegment(
                  value: 'nok',
                  label: Text('NOK'),
                  icon: Icon(Icons.close, size: 16)),
              ButtonSegment(
                  value: 'not_applicable',
                  label: Text('N/A'),
                  icon: Icon(Icons.remove, size: 16)),
            ],
            selected: {if (draft.result != null) draft.result!},
            emptySelectionAllowed: true,
            onSelectionChanged: (sel) {
              onChanged(item.id, elementId,
                  (d) => d.result = sel.isEmpty ? null : sel.first);
            },
            style: ButtonStyle(
              visualDensity: VisualDensity.compact,
              backgroundColor: WidgetStateProperty.resolveWith((states) {
                if (states.contains(WidgetState.selected)) {
                  if (draft.result == 'ok') return Colors.green.shade100;
                  if (draft.result == 'nok') return Colors.red.shade100;
                  return Colors.grey.shade200;
                }
                return null;
              }),
            ),
          ),
          if (item.allowsComment) ...[
            const SizedBox(height: 6),
            _CommentField(
              initialValue: draft.comment,
              onChanged: (v) =>
                  onChanged(item.id, elementId, (d) => d.comment = v),
            ),
          ],
          const Divider(height: 16),
        ],
      ),
    );
  }
}

// ── Measurement item ──────────────────────────────────────────────────────────

class _MeasurementItemTile extends StatefulWidget {
  final ChecklistItemData item;
  final int elementId;
  final DraftResult draft;
  final void Function(int, int, void Function(DraftResult)) onChanged;

  const _MeasurementItemTile({
    required this.item,
    required this.elementId,
    required this.draft,
    required this.onChanged,
  });

  @override
  State<_MeasurementItemTile> createState() => _MeasurementItemTileState();
}

class _MeasurementItemTileState extends State<_MeasurementItemTile> {
  late final TextEditingController _ctrl;
  String? _status;

  @override
  void initState() {
    super.initState();
    _ctrl = TextEditingController(text: widget.draft.measurementValue);
    _status = _computeStatus(widget.draft.measurementValue);
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  String? _computeStatus(String? raw) {
    if (raw == null || raw.isEmpty) return null;
    final v = double.tryParse(raw);
    if (v == null) return null;
    return widget.item.computeStatus(v);
  }

  Color _statusColor(String s) {
    switch (s) {
      case 'srlim':
        return Colors.red;
      case 'sr100':
        return Colors.orange;
      default:
        return Colors.green;
    }
  }

  String _statusLabel(String s) {
    switch (s) {
      case 'srlim':
        return 'SRLIM – Sofortmaßnahme';
      case 'sr100':
        return 'SR100 – Eingriff';
      default:
        return 'OK';
    }
  }

  @override
  Widget build(BuildContext context) {
    final item = widget.item;
    final unitLabel = item.unit ?? '';

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  item.code != null
                      ? '${item.code} · ${item.name}'
                      : item.name,
                  style: const TextStyle(fontSize: 14),
                ),
              ),
              if (item.isRequired)
                const Text('*',
                    style: TextStyle(color: Colors.red, fontSize: 16)),
            ],
          ),
          const SizedBox(height: 4),
          if (item.hasThresholds) _ThresholdInfo(item: item),
          if (item.history.isNotEmpty) _HistoryInfo(history: item.history),
          const SizedBox(height: 6),
          Row(
            children: [
              Expanded(
                flex: 3,
                child: TextField(
                  controller: _ctrl,
                  keyboardType: const TextInputType.numberWithOptions(
                      decimal: true),
                  decoration: InputDecoration(
                    labelText: unitLabel.isNotEmpty
                        ? 'Messwert ($unitLabel)'
                        : 'Messwert',
                    isDense: true,
                    border: const OutlineInputBorder(),
                  ),
                  onChanged: (v) {
                    setState(() => _status = _computeStatus(v));
                    widget.onChanged(item.id, widget.elementId,
                        (d) => d.measurementValue = v.isEmpty ? null : v);
                  },
                ),
              ),
              if (_status != null) ...[
                const SizedBox(width: 8),
                Expanded(
                  flex: 2,
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 8, vertical: 6),
                    decoration: BoxDecoration(
                      color: _statusColor(_status!)
                          .withValues(alpha: 0.15),
                      borderRadius: BorderRadius.circular(6),
                      border: Border.all(
                          color: _statusColor(_status!)
                              .withValues(alpha: 0.4)),
                    ),
                    child: Text(
                      _statusLabel(_status!),
                      style: TextStyle(
                          fontSize: 12,
                          color: _statusColor(_status!),
                          fontWeight: FontWeight.w600),
                      textAlign: TextAlign.center,
                    ),
                  ),
                ),
              ],
            ],
          ),
          if (item.allowsComment) ...[
            const SizedBox(height: 6),
            _CommentField(
              initialValue: widget.draft.comment,
              onChanged: (v) => widget.onChanged(
                  item.id, widget.elementId, (d) => d.comment = v),
            ),
          ],
          const Divider(height: 16),
        ],
      ),
    );
  }
}

// ── Shared comment field ──────────────────────────────────────────────────────

class _CommentField extends StatefulWidget {
  final String? initialValue;
  final ValueChanged<String> onChanged;
  const _CommentField({this.initialValue, required this.onChanged});

  @override
  State<_CommentField> createState() => _CommentFieldState();
}

class _CommentFieldState extends State<_CommentField> {
  late final TextEditingController _ctrl;

  @override
  void initState() {
    super.initState();
    _ctrl = TextEditingController(text: widget.initialValue);
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TextField(
      controller: _ctrl,
      decoration: const InputDecoration(
        labelText: 'Kommentar (optional)',
        isDense: true,
        border: OutlineInputBorder(),
      ),
      onChanged: widget.onChanged,
      maxLines: 2,
    );
  }
}

// ── Threshold info ─────────────────────────────────────────────────────────────

class _ThresholdInfo extends StatelessWidget {
  final ChecklistItemData item;
  const _ThresholdInfo({required this.item});

  @override
  Widget build(BuildContext context) {
    final rows = <TableRow>[];
    if (item.sr100Lower != null || item.sr100Upper != null) {
      rows.add(TableRow(
        decoration: BoxDecoration(color: Colors.orange.shade50),
        children: [
          _tcell('SR100', bold: true),
          _tcell(item.sr100Lower != null ? '≥ ${item.sr100Lower}' : '—'),
          _tcell(item.sr100Upper != null ? '≤ ${item.sr100Upper}' : '—'),
        ],
      ));
    }
    if (item.srlimLower != null || item.srlimUpper != null) {
      rows.add(TableRow(
        decoration: BoxDecoration(color: Colors.red.shade50),
        children: [
          _tcell('SRLIM', bold: true),
          _tcell(item.srlimLower != null ? '≥ ${item.srlimLower}' : '—'),
          _tcell(item.srlimUpper != null ? '≤ ${item.srlimUpper}' : '—'),
        ],
      ));
    }
    if (rows.isEmpty) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Table(
        defaultColumnWidth: const IntrinsicColumnWidth(),
        border: TableBorder.all(color: Colors.grey.shade300),
        children: [
          TableRow(
            decoration: BoxDecoration(color: Colors.grey.shade100),
            children: [
              _tcell('Schwelle'),
              _tcell('Untergrenze'),
              _tcell('Obergrenze'),
            ],
          ),
          ...rows,
        ],
      ),
    );
  }

  Widget _tcell(String text, {bool bold = false}) => Padding(
        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
        child: Text(text,
            style: TextStyle(
                fontSize: 11,
                fontWeight:
                    bold ? FontWeight.bold : FontWeight.normal)),
      );
}

// ── History info ──────────────────────────────────────────────────────────────

class _HistoryInfo extends StatelessWidget {
  final List<MeasurementHistoryEntry> history;
  const _HistoryInfo({required this.history});

  Color _rowColor(String? status) {
    switch (status) {
      case 'srlim':
        return Colors.red.shade100;
      case 'sr100':
        return Colors.orange.shade100;
      default:
        return Colors.transparent;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Letzte Messungen:',
              style: TextStyle(fontSize: 11, color: Colors.grey.shade600)),
          const SizedBox(height: 2),
          Table(
            defaultColumnWidth: const IntrinsicColumnWidth(),
            border: TableBorder.all(color: Colors.grey.shade300),
            children: [
              TableRow(
                decoration: BoxDecoration(color: Colors.grey.shade100),
                children: [
                  _tcell('Datum'),
                  _tcell('Wert'),
                  _tcell('Status'),
                ],
              ),
              ...history.map((h) => TableRow(
                    decoration:
                        BoxDecoration(color: _rowColor(h.status)),
                    children: [
                      _tcell(h.date ?? '—'),
                      _tcell(h.value?.toString() ?? '—'),
                      _tcell(h.status?.toUpperCase() ?? 'OK'),
                    ],
                  )),
            ],
          ),
        ],
      ),
    );
  }

  Widget _tcell(String text) => Padding(
        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
        child: Text(text, style: const TextStyle(fontSize: 11)),
      );
}

// ── Observations section ──────────────────────────────────────────────────────

class _ObservationsSection extends StatelessWidget {
  final TextEditingController observationsCtrl;
  final TextEditingController notesCtrl;

  const _ObservationsSection({
    required this.observationsCtrl,
    required this.notesCtrl,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Allgemeine Angaben',
                style:
                    TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
            const SizedBox(height: 12),
            TextField(
              controller: observationsCtrl,
              decoration: const InputDecoration(
                labelText: 'Beobachtungen',
                border: OutlineInputBorder(),
              ),
              maxLines: 4,
            ),
            const SizedBox(height: 12),
            TextField(
              controller: notesCtrl,
              decoration: const InputDecoration(
                labelText: 'Notizen',
                border: OutlineInputBorder(),
              ),
              maxLines: 3,
            ),
          ],
        ),
      ),
    );
  }
}

// ── Defect decision dialog ────────────────────────────────────────────────────

class _DefectDecisionDialog extends StatefulWidget {
  final List<InspectionFinding> findings;
  const _DefectDecisionDialog({required this.findings});

  @override
  State<_DefectDecisionDialog> createState() => _DefectDecisionDialogState();
}

class _DefectDecisionDialogState extends State<_DefectDecisionDialog> {
  late final List<DefectDecision> _decisions;

  static const _severities = ['minor', 'major', 'critical'];
  static const _severityLabels = {
    'minor': 'Gering',
    'major': 'Mittel',
    'critical': 'Kritisch',
  };

  final Map<int, TextEditingController> _titleCtrls = {};
  final Map<int, TextEditingController> _reasonCtrls = {};

  @override
  void initState() {
    super.initState();
    _decisions = widget.findings
        .map((f) => DefectDecision(
              resultId: f.resultId,
              createDefect: true,
              title: f.suggestedTitle,
              severity: f.suggestedSeverity,
            ))
        .toList();
    for (var i = 0; i < _decisions.length; i++) {
      _titleCtrls[i] = TextEditingController(text: _decisions[i].title);
      _reasonCtrls[i] = TextEditingController();
    }
  }

  @override
  void dispose() {
    for (final c in _titleCtrls.values) {
      c.dispose();
    }
    for (final c in _reasonCtrls.values) {
      c.dispose();
    }
    super.dispose();
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'srlim':
        return Colors.red;
      case 'sr100':
        return Colors.orange;
      default:
        return Colors.red;
    }
  }

  bool _isValid() {
    for (var i = 0; i < _decisions.length; i++) {
      final d = _decisions[i];
      if (d.createDefect && d.title.isEmpty) return false;
      if (!d.createDefect && (d.reason == null || d.reason!.isEmpty)) {
        return false;
      }
    }
    return true;
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Befunde – Mängel erfassen'),
      content: SizedBox(
        width: double.maxFinite,
        child: ListView.separated(
          shrinkWrap: true,
          itemCount: widget.findings.length,
          separatorBuilder: (_, __) => const Divider(),
          itemBuilder: (context, i) {
            final f = widget.findings[i];
            final d = _decisions[i];
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 6, vertical: 2),
                      decoration: BoxDecoration(
                        color: _statusColor(f.status).withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(4),
                        border: Border.all(
                            color:
                                _statusColor(f.status).withValues(alpha: 0.4)),
                      ),
                      child: Text(f.status.toUpperCase(),
                          style: TextStyle(
                              fontSize: 11,
                              color: _statusColor(f.status),
                              fontWeight: FontWeight.bold)),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                        child: Text(f.itemName,
                            style: const TextStyle(
                                fontWeight: FontWeight.w600))),
                  ],
                ),
                const SizedBox(height: 4),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Mangel anlegen',
                      style: TextStyle(fontSize: 14)),
                  value: d.createDefect,
                  onChanged: (v) => setState(() => d.createDefect = v),
                ),
                if (d.createDefect) ...[
                  TextField(
                    controller: _titleCtrls[i],
                    decoration: const InputDecoration(
                      labelText: 'Titel *',
                      isDense: true,
                      border: OutlineInputBorder(),
                    ),
                    onChanged: (v) => d.title = v,
                  ),
                  const SizedBox(height: 6),
                  DropdownButtonFormField<String>(
                    initialValue: d.severity,
                    decoration: const InputDecoration(
                      labelText: 'Schweregrad',
                      isDense: true,
                      border: OutlineInputBorder(),
                    ),
                    items: _severities
                        .map((s) => DropdownMenuItem(
                            value: s,
                            child: Text(_severityLabels[s] ?? s)))
                        .toList(),
                    onChanged: (v) {
                      if (v != null) setState(() => d.severity = v);
                    },
                  ),
                ] else ...[
                  TextField(
                    controller: _reasonCtrls[i],
                    decoration: const InputDecoration(
                      labelText: 'Begründung (kein Mangel) *',
                      isDense: true,
                      border: OutlineInputBorder(),
                    ),
                    onChanged: (v) => d.reason = v,
                    maxLines: 2,
                  ),
                ],
              ],
            );
          },
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(null),
          child: const Text('Abbrechen'),
        ),
        FilledButton(
          onPressed: _isValid()
              ? () {
                  for (var i = 0; i < _decisions.length; i++) {
                    _decisions[i].title = _titleCtrls[i]!.text;
                    _decisions[i].reason = _reasonCtrls[i]!.text.isEmpty
                        ? null
                        : _reasonCtrls[i]!.text;
                  }
                  Navigator.of(context).pop(_decisions);
                }
              : null,
          child: const Text('Bestätigen & abschließen'),
        ),
      ],
    );
  }
}
