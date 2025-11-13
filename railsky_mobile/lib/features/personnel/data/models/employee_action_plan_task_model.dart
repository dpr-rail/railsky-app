import 'package:isar/isar.dart';

part 'employee_action_plan_task_model.g.dart';

/// Employee Action Plan Task Isar model for offline storage
@collection
class EmployeeActionPlanTaskModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int taskId; // Server ID

  @Index()
  int? employeeActionPlanId; // Can be null if task not yet assigned to a plan

  late String title;

  String? description;

  int? actionPlanTaskTypeId;

  String? taskType; // training, medical_checkup, competency_verification, documentation, custom

  @Index()
  String? priority; // low, medium, high, critical

  @Index()
  late String status; // pending, in_progress, completed, cancelled, overdue

  int? assignedToEmployeeId;

  String? assignedToEmployeeName;

  int? responsibleDepartmentId;

  int? supervisorEmployeeId;

  String? supervisorEmployeeName;

  DateTime? dueDate;

  DateTime? startDate;

  DateTime? completedDate;

  int? estimatedHours;

  int? actualHours;

  bool requiresApproval = false;

  String? approvalStatus; // not_required, pending, approved, rejected

  int? approvedByEmployeeId;

  String? approvedByEmployeeName;

  DateTime? approvedAt;

  String? approvalNotes;

  int progressPercentage = 0;

  String? completionNotes;

  String? attachments; // JSON array

  String? verificationCriteria; // JSON array

  bool isVerified = false;

  int? verifiedByEmployeeId;

  String? verifiedByEmployeeName;

  DateTime? verifiedAt;

  int sortOrder = 0;

  String? dependencies; // JSON array of task IDs

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;

  /// Flag for offline changes (task completion can be done offline)
  bool hasLocalChanges = false;
}

/// Extension methods for EmployeeActionPlanTaskModel
extension EmployeeActionPlanTaskModelX on EmployeeActionPlanTaskModel {
  /// Check if task is overdue
  bool get isOverdue {
    if (dueDate == null) return false;
    if (status == 'completed' || status == 'cancelled') return false;
    return dueDate!.isBefore(DateTime.now());
  }

  /// Check if task requires approval
  bool get needsApproval => requiresApproval && approvalStatus == 'pending';

  /// Check if task is completed
  bool get isCompleted => status == 'completed';

  /// Check if task is in progress
  bool get isInProgress => status == 'in_progress';

  /// Check if task has local changes that need sync
  bool get needsSync => hasLocalChanges;

  /// Get priority display name
  String get priorityName {
    switch (priority) {
      case 'low':
        return 'Niedrig';
      case 'medium':
        return 'Mittel';
      case 'high':
        return 'Hoch';
      case 'critical':
        return 'Kritisch';
      default:
        return priority ?? '';
    }
  }

  /// Get status display name
  String get statusName {
    switch (status) {
      case 'pending':
        return 'Ausstehend';
      case 'in_progress':
        return 'In Bearbeitung';
      case 'completed':
        return 'Abgeschlossen';
      case 'cancelled':
        return 'Abgebrochen';
      case 'overdue':
        return 'Überfällig';
      default:
        return status;
    }
  }

  /// Get task type display name
  String get taskTypeName {
    switch (taskType) {
      case 'training':
        return 'Training';
      case 'medical_checkup':
        return 'Ärztliche Untersuchung';
      case 'competency_verification':
        return 'Kompetenzprüfung';
      case 'documentation':
        return 'Dokumentation';
      case 'custom':
        return 'Benutzerdefiniert';
      default:
        return taskType ?? '';
    }
  }

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': taskId,
      'employee_action_plan_id': employeeActionPlanId,
      'title': title,
      'description': description,
      'action_plan_task_type_id': actionPlanTaskTypeId,
      'task_type': taskType,
      'priority': priority,
      'status': status,
      'assigned_to_employee_id': assignedToEmployeeId,
      'responsible_department_id': responsibleDepartmentId,
      'supervisor_employee_id': supervisorEmployeeId,
      'due_date': dueDate?.toIso8601String(),
      'start_date': startDate?.toIso8601String(),
      'completed_date': completedDate?.toIso8601String(),
      'estimated_hours': estimatedHours,
      'actual_hours': actualHours,
      'requires_approval': requiresApproval,
      'approval_status': approvalStatus,
      'approved_by_employee_id': approvedByEmployeeId,
      'approved_at': approvedAt?.toIso8601String(),
      'approval_notes': approvalNotes,
      'progress_percentage': progressPercentage,
      'completion_notes': completionNotes,
      'attachments': attachments,
      'verification_criteria': verificationCriteria,
      'is_verified': isVerified,
      'verified_by_employee_id': verifiedByEmployeeId,
      'verified_at': verifiedAt?.toIso8601String(),
      'sort_order': sortOrder,
      'dependencies': dependencies,
    };
  }

  /// Create from JSON response
  static EmployeeActionPlanTaskModel fromJson(Map<String, dynamic> json) {
    return EmployeeActionPlanTaskModel()
      ..taskId = json['id'] as int
      ..employeeActionPlanId = json['employee_action_plan_id'] as int?
      ..title = json['title'] as String
      ..description = json['description'] as String?
      ..actionPlanTaskTypeId = json['action_plan_task_type_id'] as int?
      ..taskType = json['task_type'] as String?
      ..priority = json['priority'] as String?
      ..status = json['status'] as String
      ..assignedToEmployeeId = json['assigned_to_employee_id'] as int?
      ..assignedToEmployeeName = json['assigned_to_employee_name'] as String?
      ..responsibleDepartmentId = json['responsible_department_id'] as int?
      ..supervisorEmployeeId = json['supervisor_employee_id'] as int?
      ..supervisorEmployeeName = json['supervisor_employee_name'] as String?
      ..dueDate = json['due_date'] != null
          ? DateTime.parse(json['due_date'] as String)
          : null
      ..startDate = json['start_date'] != null
          ? DateTime.parse(json['start_date'] as String)
          : null
      ..completedDate = json['completed_date'] != null
          ? DateTime.parse(json['completed_date'] as String)
          : null
      ..estimatedHours = json['estimated_hours'] as int?
      ..actualHours = json['actual_hours'] as int?
      ..requiresApproval = json['requires_approval'] as bool? ?? false
      ..approvalStatus = json['approval_status'] as String?
      ..approvedByEmployeeId = json['approved_by_employee_id'] as int?
      ..approvedByEmployeeName = json['approved_by_employee_name'] as String?
      ..approvedAt = json['approved_at'] != null
          ? DateTime.parse(json['approved_at'] as String)
          : null
      ..approvalNotes = json['approval_notes'] as String?
      ..progressPercentage = json['progress_percentage'] as int? ?? 0
      ..completionNotes = json['completion_notes'] as String?
      ..attachments = json['attachments'] as String?
      ..verificationCriteria = json['verification_criteria'] as String?
      ..isVerified = json['is_verified'] as bool? ?? false
      ..verifiedByEmployeeId = json['verified_by_employee_id'] as int?
      ..verifiedByEmployeeName = json['verified_by_employee_name'] as String?
      ..verifiedAt = json['verified_at'] != null
          ? DateTime.parse(json['verified_at'] as String)
          : null
      ..sortOrder = json['sort_order'] as int? ?? 0
      ..dependencies = json['dependencies'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now()
      ..hasLocalChanges = false;
  }
}
