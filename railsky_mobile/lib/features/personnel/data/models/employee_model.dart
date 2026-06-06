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

  /// Base64 encoded photo for offline use (data URI format)
  String? photoBase64;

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
      ..tenantId = json['tenant_id'] as int? ?? 0 // Default to 0 if not sent
      ..personnelNumber = json['employee_number'] as String? ?? '' // API uses employee_number
      ..firstName = json['first_name'] as String? ?? ''
      ..lastName = json['last_name'] as String? ?? ''
      ..email = json['email'] as String?
      ..phone = json['phone'] as String?
      ..birthDate = json['date_of_birth'] as String? // API uses date_of_birth
      ..nationality = json['nationality'] != null
          ? (json['nationality'] is String
              ? json['nationality'] as String
              : json['nationality']['code'] as String?) // Handle nested nationality object
          : null
      ..employmentStartDate = json['hire_date'] as String? // API uses hire_date
      ..employmentEndDate = json['termination_date'] as String? // API uses termination_date
      ..employmentStatus = json['employment_status'] as String? ?? 'active'
      ..operatingUnitId = json['operational_division_id'] as int?
      ..operatingUnitName = json['operating_unit_name'] as String?
      ..divisionId = json['operational_division_id'] as int?
      ..divisionName = json['operating_unit_name'] as String?
      ..isActive = json['is_active'] as bool? ?? true
      ..photoUrl = json['photo_path'] as String? // API uses photo_path
      ..photoBase64 = json['photo_base64'] as String? // Base64 encoded photo
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now()
      ..hasLocalChanges = false;
  }
}
