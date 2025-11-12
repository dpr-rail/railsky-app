import 'package:isar/isar.dart';

part 'employee_suspension_model.g.dart';

/// Employee Suspension Isar model for offline storage
/// (Sperrungen)
@collection
class EmployeeSuspensionModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int suspensionId; // Server ID

  @Index()
  late int employeeId;

  @Index()
  int? suspensionReasonId;

  String? suspensionReasonName;

  DateTime? startDate;

  DateTime? endDate;

  String? status; // active, lifted, expired

  String? description;

  String? affectedAreas; // Betroffene Bereiche (JSON oder Text)

  int? createdByEmployeeId;

  String? createdByName;

  int? liftedByEmployeeId;

  String? liftedByName;

  DateTime? liftedAt;

  String? liftingReason;

  String? notes;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for EmployeeSuspensionModel
extension EmployeeSuspensionModelX on EmployeeSuspensionModel {
  /// Alias for suspensionReasonName (for compatibility)
  String? get reason => suspensionReasonName;

  /// Check if suspension is currently active
  bool get isActive {
    if (status != 'active') return false;
    final now = DateTime.now();
    if (startDate != null && startDate!.isAfter(now)) return false;
    if (endDate != null && endDate!.isBefore(now)) return false;
    return true;
  }

  /// Check if suspension is permanent (no end date)
  bool get isPermanent => endDate == null;

  /// Get status display name
  String get statusName {
    switch (status) {
      case 'active':
        return 'Aktiv';
      case 'lifted':
        return 'Aufgehoben';
      case 'expired':
        return 'Abgelaufen';
      default:
        return status ?? '';
    }
  }

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': suspensionId,
      'employee_id': employeeId,
      'suspension_reason_id': suspensionReasonId,
      'start_date': startDate?.toIso8601String(),
      'end_date': endDate?.toIso8601String(),
      'status': status,
      'description': description,
      'affected_areas': affectedAreas,
      'created_by_employee_id': createdByEmployeeId,
      'lifted_by_employee_id': liftedByEmployeeId,
      'lifted_at': liftedAt?.toIso8601String(),
      'lifting_reason': liftingReason,
      'notes': notes,
    };
  }

  /// Create from JSON response
  static EmployeeSuspensionModel fromJson(Map<String, dynamic> json) {
    return EmployeeSuspensionModel()
      ..suspensionId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..suspensionReasonId = json['suspension_reason_id'] as int?
      ..suspensionReasonName = json['suspension_reason_name'] as String?
      ..startDate = json['start_date'] != null
          ? DateTime.parse(json['start_date'] as String)
          : null
      ..endDate = json['end_date'] != null
          ? DateTime.parse(json['end_date'] as String)
          : null
      ..status = json['status'] as String?
      ..description = json['description'] as String?
      ..affectedAreas = json['affected_areas'] as String?
      ..createdByEmployeeId = json['created_by_employee_id'] as int?
      ..createdByName = json['created_by_name'] as String?
      ..liftedByEmployeeId = json['lifted_by_employee_id'] as int?
      ..liftedByName = json['lifted_by_name'] as String?
      ..liftedAt = json['lifted_at'] != null
          ? DateTime.parse(json['lifted_at'] as String)
          : null
      ..liftingReason = json['lifting_reason'] as String?
      ..notes = json['notes'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
