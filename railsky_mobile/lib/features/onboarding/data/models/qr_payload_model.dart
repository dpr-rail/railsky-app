import 'package:freezed_annotation/freezed_annotation.dart';

part 'qr_payload_model.freezed.dart';
part 'qr_payload_model.g.dart';

/// QR-Code payload model
///
/// Encrypted payload format from backend QR-Code generation
@freezed
class QrPayloadModel with _$QrPayloadModel {
  const factory QrPayloadModel({
    @JsonKey(name: 'tenant_subdomain') required String tenantSubdomain,
    @JsonKey(name: 'one_time_token') required String oneTimeToken,
    @JsonKey(name: 'user_id') required int userId,
    @JsonKey(name: 'expires_at') required String expiresAt,
    @JsonKey(name: 'api_version') required String apiVersion,
  }) = _QrPayloadModel;

  factory QrPayloadModel.fromJson(Map<String, dynamic> json) =>
      _$QrPayloadModelFromJson(json);
}

/// Extension methods for QrPayloadModel
extension QrPayloadModelX on QrPayloadModel {
  /// Check if QR-Code is expired
  bool get isExpired {
    final expiresAtDate = DateTime.parse(expiresAt);
    return DateTime.now().isAfter(expiresAtDate);
  }

  /// Get remaining time until expiry
  Duration get timeUntilExpiry {
    final expiresAtDate = DateTime.parse(expiresAt);
    return expiresAtDate.difference(DateTime.now());
  }

  /// Validate QR payload
  bool get isValid {
    return !isExpired && apiVersion == 'v1';
  }
}
