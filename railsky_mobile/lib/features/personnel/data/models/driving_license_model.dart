import 'package:isar/isar.dart';

part 'driving_license_model.g.dart';

/// Driving License Isar model for offline storage
@collection
class DrivingLicenseModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int licenseId; // Server ID

  @Index()
  late int employeeId;

  late String licenseNumber;

  String? category; // Klasse A, B1, B2, etc.

  DateTime? issueDate;

  DateTime? expiryDate;

  String? issuingAuthority;

  String? issuingCountry;

  String? restrictions; // Einschränkungen

  String? status; // active, expired, suspended

  String? notes;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  DateTime? lastSyncedAt;
}

/// Extension methods for DrivingLicenseModel
extension DrivingLicenseModelX on DrivingLicenseModel {
  /// Check if license is expired
  bool get isExpired => expiryDate != null && expiryDate!.isBefore(DateTime.now());

  /// Check if license is active
  bool get isActive => status == 'active' && !isExpired;

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': licenseId,
      'employee_id': employeeId,
      'license_number': licenseNumber,
      'category': category,
      'issue_date': issueDate?.toIso8601String(),
      'expiry_date': expiryDate?.toIso8601String(),
      'issuing_authority': issuingAuthority,
      'issuing_country': issuingCountry,
      'restrictions': restrictions,
      'status': status,
      'notes': notes,
    };
  }

  /// Create from JSON response
  static DrivingLicenseModel fromJson(Map<String, dynamic> json) {
    return DrivingLicenseModel()
      ..licenseId = json['id'] as int
      ..employeeId = json['employee_id'] as int
      ..licenseNumber = json['license_number'] as String
      ..category = json['category'] as String?
      ..issueDate = json['issue_date'] != null
          ? DateTime.parse(json['issue_date'] as String)
          : null
      ..expiryDate = json['expiry_date'] != null
          ? DateTime.parse(json['expiry_date'] as String)
          : null
      ..issuingAuthority = json['issuing_authority'] as String?
      ..issuingCountry = json['issuing_country'] as String?
      ..restrictions = json['restrictions'] as String?
      ..status = json['status'] as String?
      ..notes = json['notes'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now();
  }
}
