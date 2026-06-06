import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

part 'secure_storage_service.g.dart';

@Riverpod(keepAlive: true)
SecureStorageService secureStorageService(SecureStorageServiceRef ref) {
  return SecureStorageService();
}

/// Service for secure storage using iOS Keychain and Android KeyStore
///
/// BSI-TR-03185 PROD.DEV.S.1 compliant
class SecureStorageService {
  final FlutterSecureStorage _storage = const FlutterSecureStorage(
    aOptions: AndroidOptions(
      encryptedSharedPreferences: true,
    ),
    iOptions: IOSOptions(
      accessibility: KeychainAccessibility.first_unlock,
    ),
  );

  // ============================================
  // Auth Token
  // ============================================

  Future<void> saveAuthToken(String token) async {
    await _storage.write(key: 'auth_token', value: token);
  }

  Future<String?> getAuthToken() async {
    return await _storage.read(key: 'auth_token');
  }

  // ============================================
  // Tenant Configuration
  // ============================================

  /// Save tenant subdomain (for API base URL construction)
  Future<void> saveTenantSubdomain(String subdomain) async {
    await _storage.write(key: 'tenant_subdomain', value: subdomain);
  }

  Future<String?> getTenantSubdomain() async {
    return await _storage.read(key: 'tenant_subdomain');
  }

  Future<void> clearTenantSubdomain() async {
    await _storage.delete(key: 'tenant_subdomain');
  }

  /// Save tenant ID (for X-Tenant header)
  Future<void> saveTenantId(String tenantId) async {
    await _storage.write(key: 'tenant_id', value: tenantId);
  }

  Future<String?> getTenantId() async {
    return await _storage.read(key: 'tenant_id');
  }

  Future<void> clearTenantId() async {
    await _storage.delete(key: 'tenant_id');
  }

  // ============================================
  // Device ID (for token binding)
  // ============================================

  Future<void> saveDeviceId(String deviceId) async {
    await _storage.write(key: 'device_id', value: deviceId);
  }

  Future<String?> getDeviceId() async {
    return await _storage.read(key: 'device_id');
  }

  // ============================================
  // Isar Encryption Key (AES-256)
  // ============================================

  Future<void> saveIsarEncryptionKey(List<int> key) async {
    final keyBase64 = base64Encode(key);
    await _storage.write(key: 'isar_encryption_key', value: keyBase64);
  }

  Future<List<int>?> getIsarEncryptionKey() async {
    final keyBase64 = await _storage.read(key: 'isar_encryption_key');
    if (keyBase64 == null) return null;
    return base64Decode(keyBase64);
  }

  // ============================================
  // HMAC Key (for signature integrity)
  // ============================================

  Future<void> saveHmacKey(String key) async {
    await _storage.write(key: 'hmac_key', value: key);
  }

  Future<String?> getHmacKey() async {
    return await _storage.read(key: 'hmac_key');
  }

  // ============================================
  // User Data (JSON)
  // ============================================

  Future<void> saveUser(Map<String, dynamic> user) async {
    await _storage.write(key: 'user_data', value: jsonEncode(user));
  }

  Future<Map<String, dynamic>?> getUser() async {
    final userJson = await _storage.read(key: 'user_data');
    if (userJson == null) return null;
    return jsonDecode(userJson) as Map<String, dynamic>;
  }

  // ============================================
  // Clear Methods
  // ============================================

  /// Clear auth data (on logout) but keep tenant config and encryption keys
  Future<void> clearAuthData() async {
    await _storage.delete(key: 'auth_token');
    await _storage.delete(key: 'device_id');
    await _storage.delete(key: 'user_data');
    // DO NOT clear: tenant_subdomain, isar_encryption_key, hmac_key
  }

  /// Clear ALL data (complete logout including tenant switch)
  Future<void> clearAllData() async {
    await _storage.deleteAll();
  }

  // ============================================
  // Debug/Development
  // ============================================

  /// Get all stored keys (for debugging only)
  Future<Map<String, String>> getAllValues() async {
    return await _storage.readAll();
  }

  Future<void> write(String key, String value) async {
    await _storage.write(key: key, value: value);
  }

  Future<String?> read(String key) async {
    return await _storage.read(key: key);
  }

  Future<void> delete(String key) async {
    await _storage.delete(key: key);
  }
}
