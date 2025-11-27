import 'package:isar/isar.dart';

part 'additional_certificate_model.g.dart';

/// Additional Certificate Isar model for offline storage
/// (Zusatzbescheinigung für Triebfahrzeugführer)
@collection
class AdditionalCertificateModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int certificateId; // Server ID

  @Index()
  late int employeeId;

  String? certificateNumber;

  DateTime? issueDate;

  DateTime? expiryDate;

  String? issuingAuthority;

  /// Klassen-Berechtigung
  bool? classA;

  String? classB; // 'B', 'B1', or 'B2'

  /// Sprachkenntnisse (JSON Array)
  String? languageSkillsJson; // [{language: 'DE', level: 'C1'}, ...]

  /// Zusätzliche Angaben
  String? additionalInfo;

  /// Einschränkungen
  String? restrictions;

  String? status; // active, expired, suspended

  String? notes;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for AdditionalCertificateModel
extension AdditionalCertificateModelX on AdditionalCertificateModel {
  /// Check if certificate is expired
  bool get isExpired => expiryDate != null && expiryDate!.isBefore(DateTime.now());

  /// Check if certificate is active
  bool get isActive => status == 'active' && !isExpired;

  /// Get class authorization display
  String get classAuthorization {
    if (classA == true) return 'Klasse A';
    if (classB != null) return 'Klasse $classB';
    return 'Keine';
  }

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': certificateId,
      'employee_id': employeeId,
      'certificate_number': certificateNumber,
      'issue_date': issueDate?.toIso8601String(),
      'expiry_date': expiryDate?.toIso8601String(),
      'issuing_authority': issuingAuthority,
      'class_a': classA,
      'class_b': classB,
      'language_skills': languageSkillsJson,
      'additional_info': additionalInfo,
      'restrictions': restrictions,
      'status': status,
      'notes': notes,
    };
  }

  /// Create from JSON response
  static AdditionalCertificateModel fromJson(Map<String, dynamic> json) {
    return AdditionalCertificateModel()
      ..certificateId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..certificateNumber = json['certificate_number'] as String?
      ..issueDate = json['issue_date'] != null
          ? DateTime.parse(json['issue_date'] as String)
          : null
      ..expiryDate = json['expiry_date'] != null
          ? DateTime.parse(json['expiry_date'] as String)
          : null
      ..issuingAuthority = json['issuing_authority'] as String?
      ..classA = json['class_a'] as bool?
      ..classB = json['class_b'] as String?
      ..languageSkillsJson = json['language_skills'] as String?
      ..additionalInfo = json['additional_info'] as String?
      ..restrictions = json['restrictions'] as String?
      ..status = json['status'] as String?
      ..notes = json['notes'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
