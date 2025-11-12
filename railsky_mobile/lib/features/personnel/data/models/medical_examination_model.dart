import 'package:isar/isar.dart';

part 'medical_examination_model.g.dart';

/// Medical Examination Isar model for offline storage
@collection
class MedicalExaminationModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int examinationId; // Server ID

  @Index()
  late int employeeId;

  @Index()
  int? medicalExaminationTypeId;

  String? examinationTypeName;

  DateTime? examinationDate;

  DateTime? expiryDate;

  DateTime? nextDueDate;

  String? result; // passed, failed, conditional

  String? examiningPhysician;

  String? medicalFacility;

  String? certificateNumber;

  String? restrictions; // Einschränkungen/Auflagen

  String? notes;

  String? status; // valid, expired, pending

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for MedicalExaminationModel
extension MedicalExaminationModelX on MedicalExaminationModel {
  /// Alias for nextDueDate (for compatibility)
  DateTime? get nextExaminationDate => nextDueDate;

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
      'medical_examination_type_id': medicalExaminationTypeId,
      'examination_date': examinationDate?.toIso8601String(),
      'expiry_date': expiryDate?.toIso8601String(),
      'next_due_date': nextDueDate?.toIso8601String(),
      'result': result,
      'examining_physician': examiningPhysician,
      'medical_facility': medicalFacility,
      'certificate_number': certificateNumber,
      'restrictions': restrictions,
      'notes': notes,
      'status': status,
    };
  }

  /// Create from JSON response
  static MedicalExaminationModel fromJson(Map<String, dynamic> json) {
    return MedicalExaminationModel()
      ..examinationId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..medicalExaminationTypeId = json['medical_examination_type_id'] as int?
      ..examinationTypeName = json['examination_type_name'] as String?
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
      ..examiningPhysician = json['examining_physician'] as String?
      ..medicalFacility = json['medical_facility'] as String?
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
