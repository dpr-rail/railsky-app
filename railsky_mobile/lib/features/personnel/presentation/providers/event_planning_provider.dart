import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:isar/isar.dart';
import 'package:logging/logging.dart';

import '../../../../core/network/dio_client.dart';
import '../../../../core/storage/isar_service.dart';
import '../../data/models/employee_model.dart';
import '../../data/models/monitoring_event_model.dart';
import '../../data/models/employee_monitoring_event_execution_model.dart';
import '../../../dashboard/presentation/providers/dashboard_provider.dart';

part 'event_planning_provider.g.dart';

final _log = Logger('EventPlanningProvider');

/// Provides list of unplanned (allocated) event executions
@riverpod
Future<List<EmployeeMonitoringEventExecutionModel>> unplannedEvents(
  UnplannedEventsRef ref,
) async {
  final dio = ref.watch(dioProvider);
  final isar = ref.watch(isarServiceProvider).isar;

  try {
    final response = await dio.get('/api/v1/personnel/monitoring/unplanned-events');

    final data = response.data['data'] as List;
    final events = data.map((json) => EmployeeMonitoringEventExecutionModelX.fromJson(json)).toList();

    // Store in local database
    if (events.isNotEmpty) {
      await isar.writeTxn(() async {
        for (final event in events) {
          // Delete ALL existing entries with this executionId to avoid duplicates
          await isar.employeeMonitoringEventExecutionModels
              .filter()
              .executionIdEqualTo(event.executionId)
              .deleteAll();

          // Insert fresh event from server
          event.lastSyncedAt = DateTime.now();
          event.hasLocalChanges = false;
          await isar.employeeMonitoringEventExecutionModels.put(event);
        }
      });
    }

    _log.info('Fetched ${events.length} unplanned events');
    return events;
  } catch (e, s) {
    _log.severe('Failed to load unplanned events', e, s);
    rethrow;
  }
}

/// Provides list of suitable executors for a specific event execution
@riverpod
Future<List<EmployeeModel>> suitableExecutors(
  SuitableExecutorsRef ref,
  int executionId,
) async {
  final dio = ref.watch(dioProvider);

  try {
    final response = await dio.get('/api/v1/personnel/monitoring/suitable-executors/$executionId');

    final data = response.data['data'] as List;
    final executors = data.map((json) => EmployeeModelX.fromJson(json)).toList();

    _log.info('Fetched ${executors.length} suitable executors for execution $executionId');
    return executors;
  } catch (e, s) {
    _log.severe('Failed to load suitable executors', e, s);
    rethrow;
  }
}

/// Provides list of employees for which events can be planned
/// TODO: Implement actual logic to fetch plannable employees from API
@riverpod
Future<List<EmployeeModel>> plannableEmployees(PlannableEmployeesRef ref) async {
  // Placeholder: Return empty list until API endpoint is implemented
  return [];
}

/// Provides list of monitoring events that current user can plan
@riverpod
Future<List<MonitoringEventModel>> plannableEvents(PlannableEventsRef ref) async {
  final dio = ref.watch(dioProvider);
  final isar = ref.watch(isarServiceProvider).isar;

  try {
    final response = await dio.get('/api/v1/personnel/monitoring/plannable-events');

    final data = response.data['data'] as List;
    final events = data.map((json) => MonitoringEventModelX.fromJson(json)).toList();

    // Store in local database for offline access
    if (events.isNotEmpty) {
      await isar.writeTxn(() async {
        for (final event in events) {
          // Delete ALL existing entries with this eventId to avoid duplicates
          await isar.monitoringEventModels
              .filter()
              .eventIdEqualTo(event.eventId)
              .deleteAll();

          // Insert fresh event from server
          event.lastSyncedAt = DateTime.now();
          event.hasLocalChanges = false;
          await isar.monitoringEventModels.put(event);
        }
      });
    }

    _log.info('Fetched ${events.length} plannable events');
    return events;
  } catch (e, s) {
    _log.severe('Failed to load plannable events', e, s);
    rethrow;
  }
}

/// Provider for event planning actions
@riverpod
class EventPlanningActions extends _$EventPlanningActions {
  @override
  FutureOr<void> build() {}

