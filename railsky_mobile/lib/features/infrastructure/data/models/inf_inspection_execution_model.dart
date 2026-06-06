import 'dart:convert';
import 'package:isar/isar.dart';

part 'inf_inspection_execution_model.g.dart';

@collection
class InfInspectionExecutionModel {
  Id id = Isar.autoIncrement;

  @Index(unique: true)
  late int executionId; // Server ID

  @Index()
  late int elementId;

  String? elementName;
  String? elementCode;

  int? inspectionEventId;
  String? inspectionEventName;

  DateTime? plannedDate;
  DateTime? windowStartDate;
  DateTime? windowEndDate;
  DateTime? executedAt;
  DateTime? completedAt;

  int? executorId;

  @Index()
  late String status; // scheduled, in_progress, completed, cancelled

  String? result; // passed, failed, conditional
  String? observations;
  String? notes;
  String? signatureData;
  double? overallScore;

  // Criteria results stored as JSON
  String? criteriaResultsJson;

  bool needsUpload = false;
  DateTime? updatedAt;

  // Offline-queued complete action
  bool pendingComplete = false;
  String? pendingCompleteObservations;
  String? pendingCompleteNotes;

  @ignore
  List<Map<String, dynamic>> get criteriaResults {
    if (criteriaResultsJson == null) return [];
    try {
      return (jsonDecode(criteriaResultsJson!) as List)
          .cast<Map<String, dynamic>>();
    } catch (_) {
      return [];
    }
  }

  set criteriaResults(List<Map<String, dynamic>> results) {
    criteriaResultsJson = jsonEncode(results);
  }

  static InfInspectionExecutionModel fromJson(Map<String, dynamic> json) {
    final model = InfInspectionExecutionModel()
      ..executionId = json['id'] as int
      ..elementId = json['element_id'] as int
      ..elementName = (json['element'] as Map<String, dynamic>?)?['name'] as String?
      ..elementCode = (json['element'] as Map<String, dynamic>?)?['code'] as String?
      ..inspectionEventId = json['inspection_event_id'] as int?
      ..inspectionEventName =
          (json['inspection_event'] as Map<String, dynamic>?)?['name'] as String?
      ..plannedDate = json['planned_date'] != null
          ? DateTime.tryParse(json['planned_date'] as String)
          : null
      ..windowStartDate = json['window_start_date'] != null
          ? DateTime.tryParse(json['window_start_date'] as String)
          : null
      ..windowEndDate = json['window_end_date'] != null
          ? DateTime.tryParse(json['window_end_date'] as String)
          : null
      ..executedAt = json['executed_at'] != null
          ? DateTime.tryParse(json['executed_at'] as String)
          : null
      ..completedAt = json['completed_at'] != null
          ? DateTime.tryParse(json['completed_at'] as String)
          : null
      ..executorId = json['executor_id'] as int?
      ..status = json['status'] as String? ?? 'scheduled'
      ..result = json['result'] as String?
      ..observations = json['observations'] as String?
      ..notes = json['notes'] as String?
      ..signatureData = json['signature_data'] as String?
      ..overallScore = json['overall_score'] != null ? double.tryParse(json['overall_score'].toString()) : null
      ..updatedAt = json['updated_at'] != null
          ? DateTime.tryParse(json['updated_at'] as String)
          : null;
    return model;
  }
}
