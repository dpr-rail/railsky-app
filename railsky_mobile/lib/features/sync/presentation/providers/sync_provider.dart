import 'dart:convert';
import 'package:dio/dio.dart';
import 'dart:async';
import 'package:isar/isar.dart';
import 'package:logging/logging.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../../../core/config/tenant_config.dart';

import '../../../../core/network/dio_client.dart';
import '../../../../core/storage/isar_service.dart';
import '../../../../core/storage/secure_storage_service.dart';
import '../../../dashboard/presentation/providers/dashboard_provider.dart';
import '../../../personnel/data/models/employee_model.dart';
import '../../../personnel/data/models/employee_qualification_model.dart';
import '../../../personnel/data/models/driving_license_model.dart';
import '../../../personnel/data/models/language_skill_model.dart';
import '../../../personnel/data/models/additional_certificate_model.dart';
import '../../../personnel/data/models/medical_examination_model.dart';
import '../../../personnel/data/models/psychological_examination_model.dart';
import '../../../personnel/data/models/employee_function_assignment_model.dart';
import '../../../personnel/data/models/employee_division_assignment_model.dart';
import '../../../personnel/data/models/employee_suspension_model.dart';
import '../../../personnel/data/models/employee_monitoring_model.dart';
import '../../../personnel/data/models/monitoring_event_model.dart';
import '../../../personnel/data/models/employee_monitoring_event_execution_model.dart';
import '../../../personnel/data/models/employee_action_plan_model.dart';
import '../../../personnel/data/models/employee_action_plan_task_model.dart';
import '../../../personnel/data/models/security_event_model.dart';
import '../../../personnel/data/models/security_event_involved_person_model.dart';
import '../../data/models/sync_queue_item.dart';
import '../../../personnel/data/models/sync_payload_model.dart';
import '../../../dashboard/presentation/providers/dashboard_provider.dart';

part 'sync_provider.g.dart';

final _log = Logger('SyncProvider');

/// Sync State
class SyncState {
  final bool isSyncing;
  final DateTime? lastSyncAt;
  final String? errorMessage;
  final String? successMessage;
  final int pendingChanges;
  final double progress; // 0.0 to 1.0
  final int syncedItemsCount;
  final List<Map<String, dynamic>> conflictingEvents; // Events with sync conflicts

  const SyncState({
    this.isSyncing = false,
    this.lastSyncAt,
    this.errorMessage,
    this.successMessage,
    this.pendingChanges = 0,
    this.progress = 0.0,
    this.syncedItemsCount = 0,
    this.conflictingEvents = const [],
  });

  SyncState copyWith({
    bool? isSyncing,
    DateTime? lastSyncAt,
    String? errorMessage,
    String? successMessage,
    int? pendingChanges,
    double? progress,
    int? syncedItemsCount,
    List<Map<String, dynamic>>? conflictingEvents,
    bool clearSuccessMessage = false,
    bool clearErrorMessage = false,
  }) {
    return SyncState(
      isSyncing: isSyncing ?? this.isSyncing,
      lastSyncAt: lastSyncAt ?? this.lastSyncAt,
      errorMessage:
          clearErrorMessage ? null : errorMessage ?? this.errorMessage,
      successMessage:
          clearSuccessMessage ? null : successMessage ?? this.successMessage,
      pendingChanges: pendingChanges ?? this.pendingChanges,
      progress: progress ?? this.progress,
      syncedItemsCount: syncedItemsCount ?? this.syncedItemsCount,
      conflictingEvents: conflictingEvents ?? this.conflictingEvents,
    );
  }
}

@riverpod
class SyncNotifier extends _$SyncNotifier {
  final List<Map<String, dynamic>> _conflictingEvents = [];

  @override
  SyncState build() {
    // Watch the tenant config provider
    ref.listen<AsyncValue<TenantConfig?>>(tenantConfigNotifierProvider, (previous, next) {
      final tenantConfig = next.value;
      if (tenantConfig != null) {
        // Start periodic sync only when tenant config is available
        _startPeriodicSync();
      }
    });
    return const SyncState();
  }

  Timer? _periodicSyncTimer;

  void clearMessages() {
    state = state.copyWith(clearSuccessMessage: true, clearErrorMessage: true);
  }

