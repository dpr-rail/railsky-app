import 'package:isar/isar.dart';

part 'psychological_examination_model.g.dart';

/// Psychological Examination Isar model for offline storage
@collection
class PsychologicalExaminationModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int examinationId; // Server ID

  @Index()
  late int employeeId;

  DateTime? examinationDate;

  DateTime? expiryDate;

  DateTime? nextDueDate;

  String? result; // passed, failed, conditional

  String? examiningPsychologist;

  String? psychologicalInstitution;

  String? certificateNumber;

  String? restrictions; // Einschränkungen/Auflagen

  String? notes;

  String? status; // valid, expired, pending

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for PsychologicalExaminationModel
extension PsychologicalExaminationModelX on PsychologicalExaminationModel {
  /// Check if examination is expired
  bool get isExpired => expiryDate != null && expiryDate!.isBefore(DateTime.now());

  /// Check if examination is valid
  bool get isValid => status == 'valid' && !isExpired;

  /// Check if next examination is due soon (within 30 days)
  bool get isDueSoon {
    if (nextDueDate == null) return false;
    final daysUntilDue = nextDueDate!.difference(DateTime.now()).inDays;
    return daysUntilDue <= 30 && daysUntilDue >= 0;
  }

  /// Get result display name
  String get resultName {
    switch (result) {
      case 'passed':
        return 'Bestanden';
      case 'failed':
        return 'Nicht bestanden';
      case 'conditional':
        return 'Mit Auflagen';
      default:
        return result ?? '';
    }
  }

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': examinationId,
      'employee_id': employeeId,
      'examination_date': examinationDate?.toIso8601String(),
      'expiry_date': expiryDate?.toIso8601String(),
      'next_due_date': nextDueDate?.toIso8601String(),
      'result': result,
      'examining_psychologist': examiningPsychologist,
      'psychological_institution': psychologicalInstitution,
      'certificate_number': certificateNumber,
      'restrictions': restrictions,
      'notes': notes,
      'status': status,
    };
  }

  /// Create from JSON response
  static PsychologicalExaminationModel fromJson(Map<String, dynamic> json) {
    return PsychologicalExaminationModel()
      ..examinationId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..examinationDate = json['examination_date'] != null
          ? DateTime.parse(json['examination_date'] as String)
          : null
      ..expiryDate = json['expiry_date'] != null
          ? DateTime.parse(json['expiry_date'] as String)
          : null
      ..nextDueDate = json['next_due_date'] != null
          ? DateTime.parse(json['next_due_date'] as String)
          : null
      ..result = json['result'] as String?
      ..examiningPsychologist = json['examining_psychologist'] as String?
      ..psychologicalInstitution = json['psychological_institution'] as String?
      ..certificateNumber = json['certificate_number'] as String?
      ..restrictions = json['restrictions'] as String?
      ..notes = json['notes'] as String?
      ..status = json['status'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
