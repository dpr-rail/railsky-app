import 'dart:io';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../../auth/data/datasources/auth_remote_datasource.dart';
import '../../data/models/qr_payload_model.dart';
import '../../domain/entities/onboarding_state.dart';
import '../../../../core/config/tenant_config.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/security/encryption_service.dart';
import '../../../../core/storage/secure_storage_service.dart';

part 'onboarding_provider.g.dart';

/// Onboarding provider for QR-Code based device onboarding
@riverpod
class OnboardingNotifier extends _$OnboardingNotifier {
  @override
  OnboardingState build() {
    return const OnboardingState.initial();
  }

  /// Scan QR-Code and complete onboarding
  Future<void> scanAndOnboard(String qrData) async {
    state = const OnboardingState.loading();

    try {
      // 1. Decrypt QR Payload (AES-256)
      final encryptionService = ref.read(encryptionServiceProvider);
      final decryptedJson = await encryptionService.decryptQrPayload(qrData);
      final payload = QrPayloadModel.fromJson(decryptedJson);

      print('📱 QR Payload decrypted: ${payload.tenantSubdomain}');

      // 2. Validate Expiry
      if (payload.isExpired) {
        throw OnboardingException(
          'QR-Code abgelaufen. Bitte neuen Code generieren.',
        );
      }

      // 3. Validate API Version
      if (payload.apiVersion != 'v1') {
        throw OnboardingException(
          'Inkompatible API-Version: ${payload.apiVersion}',
        );
      }

      // 4. Get Device Info for Token Binding
      final deviceInfo = await _getDeviceInfo();
      print(
        '📱 Device Info: ${deviceInfo.deviceId} - ${deviceInfo.deviceName}',
      );

      // 5. Set Tenant Configuration
      await ref
          .read(tenantConfigNotifierProvider.notifier)
          .setTenant(payload.tenantSubdomain);

      print('🏢 Tenant configured: ${payload.tenantSubdomain}');
      print(
          '👀 Tenant config before invalidation: ${ref.read(tenantConfigNotifierProvider).value}');

      // Ensure the tenant config is fully loaded and available before re-initializing Dio
      final tenantConfig = await ref.watch(tenantConfigNotifierProvider.future);

      if (tenantConfig == null) {
        throw OnboardingException('Tenant configuration could not be loaded.');
      }

      // 6. Create Dio client with correct baseUrl
      ref.invalidate(dioProvider);
      // Now that tenantConfig is guaranteed to be non-null, dioProvider should not throw.
      final dio = ref.read(dioProvider);

      print(
          '👀 Tenant config after invalidation: ${ref.read(tenantConfigNotifierProvider).value}');
      print('🌐 Dio baseUrl: ${dio.options.baseUrl}');

      final authApi = AuthRemoteDatasourceImpl(dio);

      final authResponse = await authApi.exchangeOnboardingToken(
        oneTimeToken: payload.oneTimeToken,
        deviceId: deviceInfo.deviceId,
        deviceName: deviceInfo.deviceName,
      );

      print('🔑 Token exchanged successfully');

      // 7. Save Auth Token + Device ID + Tenant ID securely
      final secureStorage = ref.read(secureStorageServiceProvider);
      await secureStorage.saveAuthToken(authResponse.token);
      await secureStorage.saveDeviceId(deviceInfo.deviceId);
      await secureStorage.saveUser(authResponse.user.toJson());

      // IMPORTANT: Save tenant ID from auth response (not from QR code!)
      // This ID is used for X-Tenant header in API requests
      if (authResponse.user.tenantSubdomainId != null) {
        await secureStorage
            .saveTenantId(authResponse.user.tenantSubdomainId!.toString());
        print('🏢 Tenant ID saved: ${authResponse.user.tenantSubdomainId}');
      }

      print('💾 Auth data saved securely');

      // 8. Generate and save Isar Encryption Key
      final isarEncryptionKey = encryptionService.generateEncryptionKey();
      await secureStorage.saveIsarEncryptionKey(isarEncryptionKey);

      print('🔐 Isar encryption key generated');

      // 9. Initial Sync (would be triggered by sync provider)
      // TODO: Trigger initial sync
      print('🔄 Ready for initial sync');

      state = OnboardingState.success(authResponse);
    } on OnboardingException catch (e) {
      state = OnboardingState.error(e.message);
    } on DioException catch (e) {
      print('❌ Onboarding failed (DioException): ${e.type} - ${e.message}');
      print('Response: ${e.response?.data}');
      print('Stack trace: ${e.stackTrace}');

      // Handle different DioException types
      String errorMessage;
      if (e.response != null) {
        final statusCode = e.response!.statusCode;
        final responseData = e.response!.data;

        if (statusCode == 401 || statusCode == 403) {
          // Token expired or invalid
          errorMessage =
              'QR-Code abgelaufen oder ungültig. Bitte neuen Code generieren.';
        } else if (statusCode == 422) {
          // Validation error - extract message from response
          if (responseData is Map && responseData.containsKey('message')) {
            errorMessage = responseData['message'];
          } else {
            errorMessage = 'Ungültige Daten. Bitte neuen QR-Code scannen.';
          }
        } else if (statusCode == 404) {
          errorMessage =
              'Server nicht erreichbar. Bitte Internetverbindung prüfen.';
        } else {
          errorMessage =
              'Server-Fehler ($statusCode). Bitte später erneut versuchen.';
        }
      } else if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.sendTimeout) {
        errorMessage = 'Zeitüberschreitung. Bitte Internetverbindung prüfen.';
      } else if (e.type == DioExceptionType.connectionError) {
        errorMessage =
            'Keine Verbindung zum Server. Bitte Internetverbindung prüfen.';
      } else {
        errorMessage =
            'Netzwerkfehler. Bitte Internetverbindung prüfen und erneut versuchen.';
      }

      state = OnboardingState.error(errorMessage);
    } catch (e, stackTrace) {
      print('❌ Onboarding failed (Unknown error): $e');
      print('Stack trace: $stackTrace');
      state = OnboardingState.error('Unerwarteter Fehler: ${e.toString()}');
    }
  }

  /// Get device information for token binding
  Future<DeviceInfoData> _getDeviceInfo() async {
    final deviceInfo = DeviceInfoPlugin();
    String deviceId;
    String deviceName;

    if (Platform.isAndroid) {
      final androidInfo = await deviceInfo.androidInfo;
      deviceId = androidInfo.id;
      deviceName = '${androidInfo.manufacturer} ${androidInfo.model}';
    } else if (Platform.isIOS) {
      final iosInfo = await deviceInfo.iosInfo;
      deviceId = iosInfo.identifierForVendor ?? 'unknown-ios';
      deviceName = '${iosInfo.name} ${iosInfo.model}';
    } else {
      // Web or other platforms
      deviceId = 'web_${DateTime.now().millisecondsSinceEpoch}';
      deviceName = 'Web Browser';
    }

    return DeviceInfoData(deviceId: deviceId, deviceName: deviceName);
  }

  /// Reset state to initial
  void reset() {
    state = const OnboardingState.initial();
  }
}

/// Device info data class
class DeviceInfoData {
  final String deviceId;
  final String deviceName;

  DeviceInfoData({required this.deviceId, required this.deviceName});
}

/// Custom exception for onboarding errors
class OnboardingException implements Exception {
  final String message;

  OnboardingException(this.message);

  @override
  String toString() => message;
}
