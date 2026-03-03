import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:logging/logging.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:railsky_mobile/core/storage/isar_service.dart';
import 'core/security/encryption_service.dart';
import 'core/storage/secure_storage_service.dart';
import 'core/utils/dedup_events.dart';
import 'features/auth/presentation/pages/auth_check_page.dart';

/// Main entry point for RailSky Mobile App
///
/// Initializes:
/// - Riverpod ProviderContainer
/// - Secure Storage (iOS Keychain, Android KeyStore)
/// - Encryption keys for Isar database
/// - Riverpod state management
void main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // Initialize date formatting for all locales
  await initializeDateFormatting();

  // Setup logging
  Logger.root.level = Level.ALL; // Log all levels
  Logger.root.onRecord.listen((record) {
    print('${record.level.name}: ${record.time}: ${record.loggerName}: ${record.message}');
    if (record.error != null) {
      print('  ERROR: ${record.error}');
    }
    if (record.stackTrace != null) {
      print('  STACKTRACE: ${record.stackTrace}');
    }
  });

  // Create a ProviderContainer to initialize services outside the widget tree.
  final container = ProviderContainer(
    overrides: [
      // We will override the services after they are initialized.
      // This setup is prepared for that.
    ],
  );

  // Initialize Secure Storage
  final secureStorage = container.read(secureStorageServiceProvider);

  // Get or generate Isar Encryption Key (AES-256)
  List<int>? encryptionKey = await secureStorage.getIsarEncryptionKey();
  if (encryptionKey == null) {
    // Generate new encryption key on first launch
    final encryptionService =
        EncryptionService(); // No provider needed here, it's a utility
    encryptionKey = encryptionService.generateEncryptionKey();
    await secureStorage.saveIsarEncryptionKey(encryptionKey);
    print('🔐 Generated new Isar encryption key');
  }

  // Initialize Isar database with encryption key
  final isarService = IsarService();
  await isarService.init(encryptionKey);

  // Remove duplicate event executions from database (one-time cleanup)
  print('🧹 Running database cleanup...');
  await deduplicateEventExecutions(isarService.isar);
  print('✅ Database cleanup complete');

  // TODO: Initialize WorkManager for background sync
  // await Workmanager().initialize(callbackDispatcher, isInDebugMode: false);

  // TODO: Root/Jailbreak Detection
  // final rootDetection = RootDetectionService();
  // final isRooted = await rootDetection.isDeviceRooted();
  // if (isRooted) {
  //   print('⚠️ SECURITY: Device is rooted/jailbroken');
  // }

  runApp(
    UncontrolledProviderScope(
      container: ProviderContainer(
        overrides: [
          secureStorageServiceProvider.overrideWithValue(secureStorage),
          isarServiceProvider.overrideWithValue(isarService),
        ],
      ),
      child: const RailSkyApp(),
    ),
  );
}

/// RailSky App Widget
class RailSkyApp extends ConsumerWidget {
  const RailSkyApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return MaterialApp(
      title: 'RailSky Mobile',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF1976D2), // Blue
          brightness: Brightness.light,
        ),
        appBarTheme: const AppBarTheme(
          centerTitle: true,
          elevation: 0,
        ),
        elevatedButtonTheme: ElevatedButtonThemeData(
          style: ElevatedButton.styleFrom(
            elevation: 2,
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
          ),
        ),
        inputDecorationTheme: InputDecorationTheme(
          filled: true,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          contentPadding:
              const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        ),
      ),
      darkTheme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF1976D2),
          brightness: Brightness.dark,
        ),
      ),
      themeMode: ThemeMode.system,
      // Global builder to handle system UI insets (navigation bar, notch, etc.)
      builder: (context, child) {
        final mediaQuery = MediaQuery.of(context);
        final textScaleFactor = mediaQuery.textScaler.scale(1.0);

        return MediaQuery(
          // Ensure text scale factor doesn't exceed 1.3 (accessibility limit)
          data: mediaQuery.copyWith(
            textScaler: TextScaler.linear(
              textScaleFactor.clamp(0.8, 1.3),
            ),
          ),
          child: child ?? const SizedBox.shrink(),
        );
      },
      // TODO: Implement proper routing with go_router
      // The AuthCheckPage will decide which screen to show first.
      home: const AuthCheckPage(),
    );
  }
}
