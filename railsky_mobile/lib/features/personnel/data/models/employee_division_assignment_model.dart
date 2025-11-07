import 'package:isar/isar.dart';

part 'employee_division_assignment_model.g.dart';

/// Employee Division Assignment Isar model for offline storage
/// (Betriebsteil-Zuordnung)
@collection
class EmployeeDivisionAssignmentModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int assignmentId; // Server ID

  @Index()
  late int employeeId;

  @Index()
  int? operationalDivisionId;

  String? divisionName;

  @Index()
  int? deploymentLocationId;

  String? deploymentLocationName;

  int? supervisorEmployeeId;

  String? supervisorName;

  String? role;

  double? fte; // Full-time equivalent (e.g., 1.0 = 100%, 0.5 = 50%)

  DateTime? startDate;

  DateTime? endDate;

  bool isPrimary = false;

  bool isActive = true;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for EmployeeDivisionAssignmentModel
extension EmployeeDivisionAssignmentModelX on EmployeeDivisionAssignmentModel {
  /// Check if assignment is currently active
  bool get isCurrent {
    if (!isActive) return false;
    final now = DateTime.now();
    if (startDate != null && startDate!.isAfter(now)) return false;
    if (endDate != null && endDate!.isBefore(now)) return false;
    return true;
  }

  /// Get FTE percentage display
  String get ftePercentage {
    if (fte == null) return '0%';
    return '${(fte! * 100).toStringAsFixed(0)}%';
  }

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': assignmentId,
      'employee_id': employeeId,
      'operational_division_id': operationalDivisionId,
      'deployment_location_id': deploymentLocationId,
      'supervisor_employee_id': supervisorEmployeeId,
      'role': role,
      'fte': fte,
      'start_date': startDate?.toIso8601String(),
      'end_date': endDate?.toIso8601String(),
      'is_primary': isPrimary,
      'is_active': isActive,
    };
  }

  /// Create from JSON response
  static EmployeeDivisionAssignmentModel fromJson(Map<String, dynamic> json) {
    return EmployeeDivisionAssignmentModel()
      ..assignmentId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..operationalDivisionId = json['operational_division_id'] as int?
      ..divisionName = json['division_name'] as String?
      ..deploymentLocationId = json['deployment_location_id'] as int?
      ..deploymentLocationName = json['deployment_location_name'] as String?
      ..supervisorEmployeeId = json['supervisor_employee_id'] as int?
      ..supervisorName = json['supervisor_name'] as String?
      ..role = json['role'] as String?
      ..fte = json['fte'] != null ? (json['fte'] as num).toDouble() : null
      ..startDate = json['start_date'] != null
          ? DateTime.parse(json['start_date'] as String)
          : null
      ..endDate = json['end_date'] != null
          ? DateTime.parse(json['end_date'] as String)
          : null
      ..isPrimary = json['is_primary'] as bool? ?? false
      ..isActive = json['is_active'] as bool? ?? true
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
