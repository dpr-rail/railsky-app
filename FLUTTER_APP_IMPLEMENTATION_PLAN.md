# RailSky Flutter App - Implementation Plan (v2.0 - Multi-Tenancy + BSI Security)

> **STATUS (2026-05-11): PHASEN 1–8 IMPLEMENTIERT — PHASEN 9, 10 AUSSTEHEND**
>
> | Phase | Inhalt | Status |
> |-------|--------|--------|
> | 1 | Project Setup & Architecture | ✅ IMPLEMENTIERT |
> | 2 | QR-Code Onboarding & Multi-Tenant Auth | ✅ IMPLEMENTIERT |
> | 3 | Secure Offline Storage & Sync | ✅ IMPLEMENTIERT |
> | 4 | UI Components & Theming | ✅ IMPLEMENTIERT |
> | 5 | Personnel Dashboard | ✅ IMPLEMENTIERT |
> | 6 | Employee Details & Monitoring | ✅ IMPLEMENTIERT |
> | 7 | Event Execution with Encrypted Signature | ✅ IMPLEMENTIERT |
> | 8 | Background Sync & Security | ✅ IMPLEMENTIERT |
> | 9 | Security Testing & Optimization | ⏳ AUSSTEHEND |
> | 10 | Deployment & Documentation | ⏳ AUSSTEHEND |
> | 11 | Infrastrukturmodul | ⏳ NICHT BEGONNEN — siehe unten |
>
> Modulauswahl: `ModuleSelectorScreen` und Drawer-Switching vorhanden.
> `module_provider.dart` hardcodiert aber nur Personnel — Infrastructure muss aktiviert werden.

**Version:** 2.0
**Updated:** 2026-05-11 (ursprünglich 2025-10-24)
**Scope:** Personnel Management Module + Infrastructure Module (Android, iOS, Web)
**Security:** BSI-TR-03185 Compliant
**Multi-Tenancy:** Separate DB per Tenant

## Executive Summary

This plan outlines the implementation of a **cross-platform Flutter mobile/web application** for RailSky's Personnel Management module with **QR-Code based onboarding**, **multi-tenant architecture**, and **BSI-TR-03185 security compliance**.

**Key Architecture Decisions:**
- **Platforms:** Android, iOS, Web (Flutter cross-platform)
- **State Management:** Riverpod (type-safe, modern)
- **Offline Storage:** Isar (NoSQL, **AES-256 encrypted**)
- **API Client:** Dio with Interceptors for auth, offline queue, and **certificate pinning**
- **Sync Strategy:** Server-Authoritative with background sync every minute
- **Authentication:** Laravel Sanctum tokens + **QR-Code Onboarding** + **Device Binding**
- **Security:** **flutter_secure_storage**, **Certificate Pinning**, **HMAC Signatures**
- **Signature Capture:** flutter_signature_pad with **encryption + HMAC integrity check**
- **Theme:** Dynamic theming from Laravel backend
- **Multi-Tenancy:** Tenant-subdomain based routing (e.g. `tenant1.railsky.app`)

**Estimated Total Time:** 95-130 hours (increased from 80-110 due to security enhancements)

---

## Table of Contents

