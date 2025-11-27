import 'dart:convert';
import 'dart:typed_data';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:isar/isar.dart';
import 'package:logging/logging.dart';

import '../../../../core/storage/isar_service.dart';
import '../../../../core/security/signature_hmac_service.dart';
import '../../data/models/employee_monitoring_event_execution_model.dart';
import '../../data/models/monitoring_event_model.dart';
import '../../data/models/criteria_result.dart';
import '../../../sync/data/models/sync_queue_item.dart';
import '../../../dashboard/presentation/providers/dashboard_provider.dart';

part 'monitoring_event_execution_provider.g.dart';

final _log = Logger('MonitoringEventExecutionProvider');

/// Provides monitoring event template by event ID
@riverpod
Future<MonitoringEventModel?> monitoringEventTemplate(
  MonitoringEventTemplateRef ref,
  int eventId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;

  _log.info('🔍 Loading monitoring event template for eventId=$eventId');

  final template = await isar.monitoringEventModels
      .filter()
      .eventIdEqualTo(eventId)
      .findFirst();

  if (template == null) {
    _log.warning('⚠️ No template found in Isar for eventId=$eventId');

    // Check if ANY templates exist in database
    final totalCount = await isar.monitoringEventModels.count();
    _log.info('  Total monitoring event templates in Isar: $totalCount');

    // List all available templates
    final allTemplates = await isar.monitoringEventModels.where().findAll();
    for (final t in allTemplates) {
      _log.info('  Available template: eventId=${t.eventId}, name=${t.name}, criteriaCount=${t.evaluationCriteria.length}');
    }
  } else {
    _log.info('✓ Found template: ${template.name}');
    _log.info('  - evaluationCriteriaJson: ${template.evaluationCriteriaJson}');
    _log.info('  - Parsed criteria count: ${template.evaluationCriteria.length}');

    for (final criterion in template.evaluationCriteria) {
      _log.info('    * ${criterion.name} (${criterion.type.value}, required: ${criterion.required})');
    }
  }

  return template;
}

/// State management for monitoring event execution
@riverpod
class MonitoringEventExecution extends _$MonitoringEventExecution {
  @override
  FutureOr<void> build() {}

  /// Save execution as draft (status stays 'in_progress')
  Future<void> saveDraft({
    required int executionId,
    Map<String, CriteriaResult>? criteriaResults,
    String? observations,
    String? recommendations,
    String? notes,
    bool? isCritical,
    bool? requiresFollowUp,
    DateTime? followUpDate,
  }) async {
    final isar = ref.read(isarServiceProvider).isar;

    try {
      await isar.writeTxn(() async {
        // First, check for duplicates and log them
        final allExecutions = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .findAll();

        if (allExecutions.isEmpty) {
          throw Exception('Execution $executionId not found');
        }

        if (allExecutions.length > 1) {
          _log.warning('DUPLICATE FOUND: Found ${allExecutions.length} entries for executionId=$executionId during saveDraft');
          // Delete ALL duplicates
          await isar.employeeMonitoringEventExecutionModels
              .filter()
              .executionIdEqualTo(executionId)
              .deleteAll();
          _log.info('Deleted ${allExecutions.length} duplicate entries');
        }

        // Take the first (or only) execution
        final execution = allExecutions.first;

        // Update fields
        if (observations != null) execution.observations = observations;
        if (recommendations != null) execution.recommendations = recommendations;
        if (notes != null) execution.notes = notes;
        if (isCritical != null) execution.isCritical = isCritical;
        if (requiresFollowUp != null) {
          execution.requiresFollowUp = requiresFollowUp;
        }
        if (followUpDate != null) execution.followUpDate = followUpDate;

        execution.updatedAt = DateTime.now();
        execution.hasLocalChanges = true;

        // Put back the single execution
        await isar.employeeMonitoringEventExecutionModels.put(execution);

        // Verify no duplicates remain
        final countAfter = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .count();
        _log.info('VERIFY (saveDraft): After save, found $countAfter entries with executionId=$executionId');
      });

      _log.info('Draft saved for execution $executionId');
    } catch (e, s) {
      _log.severe('Failed to save draft for execution $executionId', e, s);
      rethrow;
    }
  }

