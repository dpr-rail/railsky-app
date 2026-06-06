import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../storage/secure_storage_service.dart';

part 'tenant_config.freezed.dart';
part 'tenant_config.g.dart';

// Read API host from environment variables for development overrides.
// Can be set via: flutter run --dart-define=DEV_API_HOST=192.168.1.100:8000
const _devApiHost = String.fromEnvironment('DEV_API_HOST');

/// Tenant configuration for multi-tenancy support
///
/// Stores tenant subdomain and provides API base URL
@freezed
class TenantConfig with _$TenantConfig {
  const factory TenantConfig({
    required String subdomain, // 'tenant1.railsky.app' or 'custom-domain.com'
    String? customDomain,
  }) = _TenantConfig;

  factory TenantConfig.fromJson(Map<String, dynamic> json) =>
      _$TenantConfigFromJson(json);
}

/// Extension methods for TenantConfig
extension TenantConfigX on TenantConfig {
  String get apiBaseUrl {
    // Priority 1: Use environment variable for local development override.
    // This is perfect for physical device debugging.
    if (_devApiHost.isNotEmpty) {
      return 'http://$_devApiHost';
    }

    // Priority 2: Handle 'localhost' in subdomain for emulators.
    if (subdomain.contains('localhost')) {
      final uri = Uri.tryParse('http://$subdomain');
      // Default to port 8000 if not specified
      final port = (uri != null && uri.hasPort) ? ':${uri.port}' : ':8000';
      return 'http://10.0.2.2$port';
    }

    // Priority 3: Handle integer-based subdomains for emulators (legacy).
    if (int.tryParse(subdomain) != null) {
      return 'http://10.0.2.2:8000'; // Dev BaseUrl
    }

    // Fallback to production URL.
    return 'https://$subdomain'; // Prod BaseUrl
  }

  bool get isCustomDomain => customDomain != null;
}

/// Riverpod provider for tenant configuration
@Riverpod(keepAlive: true)
class TenantConfigNotifier extends _$TenantConfigNotifier {
  @override
  Future<TenantConfig?> build() async {
    // Load tenant config from secure storage on app start
    final secureStorage = ref.read(secureStorageServiceProvider);
    final subdomain = await secureStorage.getTenantSubdomain();

    if (subdomain == null) {
      return null; // No tenant configured (onboarding required)
    }

    return TenantConfig(subdomain: subdomain);
  }

  /// Set tenant configuration (called after QR-Code scan or manual login)
  Future<void> setTenant(String subdomain, {String? customDomain}) async {
    final secureStorage = ref.read(secureStorageServiceProvider);
    await secureStorage.saveTenantSubdomain(subdomain);

    state = AsyncValue.data(
      TenantConfig(
        subdomain: subdomain,
        customDomain: customDomain,
      ),
    );
  }

  /// Clear tenant configuration (logout with tenant switch)
  Future<void> clearTenant() async {
    final secureStorage = ref.read(secureStorageServiceProvider);
    await secureStorage.clearTenantSubdomain();

    state = const AsyncValue.data(null);
  }

  /// Check if tenant is configured
  bool get isTenantConfigured {
    return state.value != null;
  }

  /// Get current tenant subdomain
  String? get currentSubdomain {
    return state.value?.subdomain;
  }
}
