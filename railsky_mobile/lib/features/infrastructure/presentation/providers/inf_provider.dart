import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../data/datasources/infrastructure_local_datasource.dart';
import '../../data/datasources/infrastructure_remote_datasource.dart';
import '../../data/models/inf_checklist_draft_model.dart';
import '../../data/models/inf_defect_model.dart';
import '../../data/models/inf_element_model.dart';
import '../../data/models/inf_inspection_execution_model.dart';
import '../../data/models/inf_line_model.dart';

part 'inf_provider.g.dart';

// ── Lines ──────────────────────────────────────────────────────────────────

@riverpod
Future<List<InfLineModel>> infLines(InfLinesRef ref) async {
  final local = ref.read(infrastructureLocalDatasourceProvider);
  final cached = await local.getLines();
  if (cached.isNotEmpty) return cached;

  final remote = ref.read(infrastructureRemoteDatasourceProvider);
  final lines = await remote.fetchLines();
  await local.saveLines(lines);
  return lines;
}

// ── Elements ───────────────────────────────────────────────────────────────

@riverpod
Future<List<InfElementModel>> infElements(InfElementsRef ref, {int? lineId}) async {
  final local = ref.read(infrastructureLocalDatasourceProvider);
  final cached = await local.getElements(lineId: lineId);
  if (cached.isNotEmpty) return cached;

  final remote = ref.read(infrastructureRemoteDatasourceProvider);
  final elements = await remote.fetchElements(lineId: lineId);
  await local.saveElements(elements);
  return elements;
}

// ── Inspections ────────────────────────────────────────────────────────────

@riverpod
Future<List<InfInspectionExecutionModel>> infPendingInspections(
    InfPendingInspectionsRef ref) async {
  final local = ref.read(infrastructureLocalDatasourceProvider);
  final cached = await local.getPendingInspections();
  if (cached.isNotEmpty) return cached;

  final remote = ref.read(infrastructureRemoteDatasourceProvider);
  final inspections = await remote.fetchInspections();
  await local.saveInspections(inspections);
  return inspections.where((i) =>
      i.status == 'scheduled' || i.status == 'in_progress').toList();
}

// ── Defects ────────────────────────────────────────────────────────────────

@riverpod
Future<List<InfDefectModel>> infOpenDefects(InfOpenDefectsRef ref) async {
  final local = ref.read(infrastructureLocalDatasourceProvider);
  final cached = await local.getOpenDefects();
  if (cached.isNotEmpty) return cached;

  final remote = ref.read(infrastructureRemoteDatasourceProvider);
  final defects = await remote.fetchDefects(status: 'open');
  await local.saveDefects(defects);
  return defects;
}

// ── Sync ───────────────────────────────────────────────────────────────────

@riverpod
class InfSyncNotifier extends _$InfSyncNotifier {
  @override
  AsyncValue<void> build() => const AsyncData(null);

  Future<void> syncAll() async {
    state = const AsyncLoading();
    try {
      final remote = ref.read(infrastructureRemoteDatasourceProvider);
      final local = ref.read(infrastructureLocalDatasourceProvider);

      final data = await remote.fetchInitialSync();

      final lines = (data['lines'] as List?)
              ?.map((j) => InfLineModel.fromJson(j as Map<String, dynamic>))
              .toList() ??
          [];
      final elements = (data['elements'] as List?)
              ?.map((j) => InfElementModel.fromJson(j as Map<String, dynamic>))
              .toList() ??
          [];
      final inspections = (data['inspections'] as List?)
              ?.map((j) =>
                  InfInspectionExecutionModel.fromJson(j as Map<String, dynamic>))
              .toList() ??
          [];
      final defects = (data['defects'] as List?)
              ?.map((j) => InfDefectModel.fromJson(j as Map<String, dynamic>))
              .toList() ??
          [];

      await local.saveLines(lines);
      await local.saveElements(elements);
      await local.saveInspections(inspections);
      await local.saveDefects(defects);

      // Cache checklists for all pending inspections so they work offline
      final pendingIds = inspections
          .where((i) =>
              i.status == 'scheduled' || i.status == 'in_progress')
          .map((i) => i.executionId)
          .toList();
      for (final execId in pendingIds) {
        try {
          final raw = await remote.fetchExecutionChecklistRaw(execId);
          if (raw != null) await local.cacheChecklist(execId, raw);
        } on DioException {
          // Checklist not available — use existing cache
        }
      }

      // Upload any offline-queued data
      await uploadPendingChecklistDrafts();
      await processPendingCompletes();
      await uploadPendingDefects();

      // Invalidate cached providers
      ref.invalidate(infLinesProvider);
      ref.invalidate(infElementsProvider);
      ref.invalidate(infPendingInspectionsProvider);
      ref.invalidate(infOpenDefectsProvider);

      state = const AsyncData(null);
    } catch (e, st) {
      state = AsyncError(e, st);
    }
  }

