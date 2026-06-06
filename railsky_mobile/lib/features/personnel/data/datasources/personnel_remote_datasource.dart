import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../../../../core/network/dio_client.dart';
import '../models/sync_payload_model.dart';

part 'personnel_remote_datasource.g.dart';

@riverpod
PersonnelRemoteDatasource personnelRemoteDatasource(
    PersonnelRemoteDatasourceRef ref) {
  return PersonnelRemoteDatasource(ref.watch(dioProvider));
}

class PersonnelRemoteDatasource {
  final Dio _dio;

  PersonnelRemoteDatasource(this._dio);

  Future<SyncPayloadModel> getInitialSyncData() async {
    final response = await _dio.get('/api/v1/sync/initial');
    return SyncPayloadModel.fromJson(response.data as Map<String, dynamic>);
  }
}
