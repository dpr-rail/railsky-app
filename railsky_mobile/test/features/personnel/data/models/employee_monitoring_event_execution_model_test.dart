import 'package:flutter_test/flutter_test.dart';
import 'package:isar/isar.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_monitoring_event_execution_model.dart';

void main() {
  group('EmployeeMonitoringEventExecutionModel', () {
    test('should create instance with default values', () {
      final event = EmployeeMonitoringEventExecutionModel();

      expect(event.id, equals(Isar.autoIncrement));
      expect(event.hasLocalChanges, isFalse);
      expect(event.needsUpload, isFalse);
      expect(event.isCritical, isFalse);
      expect(event.requiresFollowUp, isFalse);
      expect(event.createdAt, isNotNull);
      expect(event.updatedAt, isNotNull);
    });

    test('should create instance from JSON', () {
      final json = {
        'id': 1,
        'employee_monitoring_id': 5,
        'monitoring_event_id': 10,
        'employee_id': 100,
        'employee_name': 'Max Mustermann',
        'event_type': 'regular_check',
        'name': 'Regelmäßige Überprüfung',
        'planned_date': '2024-11-01T10:00:00Z',
        'due_date': '2024-11-01T10:00:00Z',
        'executor_employee_id': 50,
        'executor_employee_name': 'Admin User',
        'status': 'scheduled',
        'updated_at': '2024-10-25T14:30:00Z',
      };

      final event = EmployeeMonitoringEventExecutionModelX.fromJson(json);

      expect(event.executionId, equals(1));
      expect(event.employeeMonitoringId, equals(5));
      expect(event.monitoringEventId, equals(10));
      expect(event.employeeId, equals(100));
      expect(event.employeeName, equals('Max Mustermann'));
      expect(event.eventType, equals('regular_check'));
      expect(event.name, equals('Regelmäßige Überprüfung'));
      expect(event.plannedDate, equals(DateTime.parse('2024-11-01T10:00:00Z')));
      expect(event.dueDate, equals(DateTime.parse('2024-11-01T10:00:00Z')));
      expect(event.executorEmployeeId, equals(50));
      expect(event.executorEmployeeName, equals('Admin User'));
      expect(event.status, equals('scheduled'));
      expect(event.lastSyncedAt, isNotNull);
      expect(event.hasLocalChanges, isFalse);
    });

    test('should convert to JSON correctly', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..executionId = 1
        ..employeeMonitoringId = 5
        ..monitoringEventId = 10
        ..employeeId = 100
        ..employeeName = 'Max Mustermann'
        ..eventType = 'regular_check'
        ..plannedDate = DateTime.parse('2024-11-01T10:00:00Z')
        ..dueDate = DateTime.parse('2024-11-01T10:00:00Z')
        ..status = 'scheduled';

      final json = event.toJson();

      expect(json['id'], equals(1));
      expect(json['employee_monitoring_id'], equals(5));
      expect(json['monitoring_event_id'], equals(10));
      expect(json['employee_id'], equals(100));
      expect(json['event_type'], equals('regular_check'));
      expect(json['planned_date'], equals('2024-11-01T10:00:00.000Z'));
      expect(json['due_date'], equals('2024-11-01T10:00:00.000Z'));
      expect(json['status'], equals('scheduled'));
    });

    test('isCompleted should return true for completed status', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..status = 'completed';

      expect(event.isCompleted, isTrue);
    });

    test('isCompleted should return false for scheduled status', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..status = 'scheduled';

      expect(event.isCompleted, isFalse);
    });

    test('isPending should return true for scheduled status', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..status = 'scheduled';

      expect(event.isPending, isTrue);
    });

    test('isPending should return false for completed status', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..status = 'completed';

      expect(event.isPending, isFalse);
    });

    test('isInProgress should return true for in_progress status', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..status = 'in_progress';

      expect(event.isInProgress, isTrue);
    });

    test('isInProgress should return false for other statuses', () {
      expect(
        (EmployeeMonitoringEventExecutionModel()..status = 'scheduled')
            .isInProgress,
        isFalse,
      );
      expect(
        (EmployeeMonitoringEventExecutionModel()..status = 'completed')
            .isInProgress,
        isFalse,
      );
    });

    test('isOverdue should return true for past due date', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..status = 'scheduled'
        ..dueDate = DateTime.now().subtract(const Duration(days: 5));

      expect(event.isOverdue, isTrue);
    });

    test('isOverdue should return false for future due date', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..status = 'scheduled'
        ..dueDate = DateTime.now().add(const Duration(days: 5));

      expect(event.isOverdue, isFalse);
    });

    test('isOverdue should return false if already completed', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..status = 'completed'
        ..dueDate = DateTime.now().subtract(const Duration(days: 5));

      expect(event.isOverdue, isFalse);
    });

    test('isOverdue should return false if no due date', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..status = 'scheduled'
        ..dueDate = null;

      expect(event.isOverdue, isFalse);
    });

    test('hasSignature should return true when signature exists', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..signatureEncrypted = 'encrypted_signature_data'
        ..signatureHmac = 'hmac_hash';

      expect(event.hasSignature, isTrue);
    });

    test('hasSignature should return false when signature missing', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..signatureEncrypted = null
        ..signatureHmac = null;

      expect(event.hasSignature, isFalse);
    });

    test('needsSync should return true when hasLocalChanges is true', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..hasLocalChanges = true
        ..needsUpload = false;

      expect(event.needsSync, isTrue);
    });

    test('needsSync should return true when needsUpload is true', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..hasLocalChanges = false
        ..needsUpload = true;

      expect(event.needsSync, isTrue);
    });

    test('needsSync should return false when both flags are false', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..hasLocalChanges = false
        ..needsUpload = false;

      expect(event.needsSync, isFalse);
    });

    test('should handle completion with signature', () {
      final json = {
        'id': 1,
        'employee_monitoring_id': 5,
        'monitoring_event_id': 10,
        'employee_id': 100,
        'employee_name': 'Max Mustermann',
        'status': 'completed',
        'completed_at': '2024-10-25T14:30:00Z',
        'executed_at': '2024-10-25T14:30:00Z',
        'executor_employee_id': 200,
        'executor_employee_name': 'Prüfer Name',
        'signature_encrypted': 'encrypted_data',
        'signature_hmac': 'hmac_value',
        'signature_timestamp': '2024-10-25T14:30:00Z',
        'notes': 'Test notes',
        'location': 'Office Berlin',
        'updated_at': '2024-10-25T14:30:00Z',
      };

      final event = EmployeeMonitoringEventExecutionModelX.fromJson(json);

      expect(event.status, equals('completed'));
      expect(event.completedAt, equals(DateTime.parse('2024-10-25T14:30:00Z')));
      expect(event.executedAt, equals(DateTime.parse('2024-10-25T14:30:00Z')));
      expect(event.executorEmployeeId, equals(200));
      expect(event.executorEmployeeName, equals('Prüfer Name'));
      expect(event.signatureEncrypted, equals('encrypted_data'));
      expect(event.signatureHmac, equals('hmac_value'));
      expect(
        event.signatureTimestamp,
        equals(DateTime.parse('2024-10-25T14:30:00Z')),
      );
      expect(event.notes, equals('Test notes'));
      expect(event.location, equals('Office Berlin'));
      expect(event.hasSignature, isTrue);
    });

    test('should handle JSON with null optional fields', () {
      final json = {
        'id': 1,
        'employee_monitoring_id': 5,
        'employee_id': 100,
        'status': 'scheduled',
        'updated_at': '2024-10-25T14:30:00Z',
      };

      final event = EmployeeMonitoringEventExecutionModelX.fromJson(json);

      expect(event.monitoringEventId, isNull);
      expect(event.eventType, isNull);
      expect(event.name, isNull);
      expect(event.plannedDate, isNull);
      expect(event.dueDate, isNull);
      expect(event.windowStartDate, isNull);
      expect(event.windowEndDate, isNull);
      expect(event.executorEmployeeId, isNull);
      expect(event.executorEmployeeName, isNull);
      expect(event.location, isNull);
      expect(event.signatureEncrypted, isNull);
      expect(event.signatureHmac, isNull);
      expect(event.signatureTimestamp, isNull);
      expect(event.notes, isNull);
      expect(event.completedAt, isNull);
      expect(event.executedAt, isNull);
    });

    test('should set hasLocalChanges and needsUpload flags correctly', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..hasLocalChanges = true
        ..needsUpload = true;

      expect(event.hasLocalChanges, isTrue);
      expect(event.needsUpload, isTrue);
    });

    test('isInWindow should return true when in execution window', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..windowStartDate = DateTime.now().subtract(const Duration(days: 1))
        ..windowEndDate = DateTime.now().add(const Duration(days: 1));

      expect(event.isInWindow, isTrue);
    });

    test('isInWindow should return false when before window start', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..windowStartDate = DateTime.now().add(const Duration(days: 1))
        ..windowEndDate = DateTime.now().add(const Duration(days: 5));

      expect(event.isInWindow, isFalse);
    });

    test('isInWindow should return false when after window end', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..windowStartDate = DateTime.now().subtract(const Duration(days: 5))
        ..windowEndDate = DateTime.now().subtract(const Duration(days: 1));

      expect(event.isInWindow, isFalse);
    });

    test('isInWindow should return true when no window constraints', () {
      final event = EmployeeMonitoringEventExecutionModel()
        ..windowStartDate = null
        ..windowEndDate = null;

      expect(event.isInWindow, isTrue);
    });

    test('should handle critical and follow-up flags', () {
      final json = {
        'id': 1,
        'employee_monitoring_id': 5,
        'employee_id': 100,
        'status': 'completed',
        'is_critical': true,
        'requires_follow_up': true,
        'follow_up_date': '2024-12-01T10:00:00Z',
        'follow_up_actions': '["Action 1", "Action 2"]',
        'updated_at': '2024-10-25T14:30:00Z',
      };

      final event = EmployeeMonitoringEventExecutionModelX.fromJson(json);

      expect(event.isCritical, isTrue);
      expect(event.requiresFollowUp, isTrue);
      expect(
        event.followUpDate,
        equals(DateTime.parse('2024-12-01T10:00:00Z')),
      );
      expect(event.followUpActions, equals('["Action 1", "Action 2"]'));
    });

    test('should handle score fields', () {
      final json = {
        'id': 1,
        'employee_monitoring_id': 5,
        'employee_id': 100,
        'status': 'completed',
        'score': 85.5,
        'overall_score': 90.0,
        'observations': 'Good performance',
        'recommendations': 'Continue improvement',
        'updated_at': '2024-10-25T14:30:00Z',
      };

      final event = EmployeeMonitoringEventExecutionModelX.fromJson(json);

      expect(event.score, equals(85.5));
      expect(event.overallScore, equals(90.0));
      expect(event.observations, equals('Good performance'));
      expect(event.recommendations, equals('Continue improvement'));
    });
  });
}
