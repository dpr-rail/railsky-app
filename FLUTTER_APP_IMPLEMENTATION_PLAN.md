# RailSky Flutter App - Implementation Plan (Phase 1)

**Version:** 1.0
**Created:** 2025-10-18
**Scope:** Personnel Management Module (Android, iOS, Web)

## Executive Summary

This plan outlines the implementation of a cross-platform Flutter mobile/web application for RailSky's Personnel Management module. The app supports offline functionality with automatic synchronization, theme customization, and signature capture for monitoring events.

**Key Architecture Decisions:**
- **Platforms:** Android, iOS, Web (Flutter cross-platform)
- **State Management:** Riverpod (type-safe, modern)
- **Offline Storage:** Isar (NoSQL, optimized for Flutter)
- **API Client:** Dio with Interceptors for auth and offline queue
- **Sync Strategy:** Server-Authoritative with background sync every minute
- **Authentication:** Laravel Sanctum tokens
- **Signature Capture:** flutter_signature_pad
- **Theme:** Dynamic theming from Laravel backend

**Estimated Total Time:** 80-110 hours

---

## Table of Contents

1. [Phase 1: Project Setup & Architecture](#phase-1-project-setup--architecture-8-12-hours)
2. [Phase 2: Authentication & API Client](#phase-2-authentication--api-client-10-14-hours)
3. [Phase 3: Offline Storage & Sync](#phase-3-offline-storage--sync-12-16-hours)
4. [Phase 4: UI Components & Theming](#phase-4-ui-components--theming-8-12-hours)
5. [Phase 5: Personnel Dashboard](#phase-5-personnel-dashboard-10-14-hours)
6. [Phase 6: Employee Details & Monitoring](#phase-6-employee-details--monitoring-12-18-hours)
7. [Phase 7: Event Execution with Signature](#phase-7-event-execution-with-signature-10-14-hours)
8. [Phase 8: Background Sync & Notifications](#phase-8-background-sync--notifications-6-10-hours)
9. [Phase 9: Testing & Optimization](#phase-9-testing--optimization-8-12-hours)
10. [Phase 10: Deployment & Documentation](#phase-10-deployment--documentation-6-8-hours)

---

## Phase 1: Project Setup & Architecture (8-12 hours)

### 1.1 Flutter Project Initialization

```bash
flutter create --org com.railsky --platforms android,ios,web railsky_mobile
cd railsky_mobile
```

### 1.2 Dependencies (`pubspec.yaml`)

```yaml
name: railsky_mobile
description: RailSky Personnel Management Mobile App
version: 1.0.0+1

environment:
  sdk: '>=3.0.0 <4.0.0'

dependencies:
  flutter:
    sdk: flutter

  # State Management
  flutter_riverpod: ^2.4.0
  riverpod_annotation: ^2.3.0

  # API Client
  dio: ^5.4.0
  retrofit: ^4.0.0
  json_annotation: ^4.8.1

  # Offline Storage
  isar: ^3.1.0
  isar_flutter_libs: ^3.1.0
  path_provider: ^2.1.0

  # Authentication
  flutter_secure_storage: ^9.0.0

  # UI Components
  google_fonts: ^6.1.0
  flutter_screenutil: ^5.9.0
  cached_network_image: ^3.3.0
  shimmer: ^3.0.0

  # Forms & Validation
  flutter_form_builder: ^9.1.1
  form_builder_validators: ^9.1.0

  # Signature Capture
  signature: ^5.4.0

  # Background Sync
  workmanager: ^0.5.1
  connectivity_plus: ^5.0.0

  # Utilities
  intl: ^0.18.1
  logger: ^2.0.0
  freezed_annotation: ^2.4.1

dev_dependencies:
  flutter_test:
    sdk: flutter

  # Code Generation
  build_runner: ^2.4.6
  riverpod_generator: ^2.3.0
  retrofit_generator: ^8.0.0
  json_serializable: ^6.7.1
  isar_generator: ^3.1.0
  freezed: ^2.4.5

  # Linting
  flutter_lints: ^3.0.0

  # Testing
  mockito: ^5.4.2
  integration_test:
    sdk: flutter

flutter:
  uses-material-design: true

  assets:
    - assets/images/
    - assets/icons/
```

### 1.3 Project Structure

```
lib/
├── main.dart
├── app.dart
├── core/
│   ├── config/
│   │   ├── app_config.dart
│   │   ├── api_config.dart
│   │   └── theme_config.dart
│   ├── constants/
│   │   ├── app_constants.dart
│   │   ├── api_constants.dart
│   │   └── storage_keys.dart
│   ├── errors/
│   │   ├── exceptions.dart
│   │   └── failures.dart
│   ├── network/
│   │   ├── dio_client.dart
│   │   ├── api_interceptor.dart
│   │   └── offline_queue_interceptor.dart
│   ├── storage/
│   │   ├── isar_service.dart
│   │   └── secure_storage_service.dart
│   └── utils/
│       ├── logger.dart
│       ├── validators.dart
│       └── date_formatter.dart
├── features/
│   ├── auth/
│   │   ├── data/
│   │   │   ├── models/
│   │   │   │   ├── user_model.dart
│   │   │   │   └── auth_response_model.dart
│   │   │   ├── repositories/
│   │   │   │   └── auth_repository_impl.dart
│   │   │   └── datasources/
│   │   │       ├── auth_remote_datasource.dart
│   │   │       └── auth_local_datasource.dart
│   │   ├── domain/
│   │   │   ├── entities/
│   │   │   │   └── user.dart
│   │   │   ├── repositories/
│   │   │   │   └── auth_repository.dart
│   │   │   └── usecases/
│   │   │       ├── login_usecase.dart
│   │   │       ├── logout_usecase.dart
│   │   │       └── check_auth_usecase.dart
│   │   └── presentation/
│   │       ├── providers/
│   │       │   └── auth_provider.dart
│   │       ├── pages/
│   │       │   ├── login_page.dart
│   │       │   └── splash_page.dart
│   │       └── widgets/
│   │           └── login_form.dart
│   ├── personnel/
│   │   ├── data/
│   │   │   ├── models/
│   │   │   │   ├── employee_model.dart
│   │   │   │   ├── monitoring_event_model.dart
│   │   │   │   ├── qualification_model.dart
│   │   │   │   └── ... (all personnel entities)
│   │   │   ├── repositories/
│   │   │   │   └── personnel_repository_impl.dart
│   │   │   └── datasources/
│   │   │       ├── personnel_remote_datasource.dart
│   │   │       └── personnel_local_datasource.dart
│   │   ├── domain/
│   │   │   ├── entities/
│   │   │   │   ├── employee.dart
│   │   │   │   ├── monitoring_event.dart
│   │   │   │   └── ...
│   │   │   ├── repositories/
│   │   │   │   └── personnel_repository.dart
│   │   │   └── usecases/
│   │   │       ├── get_employees_usecase.dart
│   │   │       ├── get_monitoring_events_usecase.dart
│   │   │       ├── execute_monitoring_event_usecase.dart
│   │   │       └── sync_personnel_data_usecase.dart
│   │   └── presentation/
│   │       ├── providers/
│   │       │   ├── employee_provider.dart
│   │       │   ├── monitoring_event_provider.dart
│   │       │   └── sync_provider.dart
│   │       ├── pages/
│   │       │   ├── personnel_dashboard_page.dart
│   │       │   ├── employee_list_page.dart
│   │       │   ├── employee_detail_page.dart
│   │       │   ├── monitoring_event_list_page.dart
│   │       │   └── execute_monitoring_event_page.dart
│   │       └── widgets/
│   │           ├── employee_card.dart
│   │           ├── monitoring_event_card.dart
│   │           ├── employee_detail_tabs.dart
│   │           └── signature_capture_widget.dart
│   └── sync/
│       ├── data/
│       │   ├── models/
│       │   │   └── sync_queue_item.dart
│       │   └── repositories/
│       │       └── sync_repository_impl.dart
│       ├── domain/
│       │   ├── repositories/
│       │   │   └── sync_repository.dart
│       │   └── usecases/
│       │       ├── sync_on_startup_usecase.dart
│       │       └── sync_in_background_usecase.dart
│       └── presentation/
│           └── providers/
│               └── sync_provider.dart
└── shared/
    ├── widgets/
    │   ├── custom_app_bar.dart
    │   ├── custom_button.dart
    │   ├── custom_text_field.dart
    │   ├── loading_indicator.dart
    │   ├── error_widget.dart
    │   └── search_bar.dart
    └── themes/
        ├── app_theme.dart
        ├── app_colors.dart
        └── app_text_styles.dart
```

### 1.4 Architecture Pattern: Clean Architecture + Riverpod

**Layers:**
1. **Presentation:** UI (Pages, Widgets) + Riverpod Providers
2. **Domain:** Business Logic (Entities, Use Cases, Repository Interfaces)
3. **Data:** Implementation (Models, Repositories, Data Sources)

**Benefits:**
- Clear separation of concerns
- Testable (mock repositories easily)
- Scalable (add new features without affecting existing code)
- Offline-first ready (swap remote/local datasources)

---

## Phase 2: Authentication & API Client (10-14 hours)

### 2.1 Dio Client with Interceptors

**File:** `lib/core/network/dio_client.dart`

```dart
import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../config/api_config.dart';
import 'api_interceptor.dart';
import 'offline_queue_interceptor.dart';

part 'dio_client.g.dart';

@riverpod
Dio dio(DioRef ref) {
  final dio = Dio(
    BaseOptions(
      baseUrl: ApiConfig.baseUrl,
      connectTimeout: const Duration(seconds: 30),
      receiveTimeout: const Duration(seconds: 30),
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
    ),
  );

  // Add interceptors
  dio.interceptors.addAll([
    ref.watch(apiInterceptorProvider),
    ref.watch(offlineQueueInterceptorProvider),
    LogInterceptor(
      requestBody: true,
      responseBody: true,
      error: true,
    ),
  ]);

  return dio;
}
```

### 2.2 API Interceptor (Auth Token)

**File:** `lib/core/network/api_interceptor.dart`

```dart
import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../storage/secure_storage_service.dart';

part 'api_interceptor.g.dart';

@riverpod
ApiInterceptor apiInterceptor(ApiInterceptorRef ref) {
  return ApiInterceptor(ref.watch(secureStorageServiceProvider));
}

class ApiInterceptor extends Interceptor {
  final SecureStorageService _secureStorage;

  ApiInterceptor(this._secureStorage);

  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    // Add auth token to headers
    final token = await _secureStorage.getAuthToken();
    if (token != null) {
      options.headers['Authorization'] = 'Bearer $token';
    }

    // Add tenant subdomain header (multi-tenancy support)
    final tenantSubdomain = await _secureStorage.getTenantSubdomain();
    if (tenantSubdomain != null) {
      options.headers['X-Tenant'] = tenantSubdomain;
    }

    handler.next(options);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    // Handle 401 Unauthorized (token expired)
    if (err.response?.statusCode == 401) {
      // Clear auth data and redirect to login
      await _secureStorage.clearAuthData();
      // Trigger logout event via Riverpod
      // (will be handled in auth_provider.dart)
    }

    handler.next(err);
  }
}
```

### 2.3 Offline Queue Interceptor

**File:** `lib/core/network/offline_queue_interceptor.dart`

```dart
import 'package:dio/dio.dart';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../features/sync/data/models/sync_queue_item.dart';
import '../storage/isar_service.dart';

part 'offline_queue_interceptor.g.dart';

@riverpod
OfflineQueueInterceptor offlineQueueInterceptor(
  OfflineQueueInterceptorRef ref,
) {
  return OfflineQueueInterceptor(ref.watch(isarServiceProvider));
}

class OfflineQueueInterceptor extends Interceptor {
  final IsarService _isarService;

  OfflineQueueInterceptor(this._isarService);

  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    // Check connectivity
    final connectivityResult = await Connectivity().checkConnectivity();
    final isOnline = connectivityResult != ConnectivityResult.none;

    // Only queue write operations (POST, PUT, PATCH, DELETE)
    final isWriteOperation = ['POST', 'PUT', 'PATCH', 'DELETE']
        .contains(options.method.toUpperCase());

    if (!isOnline && isWriteOperation) {
      // Queue request for later sync
      await _queueRequest(options);

      // Return fake success response
      handler.resolve(
        Response(
          requestOptions: options,
          statusCode: 200,
          data: {'queued': true, 'message': 'Request queued for sync'},
        ),
      );
    } else {
      handler.next(options);
    }
  }

  Future<void> _queueRequest(RequestOptions options) async {
    final queueItem = SyncQueueItem(
      id: DateTime.now().millisecondsSinceEpoch,
      method: options.method,
      url: options.uri.toString(),
      headers: options.headers.map((k, v) => MapEntry(k, v.toString())),
      body: options.data,
      createdAt: DateTime.now(),
      attempts: 0,
      status: SyncStatus.pending,
    );

    await _isarService.isar.writeTxn(() async {
      await _isarService.isar.syncQueueItems.put(queueItem);
    });
  }
}
```

### 2.4 Auth Repository & Use Cases

**File:** `lib/features/auth/data/repositories/auth_repository_impl.dart`

```dart
import 'package:dartz/dartz.dart';
import '../../../../core/errors/failures.dart';
import '../../domain/entities/user.dart';
import '../../domain/repositories/auth_repository.dart';
import '../datasources/auth_remote_datasource.dart';
import '../datasources/auth_local_datasource.dart';

class AuthRepositoryImpl implements AuthRepository {
  final AuthRemoteDatasource remoteDatasource;
  final AuthLocalDatasource localDatasource;

  AuthRepositoryImpl({
    required this.remoteDatasource,
    required this.localDatasource,
  });

  @override
  Future<Either<Failure, User>> login({
    required String email,
    required String password,
    required String tenantSubdomain,
  }) async {
    try {
      final authResponse = await remoteDatasource.login(
        email: email,
        password: password,
        tenantSubdomain: tenantSubdomain,
      );

      // Save auth data locally
      await localDatasource.saveAuthToken(authResponse.token);
      await localDatasource.saveUser(authResponse.user);
      await localDatasource.saveTenantSubdomain(tenantSubdomain);

      return Right(authResponse.user.toEntity());
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } on NetworkException {
      return Left(NetworkFailure('No internet connection'));
    } catch (e) {
      return Left(UnexpectedFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> logout() async {
    try {
      // Try to logout remotely (invalidate token)
      try {
        await remoteDatasource.logout();
      } catch (_) {
        // Ignore remote logout errors, clear local data anyway
      }

      // Clear local auth data
      await localDatasource.clearAuthData();
      await localDatasource.clearAllData(); // Clear offline cache

      return const Right(null);
    } catch (e) {
      return Left(UnexpectedFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, User?>> getCurrentUser() async {
    try {
      final userModel = await localDatasource.getUser();
      return Right(userModel?.toEntity());
    } catch (e) {
      return Left(CacheFailure('Failed to get user from cache'));
    }
  }

  @override
  Future<bool> isAuthenticated() async {
    final token = await localDatasource.getAuthToken();
    return token != null && token.isNotEmpty;
  }
}
```

### 2.5 Auth Provider (Riverpod)

**File:** `lib/features/auth/presentation/providers/auth_provider.dart`

```dart
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../domain/entities/user.dart';
import '../../domain/usecases/login_usecase.dart';
import '../../domain/usecases/logout_usecase.dart';
import '../../domain/usecases/check_auth_usecase.dart';

part 'auth_provider.g.dart';

@riverpod
class AuthNotifier extends _$AuthNotifier {
  @override
  Future<User?> build() async {
    // Check if user is already authenticated
    final checkAuthUseCase = ref.read(checkAuthUseCaseProvider);
    final result = await checkAuthUseCase();

    return result.fold(
      (failure) => null,
      (user) => user,
    );
  }

  Future<void> login({
    required String email,
    required String password,
    required String tenantSubdomain,
  }) async {
    state = const AsyncValue.loading();

    final loginUseCase = ref.read(loginUseCaseProvider);
    final result = await loginUseCase(
      email: email,
      password: password,
      tenantSubdomain: tenantSubdomain,
    );

    state = result.fold(
      (failure) => AsyncValue.error(failure, StackTrace.current),
      (user) => AsyncValue.data(user),
    );
  }

  Future<void> logout() async {
    final logoutUseCase = ref.read(logoutUseCaseProvider);
    await logoutUseCase();
    state = const AsyncValue.data(null);
  }
}
```

### 2.6 Login Page

**File:** `lib/features/auth/presentation/pages/login_page.dart`

```dart
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../providers/auth_provider.dart';
import '../widgets/login_form.dart';

class LoginPage extends ConsumerWidget {
  const LoginPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final authState = ref.watch(authNotifierProvider);

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24.0),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                // Logo
                Image.asset(
                  'assets/images/logo.png',
                  height: 100,
                ),
                const SizedBox(height: 48),

                // Title
                Text(
                  'RailSky',
                  style: Theme.of(context).textTheme.headlineLarge,
                ),
                const SizedBox(height: 8),
                Text(
                  'Personnel Management',
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
                const SizedBox(height: 48),

                // Login Form
                authState.when(
                  data: (user) {
                    if (user != null) {
                      // Navigate to dashboard after login
                      WidgetsBinding.instance.addPostFrameCallback((_) {
                        Navigator.pushReplacementNamed(context, '/dashboard');
                      });
                      return const CircularProgressIndicator();
                    }
                    return const LoginForm();
                  },
                  loading: () => const CircularProgressIndicator(),
                  error: (error, stack) => Column(
                    children: [
                      const LoginForm(),
                      const SizedBox(height: 16),
                      Text(
                        error.toString(),
                        style: TextStyle(color: Theme.of(context).colorScheme.error),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
```

---

## Phase 3: Offline Storage & Sync (12-16 hours)

### 3.1 Isar Database Schema

**File:** `lib/core/storage/isar_service.dart`

```dart
import 'package:isar/isar.dart';
import 'package:path_provider/path_provider.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../features/personnel/data/models/employee_model.dart';
import '../../features/personnel/data/models/monitoring_event_model.dart';
import '../../features/sync/data/models/sync_queue_item.dart';

part 'isar_service.g.dart';

@riverpod
IsarService isarService(IsarServiceRef ref) {
  throw UnimplementedError('IsarService must be initialized in main()');
}

class IsarService {
  late final Isar isar;

  Future<void> init() async {
    final dir = await getApplicationDocumentsDirectory();

    isar = await Isar.open(
      [
        EmployeeModelSchema,
        MonitoringEventModelSchema,
        QualificationModelSchema,
        MedicalExaminationModelSchema,
        DrivingLicenseModelSchema,
        // ... all other personnel models
        SyncQueueItemSchema,
      ],
      directory: dir.path,
    );
  }

  Future<void> clearAllData() async {
    await isar.writeTxn(() async {
      await isar.clear();
    });
  }

  Future<void> close() async {
    await isar.close();
  }
}
```

### 3.2 Employee Model (Isar Collection)

**File:** `lib/features/personnel/data/models/employee_model.dart`

```dart
import 'package:isar/isar.dart';
import 'package:json_annotation/json_annotation.dart';
import '../../domain/entities/employee.dart';

part 'employee_model.g.dart';

@collection
@JsonSerializable()
class EmployeeModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int serverId; // ID from Laravel backend

  late String firstName;
  late String lastName;

  @JsonKey(name: 'date_of_birth')
  DateTime? dateOfBirth;

  String? photoUrl;

  @JsonKey(name: 'deployment_location')
  String? deploymentLocation;

  @JsonKey(name: 'is_synced')
  bool isSynced;

  @JsonKey(name: 'last_synced_at')
  DateTime? lastSyncedAt;

  EmployeeModel({
    required this.serverId,
    required this.firstName,
    required this.lastName,
    this.dateOfBirth,
    this.photoUrl,
    this.deploymentLocation,
    this.isSynced = false,
    this.lastSyncedAt,
  });

  // Computed property
  String get fullName => '$firstName $lastName';

  // JSON serialization
  factory EmployeeModel.fromJson(Map<String, dynamic> json) =>
      _$EmployeeModelFromJson(json);

  Map<String, dynamic> toJson() => _$EmployeeModelToJson(this);

  // Domain entity conversion
  Employee toEntity() {
    return Employee(
      id: serverId,
      firstName: firstName,
      lastName: lastName,
      dateOfBirth: dateOfBirth,
      photoUrl: photoUrl,
      deploymentLocation: deploymentLocation,
    );
  }

  factory EmployeeModel.fromEntity(Employee entity) {
    return EmployeeModel(
      serverId: entity.id,
      firstName: entity.firstName,
      lastName: entity.lastName,
      dateOfBirth: entity.dateOfBirth,
      photoUrl: entity.photoUrl,
      deploymentLocation: entity.deploymentLocation,
    );
  }
}
```

### 3.3 Monitoring Event Model (with embedded relationships)

**File:** `lib/features/personnel/data/models/monitoring_event_model.dart`

```dart
import 'package:isar/isar.dart';
import 'package:json_annotation/json_annotation.dart';
import '../../domain/entities/monitoring_event.dart';

part 'monitoring_event_model.g.dart';

@collection
@JsonSerializable()
class MonitoringEventModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int serverId;

  @Index()
  late int employeeId; // Reference to employee

  @JsonKey(name: 'event_type')
  late String eventType;

  @JsonKey(name: 'planned_date')
  DateTime? plannedDate;

  @JsonKey(name: 'executed_date')
  DateTime? executedDate;

  @Enumerated(EnumType.name)
  late MonitoringEventStatus status;

  @JsonKey(name: 'executor_id')
  int? executorId; // User who executed this event

  @JsonKey(name: 'executor_name')
  String? executorName;

  String? notes;

  @JsonKey(name: 'signature_base64')
  String? signatureBase64; // Base64 encoded signature

  @JsonKey(name: 'is_synced')
  bool isSynced;

  @JsonKey(name: 'last_synced_at')
  DateTime? lastSyncedAt;

  MonitoringEventModel({
    required this.serverId,
    required this.employeeId,
    required this.eventType,
    this.plannedDate,
    this.executedDate,
    required this.status,
    this.executorId,
    this.executorName,
    this.notes,
    this.signatureBase64,
    this.isSynced = false,
    this.lastSyncedAt,
  });

  factory MonitoringEventModel.fromJson(Map<String, dynamic> json) =>
      _$MonitoringEventModelFromJson(json);

  Map<String, dynamic> toJson() => _$MonitoringEventModelToJson(this);

  MonitoringEvent toEntity() {
    return MonitoringEvent(
      id: serverId,
      employeeId: employeeId,
      eventType: eventType,
      plannedDate: plannedDate,
      executedDate: executedDate,
      status: status,
      executorId: executorId,
      executorName: executorName,
      notes: notes,
      signatureBase64: signatureBase64,
    );
  }

  factory MonitoringEventModel.fromEntity(MonitoringEvent entity) {
    return MonitoringEventModel(
      serverId: entity.id,
      employeeId: entity.employeeId,
      eventType: entity.eventType,
      plannedDate: entity.plannedDate,
      executedDate: entity.executedDate,
      status: entity.status,
      executorId: entity.executorId,
      executorName: entity.executorName,
      notes: entity.notes,
      signatureBase64: entity.signatureBase64,
    );
  }
}

enum MonitoringEventStatus {
  planned,
  inProgress,
  completed,
  cancelled,
}
```

### 3.4 Sync Queue Item Model

**File:** `lib/features/sync/data/models/sync_queue_item.dart`

```dart
import 'package:isar/isar.dart';

part 'sync_queue_item.g.dart';

@collection
class SyncQueueItem {
  Id id = Isar.autoIncrement;

  late String method; // GET, POST, PUT, DELETE
  late String url;

  late Map<String, String> headers;

  String? body; // JSON string

  late DateTime createdAt;

  late int attempts;

  @Enumerated(EnumType.name)
  late SyncStatus status;

  String? errorMessage;

  DateTime? lastAttemptAt;

  SyncQueueItem({
    required this.id,
    required this.method,
    required this.url,
    required this.headers,
    this.body,
    required this.createdAt,
    this.attempts = 0,
    this.status = SyncStatus.pending,
    this.errorMessage,
    this.lastAttemptAt,
  });
}

enum SyncStatus {
  pending,
  syncing,
  synced,
  failed,
}
```

### 3.5 Sync Service

**File:** `lib/features/sync/domain/usecases/sync_in_background_usecase.dart`

```dart
import 'package:connectivity_plus/connectivity_plus.dart';
import '../../../personnel/data/datasources/personnel_remote_datasource.dart';
import '../../../personnel/data/datasources/personnel_local_datasource.dart';
import '../../../../core/storage/isar_service.dart';
import '../../data/models/sync_queue_item.dart';

class SyncInBackgroundUseCase {
  final PersonnelRemoteDatasource remoteDatasource;
  final PersonnelLocalDatasource localDatasource;
  final IsarService isarService;

  SyncInBackgroundUseCase({
    required this.remoteDatasource,
    required this.localDatasource,
    required this.isarService,
  });

  Future<void> call() async {
    // Check connectivity
    final connectivityResult = await Connectivity().checkConnectivity();
    if (connectivityResult == ConnectivityResult.none) {
      return; // Skip sync if offline
    }

    // 1. Sync queued requests (offline changes)
    await _syncQueuedRequests();

    // 2. Pull latest data from server
    await _pullLatestData();
  }

  Future<void> _syncQueuedRequests() async {
    final queuedItems = await isarService.isar.syncQueueItems
        .filter()
        .statusEqualTo(SyncStatus.pending)
        .or()
        .statusEqualTo(SyncStatus.failed)
        .sortByCreatedAt()
        .findAll();

    for (final item in queuedItems) {
      try {
        // Update status to syncing
        await isarService.isar.writeTxn(() async {
          item.status = SyncStatus.syncing;
          item.attempts++;
          item.lastAttemptAt = DateTime.now();
          await isarService.isar.syncQueueItems.put(item);
        });

        // Execute request
        // (Use Dio to replay the request)
        // ...

        // Mark as synced
        await isarService.isar.writeTxn(() async {
          item.status = SyncStatus.synced;
          await isarService.isar.syncQueueItems.put(item);
        });
      } catch (e) {
        // Mark as failed
        await isarService.isar.writeTxn(() async {
          item.status = SyncStatus.failed;
          item.errorMessage = e.toString();
          await isarService.isar.syncQueueItems.put(item);
        });

        // Retry logic: Stop syncing if too many failures
        if (item.attempts >= 3) {
          break;
        }
      }
    }
  }

  Future<void> _pullLatestData() async {
    try {
      // Get last sync timestamp from local storage
      final lastSyncTimestamp = await localDatasource.getLastSyncTimestamp();

      // Fetch only updated data since last sync
      final updatedEmployees = await remoteDatasource.getEmployees(
        updatedSince: lastSyncTimestamp,
      );

      final updatedEvents = await remoteDatasource.getMonitoringEvents(
        updatedSince: lastSyncTimestamp,
      );

      // Save to local database
      await localDatasource.saveEmployees(updatedEmployees);
      await localDatasource.saveMonitoringEvents(updatedEvents);

      // Update last sync timestamp
      await localDatasource.setLastSyncTimestamp(DateTime.now());
    } catch (e) {
      // Log error but don't throw (silent background sync)
      print('Background sync failed: $e');
    }
  }
}
```

---

## Phase 4: UI Components & Theming (8-12 hours)

### 4.1 Dynamic Theme from Backend

**File:** `lib/core/config/theme_config.dart`

```dart
import 'package:flutter/material.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../features/auth/data/datasources/auth_local_datasource.dart';

part 'theme_config.g.dart';

@riverpod
class ThemeNotifier extends _$ThemeNotifier {
  @override
  ThemeData build() {
    // Load theme from local storage
    _loadTheme();

    // Return default theme initially
    return _buildTheme(
      primaryColor: Colors.blue,
      secondaryColor: Colors.blueAccent,
    );
  }

  Future<void> _loadTheme() async {
    final localDatasource = ref.read(authLocalDatasourceProvider);
    final themeData = await localDatasource.getThemeData();

    if (themeData != null) {
      state = _buildTheme(
        primaryColor: Color(int.parse(themeData['primary_color'] ?? '0xFF2196F3')),
        secondaryColor: Color(int.parse(themeData['secondary_color'] ?? '0xFF448AFF')),
      );
    }
  }

  ThemeData _buildTheme({
    required Color primaryColor,
    required Color secondaryColor,
  }) {
    return ThemeData(
      useMaterial3: true,
      colorScheme: ColorScheme.fromSeed(
        seedColor: primaryColor,
        secondary: secondaryColor,
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: primaryColor,
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      cardTheme: CardTheme(
        elevation: 2,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
        ),
        filled: true,
      ),
    );
  }

  void updateTheme(Map<String, dynamic> themeData) {
    state = _buildTheme(
      primaryColor: Color(int.parse(themeData['primary_color'] ?? '0xFF2196F3')),
      secondaryColor: Color(int.parse(themeData['secondary_color'] ?? '0xFF448AFF')),
    );
  }
}
```

### 4.2 Shared Widgets

**File:** `lib/shared/widgets/custom_app_bar.dart`

```dart
import 'package:flutter/material.dart';

class CustomAppBar extends StatelessWidget implements PreferredSizeWidget {
  final String title;
  final List<Widget>? actions;
  final bool showBackButton;

  const CustomAppBar({
    super.key,
    required this.title,
    this.actions,
    this.showBackButton = true,
  });

  @override
  Widget build(BuildContext context) {
    return AppBar(
      title: Text(title),
      automaticallyImplyLeading: showBackButton,
      actions: actions,
    );
  }

  @override
  Size get preferredSize => const Size.fromHeight(kToolbarHeight);
}
```

**File:** `lib/shared/widgets/loading_indicator.dart`

```dart
import 'package:flutter/material.dart';

class LoadingIndicator extends StatelessWidget {
  final String? message;

  const LoadingIndicator({super.key, this.message});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const CircularProgressIndicator(),
          if (message != null) ...[
            const SizedBox(height: 16),
            Text(
              message!,
              style: Theme.of(context).textTheme.bodyMedium,
            ),
          ],
        ],
      ),
    );
  }
}
```

---

## Phase 5: Personnel Dashboard (10-14 hours)

### 4.3 Personnel Dashboard Page

**File:** `lib/features/personnel/presentation/pages/personnel_dashboard_page.dart`

```dart
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../providers/employee_provider.dart';
import '../providers/monitoring_event_provider.dart';
import '../widgets/employee_card.dart';
import '../widgets/monitoring_event_card.dart';
import '../../../../shared/widgets/custom_app_bar.dart';
import '../../../../shared/widgets/search_bar.dart';

class PersonnelDashboardPage extends ConsumerStatefulWidget {
  const PersonnelDashboardPage({super.key});

  @override
  ConsumerState<PersonnelDashboardPage> createState() =>
      _PersonnelDashboardPageState();
}

class _PersonnelDashboardPageState
    extends ConsumerState<PersonnelDashboardPage> {
  String _searchQuery = '';
  String? _selectedDeploymentLocation;

  @override
  Widget build(BuildContext context) {
    final upcomingEvents = ref.watch(upcomingMonitoringEventsProvider);

    return Scaffold(
      appBar: CustomAppBar(
        title: 'Personnel Dashboard',
        showBackButton: false,
        actions: [
          IconButton(
            icon: const Icon(Icons.sync),
            onPressed: () {
              ref.read(syncProviderProvider.notifier).syncNow();
            },
          ),
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: () {
              ref.read(authNotifierProvider.notifier).logout();
            },
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          await ref.read(syncProviderProvider.notifier).syncNow();
        },
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Search Bar
              CustomSearchBar(
                onChanged: (value) {
                  setState(() {
                    _searchQuery = value;
                  });
                },
                hintText: 'Nach Name oder Betriebsteil suchen...',
              ),
              const SizedBox(height: 16),

              // Filter by Deployment Location
              DropdownButtonFormField<String>(
                value: _selectedDeploymentLocation,
                decoration: const InputDecoration(
                  labelText: 'Einsatzstelle filtern',
                ),
                items: [
                  const DropdownMenuItem(
                    value: null,
                    child: Text('Alle'),
                  ),
                  // Load deployment locations from provider
                  ...ref.watch(deploymentLocationsProvider).when(
                        data: (locations) => locations.map(
                          (loc) => DropdownMenuItem(
                            value: loc,
                            child: Text(loc),
                          ),
                        ),
                        loading: () => [],
                        error: (_, __) => [],
                      ),
                ],
                onChanged: (value) {
                  setState(() {
                    _selectedDeploymentLocation = value;
                  });
                },
              ),
              const SizedBox(height: 24),

              // Upcoming Monitoring Events
              Text(
                'Bevorstehende Überwachungen',
                style: Theme.of(context).textTheme.titleLarge,
              ),
              const SizedBox(height: 12),
              upcomingEvents.when(
                data: (events) {
                  if (events.isEmpty) {
                    return const Center(
                      child: Text('Keine bevorstehenden Überwachungen'),
                    );
                  }

                  return ListView.builder(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    itemCount: events.length,
                    itemBuilder: (context, index) {
                      return MonitoringEventCard(
                        event: events[index],
                        onTap: () {
                          Navigator.pushNamed(
                            context,
                            '/execute-monitoring-event',
                            arguments: events[index],
                          );
                        },
                      );
                    },
                  );
                },
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (error, stack) => Center(
                  child: Text('Fehler: $error'),
                ),
              ),
              const SizedBox(height: 32),

              // Quick Actions
              Row(
                children: [
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () {
                        Navigator.pushNamed(context, '/employee-list');
                      },
                      icon: const Icon(Icons.people),
                      label: const Text('Mitarbeiterliste'),
                    ),
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () {
                        Navigator.pushNamed(context, '/monitoring-event-list');
                      },
                      icon: const Icon(Icons.event),
                      label: const Text('Alle Events'),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
```

---

## Phase 6: Employee Details & Monitoring (12-18 hours)

### 6.1 Employee Detail Page with Tabs

**File:** `lib/features/personnel/presentation/pages/employee_detail_page.dart`

```dart
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../providers/employee_provider.dart';
import '../widgets/employee_detail_tabs.dart';

class EmployeeDetailPage extends ConsumerWidget {
  final int employeeId;

  const EmployeeDetailPage({super.key, required this.employeeId});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final employeeAsync = ref.watch(employeeDetailProvider(employeeId));

    return Scaffold(
      appBar: AppBar(
        title: employeeAsync.when(
          data: (employee) => Text(employee.fullName),
          loading: () => const Text('Laden...'),
          error: (_, __) => const Text('Fehler'),
        ),
      ),
      body: employeeAsync.when(
        data: (employee) => EmployeeDetailTabs(employee: employee),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, stack) => Center(
          child: Text('Fehler beim Laden: $error'),
        ),
      ),
    );
  }
}
```

**File:** `lib/features/personnel/presentation/widgets/employee_detail_tabs.dart`

```dart
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../domain/entities/employee.dart';
import '../providers/employee_provider.dart';

class EmployeeDetailTabs extends ConsumerWidget {
  final Employee employee;

  const EmployeeDetailTabs({super.key, required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return DefaultTabController(
      length: 7,
      child: Column(
        children: [
          // Employee Header
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                CircleAvatar(
                  radius: 40,
                  backgroundImage: employee.photoUrl != null
                      ? NetworkImage(employee.photoUrl!)
                      : null,
                  child: employee.photoUrl == null
                      ? Text(
                          employee.firstName[0] + employee.lastName[0],
                          style: const TextStyle(fontSize: 24),
                        )
                      : null,
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        employee.fullName,
                        style: Theme.of(context).textTheme.headlineSmall,
                      ),
                      if (employee.dateOfBirth != null)
                        Text(
                          'Geb.: ${employee.dateOfBirth!.day}.${employee.dateOfBirth!.month}.${employee.dateOfBirth!.year}',
                          style: Theme.of(context).textTheme.bodyMedium,
                        ),
                      if (employee.deploymentLocation != null)
                        Text(
                          'Einsatzstelle: ${employee.deploymentLocation}',
                          style: Theme.of(context).textTheme.bodyMedium,
                        ),
                    ],
                  ),
                ),
              ],
            ),
          ),

          // Tabs
          const TabBar(
            isScrollable: true,
            tabs: [
              Tab(text: 'Qualifikationen'),
              Tab(text: 'Untersuchungen'),
              Tab(text: 'Führerschein'),
              Tab(text(text: 'Zusatzbescheinigungen'),
              Tab(text: 'Sprachkenntnisse'),
              Tab(text: 'Überwachungen'),
              Tab(text: 'Sperrungen'),
            ],
          ),

          // Tab Views
          Expanded(
            child: TabBarView(
              children: [
                _buildQualificationsTab(ref),
                _buildMedicalExaminationsTab(ref),
                _buildDrivingLicenseTab(ref),
                _buildAdditionalCertificatesTab(ref),
                _buildLanguageSkillsTab(ref),
                _buildMonitoringsTab(ref),
                _buildSuspensionsTab(ref),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildQualificationsTab(WidgetRef ref) {
    final qualificationsAsync = ref.watch(
      employeeQualificationsProvider(employee.id),
    );

    return qualificationsAsync.when(
      data: (qualifications) {
        if (qualifications.isEmpty) {
          return const Center(
            child: Text('Keine Qualifikationen vorhanden'),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16),
          itemCount: qualifications.length,
          itemBuilder: (context, index) {
            final qual = qualifications[index];
            return Card(
              child: ListTile(
                title: Text(qual.name),
                subtitle: Text(
                  'Gültig bis: ${qual.validUntil?.day}.${qual.validUntil?.month}.${qual.validUntil?.year ?? ''}',
                ),
                trailing: Icon(
                  qual.isValid ? Icons.check_circle : Icons.warning,
                  color: qual.isValid ? Colors.green : Colors.orange,
                ),
              ),
            );
          },
        );
      },
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (error, stack) => Center(child: Text('Fehler: $error')),
    );
  }

  // Similar implementations for other tabs...
  Widget _buildMedicalExaminationsTab(WidgetRef ref) { /* ... */ }
  Widget _buildDrivingLicenseTab(WidgetRef ref) { /* ... */ }
  Widget _buildAdditionalCertificatesTab(WidgetRef ref) { /* ... */ }
  Widget _buildLanguageSkillsTab(WidgetRef ref) { /* ... */ }
  Widget _buildMonitoringsTab(WidgetRef ref) { /* ... */ }
  Widget _buildSuspensionsTab(WidgetRef ref) { /* ... */ }
}
```

---

## Phase 7: Event Execution with Signature (10-14 hours)

### 7.1 Execute Monitoring Event Page

**File:** `lib/features/personnel/presentation/pages/execute_monitoring_event_page.dart`

```dart
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:signature/signature.dart';
import '../../domain/entities/monitoring_event.dart';
import '../providers/monitoring_event_provider.dart';
import '../widgets/signature_capture_widget.dart';

class ExecuteMonitoringEventPage extends ConsumerStatefulWidget {
  final MonitoringEvent event;

  const ExecuteMonitoringEventPage({super.key, required this.event});

  @override
  ConsumerState<ExecuteMonitoringEventPage> createState() =>
      _ExecuteMonitoringEventPageState();
}

class _ExecuteMonitoringEventPageState
    extends ConsumerState<ExecuteMonitoringEventPage> {
  final _formKey = GlobalKey<FormState>();
  final _notesController = TextEditingController();
  final _signatureController = SignatureController(
    penStrokeWidth: 3,
    penColor: Colors.black,
  );

  bool _isSubmitting = false;

  @override
  void dispose() {
    _notesController.dispose();
    _signatureController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Event durchführen'),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Event Info
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Event-Details',
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                      const SizedBox(height: 12),
                      Text('Typ: ${widget.event.eventType}'),
                      Text(
                        'Geplant für: ${widget.event.plannedDate?.day}.${widget.event.plannedDate?.month}.${widget.event.plannedDate?.year}',
                      ),
                      Text('Mitarbeiter: ${widget.event.employeeId}'),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 24),

              // Notes
              TextFormField(
                controller: _notesController,
                decoration: const InputDecoration(
                  labelText: 'Notizen',
                  hintText: 'Bemerkungen zur Durchführung...',
                ),
                maxLines: 5,
              ),
              const SizedBox(height: 24),

              // Signature
              Text(
                'Unterschrift des Überwachten',
                style: Theme.of(context).textTheme.titleMedium,
              ),
              const SizedBox(height: 12),
              SignatureCaptureWidget(
                controller: _signatureController,
              ),
              const SizedBox(height: 32),

              // Submit Button
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: _isSubmitting ? null : _submitEvent,
                  style: ElevatedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 16),
                  ),
                  child: _isSubmitting
                      ? const CircularProgressIndicator()
                      : const Text('Event abschließen'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _submitEvent() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    // Check if signature is provided
    if (_signatureController.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Bitte Unterschrift erfassen'),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      // Convert signature to base64
      final signatureBytes = await _signatureController.toPngBytes();
      final signatureBase64 = base64Encode(signatureBytes!);

      // Execute event
      await ref.read(monitoringEventProviderProvider.notifier).executeEvent(
            eventId: widget.event.id,
            notes: _notesController.text,
            signatureBase64: signatureBase64,
          );

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Event erfolgreich abgeschlossen'),
            backgroundColor: Colors.green,
          ),
        );
        Navigator.pop(context);
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Fehler: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
        });
      }
    }
  }
}
```

### 7.2 Signature Capture Widget

**File:** `lib/features/personnel/presentation/widgets/signature_capture_widget.dart`

```dart
import 'package:flutter/material.dart';
import 'package:signature/signature.dart';

class SignatureCaptureWidget extends StatelessWidget {
  final SignatureController controller;

  const SignatureCaptureWidget({
    super.key,
    required this.controller,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Container(
          decoration: BoxDecoration(
            border: Border.all(color: Colors.grey),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Signature(
            controller: controller,
            height: 200,
            backgroundColor: Colors.white,
          ),
        ),
        const SizedBox(height: 8),
        Row(
          mainAxisAlignment: MainAxisAlignment.end,
          children: [
            TextButton.icon(
              onPressed: () {
                controller.clear();
              },
              icon: const Icon(Icons.clear),
              label: const Text('Löschen'),
            ),
          ],
        ),
      ],
    );
  }
}
```

---

## Phase 8: Background Sync & Notifications (6-10 hours)

### 8.1 WorkManager Background Sync

**File:** `lib/main.dart` (Background Task Registration)

```dart
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:workmanager/workmanager.dart';
import 'core/storage/isar_service.dart';
import 'features/sync/domain/usecases/sync_in_background_usecase.dart';

@pragma('vm:entry-point')
void callbackDispatcher() {
  Workmanager().executeTask((task, inputData) async {
    // Initialize Isar
    final isarService = IsarService();
    await isarService.init();

    // Execute sync
    final syncUseCase = SyncInBackgroundUseCase(
      remoteDatasource: /* ... */,
      localDatasource: /* ... */,
      isarService: isarService,
    );

    await syncUseCase();

    return Future.value(true);
  });
}

void main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // Initialize Isar
  final isarService = IsarService();
  await isarService.init();

  // Initialize WorkManager
  await Workmanager().initialize(
    callbackDispatcher,
    isInDebugMode: false,
  );

  // Register periodic sync (every 1 minute)
  await Workmanager().registerPeriodicTask(
    'background-sync',
    'syncPersonnelData',
    frequency: const Duration(minutes: 1),
    constraints: Constraints(
      networkType: NetworkType.connected,
    ),
  );

  runApp(
    ProviderScope(
      overrides: [
        isarServiceProvider.overrideWithValue(isarService),
      ],
      child: const MyApp(),
    ),
  );
}
```

### 8.2 Sync on App Startup

**File:** `lib/app.dart`

```dart
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'features/auth/presentation/providers/auth_provider.dart';
import 'features/sync/presentation/providers/sync_provider.dart';
import 'core/config/theme_config.dart';

class MyApp extends ConsumerStatefulWidget {
  const MyApp({super.key});

  @override
  ConsumerState<MyApp> createState() => _MyAppState();
}

class _MyAppState extends ConsumerState<MyApp> {
  @override
  void initState() {
    super.initState();

    // Trigger sync on app startup
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(syncProviderProvider.notifier).syncOnStartup();
    });
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authNotifierProvider);
    final theme = ref.watch(themeNotifierProvider);

    return MaterialApp(
      title: 'RailSky',
      theme: theme,
      home: authState.when(
        data: (user) {
          if (user == null) {
            return const LoginPage();
          }
          return const PersonnelDashboardPage();
        },
        loading: () => const SplashPage(),
        error: (_, __) => const LoginPage(),
      ),
      routes: {
        '/dashboard': (context) => const PersonnelDashboardPage(),
        '/employee-list': (context) => const EmployeeListPage(),
        '/monitoring-event-list': (context) => const MonitoringEventListPage(),
        // ... more routes
      },
    );
  }
}
```

---

## Phase 9: Testing & Optimization (8-12 hours)

### 9.1 Unit Tests (Repository)

**File:** `test/features/personnel/data/repositories/personnel_repository_impl_test.dart`

```dart
import 'package:flutter_test/flutter_test.dart';
import 'package:mockito/mockito.dart';
import 'package:mockito/annotations.dart';
import 'package:dartz/dartz.dart';

@GenerateMocks([PersonnelRemoteDatasource, PersonnelLocalDatasource])
void main() {
  late PersonnelRepositoryImpl repository;
  late MockPersonnelRemoteDatasource mockRemoteDatasource;
  late MockPersonnelLocalDatasource mockLocalDatasource;

  setUp(() {
    mockRemoteDatasource = MockPersonnelRemoteDatasource();
    mockLocalDatasource = MockPersonnelLocalDatasource();
    repository = PersonnelRepositoryImpl(
      remoteDatasource: mockRemoteDatasource,
      localDatasource: mockLocalDatasource,
    );
  });

  group('getEmployees', () {
    test('should return employees from remote when online', () async {
      // Arrange
      final employees = [EmployeeModel(/* ... */)];
      when(mockRemoteDatasource.getEmployees())
          .thenAnswer((_) async => employees);

      // Act
      final result = await repository.getEmployees();

      // Assert
      expect(result, Right(employees.map((e) => e.toEntity()).toList()));
      verify(mockRemoteDatasource.getEmployees());
      verify(mockLocalDatasource.saveEmployees(employees));
    });

    test('should return employees from local when offline', () async {
      // Arrange
      final employees = [EmployeeModel(/* ... */)];
      when(mockRemoteDatasource.getEmployees())
          .throwException(NetworkException());
      when(mockLocalDatasource.getEmployees())
          .thenAnswer((_) async => employees);

      // Act
      final result = await repository.getEmployees();

      // Assert
      expect(result, Right(employees.map((e) => e.toEntity()).toList()));
      verify(mockLocalDatasource.getEmployees());
    });
  });
}
```

### 9.2 Widget Tests

**File:** `test/features/auth/presentation/pages/login_page_test.dart`

```dart
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

void main() {
  testWidgets('LoginPage renders correctly', (WidgetTester tester) async {
    await tester.pumpWidget(
      const ProviderScope(
        child: MaterialApp(
          home: LoginPage(),
        ),
      ),
    );

    expect(find.text('RailSky'), findsOneWidget);
    expect(find.text('Personnel Management'), findsOneWidget);
    expect(find.byType(TextField), findsNWidgets(3)); // Email, Password, Subdomain
    expect(find.byType(ElevatedButton), findsOneWidget);
  });

  testWidgets('LoginPage shows error on invalid credentials',
      (WidgetTester tester) async {
    // Test implementation...
  });
}
```

### 9.3 Integration Tests

**File:** `integration_test/app_test.dart`

```dart
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:railsky_mobile/main.dart' as app;

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  group('end-to-end test', () {
    testWidgets('login and navigate to dashboard', (tester) async {
      app.main();
      await tester.pumpAndSettle();

      // Enter credentials
      await tester.enterText(
        find.byKey(const Key('email-field')),
        'test@example.com',
      );
      await tester.enterText(
        find.byKey(const Key('password-field')),
        'password',
      );
      await tester.enterText(
        find.byKey(const Key('subdomain-field')),
        'acme',
      );

      // Tap login button
      await tester.tap(find.byKey(const Key('login-button')));
      await tester.pumpAndSettle();

      // Verify dashboard is shown
      expect(find.text('Personnel Dashboard'), findsOneWidget);
    });
  });
}
```

---

## Phase 10: Deployment & Documentation (6-8 hours)

### 10.1 Android Build Configuration

**File:** `android/app/build.gradle`

```gradle
android {
    compileSdkVersion 34

    defaultConfig {
        applicationId "com.railsky.mobile"
        minSdkVersion 21
        targetSdkVersion 34
        versionCode 1
        versionName "1.0.0"
    }

    signingConfigs {
        release {
            keyAlias keystoreProperties['keyAlias']
            keyPassword keystoreProperties['keyPassword']
            storeFile keystoreProperties['storeFile'] ? file(keystoreProperties['storeFile']) : null
            storePassword keystoreProperties['storePassword']
        }
    }

    buildTypes {
        release {
            signingConfig signingConfigs.release
            minifyEnabled true
            shrinkResources true
        }
    }
}
```

### 10.2 iOS Build Configuration

**File:** `ios/Runner/Info.plist`

```xml
<key>CFBundleDisplayName</key>
<string>RailSky</string>
<key>CFBundleIdentifier</key>
<string>com.railsky.mobile</string>
<key>NSCameraUsageDescription</key>
<string>This app needs camera access to capture photos</string>
<key>NSLocationWhenInUseUsageDescription</key>
<string>This app needs location access for GPS features</string>
```

### 10.3 Build Commands

```bash
# Android APK
flutter build apk --release

# Android App Bundle (for Play Store)
flutter build appbundle --release

# iOS (requires Mac)
flutter build ios --release

# Web
flutter build web --release
```

### 10.4 Environment Configuration

**File:** `lib/core/config/app_config.dart`

```dart
class AppConfig {
  static const String apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://api.railsky.app',
  );

  static const String appName = 'RailSky Mobile';
  static const String appVersion = '1.0.0';
  static const int syncIntervalMinutes = 1;
}
```

**Build with environment variables:**

```bash
flutter build apk --release --dart-define=API_BASE_URL=https://api.railsky.app
```

---

## Time Estimate Breakdown

| Phase | Task | Hours |
|-------|------|-------|
| 1 | Project Setup & Architecture | 8-12 |
| 2 | Authentication & API Client | 10-14 |
| 3 | Offline Storage & Sync | 12-16 |
| 4 | UI Components & Theming | 8-12 |
| 5 | Personnel Dashboard | 10-14 |
| 6 | Employee Details & Monitoring | 12-18 |
| 7 | Event Execution with Signature | 10-14 |
| 8 | Background Sync & Notifications | 6-10 |
| 9 | Testing & Optimization | 8-12 |
| 10 | Deployment & Documentation | 6-8 |
| **TOTAL** | **80-110 hours** |

---

## Dependencies & Prerequisites

**Required Before Starting:**
- ✅ Laravel API implementation (Personnel endpoints)
- ✅ API Authentication (Sanctum tokens)
- ✅ Theme API endpoint (tenant theme configuration)

**Development Environment:**
- Flutter SDK 3.x
- Android Studio / Xcode
- VS Code with Flutter extensions

---

## Success Criteria

1. ✅ Login with Laravel Sanctum authentication
2. ✅ Offline-first functionality with Isar
3. ✅ Automatic sync every minute when online
4. ✅ Sync on app startup
5. ✅ Dynamic theming from Laravel backend
6. ✅ Employee search by name and deployment location
7. ✅ Employee detail view with 7 tabs
8. ✅ Monitoring event execution with signature capture
9. ✅ Background sync with WorkManager
10. ✅ Cross-platform (Android, iOS, Web)

---

## Future Enhancements (Phase 2)

- **Training Management**: Azubi-Dashboard, Lerneinheiten erfassen
- **Exam Organization**: Prüfer-Dashboard, Niederschrift erstellen
- **Push Notifications**: Real-time updates via Firebase
- **Biometric Authentication**: Fingerprint/Face ID
- **GPS Integration**: Geolocation for events
- **Camera Integration**: Photo capture for documentation

---

**Plan saved to:** `/home/daniel/railsky-app/FLUTTER_APP_IMPLEMENTATION_PLAN.md`

**Ready for implementation:** ✅
**Estimated total time:** 80-110 hours
**Platforms:** Android, iOS, Web
**State Management:** Riverpod
**Offline DB:** Isar (NoSQL)
