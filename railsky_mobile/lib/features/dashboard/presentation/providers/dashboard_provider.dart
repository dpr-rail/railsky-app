import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../../../../core/storage/isar_service.dart';
import '../../../../core/storage/secure_storage_service.dart';
import '../../../personnel/data/models/employee_monitoring_event_execution_model.dart';
import 'package:isar/isar.dart';
import 'package:logging/logging.dart';

part 'dashboard_provider.g.dart';

final _log = Logger('DashboardProvider');

/// Provides the list of upcoming monitoring events for the current user.
///
/// Fetches events from the local Isar database that are:
/// - Assigned to the current user.
/// - Not yet marked as 'completed'.
/// - Sorted by the planned start date in ascending order.
@riverpod
Future<List<EmployeeMonitoringEventExecutionModel>> upcomingMonitorings(
  UpcomingMonitoringsRef ref,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final secureStorage = ref.watch(secureStorageServiceProvider);

  // Get current user's employee_id to filter monitorings
  // Users need to be linked to an employee to see monitoring events
  final user = await secureStorage.getUser();
  if (user == null) {
    _log.warning('No user found in secure storage');
    return [];
  }

  final employeeId = user['employee_id'] as int?;
  if (employeeId == null) {
    _log.info(
        'User ${user['id']} is not linked to an employee - no monitoring events to show');
    return [];
  }

  // Backend filters events by the current user's employee functions
  // Here we just retrieve all non-completed events from local database
  // (Backend already sent only relevant events during sync)
  final monitorings = await isar.employeeMonitoringEventExecutionModels
      .filter()
      // Show all non-completed events
      .not()
      .statusEqualTo('completed', caseSensitive: false)
      // Sort by planned date, ascending (nulls last)
      .findAll();

  // Sort manually to handle null planned dates properly
  monitorings.sort((a, b) {
    // Events with planned date come first
    if (a.plannedDate != null && b.plannedDate == null) return -1;
    if (a.plannedDate == null && b.plannedDate != null) return 1;
    if (a.plannedDate != null && b.plannedDate != null) {
      return a.plannedDate!.compareTo(b.plannedDate!);
    }
    // Both null, sort by due date
    if (a.dueDate != null && b.dueDate == null) return -1;
    if (a.dueDate == null && b.dueDate != null) return 1;
    if (a.dueDate != null && b.dueDate != null) {
      return a.dueDate!.compareTo(b.dueDate!);
    }
    return 0;
  });

  _log.info('Found ${monitorings.length} upcoming monitoring events');
  return monitorings;
}

/// Provides monitoring events grouped by status for the current user
@riverpod
Future<Map<String, List<EmployeeMonitoringEventExecutionModel>>>
    monitoringEventsByStatus(
  MonitoringEventsByStatusRef ref,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final secureStorage = ref.watch(secureStorageServiceProvider);

  // Get current user's employee_id
  final user = await secureStorage.getUser();
  if (user == null) {
    _log.warning('No user found in secure storage');
    return {};
  }

  final employeeId = user['employee_id'] as int?;
  if (employeeId == null) {
    _log.info(
        'User ${user['id']} is not linked to an employee - no monitoring events to show');
    return {};
  }

  // Fetch all non-completed events (function-based filtering)
  final allEvents = await isar.employeeMonitoringEventExecutionModels
      .filter()
      .not()
      .statusEqualTo('completed', caseSensitive: false)
      .sortByPlannedDate()
      .findAll();

  // Group by status
  final Map<String, List<EmployeeMonitoringEventExecutionModel>> grouped = {
    'allocated': [],
    'scheduled': [],
    'in_progress': [],
  };

  for (var event in allEvents) {
    final status = event.status.toLowerCase();
    if (grouped.containsKey(status)) {
      grouped[status]!.add(event);
    }
  }

  return grouped;
}

/// Provides allocated events (ready to be scheduled)
@riverpod
Future<List<EmployeeMonitoringEventExecutionModel>> allocatedEvents(
  AllocatedEventsRef ref,
) async {
  final grouped = await ref.watch(monitoringEventsByStatusProvider.future);
  return grouped['allocated'] ?? [];
}

/// Provides scheduled events (planned but not started)
@riverpod
Future<List<EmployeeMonitoringEventExecutionModel>> scheduledEvents(
  ScheduledEventsRef ref,
) async {
  final grouped = await ref.watch(monitoringEventsByStatusProvider.future);
  return grouped['scheduled'] ?? [];
}

/// Provides in-progress events
@riverpod
Future<List<EmployeeMonitoringEventExecutionModel>> inProgressEvents(
  InProgressEventsRef ref,
) async {
  final grouped = await ref.watch(monitoringEventsByStatusProvider.future);
  return grouped['in_progress'] ?? [];
}

/// Provider for scheduling an allocated event
@riverpod
class DashboardActions extends _$DashboardActions {
  @override
  FutureOr<void> build() {}

  /// Schedule an allocated event by setting planned_date and changing status to 'scheduled'
  Future<void> scheduleEvent(int executionId, DateTime plannedDate) async {
    final isar = ref.read(isarServiceProvider).isar;

    try {
      await isar.writeTxn(() async {
        final event = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .findFirst();

        if (event == null) {
          throw Exception('Event not found');
        }

        if (event.status != 'allocated') {
          throw Exception('Only allocated events can be scheduled');
        }

        // Update planned date and status
        event.plannedDate = plannedDate;
        event.status = 'scheduled';
        event.updatedAt = DateTime.now();
        event.hasLocalChanges = true;

        await isar.employeeMonitoringEventExecutionModels.put(event);
      });

      // Invalidate providers to refresh UI
      ref.invalidate(upcomingMonitoringsProvider);
      ref.invalidate(monitoringEventsByStatusProvider);
      ref.invalidate(allocatedEventsProvider);
      ref.invalidate(scheduledEventsProvider);

      _log.info('Event $executionId scheduled for $plannedDate');
    } catch (e, s) {
      _log.severe('Failed to schedule event $executionId', e, s);
      rethrow;
    }
  }

  /// Start an event execution (change status to 'in_progress')
  Future<void> startEvent(int executionId) async {
    final isar = ref.read(isarServiceProvider).isar;

    try {
      await isar.writeTxn(() async {
        final event = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .findFirst();

        if (event == null) {
          throw Exception('Event not found');
        }

        if (event.status == 'completed') {
          throw Exception('Event is already completed');
        }

        // Update status and execution timestamp
        event.status = 'in_progress';
        event.executedAt = DateTime.now();
        event.updatedAt = DateTime.now();
        event.hasLocalChanges = true;

        await isar.employeeMonitoringEventExecutionModels.put(event);
      });

      // Invalidate providers
      ref.invalidate(upcomingMonitoringsProvider);
      ref.invalidate(monitoringEventsByStatusProvider);
      ref.invalidate(scheduledEventsProvider);
      ref.invalidate(inProgressEventsProvider);

      _log.info('Event $executionId started');
    } catch (e, s) {
      _log.severe('Failed to start event $executionId', e, s);
      rethrow;
    }
  }
}
