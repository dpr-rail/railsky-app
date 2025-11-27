import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../config/tenant_config.dart';
import '../storage/secure_storage_service.dart';

part 'tenant_interceptor.g.dart';

/// Interceptor for tenant-specific API configuration
///
/// Adds:
/// - Tenant-specific base URL
/// - X-Tenant header (for custom domains)
/// - X-Device-ID header (for token binding validation)
class TenantInterceptor extends Interceptor {
  final TenantConfig? _tenantConfig;
  final SecureStorageService _secureStorage;

  TenantInterceptor(this._tenantConfig, this._secureStorage);

  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    // Set tenant-specific base URL
    options.baseUrl = _tenantConfig?.apiBaseUrl ?? '';

    // Set X-Tenant header with tenant ID (not subdomain!)
    // The tenant ID is stored separately during onboarding
    final tenantId = await _secureStorage.getTenantId();
    if (tenantId != null) {
      options.headers['X-Tenant'] = tenantId;
    }

    // Add Device-ID for token binding validation
    final deviceId = await _secureStorage.getDeviceId();
    if (deviceId != null) {
      options.headers['X-Device-ID'] = deviceId;
    }

    handler.next(options);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    // Handle 401 Device Binding Violation
    if (err.response?.statusCode == 401) {
      final errorData = err.response?.data;
      if (errorData is Map && errorData['code'] == 'DEVICE_MISMATCH') {
        // Device binding violation - clear auth data and force re-login
        print('⚠️ SECURITY: Device binding violation detected');
        await _secureStorage.clearAuthData();
        // TODO: Trigger logout event via Riverpod provider
      }
    }

    handler.next(err);
  }
}

@riverpod
TenantInterceptor tenantInterceptor(TenantInterceptorRef ref) {
  final tenantConfig = ref.watch(tenantConfigNotifierProvider).value;
  final secureStorage = ref.watch(secureStorageServiceProvider);
  return TenantInterceptor(tenantConfig, secureStorage);
}
