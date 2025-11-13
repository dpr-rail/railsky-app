import 'package:isar/isar.dart';

part 'employee_qualification_model.g.dart';

/// Employee Qualification Isar model for offline storage
@collection
class EmployeeQualificationModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int qualificationId; // Server ID

  @Index()
  late int employeeId;

  @Index()
  int? qualificationTypeId;

  String? qualificationTypeName;

  String? certificateNumber;

  DateTime? issueDate;

  DateTime? expiryDate;

  DateTime? lastRefresherDate;

  String? issuingAuthority;

  String? status; // active, expired, suspended

  String? notes;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for EmployeeQualificationModel
extension EmployeeQualificationModelX on EmployeeQualificationModel {
  /// Check if qualification is expired
  bool get isExpired => expiryDate != null && expiryDate!.isBefore(DateTime.now());

  /// Check if qualification is active
  bool get isActive => status == 'active' && !isExpired;

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': qualificationId,
      'employee_id': employeeId,
      'qualification_type_id': qualificationTypeId,
      'certificate_number': certificateNumber,
      'issue_date': issueDate?.toIso8601String(),
      'expiry_date': expiryDate?.toIso8601String(),
      'last_refresher_date': lastRefresherDate?.toIso8601String(),
      'issuing_authority': issuingAuthority,
      'status': status,
      'notes': notes,
    };
  }

  /// Create from JSON response
  static EmployeeQualificationModel fromJson(Map<String, dynamic> json) {
    return EmployeeQualificationModel()
      ..qualificationId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..qualificationTypeId = json['qualification_type_id'] as int?
      ..qualificationTypeName = json['qualification_type_name'] as String?
      ..certificateNumber = json['certificate_number'] as String?
      ..issueDate = json['issue_date'] != null
          ? DateTime.parse(json['issue_date'] as String)
          : null
      ..expiryDate = json['expiry_date'] != null
          ? DateTime.parse(json['expiry_date'] as String)
          : null
      ..lastRefresherDate = json['last_refresher_date'] != null
          ? DateTime.parse(json['last_refresher_date'] as String)
          : null
      ..issuingAuthority = json['issuing_authority'] as String?
      ..status = json['status'] as String?
      ..notes = json['notes'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