  Future<void> uploadPendingDefects() async {
    final local = ref.read(infrastructureLocalDatasourceProvider);
    final remote = ref.read(infrastructureRemoteDatasourceProvider);
    final pending = await local.getDefectsPendingUpload();

    for (final defect in pending) {
      try {
        final uploaded = await remote.createDefect(defect.toUploadJson());
        defect
          ..defectId = uploaded.defectId
          ..needsUpload = false;
        await local.saveDefect(defect);
      } catch (_) {
        // Keep needsUpload = true, retry next sync
      }
    }
  }

  /// Uploads locally saved checklist draft results that haven't reached the
  /// server yet (e.g. recorded while offline).
  Future<void> uploadPendingChecklistDrafts() async {
    final local = ref.read(infrastructureLocalDatasourceProvider);
    final remote = ref.read(infrastructureRemoteDatasourceProvider);
    final pending = await local.getDraftsPendingUpload();

    // Group by executionId so we send one request per execution
    final byExecution = <int, List<InfChecklistDraftModel>>{};
    for (final d in pending) {
      byExecution.putIfAbsent(d.executionId, () => []).add(d);
    }

    for (final entry in byExecution.entries) {
      try {
        final payload = entry.value
            .map((d) => {
                  'checklist_item_id': d.checklistItemId,
                  'element_id': d.elementId,
                  if (d.result != null) 'result': d.result,
                  if (d.measurementValue != null)
                    'measurement_value': double.tryParse(d.measurementValue!),
                  if (d.comment != null && d.comment!.isNotEmpty)
                    'comment': d.comment,
                })
            .toList();
        await remote.saveChecklistResults(entry.key, payload);
        for (final d in entry.value) {
          await local.markDraftUploaded(d);
        }
      } on DioException {
        // Still offline — leave needsUpload = true
      }
    }
  }

  /// Sends pending complete-execution actions that were queued while offline.
  Future<void> processPendingCompletes() async {
    final local = ref.read(infrastructureLocalDatasourceProvider);
    final remote = ref.read(infrastructureRemoteDatasourceProvider);
    final pending = await local.getPendingCompletes();

    for (final execution in pending) {
      try {
        // Upload any remaining drafts for this execution first
        final drafts = await local.getDrafts(execution.executionId);
        final needsUpload = drafts.where((d) => d.needsUpload).toList();
        if (needsUpload.isNotEmpty) {
          final payload = needsUpload
              .map((d) => {
                    'checklist_item_id': d.checklistItemId,
                    'element_id': d.elementId,
                    if (d.result != null) 'result': d.result,
                    if (d.measurementValue != null)
                      'measurement_value':
                          double.tryParse(d.measurementValue!),
                    if (d.comment != null && d.comment!.isNotEmpty)
                      'comment': d.comment,
                  })
              .toList();
          await remote.saveChecklistResults(execution.executionId, payload);
          for (final d in needsUpload) {
            await local.markDraftUploaded(d);
          }
        }

        final findings = await remote.completeExecution(
          execution.executionId,
          observations: execution.pendingCompleteObservations,
          notes: execution.pendingCompleteNotes,
        );

        // If server requires defect decisions we cannot resolve this
        // automatically — leave pendingComplete=true so the user can
        // open the inspection and handle it when back online.
        if (findings != null && findings.isNotEmpty) continue;

        execution
          ..status = 'completed'
          ..completedAt = DateTime.now()
          ..pendingComplete = false
          ..pendingCompleteObservations = null
          ..pendingCompleteNotes = null;
        await local.saveInspection(execution);
      } on DioException {
        // Still offline — try again next sync
      }
    }

    ref.invalidate(infPendingInspectionsProvider);
  }
}
