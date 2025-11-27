import 'package:isar/isar.dart';

part 'employee_monitoring_model.g.dart';

/// Employee Monitoring Isar model for offline storage
/// (Überwachungszyklus)
@collection
class EmployeeMonitoringModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int monitoringId; // Server ID

  @Index()
  late int employeeId;

  @Index()
  int? monitoringCycleId;

  String? monitoringCycleName;

  String? monitoringType;

  DateTime? startDate;

  DateTime? endDate;

  String? status; // active, completed, cancelled

  int? supervisorEmployeeId;

  String? supervisorEmployeeName;

  String? assessmentCriteria; // JSON array

  double? performanceScore;

  String? strengths;

  String? weaknesses;

  String? improvementAreas;

  String? actionPlan;

  bool followUpRequired = false;

  DateTime? followUpDate;

  String? notes;

  String? attachments; // JSON array

  DateTime? completedAt;

  int? completedByEmployeeId;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for EmployeeMonitoringModel
extension EmployeeMonitoringModelX on EmployeeMonitoringModel {
  /// Check if monitoring is active
  bool get isActive => status == 'active';

  /// Check if monitoring is completed
  bool get isCompleted => status == 'completed';

  /// Check if monitoring is overdue
  bool get isOverdue {
    if (isCompleted) return false;
    if (endDate == null) return false;
    return endDate!.isBefore(DateTime.now());
  }

  /// Check if follow-up is required and due
  bool get needsFollowUp {
    if (!followUpRequired) return false;
    if (followUpDate == null) return false;
    if (isCompleted) return false;
    return followUpDate!.isBefore(DateTime.now());
  }

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': monitoringId,
      'employee_id': employeeId,
      'monitoring_cycle_id': monitoringCycleId,
      'monitoring_type': monitoringType,
      'start_date': startDate?.toIso8601String(),
      'end_date': endDate?.toIso8601String(),
      'status': status,
      'supervisor_employee_id': supervisorEmployeeId,
      'assessment_criteria': assessmentCriteria,
      'performance_score': performanceScore,
      'strengths': strengths,
      'weaknesses': weaknesses,
      'improvement_areas': improvementAreas,
      'action_plan': actionPlan,
      'follow_up_required': followUpRequired,
      'follow_up_date': followUpDate?.toIso8601String(),
      'notes': notes,
      'attachments': attachments,
      'completed_at': completedAt?.toIso8601String(),
      'completed_by_employee_id': completedByEmployeeId,
    };
  }

  /// Create from JSON response
  static EmployeeMonitoringModel fromJson(Map<String, dynamic> json) {
    return EmployeeMonitoringModel()
      ..monitoringId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..monitoringCycleId = json['monitoring_cycle_id'] as int?
      ..monitoringCycleName = json['monitoring_cycle_name'] as String?
      ..monitoringType = json['monitoring_type'] as String?
      ..startDate = json['start_date'] != null
          ? DateTime.parse(json['start_date'] as String)
          : null
      ..endDate = json['end_date'] != null
          ? DateTime.parse(json['end_date'] as String)
          : null
      ..status = json['status'] as String?
      ..supervisorEmployeeId = json['supervisor_employee_id'] as int?
      ..supervisorEmployeeName = json['supervisor_employee_name'] as String?
      ..assessmentCriteria = json['assessment_criteria'] as String?
      ..performanceScore = json['performance_score'] != null
          ? (json['performance_score'] as num).toDouble()
          : null
      ..strengths = json['strengths'] as String?
      ..weaknesses = json['weaknesses'] as String?
      ..improvementAreas = json['improvement_areas'] as String?
      ..actionPlan = json['action_plan'] as String?
      ..followUpRequired = json['follow_up_required'] as bool? ?? false
      ..followUpDate = json['follow_up_date'] != null
          ? DateTime.parse(json['follow_up_date'] as String)
          : null
      ..notes = json['notes'] as String?
      ..attachments = json['attachments'] as String?
      ..completedAt = json['completed_at'] != null
          ? DateTime.parse(json['completed_at'] as String)
          : null
      ..completedByEmployeeId = json['completed_by_employee_id'] as int?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