  /// Resolve conflict by accepting server data for a specific event
  Future<void> resolveConflict(int executionId, {bool acceptServer = true}) async {
    final isar = ref.read(isarServiceProvider).isar;

    // Find the conflict
    final conflictIndex = _conflictingEvents.indexWhere(
      (c) => c['executionId'] == executionId,
    );

    if (conflictIndex == -1) {
      _log.warning('Conflict not found for execution $executionId');
      return;
    }

    final conflict = _conflictingEvents[conflictIndex];

    if (acceptServer) {
      // Overwrite local data with server data
      final serverEvent = conflict['event'] as EmployeeMonitoringEventExecutionModel;

      await isar.writeTxn(() async {
        // Delete existing local version
        await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .deleteAll();

        // Insert server version
        serverEvent.hasLocalChanges = false;
        serverEvent.needsUpload = false;
        serverEvent.lastSyncedAt = DateTime.now();
        await isar.employeeMonitoringEventExecutionModels.put(serverEvent);
      });

      _log.info('✅ Conflict resolved for event $executionId - accepted SERVER data');
    } else {
      // Keep local data (just remove from conflicts list)
      _log.info('✅ Conflict resolved for event $executionId - kept LOCAL data');
    }

    // Remove from conflicts list
    _conflictingEvents.removeAt(conflictIndex);

    // Update state
    state = state.copyWith(
      conflictingEvents: List.from(_conflictingEvents),
    );

    // Invalidate dashboard providers to refresh UI
    ref.invalidate(upcomingMonitoringsProvider);
    ref.invalidate(monitoringEventsByStatusProvider);
  }

  /// Start periodic sync every minute
  void _startPeriodicSync() {
    _periodicSyncTimer?.cancel(); // Cancel any existing timer
    _periodicSyncTimer = Timer.periodic(const Duration(minutes: 1), (timer) {
      _log.info('Periodic sync triggered by timer.');
      // We don't await this, as it runs in the background.
      // The 'isSyncing' flag prevents concurrent runs.
      Future.microtask(() => sync());
    });
    // Trigger initial sync immediately but non-blocking
    Future.microtask(() => sync());
    ref.onDispose(() {
      _periodicSyncTimer?.cancel();
    });
  }

  /// Manual sync trigger
  Future<void> sync() async {
    if (state.isSyncing) {
      _log.info('Sync already in progress, skipping...');
      return;
    }

    _log.info('SYNC_START: Starting manual/periodic sync...');
    int syncedEmployeeCount = 0;

    try {
      // Wait for tenant config to be available
      final tenantConfig = await ref.read(tenantConfigNotifierProvider.future);
      if (tenantConfig == null) {
        _log.warning('Cannot sync, tenant configuration is not available.');
        state = state.copyWith(
          isSyncing: false,
          errorMessage: 'Tenant-Konfiguration nicht gefunden.',
        );
        return;
      }

      // Clear previous conflicts
      _conflictingEvents.clear();

      state = state.copyWith(
        isSyncing: true,
        errorMessage: null,
        successMessage: null,
        progress: 0.0,
        syncedItemsCount: 0,
        conflictingEvents: const [], // Clear conflicts in state
      );

      final storage = ref.read(secureStorageServiceProvider);
      final dio = ref.read(dioProvider); // Now this should not throw
      final isar = ref.read(isarServiceProvider).isar;

      _log.info('SYNC_STEP: Checking for initial sync...');
      final lastSyncStr = await storage.read('last_sync_at');

      // Also check if Isar is empty (e.g., after app reinstall)
      final executionCount = await isar.employeeMonitoringEventExecutionModels.count();
      final isIsarEmpty = executionCount == 0;

      // Force initial sync if storage says no sync OR if Isar is empty
      final isInitialSync = lastSyncStr == null || isIsarEmpty;
      _log.info('SYNC_STEP: isInitialSync = $isInitialSync (lastSync=$lastSyncStr, isarEmpty=$isIsarEmpty, executionCount=$executionCount)');

      _log.info('SYNC_STEP: Uploading pending changes...');
      await _uploadPendingChanges(dio, isar);
      _log.info('SYNC_STEP: Finished uploading pending changes.');
      state = state.copyWith(progress: 0.4);

      if (isInitialSync) {
        _log.info('SYNC_STEP: Fetching initial sync data...');
        syncedEmployeeCount = await _fetchInitialSync(dio, isar);
        _log.info('SYNC_STEP: Finished fetching initial sync data.');
      } else {
        _log.info('SYNC_STEP: Fetching delta sync data...');
        syncedEmployeeCount = await _fetchDeltaSync(dio, isar);
        _log.info('SYNC_STEP: Finished fetching delta sync data.');
      }
      state = state.copyWith(progress: 0.8);

      // IMPORTANT: Sync monitoring event templates with evaluation criteria
      _log.info('SYNC_STEP: Syncing monitoring event templates...');
      await _syncMonitoringEvents(dio, isar, isInitialSync ? null : DateTime.parse(lastSyncStr!));
      _log.info('SYNC_STEP: Finished syncing monitoring event templates.');
      state = state.copyWith(progress: 1.0);

      _log.info('SYNC_STEP: Updating last sync timestamp...');
      // IMPORTANT: Use UTC for consistency with Laravel backend
      await storage.write('last_sync_at', DateTime.now().toUtc().toIso8601String());

      state = state.copyWith(
        isSyncing: false,
        lastSyncAt: DateTime.now(),
        pendingChanges: await _countPendingChanges(isar),
        progress: 0.0,
        syncedItemsCount: syncedEmployeeCount,
        conflictingEvents: List.from(_conflictingEvents), // Copy conflicts to state
        successMessage:
            '$syncedEmployeeCount Mitarbeiter erfolgreich synchronisiert.',
      );

      // Log conflicts if any
      if (_conflictingEvents.isNotEmpty) {
        _log.warning('⚠️ Sync completed with ${_conflictingEvents.length} conflicts');
      }

      _log.info('SYNC_END: Sync completed successfully.');

      // Invalidate dashboard providers to refresh UI after sync
      ref.invalidate(upcomingMonitoringsProvider);
      ref.invalidate(monitoringEventsByStatusProvider);
      ref.invalidate(allocatedEventsProvider);
      ref.invalidate(scheduledEventsProvider);
      ref.invalidate(inProgressEventsProvider);

    } on DioException catch (e, s) {
      _log.severe('SYNC_ERROR: DioException caught.', e, s);
      String errorMessage;
      if (e.type == DioExceptionType.connectionError ||
          e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout) {
        errorMessage = 'Synchronisierungs-Server nicht erreichbar.';
      } else {
        errorMessage = 'Ein unerwarteter Netzwerkfehler ist aufgetreten.';
      }
      state = state.copyWith(
        isSyncing: false,
        errorMessage: errorMessage,
        progress: 0.0,
      );
    } catch (e, s) {
      _log.severe('SYNC_ERROR: General exception caught.', e, s);
      state = state.copyWith(
        isSyncing: false,
        errorMessage: 'Ein unbekannter Fehler ist aufgetreten.',
        progress: 0.0,
      );
    }
  }

