import 'package:flutter_test/flutter_test.dart';
import 'package:isar/isar.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_model.dart';

void main() {
  group('EmployeeModel', () {
    test('should create instance with default values', () {
      final employee = EmployeeModel();

      expect(
        employee.id,
        equals(Isar.autoIncrement),
      ); // Isar.autoIncrement default
      expect(employee.hasLocalChanges, isFalse);
      expect(employee.isActive, isTrue);
      expect(employee.createdAt, isNotNull);
      expect(employee.updatedAt, isNotNull);
    });

    test('should create instance from JSON', () {
      final json = {
        'id': 1,
        'tenant_id': 10,
        'personnel_number': 'EMP001',
        'first_name': 'Max',
        'last_name': 'Mustermann',
        'email': 'max@example.com',
        'phone': '+49123456789',
        'birth_date': '1990-01-15',
        'nationality': 'DE',
        'employment_start_date': '2020-06-01',
        'employment_end_date': null,
        'employment_status': 'active',
        'operating_unit_id': 5,
        'operating_unit_name': 'Berlin Office',
        'division_id': 3,
        'division_name': 'Operations',
        'is_active': true,
        'photo_url': 'https://example.com/photo.jpg',
        'updated_at': '2024-10-25T14:30:00Z',
      };

      final employee = EmployeeModelX.fromJson(json);

      expect(employee.employeeId, equals(1));
      expect(employee.tenantId, equals(10));
      expect(employee.personnelNumber, equals('EMP001'));
      expect(employee.firstName, equals('Max'));
      expect(employee.lastName, equals('Mustermann'));
      expect(employee.email, equals('max@example.com'));
      expect(employee.phone, equals('+49123456789'));
      expect(employee.birthDate, equals('1990-01-15'));
      expect(employee.nationality, equals('DE'));
      expect(employee.employmentStartDate, equals('2020-06-01'));
      expect(employee.employmentEndDate, isNull);
      expect(employee.employmentStatus, equals('active'));
      expect(employee.operatingUnitId, equals(5));
      expect(employee.operatingUnitName, equals('Berlin Office'));
      expect(employee.divisionId, equals(3));
      expect(employee.divisionName, equals('Operations'));
      expect(employee.isActive, isTrue);
      expect(employee.photoUrl, equals('https://example.com/photo.jpg'));
      expect(employee.lastSyncedAt, isNotNull);
      expect(employee.hasLocalChanges, isFalse);
    });

    test('should convert to JSON correctly', () {
      final employee = EmployeeModel()
        ..employeeId = 1
        ..tenantId = 10
        ..personnelNumber = 'EMP001'
        ..firstName = 'Max'
        ..lastName = 'Mustermann'
        ..email = 'max@example.com'
        ..phone = '+49123456789'
        ..birthDate = '1990-01-15'
        ..nationality = 'DE'
        ..employmentStartDate = '2020-06-01'
        ..employmentStatus = 'active'
        ..operatingUnitId = 5
        ..divisionId = 3
        ..isActive = true
        ..photoUrl = 'https://example.com/photo.jpg';

      final json = employee.toJson();

      expect(json['id'], equals(1));
      expect(json['tenant_id'], equals(10));
      expect(json['personnel_number'], equals('EMP001'));
      expect(json['first_name'], equals('Max'));
      expect(json['last_name'], equals('Mustermann'));
      expect(json['email'], equals('max@example.com'));
      expect(json['phone'], equals('+49123456789'));
      expect(json['birth_date'], equals('1990-01-15'));
      expect(json['nationality'], equals('DE'));
      expect(json['employment_start_date'], equals('2020-06-01'));
      expect(json['employment_end_date'], isNull);
      expect(json['employment_status'], equals('active'));
      expect(json['operating_unit_id'], equals(5));
      expect(json['division_id'], equals(3));
      expect(json['is_active'], isTrue);
      expect(json['photo_url'], equals('https://example.com/photo.jpg'));
    });

    test('fullName should return correct format', () {
      final employee = EmployeeModel()
        ..firstName = 'Max'
        ..lastName = 'Mustermann';

      expect(employee.fullName, equals('Max Mustermann'));
    });

    test('needsSync should return true when hasLocalChanges is true', () {
      final employee = EmployeeModel()..hasLocalChanges = true;

      expect(employee.needsSync, isTrue);
    });

    test('needsSync should return false when hasLocalChanges is false', () {
      final employee = EmployeeModel()..hasLocalChanges = false;

      expect(employee.needsSync, isFalse);
    });

    test('should handle null birth date', () {
      final json = {
        'id': 1,
        'tenant_id': 10,
        'personnel_number': 'EMP001',
        'first_name': 'Max',
        'last_name': 'Mustermann',
        'birth_date': null,
        'employment_start_date': '2020-06-01',
        'employment_status': 'active',
        'updated_at': '2024-10-25T14:30:00Z',
      };

      final employee = EmployeeModelX.fromJson(json);

      expect(employee.birthDate, isNull);
    });

    test('should handle null optional fields', () {
      final json = {
        'id': 1,
        'tenant_id': 10,
        'personnel_number': 'EMP001',
        'first_name': 'Max',
        'last_name': 'Mustermann',
        'employment_status': 'active',
      };

      final employee = EmployeeModelX.fromJson(json);

      expect(employee.email, isNull);
      expect(employee.phone, isNull);
      expect(employee.birthDate, isNull);
      expect(employee.nationality, isNull);
      expect(employee.employmentStartDate, isNull);
      expect(employee.employmentEndDate, isNull);
      expect(employee.operatingUnitId, isNull);
      expect(employee.operatingUnitName, isNull);
      expect(employee.divisionId, isNull);
      expect(employee.divisionName, isNull);
      expect(employee.photoUrl, isNull);
      expect(employee.isActive, isTrue); // Default value
    });

    test('should set lastSyncedAt to now when creating from JSON', () {
      final json = {
        'id': 1,
        'tenant_id': 10,
        'personnel_number': 'EMP001',
        'first_name': 'Max',
        'last_name': 'Mustermann',
        'employment_status': 'active',
        'updated_at': '2024-10-25T14:30:00Z',
      };

      final before = DateTime.now();
      final employee = EmployeeModelX.fromJson(json);
      final after = DateTime.now();

      expect(employee.lastSyncedAt, isNotNull);
      expect(
        employee.lastSyncedAt!
            .isAfter(before.subtract(const Duration(seconds: 1))),
        isTrue,
      );
      expect(
        employee.lastSyncedAt!.isBefore(after.add(const Duration(seconds: 1))),
        isTrue,
      );
    });

    test('should parse updated_at timestamp correctly', () {
      final json = {
        'id': 1,
        'tenant_id': 10,
        'personnel_number': 'EMP001',
        'first_name': 'Max',
        'last_name': 'Mustermann',
        'employment_status': 'active',
        'updated_at': '2024-10-25T14:30:00Z',
      };

      final employee = EmployeeModelX.fromJson(json);

      expect(
        employee.updatedAt,
        equals(DateTime.parse('2024-10-25T14:30:00Z')),
      );
    });

    test('should use current time when updated_at is null', () {
      final json = {
        'id': 1,
        'tenant_id': 10,
        'personnel_number': 'EMP001',
        'first_name': 'Max',
        'last_name': 'Mustermann',
        'employment_status': 'active',
      };

      final before = DateTime.now();
      final employee = EmployeeModelX.fromJson(json);
      final after = DateTime.now();

      expect(
        employee.updatedAt.isAfter(before.subtract(const Duration(seconds: 1))),
        isTrue,
      );
      expect(
        employee.updatedAt.isBefore(after.add(const Duration(seconds: 1))),
        isTrue,
      );
    });

    test('should handle employment status variations', () {
      final activeEmployee = EmployeeModel()..employmentStatus = 'active';
      expect(activeEmployee.employmentStatus, equals('active'));

      final inactiveEmployee = EmployeeModel()..employmentStatus = 'inactive';
      expect(inactiveEmployee.employmentStatus, equals('inactive'));

      final archivedEmployee = EmployeeModel()..employmentStatus = 'archived';
      expect(archivedEmployee.employmentStatus, equals('archived'));
    });
  });
}