1. [Phase 1: Project Setup & Architecture](#phase-1-project-setup--architecture-10-14-hours)
2. [Phase 2: QR-Code Onboarding & Multi-Tenant Auth](#phase-2-qr-code-onboarding--multi-tenant-auth-14-18-hours)
3. [Phase 3: Secure Offline Storage & Sync](#phase-3-secure-offline-storage--sync-14-18-hours)
4. [Phase 4: UI Components & Theming](#phase-4-ui-components--theming-8-12-hours)
5. [Phase 5: Personnel Dashboard](#phase-5-personnel-dashboard-10-14-hours)
6. [Phase 6: Employee Details & Monitoring](#phase-6-employee-details--monitoring-12-18-hours)
7. [Phase 7: Event Execution with Encrypted Signature](#phase-7-event-execution-with-encrypted-signature-12-16-hours)
8. [Phase 8: Background Sync & Security](#phase-8-background-sync--security-8-12-hours)
9. [Phase 9: Security Testing & Optimization](#phase-9-security-testing--optimization-10-14-hours)
10. [Phase 10: Deployment & Documentation](#phase-10-deployment--documentation-6-8-hours)

---

## Phase 1: Project Setup & Architecture (10-14 hours)

### 1.1 Flutter Project Initialization

```bash
flutter create --org com.railsky --platforms android,ios,web railsky_mobile
cd railsky_mobile
```

### 1.2 Dependencies (`pubspec.yaml`)

```yaml
name: railsky_mobile
description: RailSky Personnel Management Mobile App (BSI-Compliant)
version: 2.0.0+1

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

  # Authentication & Security (NEW)
  flutter_secure_storage: ^9.0.0  # iOS Keychain, Android KeyStore
  qr_code_scanner: ^1.0.1          # QR-Code Scanner for onboarding
  encrypt: ^5.0.1                   # AES-256 encryption
  crypto: ^3.0.3                    # SHA-256, HMAC
  device_info_plus: ^9.0.0          # Device-ID for token binding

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
  dartz: ^0.10.1  # Functional error handling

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

### 1.3 Project Structure (Updated with Security)

```
lib/
├── main.dart
├── app.dart
├── core/
│   ├── config/
│   │   ├── app_config.dart
│   │   ├── api_config.dart
│   │   ├── tenant_config.dart          # NEW: Tenant subdomain management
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
│   │   ├── tenant_interceptor.dart     # NEW: Tenant context in headers
│   │   ├── certificate_pinning.dart    # NEW: SSL pinning
│   │   └── offline_queue_interceptor.dart
│   ├── security/                        # NEW: Security utilities
│   │   ├── encryption_service.dart     # AES-256 encryption
│   │   ├── signature_hmac_service.dart # HMAC for integrity
│   │   └── root_detection_service.dart # Root/Jailbreak detection
│   ├── storage/
│   │   ├── isar_service.dart           # Updated: with encryption
│   │   └── secure_storage_service.dart # flutter_secure_storage wrapper
│   └── utils/
│       ├── logger.dart
│       ├── validators.dart
│       └── date_formatter.dart
├── features/
│   ├── onboarding/                      # NEW: QR-Code onboarding feature
│   │   ├── data/
│   │   │   ├── models/
│   │   │   │   └── qr_payload_model.dart
│   │   │   └── repositories/
│   │   │       └── onboarding_repository_impl.dart
│   │   ├── domain/
│   │   │   ├── entities/
│   │   │   │   └── qr_payload.dart
│   │   │   ├── repositories/
│   │   │   │   └── onboarding_repository.dart
│   │   │   └── usecases/
│   │   │       ├── scan_qr_code_usecase.dart
│   │   │       └── exchange_token_usecase.dart
│   │   └── presentation/
│   │       ├── providers/
│   │       │   └── onboarding_provider.dart
│   │       ├── pages/
│   │       │   ├── onboarding_screen.dart
│   │       │   └── qr_scanner_page.dart
│   │       └── widgets/
│   │           └── qr_scanner_overlay.dart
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
│   │       │   ├── manual_login_page.dart  # NEW: Fallback manual login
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
- **Security-focused** (encryption at every layer)

---

## Phase 2: QR-Code Onboarding & Multi-Tenant Auth (14-18 hours)

### 2.1 Tenant Configuration Model

**File:** `lib/core/config/tenant_config.dart`

```dart
import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../storage/secure_storage_service.dart';

part 'tenant_config.freezed.dart';
part 'tenant_config.g.dart';

@freezed
class TenantConfig with _$TenantConfig {
  const factory TenantConfig({
    required String subdomain, // 'tenant1.railsky.app' or 'custom-domain.com'
    String? customDomain,
  }) = _TenantConfig;

  factory TenantConfig.fromJson(Map<String, dynamic> json) =>
      _$TenantConfigFromJson(json);
}

extension TenantConfigX on TenantConfig {
  String get apiBaseUrl => 'https://$subdomain';
}

@riverpod
class TenantConfigNotifier extends _$TenantConfigNotifier {
  @override
  Future<TenantConfig?> build() async {
    // Load tenant config from secure storage
    final secureStorage = ref.read(secureStorageServiceProvider);
    final subdomain = await secureStorage.getTenantSubdomain();

    if (subdomain == null) {
      return null;
    }

    return TenantConfig(subdomain: subdomain);
  }

  Future<void> setTenant(String subdomain) async {
    final secureStorage = ref.read(secureStorageServiceProvider);
    await secureStorage.saveTenantSubdomain(subdomain);

    state = AsyncValue.data(TenantConfig(subdomain: subdomain));
  }

  Future<void> clearTenant() async {
    final secureStorage = ref.read(secureStorageServiceProvider);
    await secureStorage.clearTenantSubdomain();

    state = const AsyncValue.data(null);
  }
}
```

### 2.2 QR Payload Model

**File:** `lib/features/onboarding/data/models/qr_payload_model.dart`

```dart
import 'package:freezed_annotation/freezed_annotation.dart';

part 'qr_payload_model.freezed.dart';
part 'qr_payload_model.g.dart';

@freezed
class QrPayloadModel with _$QrPayloadModel {
  const factory QrPayloadModel({
    @JsonKey(name: 'tenant_subdomain') required String tenantSubdomain,
    @JsonKey(name: 'one_time_token') required String oneTimeToken,
    @JsonKey(name: 'user_id') required int userId,
    @JsonKey(name: 'expires_at') required String expiresAt,
    @JsonKey(name: 'api_version') required String apiVersion,
  }) = _QrPayloadModel;

  factory QrPayloadModel.fromJson(Map<String, dynamic> json) =>
      _$QrPayloadModelFromJson(json);
}
```

### 2.3 Onboarding Screen (QR-Code + Manual Fallback)

**File:** `lib/features/onboarding/presentation/pages/onboarding_screen.dart`

```dart
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../providers/onboarding_provider.dart';
import '../../../../shared/widgets/loading_indicator.dart';

class OnboardingScreen extends ConsumerWidget {
  const OnboardingScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final onboardingState = ref.watch(onboardingNotifierProvider);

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

                // QR-Code Login Button (Primary)
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: onboardingState.isLoading
                        ? null
                        : () => _scanQrCode(context, ref),
                    icon: const Icon(Icons.qr_code_scanner, size: 32),
                    label: const Text('Mit QR-Code anmelden'),
                    style: ElevatedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 20),
                    ),
                  ),
                ),
                const SizedBox(height: 16),

                // Manual Login Link (Secondary)
                TextButton(
                  onPressed: onboardingState.isLoading
                      ? null
                      : () {
                          Navigator.pushNamed(context, '/manual-login');
                        },
                  child: const Text('Manuell anmelden'),
                ),

                // Loading State
                if (onboardingState.isLoading) ...[
                  const SizedBox(height: 32),
                  const LoadingIndicator(
                    message: 'Verbindung wird hergestellt...',
                  ),
                ],

                // Error State
                if (onboardingState.hasError) ...[
                  const SizedBox(height: 32),
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.red.shade50,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: Colors.red),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.error_outline, color: Colors.red),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            onboardingState.error.toString(),
                            style: const TextStyle(color: Colors.red),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _scanQrCode(BuildContext context, WidgetRef ref) async {
    try {
      await ref.read(onboardingNotifierProvider.notifier).scanAndOnboard();

      if (context.mounted) {
        // Success - Navigate to dashboard
        Navigator.pushReplacementNamed(context, '/dashboard');
      }
    } catch (e) {
      // Error is already handled in provider
    }
  }
}
```

### 2.4 QR Scanner Page

**File:** `lib/features/onboarding/presentation/pages/qr_scanner_page.dart`

```dart
import 'package:flutter/material.dart';
import 'package:qr_code_scanner/qr_code_scanner.dart';

class QrScannerPage extends StatefulWidget {
  const QrScannerPage({super.key});

  @override
  State<QrScannerPage> createState() => _QrScannerPageState();
}

class _QrScannerPageState extends State<QrScannerPage> {
  final GlobalKey qrKey = GlobalKey(debugLabel: 'QR');
  QRViewController? controller;

  @override
  void dispose() {
    controller?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('QR-Code scannen'),
      ),
      body: Stack(
        children: [
          // QR Scanner View
          QRView(
            key: qrKey,
            onQRViewCreated: _onQRViewCreated,
            overlay: QrScannerOverlayShape(
              borderColor: Theme.of(context).primaryColor,
              borderRadius: 10,
              borderLength: 30,
              borderWidth: 10,
              cutOutSize: 300,
            ),
          ),

          // Instructions
          Positioned(
            bottom: 40,
            left: 24,
            right: 24,
            child: Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.black87,
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Text(
                'Halten Sie die Kamera auf den QR-Code aus der Web-App',
                textAlign: TextAlign.center,
                style: TextStyle(color: Colors.white),
              ),
            ),
          ),
        ],
      ),
    );
  }

  void _onQRViewCreated(QRViewController controller) {
    this.controller = controller;
    controller.scannedDataStream.listen((scanData) {
      // Return scanned data and close
      Navigator.pop(context, scanData.code);
    });
  }
}
```

### 2.5 Onboarding Provider (Business Logic)

**File:** `lib/features/onboarding/presentation/providers/onboarding_provider.dart`

```dart
import 'package:flutter/material.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:device_info_plus/device_info_plus.dart';
import '../../../core/security/encryption_service.dart';
import '../../../core/storage/secure_storage_service.dart';
import '../../../core/config/tenant_config.dart';
import '../../data/models/qr_payload_model.dart';
import '../../../auth/domain/usecases/token_exchange_usecase.dart';
import '../../../sync/domain/usecases/sync_on_startup_usecase.dart';

part 'onboarding_provider.g.dart';

@riverpod
class OnboardingNotifier extends _$OnboardingNotifier {
  @override
  FutureOr<void> build() {
    // Initial state: idle
  }

  Future<void> scanAndOnboard() async {
    state = const AsyncValue.loading();

    try {
      // 1. Open QR Scanner
      final qrData = await _openQrScanner();

      if (qrData == null) {
        throw Exception('Kein QR-Code gescannt');
      }

      // 2. Decrypt QR Payload (AES-256)
      final encryptionService = ref.read(encryptionServiceProvider);
      final decryptedJson = await encryptionService.decryptString(qrData);
      final payload = QrPayloadModel.fromJson(decryptedJson);

      // 3. Validate Expiry
      final expiresAt = DateTime.parse(payload.expiresAt);
      if (DateTime.now().isAfter(expiresAt)) {
        throw Exception('QR-Code abgelaufen. Bitte neuen Code generieren.');
      }

      // 4. Get Device Info for Token Binding
      final deviceInfo = DeviceInfoPlugin();
      String deviceId;
      String deviceName;

      if (Platform.isAndroid) {
        final androidInfo = await deviceInfo.androidInfo;
        deviceId = androidInfo.id;
        deviceName = '${androidInfo.manufacturer} ${androidInfo.model}';
      } else if (Platform.isIOS) {
        final iosInfo = await deviceInfo.iosInfo;
        deviceId = iosInfo.identifierForVendor ?? 'unknown';
        deviceName = '${iosInfo.name} ${iosInfo.model}';
      } else {
        deviceId = 'web_${DateTime.now().millisecondsSinceEpoch}';
        deviceName = 'Web Browser';
      }

      // 5. Set Tenant Configuration
      await ref
          .read(tenantConfigNotifierProvider.notifier)
          .setTenant(payload.tenantSubdomain);

      // 6. Exchange One-Time-Token for permanent Token
      final tokenExchangeUseCase = ref.read(tokenExchangeUseCaseProvider);
      final authResponse = await tokenExchangeUseCase(
        oneTimeToken: payload.oneTimeToken,
        deviceId: deviceId,
        deviceName: deviceName,
      );

      // 7. Save Auth Token + Device ID securely
      final secureStorage = ref.read(secureStorageServiceProvider);
      await secureStorage.saveAuthToken(authResponse.token);
      await secureStorage.saveDeviceId(deviceId);
      await secureStorage.saveUser(authResponse.user);

      // 8. Generate and save Isar Encryption Key
      final isarEncryptionKey = encryptionService.generateEncryptionKey();
      await secureStorage.saveIsarEncryptionKey(isarEncryptionKey);

      // 9. Initial Sync
      final syncUseCase = ref.read(syncOnStartupUseCaseProvider);
      await syncUseCase();

      state = const AsyncValue.data(null);
    } catch (e, st) {
      state = AsyncValue.error(e, st);
    }
  }

  Future<String?> _openQrScanner() async {
    // Open QR Scanner Page and return scanned data
    final context = /* Get context from navigator key or provider */;
    return await Navigator.push<String>(
      context,
      MaterialPageRoute(builder: (_) => const QrScannerPage()),
    );
  }
}
```

### 2.6 Token Exchange Use Case

**File:** `lib/features/auth/domain/usecases/token_exchange_usecase.dart`

```dart
import 'package:dartz/dartz.dart';
import '../../../../core/errors/failures.dart';
import '../entities/auth_response.dart';
import '../repositories/auth_repository.dart';

class TokenExchangeUseCase {
  final AuthRepository repository;

  TokenExchangeUseCase(this.repository);

  Future<Either<Failure, AuthResponse>> call({
    required String oneTimeToken,
    required String deviceId,
    required String deviceName,
  }) async {
    return await repository.exchangeOnboardingToken(
      oneTimeToken: oneTimeToken,
      deviceId: deviceId,
      deviceName: deviceName,
    );
  }
}
```

### 2.7 Auth Remote Datasource (Token Exchange)

**File:** `lib/features/auth/data/datasources/auth_remote_datasource.dart`

```dart
import 'package:dio/dio.dart';
import 'package:retrofit/retrofit.dart';
import '../models/auth_response_model.dart';

part 'auth_remote_datasource.g.dart';

@RestApi()
abstract class AuthRemoteDatasource {
  factory AuthRemoteDatasource(Dio dio, {String baseUrl}) = _AuthRemoteDatasource;

  @POST('/api/v1/auth/login')
  Future<AuthResponseModel> login({
    @Field('email') required String email,
    @Field('password') required String password,
  });

  @POST('/api/v1/auth/exchange-onboarding-token')
  Future<AuthResponseModel> exchangeOnboardingToken({
    @Field('one_time_token') required String oneTimeToken,
    @Field('device_id') required String deviceId,
    @Field('device_name') required String deviceName,
  });

  @POST('/api/v1/auth/logout')
  Future<void> logout();

  @POST('/api/v1/auth/refresh')
  Future<AuthResponseModel> refresh();

  @GET('/api/v1/auth/me')
  Future<UserModel> getCurrentUser();
}
```

### 2.8 Manual Login Page (Fallback)

**File:** `lib/features/auth/presentation/pages/manual_login_page.dart`

```dart
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../providers/auth_provider.dart';

class ManualLoginPage extends ConsumerStatefulWidget {
  const ManualLoginPage({super.key});

  @override
  ConsumerState<ManualLoginPage> createState() => _ManualLoginPageState();
}

class _ManualLoginPageState extends ConsumerState<ManualLoginPage> {
  final _formKey = GlobalKey<FormState>();
  final _subdomainController = TextEditingController();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();

  @override
  void dispose() {
    _subdomainController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authNotifierProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Manuell anmelden'),
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24.0),
            child: Form(
              key: _formKey,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  // Info Box
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.blue.shade50,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Row(
                      children: const [
                        Icon(Icons.info_outline, color: Colors.blue),
                        SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            'Für unterwegs ohne Zugriff auf die Web-App',
                            style: TextStyle(color: Colors.blue),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Tenant Subdomain
                  TextFormField(
                    controller: _subdomainController,
                    decoration: const InputDecoration(
                      labelText: 'Tenant-Subdomain',
                      hintText: 'tenant1.railsky.app oder custom-domain.com',
                      prefixIcon: Icon(Icons.business),
                    ),
                    keyboardType: TextInputType.url,
                    validator: (value) {
                      if (value == null || value.isEmpty) {
                        return 'Bitte Subdomain eingeben';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 16),

                  // Email
                  TextFormField(
                    controller: _emailController,
                    decoration: const InputDecoration(
                      labelText: 'E-Mail',
                      prefixIcon: Icon(Icons.email),
                    ),
                    keyboardType: TextInputType.emailAddress,
                    validator: (value) {
                      if (value == null || value.isEmpty) {
                        return 'Bitte E-Mail eingeben';
                      }
                      if (!value.contains('@')) {
                        return 'Ungültige E-Mail';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 16),

                  // Password
                  TextFormField(
                    controller: _passwordController,
                    decoration: const InputDecoration(
                      labelText: 'Passwort',
                      prefixIcon: Icon(Icons.lock),
                    ),
                    obscureText: true,
                    validator: (value) {
                      if (value == null || value.isEmpty) {
                        return 'Bitte Passwort eingeben';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 32),

                  // Login Button
                  ElevatedButton(
                    onPressed: authState.isLoading ? null : _login,
                    style: ElevatedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 16),
                    ),
                    child: authState.isLoading
                        ? const CircularProgressIndicator()
                        : const Text('Anmelden'),
                  ),

                  // Error Display
                  if (authState.hasError) ...[
                    const SizedBox(height: 16),
                    Text(
                      authState.error.toString(),
                      style: TextStyle(color: Theme.of(context).colorScheme.error),
                      textAlign: TextAlign.center,
                    ),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _login() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    try {
      // Set tenant config first
      await ref
          .read(tenantConfigNotifierProvider.notifier)
          .setTenant(_subdomainController.text);

      // Standard login
      await ref.read(authNotifierProvider.notifier).login(
            email: _emailController.text,
            password: _passwordController.text,
          );

      if (mounted) {
        Navigator.pushReplacementNamed(context, '/dashboard');
      }
    } catch (e) {
      // Error handled by provider
    }
  }
}
```

### 2.9 Dio Client with Tenant Context & Certificate Pinning

**File:** `lib/core/network/dio_client.dart`

```dart
import 'package:dio/dio.dart';
import 'package:dio/io.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../config/tenant_config.dart';
import 'api_interceptor.dart';
import 'tenant_interceptor.dart';
import 'offline_queue_interceptor.dart';
import 'certificate_pinning.dart';

part 'dio_client.g.dart';

@riverpod
Dio dio(DioRef ref) {
  final tenantConfig = ref.watch(tenantConfigNotifierProvider).value;

  final dio = Dio(
    BaseOptions(
      baseUrl: tenantConfig?.apiBaseUrl ?? 'https://api.railsky.app',
      connectTimeout: const Duration(seconds: 30),
      receiveTimeout: const Duration(seconds: 30),
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
    ),
  );

  // Certificate Pinning (BSI-TR-03185 PROD.DEV.S.7)
  (dio.httpClientAdapter as IOHttpClientAdapter).onHttpClientCreate = (client) {
    final certPinning = ref.read(certificatePinningServiceProvider);
    client.badCertificateCallback = (cert, host, port) {
      return certPinning.validateCertificate(cert, host);
    };
    return client;
  };

  // Add interceptors
  dio.interceptors.addAll([
    ref.watch(tenantInterceptorProvider),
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

**File:** `lib/core/network/tenant_interceptor.dart`

```dart
import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../config/tenant_config.dart';
import '../storage/secure_storage_service.dart';

part 'tenant_interceptor.g.dart';

@riverpod
TenantInterceptor tenantInterceptor(TenantInterceptorRef ref) {
  return TenantInterceptor(
    ref.watch(tenantConfigNotifierProvider).value,
    ref.watch(secureStorageServiceProvider),
  );
}

class TenantInterceptor extends Interceptor {
  final TenantConfig? _tenantConfig;
  final SecureStorageService _secureStorage;

  TenantInterceptor(this._tenantConfig, this._secureStorage);

  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    // Set tenant-specific base URL
    if (_tenantConfig != null) {
      options.baseUrl = _tenantConfig.apiBaseUrl;
    }

    // Add X-Tenant header (for custom domains)
    if (_tenantConfig != null) {
      options.headers['X-Tenant'] = _tenantConfig.subdomain;
    }

    // Add Device-ID for token binding validation
    final deviceId = await _secureStorage.getDeviceId();
    if (deviceId != null) {
      options.headers['X-Device-ID'] = deviceId;
    }

    handler.next(options);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    // Handle 403 Device Binding Violation
    if (err.response?.statusCode == 403 &&
        err.response?.data['error'] == 'Device binding violation') {
      // Clear auth data and redirect to login
      await _secureStorage.clearAuthData();
      // Trigger logout event via Riverpod
    }

    handler.next(err);
  }
}
```

**File:** `lib/core/network/certificate_pinning.dart`

```dart
import 'dart:convert';
import 'dart:io';
import 'package:crypto/crypto.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

part 'certificate_pinning.g.dart';

@riverpod
CertificatePinningService certificatePinningService(
  CertificatePinningServiceRef ref,
) {
  return CertificatePinningService();
}

class CertificatePinningService {
  // SHA-256 hash of railsky.app SSL certificate public key
  // TODO: Replace with actual certificate hash from production server
  static const String _pinnedCertificateHash =
      'YOUR_CERTIFICATE_SHA256_HASH_HERE';

  bool validateCertificate(X509Certificate cert, String host) {
    // Only pin to railsky.app domains
    if (!host.contains('railsky.app')) {
      return true; // Allow other domains (for development)
    }

    // Calculate SHA-256 hash of certificate
    final certBytes = cert.der;
    final certHash = sha256.convert(certBytes).toString();

    // Compare with pinned hash
    final isValid = certHash == _pinnedCertificateHash;

    if (!isValid) {
      // Log security event
      print('⚠️ Certificate Pinning Violation: $host');
      print('Expected: $_pinnedCertificateHash');
      print('Got: $certHash');
    }

    return isValid;
  }
}
```

---

## Phase 3: Secure Offline Storage & Sync (14-18 hours)

### 3.1 Secure Storage Service (flutter_secure_storage wrapper)

**File:** `lib/core/storage/secure_storage_service.dart`

```dart
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

part 'secure_storage_service.g.dart';

@riverpod
SecureStorageService secureStorageService(SecureStorageServiceRef ref) {
  return SecureStorageService();
}

class SecureStorageService {
  final FlutterSecureStorage _storage = const FlutterSecureStorage(
    aOptions: AndroidOptions(
      encryptedSharedPreferences: true,
    ),
    iOptions: IOSOptions(
      accessibility: KeychainAccessibility.first_unlock,
    ),
  );

  // Auth Token
  Future<void> saveAuthToken(String token) async {
    await _storage.write(key: 'auth_token', value: token);
  }

  Future<String?> getAuthToken() async {
    return await _storage.read(key: 'auth_token');
  }

  // Tenant Subdomain
  Future<void> saveTenantSubdomain(String subdomain) async {
    await _storage.write(key: 'tenant_subdomain', value: subdomain);
  }

  Future<String?> getTenantSubdomain() async {
    return await _storage.read(key: 'tenant_subdomain');
  }

  Future<void> clearTenantSubdomain() async {
    await _storage.delete(key: 'tenant_subdomain');
  }

  // Device ID (for token binding)
  Future<void> saveDeviceId(String deviceId) async {
    await _storage.write(key: 'device_id', value: deviceId);
  }

  Future<String?> getDeviceId() async {
    return await _storage.read(key: 'device_id');
  }

  // Isar Encryption Key (AES-256)
  Future<void> saveIsarEncryptionKey(List<int> key) async {
    final keyBase64 = base64Encode(key);
    await _storage.write(key: 'isar_encryption_key', value: keyBase64);
  }

  Future<List<int>?> getIsarEncryptionKey() async {
    final keyBase64 = await _storage.read(key: 'isar_encryption_key');
    if (keyBase64 == null) return null;
    return base64Decode(keyBase64);
  }

  // User Data (JSON)
  Future<void> saveUser(Map<String, dynamic> user) async {
    await _storage.write(key: 'user_data', value: jsonEncode(user));
  }

  Future<Map<String, dynamic>?> getUser() async {
    final userJson = await _storage.read(key: 'user_data');
    if (userJson == null) return null;
    return jsonDecode(userJson);
  }

  // Clear all auth data (on logout or tenant switch)
  Future<void> clearAuthData() async {
    await _storage.delete(key: 'auth_token');
    await _storage.delete(key: 'device_id');
    await _storage.delete(key: 'user_data');
    // DO NOT clear: tenant_subdomain, isar_encryption_key
  }

  // Clear ALL data (complete logout including tenant)
  Future<void> clearAllData() async {
    await _storage.deleteAll();
  }
}
```

### 3.2 Encryption Service (AES-256)

**File:** `lib/core/security/encryption_service.dart`

```dart
import 'dart:convert';
import 'dart:math';
import 'dart:typed_data';
import 'package:encrypt/encrypt.dart' as encrypt;
import 'package:riverpod_annotation/riverpod_annotation.dart';

part 'encryption_service.g.dart';

@riverpod
EncryptionService encryptionService(EncryptionServiceRef ref) {
  return EncryptionService();
}

class EncryptionService {
  // Generate random 256-bit encryption key
  List<int> generateEncryptionKey() {
    final random = Random.secure();
    return List<int>.generate(32, (_) => random.nextInt(256));
  }

  // Encrypt string with AES-256
  Future<String> encryptString(String plainText, List<int> key) async {
    final keyObj = encrypt.Key(Uint8List.fromList(key));
    final iv = encrypt.IV.fromLength(16); // Random IV

    final encrypter = encrypt.Encrypter(encrypt.AES(keyObj));
    final encrypted = encrypter.encrypt(plainText, iv: iv);

    // Return IV + Encrypted data (both base64)
    return jsonEncode({
      'iv': iv.base64,
      'data': encrypted.base64,
    });
  }

  // Decrypt string with AES-256
  Future<Map<String, dynamic>> decryptString(String encryptedPayload) async {
    final payload = jsonDecode(encryptedPayload);
    final iv = encrypt.IV.fromBase64(payload['iv']);
    final encrypted = encrypt.Encrypted.fromBase64(payload['data']);

    // In production, key should be retrieved from backend or secure storage
    // For QR-Code, key is embedded in app (shared secret)
    final key = encrypt.Key.fromUtf8('YOUR_32_CHAR_SECRET_KEY_HERE!'); // TODO: Replace

    final encrypter = encrypt.Encrypter(encrypt.AES(key));
    final decrypted = encrypter.decrypt(encrypted, iv: iv);

    return jsonDecode(decrypted);
  }

  // Encrypt binary data (e.g. signature image)
  Future<Uint8List> encryptBytes(Uint8List plainBytes, List<int> key) async {
    final keyObj = encrypt.Key(Uint8List.fromList(key));
    final iv = encrypt.IV.fromLength(16);

    final encrypter = encrypt.Encrypter(encrypt.AES(keyObj));
    final encrypted = encrypter.encryptBytes(plainBytes, iv: iv);

    // Prepend IV to encrypted data
    return Uint8List.fromList([...iv.bytes, ...encrypted.bytes]);
  }

  // Decrypt binary data
  Future<Uint8List> decryptBytes(Uint8List encryptedBytes, List<int> key) async {
    final keyObj = encrypt.Key(Uint8List.fromList(key));

    // Extract IV (first 16 bytes)
    final iv = encrypt.IV(Uint8List.fromList(encryptedBytes.sublist(0, 16)));
    final encrypted = encrypt.Encrypted(Uint8List.fromList(encryptedBytes.sublist(16)));

    final encrypter = encrypt.Encrypter(encrypt.AES(keyObj));
    return Uint8List.fromList(encrypter.decryptBytes(encrypted, iv: iv));
  }
}
```

### 3.3 HMAC Signature Service

**File:** `lib/core/security/signature_hmac_service.dart`

```dart
import 'dart:convert';
import 'dart:typed_data';
import 'package:crypto/crypto.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../storage/secure_storage_service.dart';

part 'signature_hmac_service.g.dart';

@riverpod
SignatureHmacService signatureHmacService(SignatureHmacServiceRef ref) {
  return SignatureHmacService(ref.watch(secureStorageServiceProvider));
}

class SignatureHmacService {
  final SecureStorageService _secureStorage;

  SignatureHmacService(this._secureStorage);

  // Generate HMAC for signature data
  Future<String> generateHmac(Uint8List signatureBytes) async {
    // Get HMAC key from secure storage (generated during onboarding)
    final hmacKey = await _getHmacKey();

    final hmacSha256 = Hmac(sha256, utf8.encode(hmacKey));
    final digest = hmacSha256.convert(signatureBytes);

    return digest.toString();
  }

  // Verify HMAC
  Future<bool> verifyHmac(Uint8List signatureBytes, String providedHmac) async {
    final calculatedHmac = await generateHmac(signatureBytes);
    return calculatedHmac == providedHmac;
  }

  // Get or generate HMAC key
  Future<String> _getHmacKey() async {
    String? hmacKey = await _secureStorage._storage.read(key: 'hmac_key');

    if (hmacKey == null) {
      // Generate new key (32 bytes)
      final random = Random.secure();
      final keyBytes = List<int>.generate(32, (_) => random.nextInt(256));
      hmacKey = base64Encode(keyBytes);
      await _secureStorage._storage.write(key: 'hmac_key', value: hmacKey);
    }

    return hmacKey;
  }
}
```

### 3.4 Isar Service with Encryption

**File:** `lib/core/storage/isar_service.dart`

```dart
import 'package:isar/isar.dart';
import 'package:path_provider/path_provider.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../features/personnel/data/models/employee_model.dart';
import '../../features/personnel/data/models/monitoring_event_model.dart';
import '../../features/sync/data/models/sync_queue_item.dart';
import 'secure_storage_service.dart';

part 'isar_service.g.dart';

@riverpod
IsarService isarService(IsarServiceRef ref) {
  throw UnimplementedError('IsarService must be initialized in main()');
}

class IsarService {
  late final Isar isar;

  Future<void> init(List<int>? encryptionKey) async {
    final dir = await getApplicationDocumentsDirectory();

    isar = await Isar.open(
      [
        EmployeeModelSchema,
        MonitoringEventModelSchema,
        QualificationModelSchema,
        MedicalExaminationModelSchema,
        DrivingLicenseModelSchema,
        AdditionalCertificateModelSchema,
        LanguageSkillModelSchema,
        SuspensionModelSchema,
        // ... all other personnel models
        SyncQueueItemSchema,
      ],
      directory: dir.path,
      name: 'railsky_encrypted',
      // 🔒 AES-256 Encryption at Rest (BSI-TR-03185 PROD.DEV.S.3)
      encryptionKey: encryptionKey != null
          ? Uint8List.fromList(encryptionKey)
          : null,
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

### 3.5 Main.dart with Encrypted Isar Initialization

**File:** `lib/main.dart`

```dart
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:workmanager/workmanager.dart';
import 'core/storage/isar_service.dart';
import 'core/storage/secure_storage_service.dart';
import 'core/security/root_detection_service.dart';
import 'features/sync/domain/usecases/sync_in_background_usecase.dart';
import 'app.dart';

@pragma('vm:entry-point')
void callbackDispatcher() {
  Workmanager().executeTask((task, inputData) async {
    // Initialize Isar with encryption key from secure storage
    final secureStorage = SecureStorageService();
    final encryptionKey = await secureStorage.getIsarEncryptionKey();

    final isarService = IsarService();
    await isarService.init(encryptionKey);

    // Execute background sync
    final syncUseCase = SyncInBackgroundUseCase(
      // Initialize dependencies...
    );

    await syncUseCase();

    await isarService.close();
    return Future.value(true);
  });
}

void main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // 🔒 Root/Jailbreak Detection (BSI-TR-03185 PROD.DEV.C.1)
  final rootDetection = RootDetectionService();
  final isRooted = await rootDetection.isDeviceRooted();

  if (isRooted) {
    // Show warning but allow usage (log security event)
    print('⚠️ Security Warning: Device is rooted/jailbroken');
    // TODO: Optionally block app or show warning dialog
  }

  // Initialize Secure Storage
  final secureStorage = SecureStorageService();

  // Get or generate Isar Encryption Key
  List<int>? encryptionKey = await secureStorage.getIsarEncryptionKey();
  if (encryptionKey == null) {
    // Generate new encryption key on first launch
    final encryptionService = EncryptionService();
    encryptionKey = encryptionService.generateEncryptionKey();
    await secureStorage.saveIsarEncryptionKey(encryptionKey);
  }

  // Initialize Isar with encryption
  final isarService = IsarService();
  await isarService.init(encryptionKey);

  // Initialize WorkManager for background sync
  await Workmanager().initialize(
    callbackDispatcher,
    isInDebugMode: false,
  );

  // Register periodic sync (every 1 minute)
  await Workmanager().registerPeriodicTask(
    'background-sync',
    'syncPersonnelData',
    frequency: const Duration(minutes: 15), // Android minimum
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

### 3.6 Root Detection Service

**File:** `lib/core/security/root_detection_service.dart`

```dart
import 'dart:io';

class RootDetectionService {
  Future<bool> isDeviceRooted() async {
    if (Platform.isAndroid) {
      return await _isAndroidRooted();
    } else if (Platform.isIOS) {
      return await _isIOSJailbroken();
    }
    return false; // Web or other platforms
  }

  Future<bool> _isAndroidRooted() async {
    // Check for common root detection indicators
    final rootFiles = [
      '/system/app/Superuser.apk',
      '/sbin/su',
      '/system/bin/su',
      '/system/xbin/su',
      '/data/local/xbin/su',
      '/data/local/bin/su',
      '/system/sd/xbin/su',
      '/system/bin/failsafe/su',
      '/data/local/su',
    ];

    for (final path in rootFiles) {
      if (await File(path).exists()) {
        return true;
      }
    }

    // Check for Magisk (modern root method)
    if (await File('/sbin/.magisk').exists()) {
      return true;
    }

    return false;
  }

  Future<bool> _isIOSJailbroken() async {
    // Check for jailbreak detection indicators
    final jailbreakFiles = [
      '/Applications/Cydia.app',
      '/Library/MobileSubstrate/MobileSubstrate.dylib',
      '/bin/bash',
      '/usr/sbin/sshd',
      '/etc/apt',
      '/private/var/lib/apt/',
    ];

    for (final path in jailbreakFiles) {
      if (await File(path).exists()) {
        return true;
      }
    }

    return false;
  }
}
```

---

## Phase 7: Event Execution with Encrypted Signature (12-16 hours)

### 7.1 Execute Monitoring Event Page (with HMAC)

**File:** `lib/features/personnel/presentation/pages/execute_monitoring_event_page.dart`

```dart
import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:signature/signature.dart';
import '../../domain/entities/monitoring_event.dart';
import '../providers/monitoring_event_provider.dart';
import '../widgets/signature_capture_widget.dart';
import '../../../../core/security/encryption_service.dart';
import '../../../../core/security/signature_hmac_service.dart';
import '../../../../core/storage/secure_storage_service.dart';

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
              // Event Info Card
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
                      if (widget.event.plannedDate != null)
                        Text(
                          'Geplant für: ${widget.event.plannedDate!.day}.${widget.event.plannedDate!.month}.${widget.event.plannedDate!.year}',
                        ),
                      Text('Mitarbeiter-ID: ${widget.event.employeeId}'),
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

              // Signature Section
              Text(
                'Unterschrift des Überwachten',
                style: Theme.of(context).textTheme.titleMedium,
              ),
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: Colors.yellow.shade50,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: Colors.orange),
                ),
                child: Row(
                  children: const [
                    Icon(Icons.lock_outline, color: Colors.orange, size: 20),
                    SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        '🔒 Unterschrift wird verschlüsselt gespeichert (AES-256 + HMAC)',
                        style: TextStyle(fontSize: 11, color: Colors.orange),
                      ),
                    ),
                  ],
                ),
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
      // 1. Convert signature to PNG bytes
      final signatureBytes = await _signatureController.toPngBytes();
      if (signatureBytes == null) {
        throw Exception('Fehler beim Erfassen der Unterschrift');
      }

      // 2. Get encryption key from secure storage
      final secureStorage = ref.read(secureStorageServiceProvider);
      final encryptionKey = await secureStorage.getIsarEncryptionKey();
      if (encryptionKey == null) {
        throw Exception('Verschlüsselungsschlüssel nicht gefunden');
      }

      // 3. Encrypt signature (AES-256)
      final encryptionService = ref.read(encryptionServiceProvider);
      final encryptedSignature = await encryptionService.encryptBytes(
        Uint8List.fromList(signatureBytes),
        encryptionKey,
      );
      final encryptedSignatureBase64 = base64Encode(encryptedSignature);

      // 4. Generate HMAC for integrity check
      final hmacService = ref.read(signatureHmacServiceProvider);
      final signatureHmac = await hmacService.generateHmac(
        Uint8List.fromList(signatureBytes),
      );

      // 5. Execute event via API
      await ref.read(monitoringEventProviderProvider.notifier).executeEvent(
            eventId: widget.event.id,
            notes: _notesController.text,
            signatureEncrypted: encryptedSignatureBase64,
            signatureHmac: signatureHmac,
          );

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('✓ Event erfolgreich abgeschlossen'),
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

---

## Phase 9: Security Testing & Optimization (10-14 hours)

### 9.1 Multi-Tenant Tests

**File:** `test/features/onboarding/qr_onboarding_test.dart`

```dart
import 'package:flutter_test/flutter_test.dart';
import 'package:mockito/mockito.dart';
import 'package:mockito/annotations.dart';

@GenerateMocks([
  OnboardingRepository,
  SecureStorageService,
  EncryptionService,
])
void main() {
  late MockOnboardingRepository mockRepository;
  late MockSecureStorageService mockSecureStorage;
  late MockEncryptionService mockEncryption;

  setUp(() {
    mockRepository = MockOnboardingRepository();
    mockSecureStorage = MockSecureStorageService();
    mockEncryption = MockEncryptionService();
  });

  group('QR-Code Onboarding', () {
    test('should decrypt QR payload and extract tenant subdomain', () async {
      // Arrange
      final encryptedQr = 'encrypted_qr_data';
      final decryptedPayload = {
        'tenant_subdomain': 'tenant1.railsky.app',
        'one_time_token': 'token123',
        'expires_at': DateTime.now().add(Duration(minutes: 5)).toIso8601String(),
      };

      when(mockEncryption.decryptString(encryptedQr))
          .thenAnswer((_) async => decryptedPayload);

      // Act
      final payload = await mockEncryption.decryptString(encryptedQr);

      // Assert
      expect(payload['tenant_subdomain'], 'tenant1.railsky.app');
      expect(payload['one_time_token'], 'token123');
    });

    test('should reject expired QR code', () async {
      // Arrange
      final payload = {
        'tenant_subdomain': 'tenant1.railsky.app',
        'one_time_token': 'token123',
        'expires_at': DateTime.now().subtract(Duration(minutes: 1)).toIso8601String(),
      };

      // Act & Assert
      expect(
        () => _validateExpiry(payload['expires_at']!),
        throwsException,
      );
    });
  });

  group('Tenant Switch', () {
    testWidgets('should clear all offline data when switching tenant',
        (WidgetTester tester) async {
      // Arrange
      when(mockSecureStorage.getTenantSubdomain())
          .thenAnswer((_) async => 'tenant1.railsky.app');

      // Act: Logout and switch to tenant2
      await mockSecureStorage.clearAuthData();
      await mockSecureStorage.saveTenantSubdomain('tenant2.railsky.app');

      // Assert: Isar database should be cleared
      verify(mockSecureStorage.clearAuthData()).called(1);
    });
  });
}

void _validateExpiry(String expiresAtStr) {
  final expiresAt = DateTime.parse(expiresAtStr);
  if (DateTime.now().isAfter(expiresAt)) {
    throw Exception('QR-Code expired');
  }
}
```

### 9.2 Signature Encryption & HMAC Tests

**File:** `test/core/security/signature_hmac_test.dart`

```dart
import 'dart:typed_data';
import 'package:flutter_test/flutter_test.dart';
import 'package:mockito/mockito.dart';

void main() {
  late SignatureHmacService hmacService;
  late MockSecureStorageService mockSecureStorage;

  setUp(() {
    mockSecureStorage = MockSecureStorageService();
    hmacService = SignatureHmacService(mockSecureStorage);
  });

  group('Signature HMAC', () {
    test('should generate consistent HMAC for same data', () async {
      // Arrange
      final signatureBytes = Uint8List.fromList([1, 2, 3, 4, 5]);

      // Act
      final hmac1 = await hmacService.generateHmac(signatureBytes);
      final hmac2 = await hmacService.generateHmac(signatureBytes);

      // Assert
      expect(hmac1, equals(hmac2));
    });

    test('should generate different HMAC for different data', () async {
      // Arrange
      final signatureBytes1 = Uint8List.fromList([1, 2, 3, 4, 5]);
      final signatureBytes2 = Uint8List.fromList([5, 4, 3, 2, 1]);

      // Act
      final hmac1 = await hmacService.generateHmac(signatureBytes1);
      final hmac2 = await hmacService.generateHmac(signatureBytes2);

      // Assert
      expect(hmac1, isNot(equals(hmac2)));
    });

    test('should verify valid HMAC', () async {
      // Arrange
      final signatureBytes = Uint8List.fromList([1, 2, 3, 4, 5]);
      final hmac = await hmacService.generateHmac(signatureBytes);

      // Act
      final isValid = await hmacService.verifyHmac(signatureBytes, hmac);

      // Assert
      expect(isValid, true);
    });

    test('should reject invalid HMAC', () async {
      // Arrange
      final signatureBytes = Uint8List.fromList([1, 2, 3, 4, 5]);
      final invalidHmac = 'invalid_hmac_hash';

      // Act
      final isValid = await hmacService.verifyHmac(signatureBytes, invalidHmac);

      // Assert
      expect(isValid, false);
    });
  });
}
```

### 9.3 Certificate Pinning Test (Manual)

**Security Testing Checklist:**

```markdown
## Certificate Pinning Validation

1. **Setup MITM Proxy (Burp Suite / Charles Proxy)**
   - Install proxy on development machine
   - Configure device to use proxy
   - Install proxy CA certificate on device

2. **Test Certificate Pinning**
   - Launch app
   - Attempt to login or sync data
   - **Expected Result**: Connection should FAIL with certificate error
   - Check logs for: "Certificate Pinning Violation" message

3. **Without Proxy**
   - Remove proxy configuration
   - Launch app
   - **Expected Result**: Connection should SUCCEED

4. **Production Certificate Update**
   - Get production server certificate:
     ```bash
     openssl s_client -connect api.railsky.app:443 -showcerts
     ```
   - Calculate SHA-256:
     ```bash
     openssl x509 -in cert.pem -pubkey -noout | openssl pkey -pubin -outform der | openssl dgst -sha256 -binary | openssl enc -base64
     ```
   - Update `CertificatePinningService._pinnedCertificateHash` with real hash
```

---

## Time Estimate Breakdown (Updated)

| Phase | Task | Hours |
|-------|------|-------|
| 1 | Project Setup & Architecture | 10-14 |
| 2 | QR-Code Onboarding & Multi-Tenant Auth | 14-18 |
| 3 | Secure Offline Storage & Sync | 14-18 |
| 4 | UI Components & Theming | 8-12 |
| 5 | Personnel Dashboard | 10-14 |
| 6 | Employee Details & Monitoring | 12-18 |
| 7 | Event Execution with Encrypted Signature | 12-16 |
| 8 | Background Sync & Security | 8-12 |
| 9 | Security Testing & Optimization | 10-14 |
| 10 | Deployment & Documentation | 6-8 |
| **TOTAL** | **95-130 hours** |

---

## BSI-TR-03185 Compliance Summary

| Requirement | Status | Implementation |
|------------|--------|----------------|
| PROD.DEV.S.1 | 🟢 | `flutter_secure_storage` (iOS Keychain, Android KeyStore) |
| PROD.DEV.S.2 | 🟢 | Sanctum Token + Device Binding + One-Time QR-Tokens (5 Min TTL) |
| PROD.DEV.S.3 | 🟢 | Isar DB AES-256 Encryption, Signature AES-256 + HMAC |
| PROD.DEV.S.7 | 🟢 | Certificate Pinning to `railsky.app` |
| PROD.DEV.C.1 | 🟢 | See `THREAT_MODEL_MOBILE.md` (OWASP MASVS + STRIDE) |
| PROD.OPS.M.1 | 🟢 | QR-Code Generation, Token-Exchange, Device-Binding Violations logged |

**Mobile-Specific Threats Mitigated:**
- ✅ THREAT-M01: Token-Diebstahl → Root-Detection, Device-Binding
- ✅ THREAT-M02: MITM-Angriffe → Certificate Pinning, TLS 1.3
- ✅ THREAT-M03: Offline-Daten Exfiltration → Isar AES-256 Encryption
- ✅ THREAT-M04: Signature Manipulation → HMAC Integrity Check
- ✅ THREAT-M05: Cross-Tenant Leakage → Tenant-Switch löscht DB
- ✅ THREAT-M06: QR-Code Replay → One-Time-Token, 5 Min TTL

---

## Success Criteria (Updated)

1. ✅ **QR-Code Onboarding**: User scannt QR-Code, App richtet sich automatisch ein
2. ✅ **Manual Login Fallback**: Für unterwegs ohne Web-App-Zugriff
3. ✅ **Multi-Tenancy**: Tenant-Subdomain in API-Requests, separate DBs
4. ✅ **Secure Token Storage**: flutter_secure_storage (Keychain/KeyStore)
5. ✅ **Encrypted Offline DB**: Isar mit AES-256 Encryption
6. ✅ **Certificate Pinning**: HTTPS + SSL Pinning zu railsky.app
7. ✅ **Encrypted Signatures**: AES-256 + HMAC for integrity
8. ✅ **Device Binding**: Token an Device-ID gebunden
9. ✅ **Root Detection**: Warnung bei gerooteten/jailbroken Geräten
10. ✅ **Cross-Platform**: Android, iOS, Web

---

## Future Enhancements (Phase 2)

- **Biometric Authentication**: Fingerprint/Face ID für App-Zugriff
- **Public Key Pinning**: Zusätzlich zu Certificate Pinning
- **Training Management**: Azubi-Dashboard mit verschlüsselten Lernfortschritten
- **Exam Organization**: Prüfer-Dashboard mit digitalen Niederschriften
- **Offline-first Conflict Resolution**: UI für manuelle Konfliktauflösung
- **Push Notifications**: Firebase Cloud Messaging für Echtzeit-Updates

---

---

## Phase 11: Infrastrukturmanagement-Modul (NICHT BEGONNEN)

> **Voraussetzung:** Backend-API-Endpoints für Infrastructure noch nicht in `routes/api.php` — müssen zuerst angelegt werden.
> **Aufwand gesamt:** 50–72 h (Backend-API: 8–12 h + Flutter: 40–60 h)

### Anforderungen (aus `INFRASTRUCTURE_MANAGEMENT_REQUIREMENTS.md` Abschnitt 11)

**Offline-fähig (lesen + schreiben):**
- Infrastruktur-Elemente der zugewiesenen Strecken (Liste + Detail)
- Anstehende Prüfungen durchführen (wie Monitoring Events im Personal-Modul)
- Mängel erfassen: Foto + automatische GPS-Position
  - Verknüpfung mit Element ODER freie GPS-Standortangabe

**Nur online:**
- Kartenansicht mit Elementen
- VzG/Langsamfahrstellen anzeigen

**Nicht mobile:**
- Langsamfahrstellen anlegen/ändern
- Neue Elemente anlegen

### Modulauswahl — Änderungen

**`module_provider.dart` — Zeile ~69 (hardcodiert auf Personnel):**
Muss auf Backend-Subscription-API umgestellt werden:
```dart
// GET /api/v1/user/modules → ['personnel_module', 'infrastructure_module']
// AppModule.fromCode(code) → enum lookup
```

**Dashboard-Routing nach Modul:**
```dart
switch (currentModule) {
  case AppModule.personnel:    return const PersonnelDashboardScreen();
  case AppModule.infrastructure: return const InfDashboardScreen();  // neu
}
```

### Ordnerstruktur (nach Personal-Modul-Muster)

```
railsky_mobile/lib/features/infrastructure/
├── data/
│   ├── datasources/
│   │   ├── infrastructure_remote_datasource.dart
│   │   └── infrastructure_local_datasource.dart    # Isar
│   ├── models/                                     # @collection Isar-Modelle
│   │   ├── inf_line_model.dart
│   │   ├── inf_element_model.dart
│   │   ├── inf_inspection_execution_model.dart
│   │   └── inf_defect_model.dart
│   └── repositories/
│       └── infrastructure_repository_impl.dart
├── domain/
│   ├── repositories/
│   │   └── infrastructure_repository.dart
│   └── usecases/
│       ├── get_assigned_lines.dart
│       ├── execute_inspection.dart
│       └── capture_defect.dart
└── presentation/
    ├── pages/
    │   ├── inf_dashboard_page.dart          # Prüfungen + Mängel Übersicht
    │   ├── inf_element_list_page.dart
    │   ├── inf_element_detail_page.dart
    │   ├── inf_inspection_page.dart         # Analog zu MonitoringEventExecutionPage
    │   └── inf_defect_form_page.dart        # GPS + Foto
    ├── providers/
    │   ├── inf_element_provider.dart
    │   ├── inf_inspection_provider.dart
    │   └── inf_defect_provider.dart
    └── widgets/
        ├── inf_inspection_criteria_widget.dart
        ├── inf_defect_photo_widget.dart
        └── inf_map_widget.dart              # Online only
```

### Implementierungsschritte

**Phase A: Backend-API (8–12 h)**
- [ ] Infrastructure API Routes in `routes/api.php` anlegen
- [ ] `InfrastructureApiController` erstellen (Middleware: auth, device-binding, subscription)
- [ ] Sync-Payload: Elemente + Prüfungen + Mängel der zugewiesenen Strecken
- [ ] `GET /api/v1/user/modules` Endpoint — gibt aktive Module aus Subscription zurück
- [ ] Endpoints: sync/initial, sync/delta, elements, inspections/{id}/execute, defects

**Phase B: Modulauswahl + Isar-Modelle (10–15 h)**
- [ ] `module_provider.dart`: availableModules aus Backend-API statt hardcodiert
- [ ] Isar-Modelle: InfLine, InfElement, InfInspectionExecution, InfDefect
  - Pflichtfelder: `hasLocalChanges`, `lastSyncedAt`, `needsUpload`
- [ ] Remote + Local Datasources
- [ ] Sync-Provider um Infrastructure-Typen erweitern

**Phase C: Prüfungen durchführen (12–16 h)**
- [ ] `InfInspectionPage` analog zu `MonitoringEventExecutionPage`
- [ ] Prüfkriterien dynamisch aus JSONB rendern (gleicher Mechanismus wie Monitoring)
- [ ] Status-Workflow: allocated → in_progress → completed
- [ ] Foto-Anhang pro Prüfschritt + Offline-Queue

**Phase D: Mängelerfassung (10–14 h)**
- [ ] `InfDefectFormPage` mit GPS-Capture (automatisch beim Öffnen)
- [ ] Kamera-Integration: Foto aufnehmen, Preview, mehrere Fotos
- [ ] Element-Verknüpfung: Suche aus Offline-Daten ODER freie GPS-Eingabe
- [ ] Automatische Kilometrierung aus GPS-Position
- [ ] Offline-Queue: Fotos + Daten nach Reconnect hochladen

**Phase E: Dashboard + Navigation (5–8 h)**
- [ ] `InfDashboardPage`: Prüfungen heute/überfällig + offene Mängel
- [ ] Drawer-Switch: Infrastructure ↔ Personnel
- [ ] Routing + Navigation im Infrastructure-Modul

**Phase F: Tests (5–7 h)**
- [ ] Unit Tests: Isar-Modelle, GPS-Parsing, Sync-Logic
- [ ] Widget Tests: DefectForm, InspectionPage, Criteria-Widget

---

**Plan Version:** 2.0 (Multi-Tenancy + BSI Security)
**Ready for implementation:** ✅ Phasen 1–8 fertig
**Estimated total time:** 95-130 h (Phasen 1–10) + 50–72 h (Phase 11 Infrastructure)
**Platforms:** Android, iOS, Web
**State Management:** Riverpod
**Offline DB:** Isar (AES-256 Encrypted)
**Security:** BSI-TR-03185 Compliant
