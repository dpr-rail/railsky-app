import 'package:isar/isar.dart';
import 'package:logging/logging.dart';
import '../../features/personnel/data/models/employee_monitoring_event_execution_model.dart';

final _log = Logger('DedupEvents');

/// Removes duplicate event executions from Isar database.
///
/// Duplicates are identified by having the same executionId (server ID).
/// For each group of duplicates, we keep only one record:
/// - Prefer the one with most recent lastSyncedAt timestamp
/// - If timestamps are equal, keep the one with lowest Isar ID
Future<void> deduplicateEventExecutions(Isar isar) async {
  _log.info('Starting event execution deduplication...');

  final allEvents = await isar.employeeMonitoringEventExecutionModels
      .where()
      .findAll();

  _log.info('Found ${allEvents.length} total event executions');

  // Group by executionId
  final Map<int, List<EmployeeMonitoringEventExecutionModel>> groupedByExecutionId = {};

  for (final event in allEvents) {
    if (!groupedByExecutionId.containsKey(event.executionId)) {
      groupedByExecutionId[event.executionId] = [];
    }
    groupedByExecutionId[event.executionId]!.add(event);
  }

  // Find duplicates
  int duplicatesRemoved = 0;
  final List<Id> idsToDelete = [];

  for (final entry in groupedByExecutionId.entries) {
    final executionId = entry.key;
    final duplicates = entry.value;

    if (duplicates.length > 1) {
      _log.warning('Event $executionId has ${duplicates.length} duplicates');

      // Sort by lastSyncedAt (newest first), then by Isar ID (lowest first)
      duplicates.sort((a, b) {
        // Compare lastSyncedAt timestamps
        final aTime = a.lastSyncedAt;
        final bTime = b.lastSyncedAt;

        if (aTime != null && bTime != null) {
          final timeCompare = bTime.compareTo(aTime); // Newest first
          if (timeCompare != 0) return timeCompare;
        } else if (aTime != null) {
          return -1; // a has timestamp, b doesn't - prefer a
        } else if (bTime != null) {
          return 1; // b has timestamp, a doesn't - prefer b
        }

        // If timestamps are equal or both null, prefer lowest Isar ID
        return a.id.compareTo(b.id);
      });

      // Keep the first one (newest/lowest ID), delete the rest
      final toKeep = duplicates.first;
      _log.info('  Keeping execution ${toKeep.executionId} with Isar ID ${toKeep.id}');

      for (int i = 1; i < duplicates.length; i++) {
        _log.info('  Deleting duplicate with Isar ID ${duplicates[i].id}');
        idsToDelete.add(duplicates[i].id);
        duplicatesRemoved++;
      }
    }
  }

  // Delete duplicates in a single transaction
  if (idsToDelete.isNotEmpty) {
    await isar.writeTxn(() async {
      await isar.employeeMonitoringEventExecutionModels.deleteAll(idsToDelete);
    });
    _log.info('✅ Removed $duplicatesRemoved duplicate event executions');
  } else {
    _log.info('✅ No duplicates found');
  }

  // Verify final count
  final finalCount = await isar.employeeMonitoringEventExecutionModels.count();
  _log.info('Final count: $finalCount event executions');
}
