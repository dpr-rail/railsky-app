import 'package:isar/isar.dart';

part 'employee_function_assignment_model.g.dart';

/// Employee Function Assignment Isar model for offline storage
@collection
class EmployeeFunctionAssignmentModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int assignmentId; // Server ID

  @Index()
  late int employeeId;

  @Index()
  int? employeeFunctionId;

  String? functionName;

  DateTime? startDate;

  DateTime? endDate;

  bool isActive = true;

  String? notes;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for EmployeeFunctionAssignmentModel
extension EmployeeFunctionAssignmentModelX on EmployeeFunctionAssignmentModel {
  /// Check if assignment is currently active
  bool get isCurrent {
    if (!isActive) return false;
    final now = DateTime.now();
    if (startDate != null && startDate!.isAfter(now)) return false;
    if (endDate != null && endDate!.isBefore(now)) return false;
    return true;
  }

  /// Alias for startDate (for compatibility)
  DateTime? get assignedAt => startDate;

  /// Alias for endDate (for compatibility)
  DateTime? get validUntil => endDate;

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': assignmentId,
      'employee_id': employeeId,
      'employee_function_id': employeeFunctionId,
      'start_date': startDate?.toIso8601String(),
      'end_date': endDate?.toIso8601String(),
      'is_active': isActive,
      'notes': notes,
    };
  }

  /// Create from JSON response
  static EmployeeFunctionAssignmentModel fromJson(Map<String, dynamic> json) {
    return EmployeeFunctionAssignmentModel()
      ..assignmentId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..employeeFunctionId = json['employee_function_id'] as int?
      ..functionName = json['function_name'] as String?
      ..startDate = json['start_date'] != null
          ? DateTime.parse(json['start_date'] as String)
          : null
      ..endDate = json['end_date'] != null
          ? DateTime.parse(json['end_date'] as String)
          : null
      ..isActive = json['is_active'] as bool? ?? true
      ..notes = json['notes'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
