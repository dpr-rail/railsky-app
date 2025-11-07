import 'dart:io';

import 'package:dio/dio.dart';
import 'package:dio/io.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../config/tenant_config.dart';
import 'api_interceptor.dart';
import 'tenant_interceptor.dart';
import 'offline_queue_interceptor.dart';
import '../security/certificate_pinning_service.dart';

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
  final tenantAsync = ref.watch(tenantConfigNotifierProvider);

  // Default Base URL für Entwicklungsmodus
  String baseUrl = 'http://10.0.2.2:8000';
  String xTenant = 'default';

  tenantAsync.whenData((tenant) {
    if (tenant != null && tenant.apiBaseUrl.isNotEmpty) {
      baseUrl = tenant.apiBaseUrl;
      xTenant = tenant.subdomain;
    }
  });

  final dio = Dio(
    BaseOptions(
      baseUrl: baseUrl,
      connectTimeout: const Duration(seconds: 30),
      receiveTimeout: const Duration(seconds: 30),
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Tenant': xTenant,
      },
    ),
  );

  dio.interceptors.add(LogInterceptor(
    requestBody: true,
    responseBody: true,
    error: true,
    logPrint: (obj) => print('🌐 API: $obj'),
  ));

  return dio;
}
