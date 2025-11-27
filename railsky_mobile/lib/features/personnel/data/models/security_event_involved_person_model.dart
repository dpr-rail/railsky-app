import 'package:isar/isar.dart';

part 'security_event_involved_person_model.g.dart';

/// Security Event Involved Person Isar model for offline storage
@collection
class SecurityEventInvolvedPersonModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int involvedPersonId; // Server ID

  @Index()
  late int securityEventId;

  @Index()
  late int employeeId;

  String? employeeName;

  /// directly_involved, witness, affected, responsible, supervisor, other
  String? involvementType;

  /// not_responsible, partially_responsible, fully_responsible, unknown
  String? responsibilityLevel;

  String? roleDescription;

  String? actionsTaken;

  String? statement;

  bool statementVerified = false;

  DateTime? statementDate;

  String? notes;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for SecurityEventInvolvedPersonModel
extension SecurityEventInvolvedPersonModelX on SecurityEventInvolvedPersonModel {
  /// Check if person has any responsibility
  bool get hasResponsibility =>
      responsibilityLevel == 'partially_responsible' ||
      responsibilityLevel == 'fully_responsible';

  /// Check if person is fully responsible
  bool get isFullyResponsible => responsibilityLevel == 'fully_responsible';

  /// Check if person is partially responsible
  bool get isPartiallyResponsible => responsibilityLevel == 'partially_responsible';

  /// Get responsibility display text
  String get responsibilityDisplayText {
    switch (responsibilityLevel) {
      case 'not_responsible':
        return 'Nicht verantwortlich';
      case 'partially_responsible':
        return 'Teilweise verantwortlich';
      case 'fully_responsible':
        return 'Voll verantwortlich';
      case 'unknown':
      default:
        return 'Unbekannt';
    }
  }

  /// Get involvement type display text
  String get involvementTypeDisplayText {
    switch (involvementType) {
      case 'directly_involved':
        return 'Direkt beteiligt';
      case 'witness':
        return 'Zeuge';
      case 'affected':
        return 'Betroffen';
      case 'responsible':
        return 'Verantwortlich';
      case 'supervisor':
        return 'Aufsichtsperson';
      case 'other':
      default:
        return 'Sonstige';
    }
  }

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': involvedPersonId,
      'security_event_id': securityEventId,
      'employee_id': employeeId,
      'involvement_type': involvementType,
      'responsibility_level': responsibilityLevel,
      'role_description': roleDescription,
      'actions_taken': actionsTaken,
      'statement': statement,
      'statement_verified': statementVerified,
      'statement_date': statementDate?.toIso8601String(),
      'notes': notes,
    };
  }

  /// Create from JSON response
  static SecurityEventInvolvedPersonModel fromJson(Map<String, dynamic> json) {
    return SecurityEventInvolvedPersonModel()
      ..involvedPersonId = json['id'] as int
      ..securityEventId = json['security_event_id'] as int
      ..employeeId = json['employee_id'] as int
      ..employeeName = json['employee_name'] as String?
      ..involvementType = json['involvement_type'] as String?
      ..responsibilityLevel = json['responsibility_level'] as String?
      ..roleDescription = json['role_description'] as String?
      ..actionsTaken = json['actions_taken'] as String?
      ..statement = json['statement'] as String?
      ..statementVerified = json['statement_verified'] as bool? ?? false
      ..statementDate = json['statement_date'] != null
          ? DateTime.parse(json['statement_date'] as String)
          : null
      ..notes = json['notes'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
