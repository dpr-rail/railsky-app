import 'package:flutter_test/flutter_test.dart';
import 'package:railsky_mobile/core/storage/isar_service.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('IsarService', () {
    test('should be able to create instance', () {
      final isarService = IsarService();
      expect(isarService, isNotNull);
    });

    // Note: All Isar integration tests are skipped because they require
    // platform channels (path_provider) which are not available in unit tests.
    // These should be moved to integration_test/ for proper testing.

    test(
      'should initialize without encryption',
      () {
        // Skipped: Requires path_provider platform channel
      },
      skip: 'Requires platform channels for path_provider',
    );

    test(
      'should perform write transaction',
      () {
        // Skipped: Requires initialization
      },
      skip: 'Requires platform channels for path_provider',
    );

    test(
      'should clear all data',
      () {
        // Skipped: Requires initialization
      },
      skip: 'Requires platform channels for path_provider',
    );

    test(
      'should close database connection',
      () {
        // Skipped: Requires initialization
      },
      skip: 'Requires platform channels for path_provider',
    );

    test(
      'should store and count multiple events',
      () {
        // Skipped: Requires initialization
      },
      skip: 'Requires platform channels for path_provider',
    );
  });
}
