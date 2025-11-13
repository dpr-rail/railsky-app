import 'dart:convert';
import 'package:isar/isar.dart';

part 'security_event_model.g.dart';

/// Security Event Isar model for offline storage
/// (Sicherheitsereignisse - CSM ASLP)
@collection
class SecurityEventModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int eventId; // Server ID

  late String eventNumber; // z.B. SE-2025-0001

  late String title;

  String? description;

  @Index()
  int? eventTypeId;

  String? eventTypeName;

  @Index()
  int? severityLevelId;

  String? severityLevelName;

  @Index()
  int? eventStatusId;

  String? eventStatusName;

  DateTime? occurrenceDate;

  DateTime? occurrenceTime;

  String? location;

  @Index()
  int? reportedByEmployeeId;

  String? reportedByEmployeeName;

  @Index()
  int? assignedToEmployeeId;

  String? assignedToEmployeeName;

  /// CSM Classification (serious_accident, accident, serious_incident, incident, precursor, not_classified)
  String? csmClassification;

  String? immediateActionsTaken;

  String? investigationFindings;

  String? correctiveActions;

  String? preventiveActions;

  bool followUpRequired = false;

  DateTime? followUpDate;

  DateTime? closedAt;

  int? closedByEmployeeId;

  String? closedByEmployeeName;

  String? attachments; // JSON array

  String? witnessStatements; // JSON array

  String? investigationNotes; // JSON array

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for SecurityEventModel
extension SecurityEventModelX on SecurityEventModel {
  /// Alias for occurrenceDate (for compatibility)
  DateTime? get eventDate => occurrenceDate;

  /// Alias for eventStatusName (for compatibility)
  String? get status => eventStatusName;

  /// Get CSM classification display name
  String get csmClassificationName {
    switch (csmClassification) {
      case 'serious_accident':
        return 'Schwerer Unfall';
      case 'accident':
        return 'Unfall';
      case 'serious_incident':
        return 'Schwere Störung';
      case 'incident':
        return 'Störung';
      case 'precursor':
        return 'Vorläufer';
      case 'not_classified':
        return 'Nicht klassifiziert';
      default:
        return csmClassification ?? '';
    }
  }

  /// Check if event requires immediate attention
  bool get requiresImmediateAttention {
    return csmClassification == 'serious_accident' ||
           csmClassification == 'serious_incident';
  }

  /// Check if event is overdue for follow-up
  bool get isOverdueForFollowUp {
    if (!followUpRequired) return false;
    if (followUpDate == null) return false;
    if (closedAt != null) return false;
    return followUpDate!.isBefore(DateTime.now());
  }

  /// Check if event is closed
  bool get isClosed => closedAt != null;

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': eventId,
      'event_number': eventNumber,
      'title': title,
      'description': description,
      'event_type_id': eventTypeId,
      'severity_level_id': severityLevelId,
      'event_status_id': eventStatusId,
      'occurrence_date': occurrenceDate?.toIso8601String(),
      'occurrence_time': occurrenceTime?.toIso8601String(),
      'location': location,
      'reported_by_employee_id': reportedByEmployeeId,
      'assigned_to_employee_id': assignedToEmployeeId,
      'csm_classification': csmClassification,
      'immediate_actions_taken': immediateActionsTaken,
      'investigation_findings': investigationFindings,
      'corrective_actions': correctiveActions,
      'preventive_actions': preventiveActions,
      'follow_up_required': followUpRequired,
      'follow_up_date': followUpDate?.toIso8601String(),
      'closed_at': closedAt?.toIso8601String(),
      'closed_by_employee_id': closedByEmployeeId,
      'attachments': attachments,
      'witness_statements': witnessStatements,
      'investigation_notes': investigationNotes,
    };
  }

  /// Helper to convert array to JSON string
  static String? _arrayToJsonString(dynamic value) {
    if (value == null) return null;
    if (value is String) return value;
    if (value is List) return jsonEncode(value);
    return null;
  }

  /// Create from JSON response
  static SecurityEventModel fromJson(Map<String, dynamic> json) {
    return SecurityEventModel()
      ..eventId = json['id'] as int
      ..eventNumber = json['event_number'] as String
      ..title = json['title'] as String
      ..description = json['description'] as String?
      ..eventTypeId = json['event_type_id'] as int?
      ..eventTypeName = json['event_type'] != null && json['event_type'] is Map
          ? json['event_type']['name'] as String?
          : json['event_type_name'] as String?
      ..severityLevelId = json['severity_level_id'] as int?
      ..severityLevelName = json['severity_level'] != null && json['severity_level'] is Map
          ? json['severity_level']['name'] as String?
          : json['severity_level_name'] as String?
      ..eventStatusId = json['event_status_id'] as int?
      ..eventStatusName = json['event_status'] != null && json['event_status'] is Map
          ? json['event_status']['name'] as String?
          : json['event_status_name'] as String?
      ..occurrenceDate = json['occurrence_date'] != null
          ? DateTime.parse(json['occurrence_date'] as String)
          : null
      ..occurrenceTime = json['occurrence_time'] != null
          ? DateTime.parse(json['occurrence_time'] as String)
          : null
      ..location = json['location'] as String?
      ..reportedByEmployeeId = json['reported_by_employee_id'] as int?
      ..reportedByEmployeeName = json['reported_by_employee_name'] as String?
      ..assignedToEmployeeId = json['assigned_to_employee_id'] as int?
      ..assignedToEmployeeName = json['assigned_to_employee_name'] as String?
      ..csmClassification = json['csm_classification'] as String?
      ..immediateActionsTaken = json['immediate_actions_taken'] as String?
      ..investigationFindings = json['investigation_findings'] as String?
      ..correctiveActions = json['corrective_actions'] as String?
      ..preventiveActions = json['preventive_actions'] as String?
      ..followUpRequired = json['follow_up_required'] as bool? ?? false
      ..followUpDate = json['follow_up_date'] != null
          ? DateTime.parse(json['follow_up_date'] as String)
          : null
      ..closedAt = json['closed_at'] != null
          ? DateTime.parse(json['closed_at'] as String)
          : null
      ..closedByEmployeeId = json['closed_by_employee_id'] as int?
      ..closedByEmployeeName = json['closed_by_employee_name'] as String?
      ..attachments = _arrayToJsonString(json['attachments'])
      ..witnessStatements = _arrayToJsonString(json['witness_statements'])
      ..investigationNotes = _arrayToJsonString(json['investigation_notes'])
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