  /// Upload pending changes from sync queue
  /// Monitoring event completions, drafts, and action plan task updates are uploaded
  Future<void> _uploadPendingChanges(Dio dio, Isar isar) async {
    final pendingItems = await isar.syncQueueItems
        .filter()
        .group(
          (q) => q
              .entityTypeEqualTo('monitoring_event')
              .or()
              .entityTypeEqualTo('monitoring_event_draft')
              .or()
              .entityTypeEqualTo('action_plan_task'),
        )
        .and()
        .operationEqualTo('update')
        .and()
        .group(
          (q) => q
              .statusEqualTo('pending')
              .or()
              .statusEqualTo('failed')
              .and()
              .retryCountLessThan(3),
        )
        .sortByPriority()
        .thenByCreatedAt()
        .findAll();

    if (pendingItems.isEmpty) {
      _log.info('No pending updates to upload');
      return;
    }

    _log.info('Uploading ${pendingItems.length} pending updates...');

    for (var i = 0; i < pendingItems.length; i++) {
      final item = pendingItems[i];

      try {
        // Mark as syncing
        await isar.writeTxn(() async {
          item.markAsSyncing();
          await isar.syncQueueItems.put(item);
        });

        // Upload to server based on entity type
        final data = jsonDecode(item.jsonData);
        String endpoint;
        String httpMethod;

        if (item.entityType == 'monitoring_event') {
          endpoint =
              '/api/v1/personnel/monitoring-events/${item.serverId}/complete';
          httpMethod = 'POST';
        } else if (item.entityType == 'monitoring_event_draft') {
          endpoint =
              '/api/v1/personnel/monitoring-events/${item.serverId}/draft';
          httpMethod = 'PATCH';
        } else if (item.entityType == 'action_plan_task') {
          endpoint =
              '/api/v1/personnel/action-plan-tasks/${item.serverId}/update-progress';
          httpMethod = 'POST';
        } else {
          throw Exception('Unknown entity type: ${item.entityType}');
        }

        // Execute HTTP request based on method
        final response = httpMethod == 'PATCH'
            ? await dio.patch(endpoint, data: data)
            : await dio.post(endpoint, data: data);

        // Mark as synced
        await isar.writeTxn(() async {
          item.markAsSynced();
          await isar.syncQueueItems.put(item);

          // IMPORTANT: Also clear hasLocalChanges flag in the actual model
          if ((item.entityType == 'monitoring_event_draft' || item.entityType == 'monitoring_event') && item.serverId != null) {
            final executionModel = await isar.employeeMonitoringEventExecutionModels
                .filter()
                .executionIdEqualTo(item.serverId!)
                .findFirst();

            if (executionModel != null) {
              executionModel.hasLocalChanges = false;
              executionModel.needsUpload = false;
              executionModel.lastSyncedAt = DateTime.now();
              await isar.employeeMonitoringEventExecutionModels.put(executionModel);
              _log.info('  ✓ Cleared hasLocalChanges flag for event ${item.serverId}');
            }
          }
        });

        _log.fine(
            '  ✓ ${item.entityType} uploaded (${i + 1}/${pendingItems.length})');
      } catch (e) {
        // Mark as failed
        await isar.writeTxn(() async {
          item.markAsFailed(e.toString());
          await isar.syncQueueItems.put(item);
        });
        _log.warning('  ✗ ${item.entityType} upload failed', e);
      }
    }
  }

