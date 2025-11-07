import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../../../../core/storage/isar_service.dart';
import '../../../../core/storage/secure_storage_service.dart';
import '../../../personnel/data/models/employee_monitoring_event_execution_model.dart';
import 'package:isar/isar.dart';

part 'dashboard_provider.g.dart';

/// Provides the list of upcoming monitoring events for the current user.
///
/// Fetches events from the local Isar database that are:
/// - Assigned to the current user.
/// - Not yet marked as 'completed'.
/// - Sorted by the planned start date in ascending order.
@riverpod
Future<List<EmployeeMonitoringEventExecutionModel>> upcomingMonitorings(
    UpcomingMonitoringsRef ref) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final secureStorage = ref.watch(secureStorageServiceProvider);

  // Get current user's ID to filter monitorings
  // Assuming the user object is stored and contains the employee ID.
  // This might need adjustment based on the final auth implementation.
  final user = await secureStorage.getUser();
  if (user == null || user['employee_id'] == null) {
    // If no user is logged in, return an empty list.
    return [];
  }
  final currentUserId = user['employee_id'] as int;

  // Query Isar for upcoming monitorings
  final monitorings = await isar.employeeMonitoringEventExecutionModels
      .filter()
      // Filter by assigned user ID
      .executorEmployeeIdEqualTo(currentUserId)
      // Filter out completed events
      .not()
      .statusEqualTo('completed', caseSensitive: false)
      // Sort by planned date, ascending
      .sortByPlannedDate()
      .findAll();

  // For now, we just return the list. In the future, we could add more logic
  // like grouping by date, etc.
  return monitorings;
}
