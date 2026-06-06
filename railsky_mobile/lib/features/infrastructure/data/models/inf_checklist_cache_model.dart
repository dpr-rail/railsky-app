import 'package:isar/isar.dart';

part 'inf_checklist_cache_model.g.dart';

/// Caches the raw checklist JSON (composite parent + child sections) for one
/// inspection execution so it can be displayed without network access.
@collection
class InfChecklistCacheModel {
  Id id = Isar.autoIncrement;

  @Index(unique: true)
  late int executionId;

  /// Serialised JSON string of the full checklist API response (`data` object).
  late String checklistJson;

  late DateTime cachedAt;
}
