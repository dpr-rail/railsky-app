import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:connectivity_plus/connectivity_plus.dart';

part 'offline_queue_interceptor.g.dart';

@riverpod
OfflineQueueInterceptor offlineQueueInterceptor(
    OfflineQueueInterceptorRef ref,) {
  return OfflineQueueInterceptor();
}

/// Interceptor for offline request queueing
///
/// Queues requests when offline and retries when connection is restored
class OfflineQueueInterceptor extends Interceptor {
  final List<RequestOptions> _queuedRequests = [];
  final Connectivity _connectivity = Connectivity();

  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    // Check connectivity
    final connectivityResult = await _connectivity.checkConnectivity();

    if (connectivityResult == ConnectivityResult.none) {
      // No internet connection
      // Only queue POST/PUT/PATCH/DELETE (mutation) requests
      if (_isMutationRequest(options.method)) {
        print(
            '📴 OFFLINE: Queueing request: ${options.method} ${options.path}',);
        _queuedRequests.add(options);

        // Return error to caller
        handler.reject(
          DioException(
            requestOptions: options,
            type: DioExceptionType.connectionError,
            message: 'No internet connection. Request queued for later.',
          ),
        );
        return;
      }
    }

    handler.next(options);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    // Queue request on connection timeout for mutation requests
    if (err.type == DioExceptionType.connectionTimeout ||
        err.type == DioExceptionType.connectionError) {
      if (_isMutationRequest(err.requestOptions.method)) {
        print(
            '📴 OFFLINE: Queueing failed request: ${err.requestOptions.method} ${err.requestOptions.path}',);
        _queuedRequests.add(err.requestOptions);
      }
    }

    handler.next(err);
  }

  /// Check if request is a mutation (POST/PUT/PATCH/DELETE)
  bool _isMutationRequest(String method) {
    return ['POST', 'PUT', 'PATCH', 'DELETE'].contains(method.toUpperCase());
  }

  /// Get number of queued requests
  int get queuedRequestsCount => _queuedRequests.length;

  /// Process queued requests when connection is restored
  Future<void> processQueue(Dio dio) async {
    if (_queuedRequests.isEmpty) return;

    print('📶 ONLINE: Processing ${_queuedRequests.length} queued requests');

    final requests = List<RequestOptions>.from(_queuedRequests);
    _queuedRequests.clear();

    for (final request in requests) {
      try {
        await dio.fetch(request);
        print('✅ Processed queued request: ${request.method} ${request.path}');
      } catch (e) {
        print(
            '❌ Failed to process queued request: ${request.method} ${request.path} - $e',);
        // Re-queue if still failing
        _queuedRequests.add(request);
      }
    }
  }

  /// Clear all queued requests
  void clearQueue() {
    _queuedRequests.clear();
  }
}
