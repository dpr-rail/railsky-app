import 'package:isar/isar.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../../../../core/storage/isar_service.dart';
import '../models/employee_model.dart';
import '../models/employee_monitoring_event_execution_model.dart';

part 'personnel_local_datasource.g.dart';

@riverpod
PersonnelLocalDatasource personnelLocalDatasource(
  PersonnelLocalDatasourceRef ref,
) {
  return PersonnelLocalDatasource(ref.watch(isarServiceProvider));
}

class PersonnelLocalDatasource {
  final IsarService _isarService;

  PersonnelLocalDatasource(this._isarService);

  Future<void> saveInitialSyncData(
    List<EmployeeModel> employees,
    List<EmployeeMonitoringEventExecutionModel> monitoringEvents,
  ) async {
    await _isarService.isar.writeTxn(() async {
      // Clear existing data before a full sync
      await _isarService.isar.clear();

      // Insert new data
      await _isarService.isar.employeeModels.putAll(employees);
      await _isarService.isar.employeeMonitoringEventExecutionModels
          .putAll(monitoringEvents);
    });
  }
}