  /// Plan an event for an employee
  Future<void> planEvent({
    required int employeeId,
    required int monitoringEventId,
    required DateTime plannedDate,
    String? notes,
  }) async {
    final dio = ref.read(dioProvider);
    final isar = ref.read(isarServiceProvider).isar;

    final response = await dio.post(
      '/api/v1/personnel/monitoring/plan-event',
      data: {
        'employee_id': employeeId,
        'monitoring_event_id': monitoringEventId,
        'planned_date': plannedDate.toIso8601String(),
        if (notes != null && notes.isNotEmpty) 'notes': notes,
      },
    );

    // Parse the created execution from response
    final executionData = response.data['data'];
    final execution = EmployeeMonitoringEventExecutionModelX.fromJson(executionData);

    // Store locally
    await isar.writeTxn(() async {
      // Delete ALL existing entries with this executionId to avoid duplicates
      await isar.employeeMonitoringEventExecutionModels
          .filter()
          .executionIdEqualTo(execution.executionId)
          .deleteAll();

      execution.lastSyncedAt = DateTime.now();
      execution.hasLocalChanges = false;
      execution.needsUpload = false;
      await isar.employeeMonitoringEventExecutionModels.put(execution);

      _log.info('PLAN EVENT: Saved execution ${execution.executionId} for employee $employeeId');
    });

    // Invalidate dashboard providers to refresh UI
    ref.invalidate(upcomingMonitoringsProvider);
    ref.invalidate(monitoringEventsByStatusProvider);
    ref.invalidate(scheduledEventsProvider);
    ref.invalidate(unplannedEventsProvider);

    _log.info('Event $monitoringEventId planned for employee $employeeId');
  }

  /// Schedule an allocated event execution with a planned date
  Future<void> scheduleEvent({
    required int executionId,
    required DateTime plannedDate,
    int? executorEmployeeId,
    String? notes,
  }) async {
    final dio = ref.read(dioProvider);
    final isar = ref.read(isarServiceProvider).isar;

    try {
      // Try online API call first
      final response = await dio.post(
        '/api/v1/personnel/monitoring/schedule-event/$executionId',
        data: {
          'planned_date': plannedDate.toIso8601String(),
          if (executorEmployeeId != null) 'executor_employee_id': executorEmployeeId,
          if (notes != null && notes.isNotEmpty) 'notes': notes,
        },
      );

      // Online success - use server response as source of truth
      final executionData = response.data['data'];

      await isar.writeTxn(() async {
        // Delete ALL existing entries with this executionId
        await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .deleteAll();

        // Insert fresh execution from API response
        final updatedExecution = EmployeeMonitoringEventExecutionModelX.fromJson(executionData);
        updatedExecution.lastSyncedAt = DateTime.now();
        updatedExecution.hasLocalChanges = false;
        updatedExecution.needsUpload = false;

        final newId = await isar.employeeMonitoringEventExecutionModels.put(updatedExecution);
        _log.info('SCHEDULE (Online): Event $executionId updated from server (new Isar ID=$newId)');

        // VERIFY: Check how many entries exist NOW (should be 1)
        final countAfterInsert = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .count();
        _log.info('VERIFY: After insert, found $countAfterInsert entries with executionId=$executionId');
      });
    } catch (e) {
      // Offline or network error - save locally for later upload
      _log.warning('SCHEDULE: API failed, saving offline for executionId $executionId: $e');

      await isar.writeTxn(() async {
        final event = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .findFirst();

        if (event == null) {
          throw Exception('Event $executionId not found locally');
        }

        // Update locally with offline changes
        event.plannedDate = plannedDate;
        event.status = 'scheduled';
        event.executorEmployeeId = executorEmployeeId;
        if (notes != null && notes.isNotEmpty) {
          event.notes = (event.notes ?? '') + '\n[Offline geplant] $notes';
        }
        event.updatedAt = DateTime.now();
        event.hasLocalChanges = true;
        event.needsUpload = true;

        await isar.employeeMonitoringEventExecutionModels.put(event);
        _log.info('SCHEDULE (Offline): Event $executionId saved locally, will sync later');
      });

      rethrow; // Rethrow to show error to user
    }

    // FINAL CHECK: Verify database state BEFORE invalidating providers
    final isarInstance = ref.read(isarServiceProvider).isar;
    final finalCount = await isarInstance.employeeMonitoringEventExecutionModels
        .filter()
        .executionIdEqualTo(executionId)
        .count();
    final totalCount = await isarInstance.employeeMonitoringEventExecutionModels.count();
    _log.info('FINAL CHECK (SCHEDULE): Before invalidating providers, DB has $finalCount entries with executionId=$executionId, TOTAL=$totalCount');

    // Invalidate dashboard providers to refresh UI
    ref.invalidate(upcomingMonitoringsProvider);
    ref.invalidate(monitoringEventsByStatusProvider);
    ref.invalidate(scheduledEventsProvider);
    ref.invalidate(unplannedEventsProvider);

    _log.info('Event execution $executionId scheduled for $plannedDate');
  }

