import 'dart:convert';
import 'package:isar/isar.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../../../core/storage/isar_service.dart';
import '../models/inf_checklist_cache_model.dart';
import '../models/inf_checklist_draft_model.dart';
import '../models/inf_defect_model.dart';
import '../models/inf_element_model.dart';
import '../models/inf_inspection_execution_model.dart';
import '../models/inf_line_model.dart';

part 'infrastructure_local_datasource.g.dart';

@riverpod
InfrastructureLocalDatasource infrastructureLocalDatasource(
    InfrastructureLocalDatasourceRef ref) {
  return InfrastructureLocalDatasource(ref.watch(isarServiceProvider).isar);
}

class InfrastructureLocalDatasource {
  final Isar _isar;

  InfrastructureLocalDatasource(this._isar);

  // ── Lines ─────────────────────────────────────────────────────────────────

  Future<List<InfLineModel>> getLines() =>
      _isar.infLineModels.where().findAll();

  Future<void> saveLines(List<InfLineModel> lines) async {
    await _isar.writeTxn(() => _isar.infLineModels.putAll(lines));
  }

  // ── Elements ──────────────────────────────────────────────────────────────

  Future<List<InfElementModel>> getElements({int? lineId}) {
    if (lineId != null) {
      return _isar.infElementModels
          .filter()
          .lineIdEqualTo(lineId)
          .findAll();
    }
    return _isar.infElementModels.where().findAll();
  }

  Future<InfElementModel?> getElementById(int elementId) =>
      _isar.infElementModels
          .filter()
          .elementIdEqualTo(elementId)
          .findFirst();

  Future<void> saveElements(List<InfElementModel> elements) async {
    await _isar.writeTxn(() => _isar.infElementModels.putAll(elements));
  }

  // ── Inspections ───────────────────────────────────────────────────────────

  Future<List<InfInspectionExecutionModel>> getPendingInspections() =>
      _isar.infInspectionExecutionModels
          .filter()
          .statusEqualTo('scheduled')
          .or()
          .statusEqualTo('in_progress')
          .findAll();

  Future<void> saveInspections(
      List<InfInspectionExecutionModel> inspections) async {
    await _isar.writeTxn(
        () => _isar.infInspectionExecutionModels.putAll(inspections));
  }

  Future<void> saveInspection(InfInspectionExecutionModel inspection) async {
    await _isar.writeTxn(
        () => _isar.infInspectionExecutionModels.put(inspection));
  }

  // ── Defects ───────────────────────────────────────────────────────────────

  Future<List<InfDefectModel>> getOpenDefects() =>
      _isar.infDefectModels
          .filter()
          .statusEqualTo('open')
          .or()
          .statusEqualTo('in_progress')
          .findAll();

  Future<List<InfDefectModel>> getDefectsForElement(int elementId) =>
      _isar.infDefectModels
          .filter()
          .elementIdEqualTo(elementId)
          .findAll();

  Future<List<InfInspectionExecutionModel>> getInspectionsForElement(
          int elementId) =>
      _isar.infInspectionExecutionModels
          .filter()
          .elementIdEqualTo(elementId)
          .findAll();

  Future<List<InfDefectModel>> getDefectsPendingUpload() =>
      _isar.infDefectModels
          .filter()
          .needsUploadEqualTo(true)
          .findAll();

  Future<void> saveDefects(List<InfDefectModel> defects) async {
    await _isar.writeTxn(() => _isar.infDefectModels.putAll(defects));
  }

  Future<void> saveDefect(InfDefectModel defect) async {
    await _isar.writeTxn(() => _isar.infDefectModels.put(defect));
  }

  // ── Checklist cache ───────────────────────────────────────────────────────

  Future<Map<String, dynamic>?> getCachedChecklist(int executionId) async {
    final entry = await _isar.infChecklistCacheModels
        .filter()
        .executionIdEqualTo(executionId)
        .findFirst();
    if (entry == null) return null;
    try {
      return jsonDecode(entry.checklistJson) as Map<String, dynamic>;
    } catch (_) {
      return null;
    }
  }

  Future<void> cacheChecklist(
      int executionId, Map<String, dynamic> json) async {
    final existing = await _isar.infChecklistCacheModels
        .filter()
        .executionIdEqualTo(executionId)
        .findFirst();
    final entry = existing ?? InfChecklistCacheModel()
      ..executionId = executionId;
    entry
      ..checklistJson = jsonEncode(json)
      ..cachedAt = DateTime.now();
    await _isar.writeTxn(() => _isar.infChecklistCacheModels.put(entry));
  }

  // ── Checklist drafts ──────────────────────────────────────────────────────

  Future<List<InfChecklistDraftModel>> getDrafts(int executionId) =>
      _isar.infChecklistDraftModels
          .filter()
          .executionIdEqualTo(executionId)
          .findAll();

  Future<void> saveDraft(InfChecklistDraftModel draft) async {
    // Upsert by (executionId, checklistItemId, elementId)
    final existing = await _isar.infChecklistDraftModels
        .filter()
        .executionIdEqualTo(draft.executionId)
        .and()
        .checklistItemIdEqualTo(draft.checklistItemId)
        .and()
        .elementIdEqualTo(draft.elementId)
        .findFirst();
    if (existing != null) draft.id = existing.id;
    await _isar.writeTxn(() => _isar.infChecklistDraftModels.put(draft));
  }

  Future<void> saveDrafts(List<InfChecklistDraftModel> drafts) async {
    for (final d in drafts) {
      await saveDraft(d);
    }
  }

  Future<void> markDraftUploaded(InfChecklistDraftModel draft) async {
    draft.needsUpload = false;
    await _isar.writeTxn(() => _isar.infChecklistDraftModels.put(draft));
  }

  Future<List<InfChecklistDraftModel>> getDraftsPendingUpload() =>
      _isar.infChecklistDraftModels
          .filter()
          .needsUploadEqualTo(true)
          .findAll();

  // ── Pending completes ─────────────────────────────────────────────────────

  Future<List<InfInspectionExecutionModel>> getPendingCompletes() =>
      _isar.infInspectionExecutionModels
          .filter()
          .pendingCompleteEqualTo(true)
          .findAll();
}
