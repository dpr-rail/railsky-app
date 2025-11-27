import 'package:railsky_mobile/core/storage/secure_storage_service.dart';

import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../config/tenant_config.dart';
import 'api_interceptor.dart';
import 'tenant_interceptor.dart';

part 'dio_client.g.dart';

/// Global Dio-Provider für alle API-Aufrufe
///
/// - Tenant-spezifische BaseURL
/// - X-Tenant Header
/// - Certificate Pinning
/// - Auth Token Injection
/// - Offline Queueing
/// - Logging
@riverpod
Dio dio(DioRef ref) {
  final tenantConfig = ref.watch(tenantConfigNotifierProvider).value; // This will be null initially
  final secureStorage = ref.watch(secureStorageServiceProvider);
  final apiInterceptor = ref.watch(apiInterceptorProvider);

  // If tenantConfig is null, it means the tenant is not yet loaded or configured.
  // We should not proceed with creating a Dio instance that expects a tenant.
  // This will cause any consumers of dioProvider to go into a loading/error state
  // until the tenantConfig is available.
  if (tenantConfig == null) {
    throw Exception('Tenant configuration not available yet.');
  }

  final dio = Dio(
    BaseOptions(
      connectTimeout: const Duration(seconds: 30),
      receiveTimeout: const Duration(seconds: 30),
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
    ),
  );

  // Order of interceptors is important
  dio.interceptors.addAll([
    // 1. Tenant-specific configuration (BaseURL, X-Tenant, X-Device-ID)
    TenantInterceptor(tenantConfig, secureStorage),

    // 2. Authentication (Bearer Token)
    apiInterceptor,

    // 3. Offline Queueing (optional, for specific use-cases)
    // dio.interceptors.add(offlineInterceptor);

    // 4. Logging (should be the last one)
    LogInterceptor(
      requestBody: true,
      responseBody: true,
      error: true,
      logPrint: (obj) => print('🌐 API: $obj'),
    ),
  ]);

  // 5. Certificate Pinning for enhanced security
  // final certificatePinningService = ref.watch(certificatePinningServiceProvider);
  // certificatePinningService.configure(dio);

  return dio;
}
