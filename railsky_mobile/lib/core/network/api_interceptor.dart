import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../storage/secure_storage_service.dart';
import '../../features/auth/data/datasources/auth_remote_datasource.dart';

part 'api_interceptor.g.dart';

@riverpod
ApiInterceptor apiInterceptor(ApiInterceptorRef ref) {
  return ApiInterceptor(ref.watch(secureStorageServiceProvider));
}

/// Interceptor for API authentication
///
/// Adds:
/// - Authorization Bearer token to all requests
/// - Handles 401 unauthorized responses
class ApiInterceptor extends Interceptor {
  final SecureStorageService _secureStorage;

  ApiInterceptor(this._secureStorage);

  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    // Add Authorization header with Bearer token
    final token = await _secureStorage.getAuthToken();
    if (token != null) {
      options.headers['Authorization'] = 'Bearer $token';
    }

    handler.next(options);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    // Handle 401 Unauthorized
    if (err.response?.statusCode == 401) {
      final errorData = err.response?.data;

      // Check if it's a token expiration or device mismatch
      if (errorData is Map) {
        if (errorData['code'] == 'DEVICE_MISMATCH') {
          // Device binding violation - handled by TenantInterceptor
          handler.next(err);
          return;
        }

        // Regular token expiration
        print('⚠️ AUTH: Token expired or invalid');
        await _secureStorage.clearAuthData();
        // TODO: Trigger logout event via Riverpod provider
      }
    }

    handler.next(err);
  }
}
