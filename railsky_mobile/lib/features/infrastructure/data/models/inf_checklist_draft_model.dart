import 'package:isar/isar.dart';

part 'inf_checklist_draft_model.g.dart';

/// Persists one draft checklist result locally so it survives app restarts
/// and can be uploaded on the next successful sync.
@collection
class InfChecklistDraftModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int executionId;

  late int checklistItemId;
  late int elementId;

  String? result; // ok | nok | not_applicable
  String? measurementValue;
  String? comment;

  bool needsUpload = true;
}
