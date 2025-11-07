import 'package:isar/isar.dart';

part 'employee_model.g.dart';

/// Employee Isar model for offline storage
///
/// Stores employee data locally with AES-256 encryption
@collection
class EmployeeModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int employeeId; // Server ID

  @Index()
  late int tenantId;

  late String personnelNumber;

  late String firstName;

  late String lastName;

  @Index()
  String? email;

  String? phone;

  String? birthDate;

  String? nationality;

  String? employmentStartDate;

  String? employmentEndDate;

  late String employmentStatus; // active, inactive, archived

  @Index()
  int? operatingUnitId;

  String? operatingUnitName;

  @Index()
  int? divisionId;

  String? divisionName;

  bool isActive = true;

  String? photoUrl;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  /// Last sync timestamp
  DateTime? lastSyncedAt;

  /// Flag for offline changes
  bool hasLocalChanges = false;

  // JSON fields for additional data
  String? qualificationsJson;
  String? functionsJson;
  String? contactsJson;
}

/// Extension methods for EmployeeModel
extension EmployeeModelX on EmployeeModel {
  /// Get full name
  String get fullName => '$firstName $lastName';

  /// Get initials
  String get initials {
    final first = firstName.isNotEmpty ? firstName[0] : '';
    final last = lastName.isNotEmpty ? lastName[0] : '';
    return '$first$last'.toUpperCase();
  }

  /// Check if employee needs sync
  bool get needsSync => hasLocalChanges;

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': employeeId,
      'tenant_id': tenantId,
      'personnel_number': personnelNumber,
      'first_name': firstName,
      'last_name': lastName,
      'email': email,
      'phone': phone,
      'birth_date': birthDate,
      'nationality': nationality,
      'employment_start_date': employmentStartDate,
      'employment_end_date': employmentEndDate,
      'employment_status': employmentStatus,
      'operating_unit_id': operatingUnitId,
      'division_id': divisionId,
      'is_active': isActive,
      'photo_url': photoUrl,
    };
  }

  /// Create from JSON response
  static EmployeeModel fromJson(Map<String, dynamic> json) {
    return EmployeeModel()
      ..employeeId = json['id'] as int
      ..tenantId = json['tenant_id'] as int
      ..personnelNumber = json['personnel_number'] as String
      ..firstName = json['first_name'] as String
      ..lastName = json['last_name'] as String
      ..email = json['email'] as String?
      ..phone = json['phone'] as String?
      ..birthDate = json['birth_date'] as String?
      ..nationality = json['nationality'] as String?
      ..employmentStartDate = json['employment_start_date'] as String?
      ..employmentEndDate = json['employment_end_date'] as String?
      ..employmentStatus = json['employment_status'] as String
      ..operatingUnitId = json['operating_unit_id'] as int?
      ..operatingUnitName = json['operating_unit_name'] as String?
      ..divisionId = json['division_id'] as int?
      ..divisionName = json['division_name'] as String?
      ..isActive = json['is_active'] as bool? ?? true
      ..photoUrl = json['photo_url'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now()
      ..hasLocalChanges = false;
  }
}
