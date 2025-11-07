import 'package:dartz/dartz.dart';
import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../../../../core/errors/failures.dart';
import '../../domain/repositories/personnel_repository.dart';
import '../datasources/personnel_local_datasource.dart';
import '../datasources/personnel_remote_datasource.dart';

part 'personnel_repository_impl.g.dart';

@riverpod
PersonnelRepository personnelRepository(PersonnelRepositoryRef ref) {
  return PersonnelRepositoryImpl(
    ref.watch(personnelRemoteDatasourceProvider),
    ref.watch(personnelLocalDatasourceProvider),
  );
}

class PersonnelRepositoryImpl implements PersonnelRepository {
  final PersonnelRemoteDatasource _remoteDatasource;
  final PersonnelLocalDatasource _localDatasource;

  PersonnelRepositoryImpl(this._remoteDatasource, this._localDatasource);

  @override
  Future<Either<Failure, void>> performInitialSync() async {
    try {
      // 1. Fetch data from the remote API
      final syncPayload = await _remoteDatasource.getInitialSyncData();

      // 2. Save the fetched data to the local Isar database
      await _localDatasource.saveInitialSyncData(
        syncPayload.employees,
        syncPayload.monitoringEvents,
      );

      return const Right(null);
    } on DioException catch (e) {
      return Left(ServerFailure.fromDioException(e));
    }
  }
}
