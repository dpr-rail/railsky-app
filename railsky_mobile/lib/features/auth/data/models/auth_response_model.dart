import 'package:freezed_annotation/freezed_annotation.dart';
import 'user_model.dart';

part 'auth_response_model.freezed.dart';
part 'auth_response_model.g.dart';

/// Auth response model from token exchange or login
@freezed
class AuthResponseModel with _$AuthResponseModel {
  const factory AuthResponseModel({
    required String token,
    @JsonKey(name: 'token_type') String? tokenType,
    @JsonKey(name: 'expires_at') String? expiresAt,
    required UserModel user,
  }) = _AuthResponseModel;

  factory AuthResponseModel.fromJson(Map<String, dynamic> json) =>
      _$AuthResponseModelFromJson(json);
}

/// Extension methods for AuthResponseModel
extension AuthResponseModelX on AuthResponseModel {
  /// Check if token is expired
  bool get isTokenExpired {
    if (expiresAt == null) return false;
    final expiryDate = DateTime.parse(expiresAt!);
    return DateTime.now().isAfter(expiryDate);
  }

  /// Get token expiry date
  DateTime? get tokenExpiryDate {
    if (expiresAt == null) return null;
    return DateTime.parse(expiresAt!);
  }
}
