import 'package:flutter_test/flutter_test.dart';
import 'package:isar/isar.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_action_plan_task_model.dart';

void main() {
  group('EmployeeActionPlanTaskModel', () {
    test('should create instance with default values', () {
      final task = EmployeeActionPlanTaskModel();

      expect(task.id, equals(Isar.autoIncrement));
      expect(task.progressPercentage, equals(0));
      expect(task.hasLocalChanges, isFalse);
      expect(task.requiresApproval, isFalse);
      expect(task.isVerified, isFalse);
      expect(task.sortOrder, equals(0));
      expect(task.createdAt, isNotNull);
      expect(task.updatedAt, isNotNull);
    });

    test('isCompleted should return true for completed status', () {
      final task = EmployeeActionPlanTaskModel()..status = 'completed';

      expect(task.isCompleted, isTrue);
    });

    test('isInProgress should return true for in_progress status', () {
      final task = EmployeeActionPlanTaskModel()..status = 'in_progress';

      expect(task.isInProgress, isTrue);
    });

    test('isOverdue should return true for past due date with non-completed status', () {
      final task = EmployeeActionPlanTaskModel()
        ..status = 'in_progress'
        ..dueDate = DateTime.now().subtract(const Duration(days: 5));

      expect(task.isOverdue, isTrue);
    });

    test('isOverdue should return false for future due date', () {
      final task = EmployeeActionPlanTaskModel()
        ..status = 'in_progress'
        ..dueDate = DateTime.now().add(const Duration(days: 5));

      expect(task.isOverdue, isFalse);
    });

    test('needsApproval should return true when approval pending', () {
      final task = EmployeeActionPlanTaskModel()
        ..requiresApproval = true
        ..approvalStatus = 'pending';

      expect(task.needsApproval, isTrue);
    });

    test('statusName should return correct German translation', () {
      expect(
        (EmployeeActionPlanTaskModel()..status = 'pending').statusName,
        equals('Ausstehend'),
      );
      expect(
        (EmployeeActionPlanTaskModel()..status = 'in_progress').statusName,
        equals('In Bearbeitung'),
      );
      expect(
        (EmployeeActionPlanTaskModel()..status = 'completed').statusName,
        equals('Abgeschlossen'),
      );
    });

    test('priorityName should return correct German translation', () {
      expect(
        (EmployeeActionPlanTaskModel()..priority = 'low').priorityName,
        equals('Niedrig'),
      );
      expect(
        (EmployeeActionPlanTaskModel()..priority = 'high').priorityName,
        equals('Hoch'),
      );
    });
  });
}