  /// Fetch initial full sync from server
  Future<int> _fetchInitialSync(Dio dio, Isar isar) async {
    _log.info('Fetching initial full sync...');

    try {
      final response = await dio.get('/api/v1/sync/initial');
      final payload =
          SyncPayloadModel.fromJson(response.data as Map<String, dynamic>);

      await isar.writeTxn(() async {
        // Clear existing data to ensure a clean slate
        await isar.employeeModels.clear();
        await isar.employeeMonitoringEventExecutionModels.clear();
        await isar.employeeQualificationModels.clear();
        await isar.drivingLicenseModels.clear();
        await isar.languageSkillModels.clear();
        await isar.additionalCertificateModels.clear();
        await isar.medicalExaminationModels.clear();
        await isar.employeeFunctionAssignmentModels.clear();
        await isar.employeeDivisionAssignmentModels.clear();
        await isar.employeeSuspensionModels.clear();
        await isar.securityEventModels.clear();
        await isar.employeeActionPlanModels.clear();
        await isar.employeeActionPlanTaskModels.clear();

        // Process employees
        for (final employee in payload.employees) {
          employee.lastSyncedAt = DateTime.now();
          await isar.employeeModels.put(employee);
        }
        _log.info('  ✓ Synced ${payload.employees.length} employees');

        // Process monitoring events
        for (final event in payload.monitoringEvents) {
          // Delete ANY existing entries with this executionId before inserting
          // (even though we cleared the collection, this prevents race conditions)
          await isar.employeeMonitoringEventExecutionModels
              .filter()
              .executionIdEqualTo(event.executionId)
              .deleteAll();

          event.lastSyncedAt = DateTime.now();
          await isar.employeeMonitoringEventExecutionModels.put(event);
        }
        _log.info(
            '  ✓ Synced ${payload.monitoringEvents.length} monitoring events');

        // Process qualifications
        if (payload.qualifications != null) {
          for (final qualification in payload.qualifications!) {
            qualification.lastSyncedAt = DateTime.now();
            await isar.employeeQualificationModels.put(qualification);
          }
          _log.info(
              '  ✓ Synced ${payload.qualifications!.length} qualifications');
        }

        // Process driving licenses
        if (payload.drivingLicenses != null) {
          for (final item in payload.drivingLicenses!) {
            item.lastSyncedAt = DateTime.now();
            await isar.drivingLicenseModels.put(item);
          }
          _log.info(
              '  ✓ Synced ${payload.drivingLicenses!.length} driving licenses');
        }

        // Process language skills
        if (payload.languageSkills != null) {
          for (final item in payload.languageSkills!) {
            item.lastSyncedAt = DateTime.now();
            await isar.languageSkillModels.put(item);
          }
          _log.info(
              '  ✓ Synced ${payload.languageSkills!.length} language skills');
        }

        // Process additional certificates
        if (payload.additionalCertificates != null) {
          for (final item in payload.additionalCertificates!) {
            item.lastSyncedAt = DateTime.now();
            await isar.additionalCertificateModels.put(item);
          }
          _log.info(
              '  ✓ Synced ${payload.additionalCertificates!.length} additional certificates');
        }

        // Process medical examinations
        if (payload.medicalExaminations != null) {
          for (final item in payload.medicalExaminations!) {
            item.lastSyncedAt = DateTime.now();
            await isar.medicalExaminationModels.put(item);
          }
          _log.info(
              '  ✓ Synced ${payload.medicalExaminations!.length} medical examinations');
        }

        // Process function assignments
        if (payload.functionAssignments != null) {
          for (final item in payload.functionAssignments!) {
            item.lastSyncedAt = DateTime.now();
            await isar.employeeFunctionAssignmentModels.put(item);
          }
          _log.info(
              '  ✓ Synced ${payload.functionAssignments!.length} function assignments');
        }

        // Process division assignments
        if (payload.divisionAssignments != null) {
          for (final item in payload.divisionAssignments!) {
            item.lastSyncedAt = DateTime.now();
            await isar.employeeDivisionAssignmentModels.put(item);
          }
          _log.info(
              '  ✓ Synced ${payload.divisionAssignments!.length} division assignments');
        }

        // Process suspensions
        if (payload.suspensions != null) {
          for (final item in payload.suspensions!) {
            item.lastSyncedAt = DateTime.now();
            await isar.employeeSuspensionModels.put(item);
          }
          _log.info('  ✓ Synced ${payload.suspensions!.length} suspensions');
        }

        // Process security events
        if (payload.securityEvents != null) {
          for (final item in payload.securityEvents!) {
            item.lastSyncedAt = DateTime.now();
            await isar.securityEventModels.put(item);
          }
          _log.info(
              '  ✓ Synced ${payload.securityEvents!.length} security events');
        }

        // Process security event involved persons
        if (payload.securityEventInvolvedPersons != null) {
          for (final item in payload.securityEventInvolvedPersons!) {
            item.lastSyncedAt = DateTime.now();
            await isar.securityEventInvolvedPersonModels.put(item);
          }
          _log.info(
              '  ✓ Synced ${payload.securityEventInvolvedPersons!.length} involved persons');
        }

        // Process action plans
        if (payload.actionPlans != null) {
          for (final item in payload.actionPlans!) {
            item.lastSyncedAt = DateTime.now();
            await isar.employeeActionPlanModels.put(item);
          }
          _log.info(
              '  ✓ Synced ${payload.actionPlans!.length} action plans');
        }

        // Process action plan tasks
        if (payload.actionPlanTasks != null) {
          for (final item in payload.actionPlanTasks!) {
            item.lastSyncedAt = DateTime.now();
            await isar.employeeActionPlanTaskModels.put(item);
          }
          _log.info(
              '  ✓ Synced ${payload.actionPlanTasks!.length} action plan tasks');
        }
      });

      _log.info('Initial sync processing completed.');
      return payload.employees.length;
    } catch (e) {
      _log.severe('Failed to fetch or process initial sync', e);
      rethrow;
    }
  }

