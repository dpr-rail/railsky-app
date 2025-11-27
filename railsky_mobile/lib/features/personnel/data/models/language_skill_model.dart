import 'package:isar/isar.dart';

part 'language_skill_model.g.dart';

/// Language Skill Isar model for offline storage
@collection
class LanguageSkillModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int skillId; // Server ID

  @Index()
  late int employeeId;

  late String languageCode; // DE, EN, FR, etc.

  String? languageName;

  String? proficiencyLevel; // A1, A2, B1, B2, C1, C2

  String? certificateType; // z.B. "TELC", "Goethe-Zertifikat"

  String? certificateNumber;

  DateTime? certificateDate;

  String? notes;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for LanguageSkillModel
extension LanguageSkillModelX on LanguageSkillModel {
  /// Get display name for proficiency level
  String get proficiencyLevelName {
    switch (proficiencyLevel) {
      case 'A1':
        return 'Anfänger';
      case 'A2':
        return 'Grundlegende Kenntnisse';
      case 'B1':
        return 'Fortgeschritten';
      case 'B2':
        return 'Selbstständig';
      case 'C1':
        return 'Fachkundig';
      case 'C2':
        return 'Muttersprachlich';
      default:
        return proficiencyLevel ?? '';
    }
  }

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': skillId,
      'employee_id': employeeId,
      'language_code': languageCode,
      'proficiency_level': proficiencyLevel,
      'certificate_type': certificateType,
      'certificate_number': certificateNumber,
      'certificate_date': certificateDate?.toIso8601String(),
      'notes': notes,
    };
  }

  /// Create from JSON response
  static LanguageSkillModel fromJson(Map<String, dynamic> json) {
    return LanguageSkillModel()
      ..skillId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..languageCode = json['language_code'] as String
      ..languageName = json['language_name'] as String?
      ..proficiencyLevel = json['proficiency_level'] as String?
      ..certificateType = json['certificate_type'] as String?
      ..certificateNumber = json['certificate_number'] as String?
      ..certificateDate = json['certificate_date'] != null
          ? DateTime.parse(json['certificate_date'] as String)
          : null
      ..notes = json['notes'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
