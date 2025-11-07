import 'package:dio/dio.dart';
import 'package:retrofit/retrofit.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../models/auth_response_model.dart';
import '../models/user_model.dart';

import '../../../../core/network/dio_client.dart'; // dein Provider
import '../../../../core/config/tenant_config.dart';

part 'auth_remote_datasource.g.dart';

@RestApi()
abstract class AuthRemoteDatasource {
  factory AuthRemoteDatasource(Dio dio, {String? baseUrl}) =
      _AuthRemoteDatasource;

  @POST('/api/v1/auth/login')
  Future<AuthResponseModel> login({
    @Field('email') required String email,
    @Field('password') required String password,
    @Field('device_name') required String deviceName,
  });

  @POST('/api/v1/auth/exchange-onboarding-token')
  Future<AuthResponseModel> exchangeOnboardingToken({
    @Field('one_time_token') required String oneTimeToken,
    @Field('device_id') required String deviceId,
    @Field('device_name') required String deviceName,
  });

  @POST('/api/v1/auth/logout')
  Future<void> logout();

  @POST('/api/v1/auth/logout-all')
  Future<void> logoutAll();

  @POST('/api/v1/auth/refresh')
  Future<AuthResponseModel> refresh({
    @Field('device_name') required String deviceName,
  });

  @GET('/api/v1/auth/me')
  Future<UserModel> getCurrentUser();
}

/// Hilfsprovider für die Datasource
final authRemoteDatasourceProvider = Provider<AuthRemoteDatasource>((ref) {
  final dio = ref.watch(dioProvider);
  return AuthRemoteDatasource(dio);
});
