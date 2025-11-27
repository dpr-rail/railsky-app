import 'package:freezed_annotation/freezed_annotation.dart';
import '../../domain/entities/user.dart';

part 'user_model.freezed.dart';
part 'user_model.g.dart';

/// User data model from API
@freezed
class UserModel with _$UserModel {
  const factory UserModel({
    required int id,
    required String name,
    required String email,
    @JsonKey(name: 'tenant_id') int? tenantId,
    @JsonKey(name: 'tenant_subdomain') int? tenantSubdomainId, // Tenant ID for X-Tenant header (sent as int by backend)
    @JsonKey(name: 'tenant_name') String? tenantName,
    @JsonKey(name: 'employee_id') int? employeeId, // Link to Employee if user is an employee
    @JsonKey(name: 'user_type') String? userType,
    String? locale,
    String? timezone,
    @JsonKey(name: 'is_active') bool? isActive,
    @JsonKey(name: 'last_login_at') String? lastLoginAt,
  }) = _UserModel;

  factory UserModel.fromJson(Map<String, dynamic> json) =>
      _$UserModelFromJson(json);
}

/// Extension to convert UserModel to User entity
extension UserModelX on UserModel {
  User toEntity() {
    return User(
      id: id,
      name: name,
      email: email,
      tenantId: tenantId,
      employeeId: employeeId,
      userType: userType,
      locale: locale ?? 'de',
      timezone: timezone ?? 'Europe/Berlin',
      isActive: isActive ?? true,
      lastLoginAt: lastLoginAt != null ? DateTime.parse(lastLoginAt!) : null,
    );
  }
}
