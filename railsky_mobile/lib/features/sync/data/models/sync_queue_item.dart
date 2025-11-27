import 'package:isar/isar.dart';

part 'sync_queue_item.g.dart';

/// Sync Queue Item for offline changes
///
/// Tracks pending changes that need to be synced to server
@collection
class SyncQueueItem {
  Id id = Isar.autoIncrement;

  @Index()
  late String entityType; // 'employee', 'monitoring_event', etc.

  @Index()
  late int entityId; // Local ID

  int? serverId; // Server ID (null for new entities)

  @Index()
  late String operation; // 'create', 'update', 'delete'

  /// JSON payload for API request
  late String jsonData;

  @Index()
  late String status; // 'pending', 'syncing', 'synced', 'failed'

  String? errorMessage;

  int retryCount = 0;

  int maxRetries = 3;

  DateTime createdAt = DateTime.now();

  DateTime? syncedAt;

  DateTime? lastAttemptAt;

  @Index()
  late int priority; // 0 = high, 1 = normal, 2 = low
}

/// Extension methods for SyncQueueItem
extension SyncQueueItemX on SyncQueueItem {
  /// Check if item needs sync
  bool get needsSync => status == 'pending' || status == 'failed';

  /// Check if item can be retried
  bool get canRetry => retryCount < maxRetries;

  /// Check if item is synced
  bool get isSynced => status == 'synced';

  /// Check if item failed permanently
  bool get hasFailed => status == 'failed' && !canRetry;

  /// Get display name for entity type
  String get entityTypeName {
    switch (entityType) {
      case 'employee':
        return 'Mitarbeiter';
      case 'monitoring_event':
        return 'Überwachung';
      case 'medical_examination':
        return 'Ärztliche Untersuchung';
      case 'qualification':
        return 'Qualifikation';
      default:
        return entityType;
    }
  }

  /// Get operation display name
  String get operationName {
    switch (operation) {
      case 'create':
        return 'Erstellen';
      case 'update':
        return 'Aktualisieren';
      case 'delete':
        return 'Löschen';
      default:
        return operation;
    }
  }

  /// Mark as syncing
  void markAsSyncing() {
    status = 'syncing';
    lastAttemptAt = DateTime.now();
    retryCount++;
  }

  /// Mark as synced
  void markAsSynced() {
    status = 'synced';
    syncedAt = DateTime.now();
  }

  /// Mark as failed
  void markAsFailed(String error) {
    status = 'failed';
    errorMessage = error;
  }
}