  /// Unschedule a scheduled event execution (revert to allocated status)
  Future<void> unscheduleEvent(int executionId) async {
    final dio = ref.read(dioProvider);
    final isar = ref.read(isarServiceProvider).isar;

    try {
      // Try online API call first
      final response = await dio.post(
        '/api/v1/personnel/monitoring/unschedule-event/$executionId',
      );

      // Online success - use server response as source of truth
      final executionData = response.data['data'];

      await isar.writeTxn(() async {
        // Delete ALL existing entries with this executionId
        final deletedCount = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .deleteAll();

        _log.info('UNSCHEDULE: Deleted $deletedCount existing entries for executionId $executionId');

        // Insert fresh execution from API response
        final updatedExecution = EmployeeMonitoringEventExecutionModelX.fromJson(executionData);
        updatedExecution.lastSyncedAt = DateTime.now();
        updatedExecution.hasLocalChanges = false;
        updatedExecution.needsUpload = false;

        final newId = await isar.employeeMonitoringEventExecutionModels.put(updatedExecution);
        _log.info('UNSCHEDULE (Online): Event $executionId updated from server (new Isar ID=$newId)');

        // VERIFY: Check how many entries exist NOW (should be 1)
        final countAfterInsert = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .count();
        _log.info('VERIFY: After insert, found $countAfterInsert entries with executionId=$executionId');

        // COUNT ALL entries INSIDE transaction
        final totalInTxn = await isar.employeeMonitoringEventExecutionModels.count();
        _log.info('VERIFY (IN TXN): Total entries in database = $totalInTxn');
      });
    } catch (e) {
      // Offline or network error - save locally for later upload
      _log.warning('UNSCHEDULE: API failed, saving offline for executionId $executionId: $e');

      await isar.writeTxn(() async {
        final event = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .findFirst();

        if (event == null) {
          throw Exception('Event $executionId not found locally');
        }

        // Update locally with offline changes
        event.plannedDate = null;
        event.status = 'allocated';
        event.executorEmployeeId = null;
        event.notes = '${event.notes ?? ''}\n[Offline: Planung aufgehoben]';
        event.updatedAt = DateTime.now();
        event.hasLocalChanges = true;
        event.needsUpload = true;

        await isar.employeeMonitoringEventExecutionModels.put(event);
        _log.info('UNSCHEDULE (Offline): Event $executionId saved locally, will sync later');
      });

      rethrow; // Rethrow to show error to user
    }

    // FINAL CHECK: Verify database state BEFORE invalidating providers
    final isarInstance = ref.read(isarServiceProvider).isar;
    final finalCount = await isarInstance.employeeMonitoringEventExecutionModels
        .filter()
        .executionIdEqualTo(executionId)
        .count();
    final totalCount = await isarInstance.employeeMonitoringEventExecutionModels.count();
    _log.info('FINAL CHECK (UNSCHEDULE): Before invalidating providers, DB has $finalCount entries with executionId=$executionId, TOTAL=$totalCount');

    // Invalidate dashboard providers to refresh UI
    ref.invalidate(upcomingMonitoringsProvider);
    ref.invalidate(monitoringEventsByStatusProvider);
    ref.invalidate(scheduledEventsProvider);
    ref.invalidate(unplannedEventsProvider);
    ref.invalidate(allocatedEventsProvider);

    _log.info('Event execution $executionId unscheduled');
  }
}