  /// Fetch delta sync from server
  Future<int> _fetchDeltaSync(Dio dio, Isar isar) async {
    // Get last sync timestamp
    final storage = ref.read(secureStorageServiceProvider);
    final lastSyncStr = await storage.read('last_sync_at');
    final lastSync = lastSyncStr != null ? DateTime.parse(lastSyncStr) : null;

    _log.info('Fetching delta sync since: ${lastSync ?? "initial sync"}');

    // Fetch all employee-related data
    final employeeCount = await _syncEmployees(dio, isar, lastSync);
    await _syncEmployeeQualifications(dio, isar, lastSync);
    await _syncDrivingLicenses(dio, isar, lastSync);
    await _syncLanguageSkills(dio, isar, lastSync);
    await _syncAdditionalCertificates(dio, isar, lastSync);
    await _syncMedicalExaminations(dio, isar, lastSync);
    await _syncEmployeeFunctionAssignments(dio, isar, lastSync);
    await _syncEmployeeDivisionAssignments(dio, isar, lastSync);
    await _syncEmployeeSuspensions(dio, isar, lastSync);

    // Fetch monitoring data
    await _syncEmployeeMonitorings(dio, isar, lastSync);
    await _syncMonitoringEvents(dio, isar, lastSync); // Sync event templates
    await _syncMonitoringEventExecutions(dio, isar, lastSync);

    // Fetch action plans
    await _syncEmployeeActionPlans(dio, isar, lastSync);
    await _syncEmployeeActionPlanTasks(dio, isar, lastSync);

    // Fetch security events
    await _syncSecurityEvents(dio, isar, lastSync);
    await _syncSecurityEventInvolvedPersons(dio, isar, lastSync);

    return employeeCount;
  }

  /// Sync employees from server
  Future<int> _syncEmployees(Dio dio, Isar isar, DateTime? since) async {
    try {
      final response = await dio.get(
        '/api/v1/personnel/employees',
        queryParameters:
            since != null ? {'updated_since': since.toUtc().toIso8601String()} : null,
      );

      final employees = (response.data['data'] as List)
          .map((json) => EmployeeModelX.fromJson(json))
          .toList();

      if (employees.isEmpty) {
        _log.info('  📋 No employee updates');
        return 0;
      }

      // Save to Isar (read-only from server)
      await isar.writeTxn(() async {
        for (final employee in employees) {
          // Find existing by server ID
          final existing = await isar.employeeModels
              .filter()
              .employeeIdEqualTo(employee.employeeId)
              .findFirst();

          if (existing != null) {
            // Update existing (keep local ID, mark as synced from server)
            employee.id = existing.id;
          }

          employee.hasLocalChanges = false;
          employee.lastSyncedAt = DateTime.now();
          await isar.employeeModels.put(employee);
        }
      });

      _log.info('  ✓ Synced ${employees.length} employees');
      return employees.length;
    } catch (e) {
      _log.severe('Failed to sync employees', e);
      rethrow;
    }
  }