  /// Complete event execution
  Future<void> completeExecution({
    required int executionId,
    required Map<String, CriteriaResult> criteriaResults,
    required String observations,
    required String recommendations,
    String? notes,
    required bool isCritical,
    required bool requiresFollowUp,
    DateTime? followUpDate,
    Uint8List? signature,
  }) async {
    final isar = ref.read(isarServiceProvider).isar;
    final signatureService = ref.read(signatureHmacServiceProvider);

    try {
      await isar.writeTxn(() async {
        // First, check for duplicates and log them
        final allExecutions = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .findAll();

        if (allExecutions.isEmpty) {
          throw Exception('Execution $executionId not found');
        }

        if (allExecutions.length > 1) {
          _log.warning('DUPLICATE FOUND: Found ${allExecutions.length} entries for executionId=$executionId during completeExecution');
          // Delete ALL duplicates
          await isar.employeeMonitoringEventExecutionModels
              .filter()
              .executionIdEqualTo(executionId)
              .deleteAll();
          _log.info('Deleted ${allExecutions.length} duplicate entries');
        }

        // Take the first (or only) execution
        final execution = allExecutions.first;

        // Calculate overall score if criteria include scores
        double? overallScore;
        final scoreResults = criteriaResults.values
            .where((r) => r.score != null && r.maxScore != null);

        if (scoreResults.isNotEmpty) {
          final totalScore = scoreResults.fold<double>(
            0,
            (sum, r) => sum + r.score!,
          );
          final totalMaxScore = scoreResults.fold<double>(
            0,
            (sum, r) => sum + r.maxScore!,
          );
          overallScore = totalMaxScore > 0 ? (totalScore / totalMaxScore) * 100 : null;
        }

        // Save signature with HMAC for integrity protection
        if (signature != null) {
          // Convert signature to Base64 for storage
          final signatureBase64 = base64Encode(signature);

          // Generate HMAC for signature integrity
          final hmac = await signatureService.generateHmac(signature);

          execution.signatureEncrypted = signatureBase64;
          execution.signatureHmac = hmac;
          execution.signatureTimestamp = DateTime.now();
        }

        // Update execution
        execution.observations = observations;
        execution.recommendations = recommendations;
        execution.notes = notes;
        execution.isCritical = isCritical;
        execution.requiresFollowUp = requiresFollowUp;
        execution.followUpDate = followUpDate;
        execution.overallScore = overallScore;
        execution.status = 'completed';
        execution.completedAt = DateTime.now();
        execution.updatedAt = DateTime.now();
        execution.hasLocalChanges = true;
        execution.needsUpload = true;

        await isar.employeeMonitoringEventExecutionModels.put(execution);

        // Verify no duplicates remain
        final countAfter = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .count();
        _log.info('VERIFY (completeExecution): After save, found $countAfter entries with executionId=$executionId');

        // Add to sync queue for upload
        final syncQueueItem = SyncQueueItem()
          ..entityType = 'monitoring_event'
          ..entityId = execution.id
          ..serverId = execution.executionId
          ..operation = 'update'
          ..jsonData = jsonEncode({
            'observations': observations,
            'recommendations': recommendations,
            'notes': notes,
            'is_critical': isCritical,
            'requires_follow_up': requiresFollowUp,
            'follow_up_date': followUpDate?.toIso8601String(),
            'overall_score': overallScore,
            'completed_at': execution.completedAt?.toIso8601String(),
            'signature_encrypted': execution.signatureEncrypted,
            'signature_hmac': execution.signatureHmac,
            'signature_timestamp': execution.signatureTimestamp?.toIso8601String(),
            'criteria_results': criteriaResults.values
                .map((r) => r.toJson())
                .toList(),
          })
          ..status = 'pending'
          ..priority = isCritical ? 10 : 5 // Higher priority for critical events
          ..createdAt = DateTime.now()
          ..retryCount = 0;

        await isar.syncQueueItems.put(syncQueueItem);
      });

      // Invalidate dashboard providers to refresh UI
      ref.invalidate(upcomingMonitoringsProvider);
      ref.invalidate(monitoringEventsByStatusProvider);
      ref.invalidate(inProgressEventsProvider);

      _log.info('Execution $executionId completed successfully');
    } catch (e, s) {
      _log.severe('Failed to complete execution $executionId', e, s);
      rethrow;
    }
  }

  /// Start event execution (change status from 'allocated' or 'scheduled' to 'in_progress')
  Future<void> startExecution(int executionId) async {
    final isar = ref.read(isarServiceProvider).isar;

    try {
      await isar.writeTxn(() async {
        // First, check for duplicates and log them
        final allExecutions = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .findAll();

        if (allExecutions.isEmpty) {
          throw Exception('Execution $executionId not found');
        }

        if (allExecutions.length > 1) {
          _log.warning('DUPLICATE FOUND: Found ${allExecutions.length} entries for executionId=$executionId during startExecution');
          // Delete ALL duplicates
          await isar.employeeMonitoringEventExecutionModels
              .filter()
              .executionIdEqualTo(executionId)
              .deleteAll();
          _log.info('Deleted ${allExecutions.length} duplicate entries');
        }

        // Take the first (or only) execution
        final execution = allExecutions.first;

        if (execution.status == 'completed') {
          throw Exception('Execution already completed');
        }

        execution.status = 'in_progress';
        execution.executedAt = DateTime.now();
        execution.updatedAt = DateTime.now();
        execution.hasLocalChanges = true;

        await isar.employeeMonitoringEventExecutionModels.put(execution);

        // Verify no duplicates remain
        final countAfter = await isar.employeeMonitoringEventExecutionModels
            .filter()
            .executionIdEqualTo(executionId)
            .count();
        _log.info('VERIFY (startExecution): After save, found $countAfter entries with executionId=$executionId');
      });

      // Invalidate providers
      ref.invalidate(upcomingMonitoringsProvider);
      ref.invalidate(monitoringEventsByStatusProvider);
      ref.invalidate(scheduledEventsProvider);
      ref.invalidate(inProgressEventsProvider);

      _log.info('Execution $executionId started');
    } catch (e, s) {
      _log.severe('Failed to start execution $executionId', e, s);
      rethrow;
    }
  }
}
