import 'package:dio/dio.dart';
import 'package:retrofit/retrofit.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../../../../core/network/dio_client.dart';
import '../models/sync_payload_model.dart';

part 'personnel_remote_datasource.g.dart';

@riverpod
PersonnelRemoteDatasource personnelRemoteDatasource(
    PersonnelRemoteDatasourceRef ref) {
  return PersonnelRemoteDatasource(ref.watch(dioProvider));
}

@RestApi()
abstract class PersonnelRemoteDatasource {
  factory PersonnelRemoteDatasource(Dio dio, {String baseUrl}) =
      _PersonnelRemoteDatasource;

  @GET('/api/v1/sync/initial')
  Future<SyncPayloadModel> getInitialSyncData();
}