  /// Sync monitoring event executions from server
  Future<void> _syncMonitoringEventExecutions(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    try {
      final response = await dio.get(
        '/api/v1/personnel/monitoring-events',
        queryParameters:
            since != null ? {'updated_since': since.toUtc().toIso8601String()} : null,
      );

      final events = (response.data['data'] as List)
          .map((json) => EmployeeMonitoringEventExecutionModelX.fromJson(json))
          .toList();

      if (events.isEmpty) {
        _log.info('  📋 No monitoring event updates');
        return;
      }

      // Save to Isar (read-only from server, except completed events stay local)
      await isar.writeTxn(() async {
        for (final event in events) {
          // Check if existing has ANY local changes that need to be preserved
          final existing = await isar.employeeMonitoringEventExecutionModels
              .filter()
              .executionIdEqualTo(event.executionId)
              .findFirst();

          if (existing != null && existing.hasLocalChanges) {
            // Check if server version is newer
            // Convert both to UTC for fair comparison
            final serverUpdated = event.updatedAt.toUtc();
            final localUpdated = existing.updatedAt.toUtc();

            // Only consider it a conflict if server is more than 5 seconds newer
            // (to account for network latency and small timing differences)
            final timeDifference = serverUpdated.difference(localUpdated);
            if (timeDifference.inSeconds > 5) {
              _log.warning('⚠️ Conflict detected for event ${event.executionId}:');
              _log.warning('  Local: updated ${localUpdated.toIso8601String()} (hasLocalChanges=true)');
              _log.warning('  Server: updated ${serverUpdated.toIso8601String()}');
              _log.warning('  Time difference: ${timeDifference.inSeconds} seconds');
              _log.warning('  → Keeping LOCAL changes (use conflict resolution UI)');

              // Store conflict info for UI to display
              _conflictingEvents.add({
                'executionId': event.executionId,
                'localUpdated': localUpdated,
                'serverUpdated': serverUpdated,
                'event': event,
                'existing': existing,
              });
              continue; // Keep local changes by default
            } else {
              // Time difference is within tolerance (≤5 seconds)
              // This is not a real conflict - likely just timing differences
              _log.info('No conflict for event ${event.executionId}: time difference is ${timeDifference.inSeconds}s (within 5s tolerance)');
              _log.info('  Local: ${localUpdated.toIso8601String()}, Server: ${serverUpdated.toIso8601String()}');
              _log.info('  → Accepting server version and clearing hasLocalChanges flag');

              // Accept server version since there's no real conflict
              // Continue to normal sync processing (will overwrite local)
            }
          }

          // Delete ALL existing entries with this executionId to avoid duplicates
          await isar.employeeMonitoringEventExecutionModels
              .filter()
              .executionIdEqualTo(event.executionId)
              .deleteAll();

          // Insert fresh event from server
          event.hasLocalChanges = false;
          event.needsUpload = false;
          event.lastSyncedAt = DateTime.now();
          await isar.employeeMonitoringEventExecutionModels.put(event);
        }
      });

      _log.info('  ✓ Synced ${events.length} monitoring event executions');
    } catch (e) {
      _log.severe('Failed to sync monitoring event executions', e);
      rethrow;
    }
  }

  // ==================== Sync Methods for all other models ====================

