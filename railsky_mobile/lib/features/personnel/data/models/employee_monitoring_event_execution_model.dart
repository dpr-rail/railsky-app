import 'package:isar/isar.dart';

part 'employee_monitoring_event_execution_model.g.dart';

/// Employee Monitoring Event Execution Isar model for offline storage
///
/// Stores monitoring event executions (Überwachungsdurchführungen) with encrypted signatures
@collection
class EmployeeMonitoringEventExecutionModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int executionId; // Server ID

  @Index()
  late int employeeMonitoringId;

  @Index()
  int? monitoringEventId;

  @Index()
  late int employeeId;

  late String employeeName;

  DateTime? dueDate;

  DateTime? windowStartDate;

  DateTime? windowEndDate;

  int? occurrenceNumber;

  DateTime? plannedDate;

  DateTime? executedAt;

  @Index()
  int? executorEmployeeId;

  String? executorEmployeeName;

  String? location;

  @Index()
  late String status; // scheduled, in_progress, completed, cancelled

  String? eventType;

  String? name;

  double? score;

  double? overallScore;

  String? observations;

  String? recommendations;

  String? followUpActions; // JSON array

  String? attachments; // JSON array

  bool isCritical = false;

  bool requiresFollowUp = false;

  DateTime? followUpDate;

  String? notes;

  /// Encrypted signature (Base64)
  String? signatureEncrypted;

  /// HMAC signature for integrity
  String? signatureHmac;

  /// Timestamp when signature was captured
  DateTime? signatureTimestamp;

  DateTime? completedAt;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  /// Last sync timestamp
  DateTime? lastSyncedAt;

  /// Flag for offline changes
  bool hasLocalChanges = false;

  /// Flag to indicate if event needs upload
  bool needsUpload = false;
}

/// Extension methods for EmployeeMonitoringEventExecutionModel
extension EmployeeMonitoringEventExecutionModelX on EmployeeMonitoringEventExecutionModel {
  /// Check if event is completed
  bool get isCompleted => status == 'completed';

  /// Check if event is pending/planned
  bool get isPending => status == 'scheduled';

  /// Check if event is in progress
  bool get isInProgress => status == 'in_progress';

  /// Check if signature is captured
  bool get hasSignature => signatureEncrypted != null;

  /// Check if event needs sync
  bool get needsSync => hasLocalChanges || needsUpload;

  /// Check if event is overdue
  bool get isOverdue {
    if (isCompleted) return false;
    if (dueDate == null) return false;
    return dueDate!.isBefore(DateTime.now());
  }

  /// Check if event is in execution window
  bool get isInWindow {
    final now = DateTime.now();
    if (windowStartDate != null && now.isBefore(windowStartDate!)) return false;
    if (windowEndDate != null && now.isAfter(windowEndDate!)) return false;
    return true;
  }

  /// Get employee full name (for display purposes)
  String? get employeeFullName => employeeName.isNotEmpty ? employeeName : null;

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': executionId,
      'employee_monitoring_id': employeeMonitoringId,
      'monitoring_event_id': monitoringEventId,
      'employee_id': employeeId,
      'due_date': dueDate?.toIso8601String(),
      'window_start_date': windowStartDate?.toIso8601String(),
      'window_end_date': windowEndDate?.toIso8601String(),
      'occurrence_number': occurrenceNumber,
      'planned_date': plannedDate?.toIso8601String(),
      'executed_at': executedAt?.toIso8601String(),
      'executor_employee_id': executorEmployeeId,
      'location': location,
      'status': status,
      'event_type': eventType,
      'name': name,
      'score': score,
      'overall_score': overallScore,
      'observations': observations,
      'recommendations': recommendations,
      'follow_up_actions': followUpActions,
      'attachments': attachments,
      'is_critical': isCritical,
      'requires_follow_up': requiresFollowUp,
      'follow_up_date': followUpDate?.toIso8601String(),
      'notes': notes,
      'signature_encrypted': signatureEncrypted,
      'signature_hmac': signatureHmac,
      'signature_timestamp': signatureTimestamp?.toIso8601String(),
      'completed_at': completedAt?.toIso8601String(),
    };
  }

  /// Create from JSON response
  static EmployeeMonitoringEventExecutionModel fromJson(Map<String, dynamic> json) {
    // Extract employee info from nested employee_monitoring relationship if present
    final employeeMonitoring = json['employee_monitoring'] as Map<String, dynamic>?;
    final employee = employeeMonitoring?['employee'] as Map<String, dynamic>?;

    // Determine employee ID - try direct field first, then nested
    final employeeId = (json['employee_id'] ?? employee?['id']) as int?;
    if (employeeId == null) {
      throw FormatException('employee_id is required but was null in JSON: $json');
    }

    // Determine employee name from direct field first, then nested data
    String employeeName = '';
    if (json['employee_name'] != null) {
      employeeName = json['employee_name'] as String;
    } else if (employee?['last_name'] != null && employee?['first_name'] != null) {
      employeeName = '${employee!['last_name']}, ${employee['first_name']}';
    }

    return EmployeeMonitoringEventExecutionModel()
      ..executionId = json['id'] as int
      ..employeeMonitoringId = json['employee_monitoring_id'] as int
      ..monitoringEventId = json['monitoring_event_id'] as int?
      ..employeeId = employeeId
      ..employeeName = employeeName
      ..dueDate = json['due_date'] != null
          ? DateTime.parse(json['due_date'] as String)
          : null
      ..windowStartDate = json['window_start_date'] != null
          ? DateTime.parse(json['window_start_date'] as String)
          : null
      ..windowEndDate = json['window_end_date'] != null
          ? DateTime.parse(json['window_end_date'] as String)
          : null
      ..occurrenceNumber = json['occurrence_number'] as int?
      ..plannedDate = json['planned_date'] != null
          ? DateTime.parse(json['planned_date'] as String)
          : null
      ..executedAt = json['executed_at'] != null
          ? DateTime.parse(json['executed_at'] as String)
          : null
      ..executorEmployeeId = json['executor_employee_id'] as int?
      ..executorEmployeeName = json['executor_employee_name'] as String?
      ..location = json['location'] as String?
      ..status = json['status'] as String
      ..eventType = json['event_type'] as String?
      ..name = json['name'] as String?
      ..score = json['score'] != null ? (json['score'] as num).toDouble() : null
      ..overallScore = json['overall_score'] != null ? (json['overall_score'] as num).toDouble() : null
      ..observations = json['observations'] as String?
      ..recommendations = json['recommendations'] as String?
      ..followUpActions = json['follow_up_actions'] as String?
      ..attachments = json['attachments'] as String?
      ..isCritical = json['is_critical'] as bool? ?? false
      ..requiresFollowUp = json['requires_follow_up'] as bool? ?? false
      ..followUpDate = json['follow_up_date'] != null
          ? DateTime.parse(json['follow_up_date'] as String)
          : null
      ..notes = json['notes'] as String?
      ..signatureEncrypted = json['signature_encrypted'] as String?
      ..signatureHmac = json['signature_hmac'] as String?
      ..signatureTimestamp = json['signature_timestamp'] != null
          ? DateTime.parse(json['signature_timestamp'] as String)
          : null
      ..completedAt = json['completed_at'] != null
          ? DateTime.parse(json['completed_at'] as String)
          : null
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now()
      ..hasLocalChanges = false
      ..needsUpload = false;
  }
}
