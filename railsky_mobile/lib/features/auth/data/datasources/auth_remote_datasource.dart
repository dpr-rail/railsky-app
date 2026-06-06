import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../models/auth_response_model.dart';
import '../models/user_model.dart';
import '../../../../core/network/dio_client.dart';

abstract class AuthRemoteDatasource {
  Future<AuthResponseModel> login({
    required String email,
    required String password,
    required String deviceName,
  });

  Future<AuthResponseModel> exchangeOnboardingToken({
    required String oneTimeToken,
    required String deviceId,
    required String deviceName,
  });

  Future<void> logout();

  Future<void> logoutAll();

  Future<AuthResponseModel> refresh({
    required String deviceName,
  });

  Future<UserModel> getCurrentUser();
}

class AuthRemoteDatasourceImpl implements AuthRemoteDatasource {
  final Dio _dio;

  AuthRemoteDatasourceImpl(this._dio);

  @override
  Future<AuthResponseModel> login({
    required String email,
    required String password,
    required String deviceName,
  }) async {
    final response = await _dio.post(
      '/api/v1/auth/login',
      data: FormData.fromMap({
        'email': email,
        'password': password,
        'device_name': deviceName,
      }),
    );
    return AuthResponseModel.fromJson(response.data as Map<String, dynamic>);
  }

  @override
  Future<AuthResponseModel> exchangeOnboardingToken({
    required String oneTimeToken,
    required String deviceId,
    required String deviceName,
  }) async {
    final response = await _dio.post(
      '/api/v1/auth/exchange-onboarding-token',
      data: FormData.fromMap({
        'one_time_token': oneTimeToken,
        'device_id': deviceId,
        'device_name': deviceName,
      }),
    );
    return AuthResponseModel.fromJson(response.data as Map<String, dynamic>);
  }

  @override
  Future<void> logout() async {
    await _dio.post('/api/v1/auth/logout');
  }

  @override
  Future<void> logoutAll() async {
    await _dio.post('/api/v1/auth/logout-all');
  }

  @override
  Future<AuthResponseModel> refresh({required String deviceName}) async {
    final response = await _dio.post(
      '/api/v1/auth/refresh',
      data: FormData.fromMap({'device_name': deviceName}),
    );
    return AuthResponseModel.fromJson(response.data as Map<String, dynamic>);
  }

  @override
  Future<UserModel> getCurrentUser() async {
    final response = await _dio.get('/api/v1/auth/me');
    return UserModel.fromJson(response.data as Map<String, dynamic>);
  }
}

final authRemoteDatasourceProvider = Provider<AuthRemoteDatasource>((ref) {
  final dio = ref.watch(dioProvider);
  return AuthRemoteDatasourceImpl(dio);
});