  /// Generic sync method for employee-related collections (Read-Only)
  Future<void> _syncEmployeeQualifications(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    await _syncGenericCollection<EmployeeQualificationModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/employee-qualifications',
      fromJson: EmployeeQualificationModelX.fromJson,
      collection: isar.employeeQualificationModels,
      idGetter: (model) => model.qualificationId,
      name: 'employee qualifications',
    );
  }

  Future<void> _syncDrivingLicenses(Dio dio, Isar isar, DateTime? since) async {
    await _syncGenericCollection<DrivingLicenseModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/driving-licenses',
      fromJson: DrivingLicenseModelX.fromJson,
      collection: isar.drivingLicenseModels,
      idGetter: (model) => model.licenseId,
      name: 'driving licenses',
    );
  }

  Future<void> _syncLanguageSkills(Dio dio, Isar isar, DateTime? since) async {
    await _syncGenericCollection<LanguageSkillModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/language-skills',
      fromJson: LanguageSkillModelX.fromJson,
      collection: isar.languageSkillModels,
      idGetter: (model) => model.skillId,
      name: 'language skills',
    );
  }

  Future<void> _syncAdditionalCertificates(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    await _syncGenericCollection<AdditionalCertificateModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/additional-certificates',
      fromJson: AdditionalCertificateModelX.fromJson,
      collection: isar.additionalCertificateModels,
      idGetter: (model) => model.certificateId,
      name: 'additional certificates',
    );
  }

  Future<void> _syncMedicalExaminations(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    await _syncGenericCollection<MedicalExaminationModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/medical-examinations',
      fromJson: MedicalExaminationModelX.fromJson,
      collection: isar.medicalExaminationModels,
      idGetter: (model) => model.examinationId,
      name: 'medical examinations',
    );
  }

  Future<void> _syncEmployeeFunctionAssignments(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    await _syncGenericCollection<EmployeeFunctionAssignmentModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/function-assignments',
      fromJson: EmployeeFunctionAssignmentModelX.fromJson,
      collection: isar.employeeFunctionAssignmentModels,
      idGetter: (model) => model.assignmentId,
      name: 'function assignments',
    );
  }

  Future<void> _syncEmployeeDivisionAssignments(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    await _syncGenericCollection<EmployeeDivisionAssignmentModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/division-assignments',
      fromJson: EmployeeDivisionAssignmentModelX.fromJson,
      collection: isar.employeeDivisionAssignmentModels,
      idGetter: (model) => model.assignmentId,
      name: 'division assignments',
    );
  }

  Future<void> _syncEmployeeSuspensions(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    await _syncGenericCollection<EmployeeSuspensionModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/suspensions',
      fromJson: EmployeeSuspensionModelX.fromJson,
      collection: isar.employeeSuspensionModels,
      idGetter: (model) => model.suspensionId,
      name: 'suspensions',
    );
  }

  Future<void> _syncEmployeeMonitorings(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    await _syncGenericCollection<EmployeeMonitoringModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/employee-monitorings',
      fromJson: EmployeeMonitoringModelX.fromJson,
      collection: isar.employeeMonitoringModels,
      idGetter: (model) => model.monitoringId,
      name: 'employee monitorings',
    );
  }

  Future<void> _syncEmployeeActionPlans(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    await _syncGenericCollection<EmployeeActionPlanModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/action-plans',
      fromJson: EmployeeActionPlanModelX.fromJson,
      collection: isar.employeeActionPlanModels,
      idGetter: (model) => model.actionPlanId,
      name: 'action plans',
    );
  }

  Future<void> _syncEmployeeActionPlanTasks(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    await _syncGenericCollection<EmployeeActionPlanTaskModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/action-plan-tasks',
      fromJson: EmployeeActionPlanTaskModelX.fromJson,
      collection: isar.employeeActionPlanTaskModels,
      idGetter: (model) => model.taskId,
      name: 'action plan tasks',
    );
  }

  Future<void> _syncSecurityEvents(Dio dio, Isar isar, DateTime? since) async {
    await _syncGenericCollection<SecurityEventModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/security-events',
      fromJson: SecurityEventModelX.fromJson,
      collection: isar.securityEventModels,
      idGetter: (model) => model.eventId,
      name: 'security events',
    );
  }

  Future<void> _syncSecurityEventInvolvedPersons(
    Dio dio,
    Isar isar,
    DateTime? since,
  ) async {
    await _syncGenericCollection<SecurityEventInvolvedPersonModel>(
      dio,
      isar,
      since,
      endpoint: '/api/v1/personnel/security-event-involved-persons',
      fromJson: SecurityEventInvolvedPersonModelX.fromJson,
      collection: isar.securityEventInvolvedPersonModels,
      idGetter: (model) => model.involvedPersonId,
      name: 'security event involved persons',
    );
  }

  /// Generic sync method for read-only collections
  Future<void> _syncGenericCollection<T>(
    Dio dio,
    Isar isar,
    DateTime? since, {
    required String endpoint,
    required T Function(Map<String, dynamic>) fromJson,
    required IsarCollection<T> collection,
    required int Function(T) idGetter,
    required String name,
  }) async {
    try {
      final response = await dio.get(
        endpoint,
        queryParameters:
            since != null ? {'updated_since': since.toUtc().toIso8601String()} : null,
      );

      final items = (response.data['data'] as List)
          .map((json) => fromJson(json))
          .toList();

      if (items.isEmpty) {
        _log.info('  📋 No $name updates');
        return;
      }

      await isar.writeTxn(() async {
        for (final item in items) {
          final dynamic itemDyn = item;
          final dynamic existing =
              itemDyn.id != null ? await collection.get(itemDyn.id) : null;

          if (existing != null) {
            // Keep local Isar ID
            itemDyn.id = existing.id;
          }

          itemDyn.lastSyncedAt = DateTime.now();
          await collection.put(item);
        }
      });

      _log.info('  ✓ Synced ${items.length} $name');
    } catch (e) {
      _log.warning('Failed to sync $name', e);
      // Don't rethrow - continue with other syncs
    }
  }

  /// Count pending changes in sync queue
  Future<int> _countPendingChanges(Isar isar) async {
    return await isar.syncQueueItems
        .filter()
        .statusEqualTo('pending')
        .or()
        .statusEqualTo('failed')
        .count();
  }

  /// Queue event completion for sync
  /// This is the ONLY write operation allowed in the mobile app
  Future<void> queueEventCompletion({
    required int eventId,
    required int serverId,
    required Map<String, dynamic> completionData,
  }) async {
    final isar = ref.read(isarServiceProvider).isar;

    final item = SyncQueueItem()
      ..entityType = 'monitoring_event'
      ..entityId = eventId
      ..serverId = serverId
      ..operation = 'update' // Event completion is an update
      ..jsonData = jsonEncode(completionData)
      ..status = 'pending'
      ..priority = 0 // High priority for event completions
      ..createdAt = DateTime.now();

    await isar.writeTxn(() async {
      await isar.syncQueueItems.put(item);
    });

    // Update pending count
    state = state.copyWith(pendingChanges: await _countPendingChanges(isar));

    _log.info('Queued monitoring event completion for sync');
  }

  /// Get sync statistics
  Future<Map<String, int>> getSyncStats() async {
    final isar = ref.read(isarServiceProvider).isar;

    final pending =
        await isar.syncQueueItems.filter().statusEqualTo('pending').count();

    final syncing =
        await isar.syncQueueItems.filter().statusEqualTo('syncing').count();

    final synced =
        await isar.syncQueueItems.filter().statusEqualTo('synced').count();

    final failed =
        await isar.syncQueueItems.filter().statusEqualTo('failed').count();

    return {
      'pending': pending,
      'syncing': syncing,
      'synced': synced,
      'failed': failed,
    };
  }

  /// Retry failed sync items
  Future<void> retryFailed() async {
    final isar = ref.read(isarServiceProvider).isar;

    final failedItems = await isar.syncQueueItems
        .filter()
        .statusEqualTo('failed')
        .and()
        .retryCountLessThan(3)
        .findAll();

    await isar.writeTxn(() async {
      for (final item in failedItems) {
        item.status = 'pending';
        item.errorMessage = null;
        await isar.syncQueueItems.put(item);
      }
    });

    _log.info('Retrying ${failedItems.length} failed items');

    // Trigger sync
    await sync();
  }

  /// Clear synced items older than 7 days
  Future<void> clearOldSyncedItems() async {
    final isar = ref.read(isarServiceProvider).isar;
    final cutoffDate = DateTime.now().subtract(const Duration(days: 7));

    final deleted = await isar.writeTxn(() async {
      return await isar.syncQueueItems
          .filter()
          .statusEqualTo('synced')
          .and()
          .syncedAtLessThan(cutoffDate)
          .deleteAll();
    });

    _log.info('Cleared $deleted old synced items');
  }

  /// Sync monitoring event templates from server
  Future<void> _syncMonitoringEvents(
      Dio dio, Isar isar, DateTime? since) async {
    try {
      _log.info('  📋 Fetching monitoring event templates from API...');
      final response = await dio.get(
        '/api/v1/personnel/monitoring-event-templates',
        queryParameters:
            since != null ? {'updated_since': since.toUtc().toIso8601String()} : null,
      );

      _log.info('  📋 API Response: ${response.data}');

      final events = (response.data['data'] as List)
          .map((json) {
            _log.info('  📋 Parsing event: ${json['name']} (ID: ${json['id']})');
            _log.info('  📋 evaluation_criteria: ${json['evaluation_criteria']}');
            return MonitoringEventModelX.fromJson(json);
          })
          .toList();

      if (events.isEmpty) {
        _log.info('  📋 No monitoring event updates');
        return;
      }

      await isar.writeTxn(() async {
        for (final event in events) {
          // Find existing by server ID
          final existing = await isar.monitoringEventModels
              .filter()
              .eventIdEqualTo(event.eventId)
              .findFirst();

          if (existing != null) {
            event.id = existing.id;
          }

          event.hasLocalChanges = false;
          event.lastSyncedAt = DateTime.now();
          await isar.monitoringEventModels.put(event);

          // VERIFY: Check what was saved
          _log.info('  ✓ Saved event ${event.eventId} (${event.name})');
          _log.info('    - evaluationCriteriaJson: ${event.evaluationCriteriaJson}');
          _log.info('    - Parsed criteria count: ${event.evaluationCriteria.length}');
          for (final criterion in event.evaluationCriteria) {
            _log.info('      * ${criterion.name} (${criterion.type.value}, required: ${criterion.required})');
          }
        }
      });

      _log.info('  ✓ Synced ${events.length} monitoring event templates');
    } catch (e, s) {
      _log.severe('  ✗ Failed to sync monitoring events', e, s);
    }
  }
}
