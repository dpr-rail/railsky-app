import 'package:isar/isar.dart';

part 'employee_action_plan_model.g.dart';

/// Employee Action Plan Isar model for offline storage
@collection
class EmployeeActionPlanModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int actionPlanId; // Server ID

  @Index()
  late int employeeId;

  @Index()
  int? employeeSuspensionId;

  late String title;

  String? description;

  DateTime? deadline;

  @Index()
  late String status; // pending, in_progress, completed, failed, cancelled

  int totalTasks = 0;

  int completedTasks = 0;

  int? createdByEmployeeId;

  String? createdByName;

  String? notes;

  String? metadata; // JSON

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for EmployeeActionPlanModel
extension EmployeeActionPlanModelX on EmployeeActionPlanModel {
  /// Check if action plan is from a suspension
  bool get isFromSuspension => employeeSuspensionId != null;

  /// Check if action plan has a deadline
  bool get hasDeadline => deadline != null;

  /// Check if action plan is overdue
  bool get isOverdue {
    if (hasDeadline == false) return false;
    if (status == 'completed' || status == 'cancelled') return false;
    return deadline!.isBefore(DateTime.now());
  }

  /// Get progress percentage
  int get progressPercentage {
    if (totalTasks == 0) return 0;
    return ((completedTasks / totalTasks) * 100).round();
  }

  /// Check if action plan is active
  bool get isActive => status == 'pending' || status == 'in_progress';

  /// Get status display name
  String get statusName {
    switch (status) {
      case 'pending':
        return 'Ausstehend';
      case 'in_progress':
        return 'In Bearbeitung';
      case 'completed':
        return 'Abgeschlossen';
      case 'failed':
        return 'Fehlgeschlagen';
      case 'cancelled':
        return 'Abgebrochen';
      default:
        return status;
    }
  }

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': actionPlanId,
      'employee_id': employeeId,
      'employee_suspension_id': employeeSuspensionId,
      'title': title,
      'description': description,
      'deadline': deadline?.toIso8601String(),
      'status': status,
      'total_tasks': totalTasks,
      'completed_tasks': completedTasks,
      'created_by_employee_id': createdByEmployeeId,
      'notes': notes,
      'metadata': metadata,
    };
  }

  /// Create from JSON response
  static EmployeeActionPlanModel fromJson(Map<String, dynamic> json) {
    return EmployeeActionPlanModel()
      ..actionPlanId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..employeeSuspensionId = json['employee_suspension_id'] as int?
      ..title = json['title'] as String
      ..description = json['description'] as String?
      ..deadline = json['deadline'] != null
          ? DateTime.parse(json['deadline'] as String)
          : null
      ..status = json['status'] as String
      ..totalTasks = json['total_tasks'] as int? ?? 0
      ..completedTasks = json['completed_tasks'] as int? ?? 0
      ..createdByEmployeeId = json['created_by_employee_id'] as int?
      ..createdByName = json['created_by_name'] as String?
      ..notes = json['notes'] as String?
      ..metadata = json['metadata'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
