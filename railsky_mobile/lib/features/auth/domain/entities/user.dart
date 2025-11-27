import 'package:freezed_annotation/freezed_annotation.dart';

part 'user.freezed.dart';

/// User domain entity
@freezed
class User with _$User {
  const factory User({
    required int id,
    required String name,
    required String email,
    int? tenantId,
    int? employeeId,
    String? userType,
    required String locale,
    required String timezone,
    required bool isActive,
    DateTime? lastLoginAt,
  }) = _User;
}

/// Extension methods for User
extension UserX on User {
  /// Check if user is admin
  bool get isAdmin {
    return userType == 'admin' || userType == 'tenant_admin';
  }

  /// Check if user is super admin
  bool get isSuperAdmin {
    return userType == 'super_admin';
  }

  /// Get display name (fallback to email if name is empty)
  String get displayName {
    return name.isNotEmpty ? name : email;
  }

  /// Get initials for avatar
  String get initials {
    final nameParts = name.split(' ');
    if (nameParts.length >= 2) {
      return '${nameParts[0][0]}${nameParts[1][0]}'.toUpperCase();
    }
    return name.isNotEmpty ? name[0].toUpperCase() : email[0].toUpperCase();
  }
}
