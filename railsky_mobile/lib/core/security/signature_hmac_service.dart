import 'dart:convert';
import 'dart:math';
import 'dart:typed_data';
import 'package:crypto/crypto.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../storage/secure_storage_service.dart';

part 'signature_hmac_service.g.dart';

@riverpod
SignatureHmacService signatureHmacService(SignatureHmacServiceRef ref) {
  return SignatureHmacService(ref.watch(secureStorageServiceProvider));
}

/// Service for HMAC signature generation and verification
///
/// BSI-TR-03185 PROD.DEV.S.3 - Integrity protection for signatures
/// Prevents signature tampering in offline mode
class SignatureHmacService {
  final SecureStorageService _secureStorage;

  SignatureHmacService(this._secureStorage);

  // ============================================
  // HMAC Generation
  // ============================================

  /// Generate HMAC-SHA256 for signature data
  Future<String> generateHmac(Uint8List signatureBytes) async {
    // Get HMAC key from secure storage (generated during onboarding)
    final hmacKey = await _getOrGenerateHmacKey();

    final hmacSha256 = Hmac(sha256, utf8.encode(hmacKey));
    final digest = hmacSha256.convert(signatureBytes);

    return digest.toString();
  }

  // ============================================
  // HMAC Verification
  // ============================================

  /// Verify HMAC matches signature data
  Future<bool> verifyHmac(Uint8List signatureBytes, String providedHmac) async {
    final calculatedHmac = await generateHmac(signatureBytes);
    return calculatedHmac == providedHmac;
  }

  // ============================================
  // Key Management
  // ============================================

  /// Get existing HMAC key or generate new one
  Future<String> _getOrGenerateHmacKey() async {
    String? hmacKey = await _secureStorage.getHmacKey();

    if (hmacKey == null) {
      // Generate new key (32 bytes)
      final random = Random.secure();
      final keyBytes = List<int>.generate(32, (_) => random.nextInt(256));
      hmacKey = base64Encode(keyBytes);
      await _secureStorage.saveHmacKey(hmacKey);
    }

    return hmacKey;
  }

  /// Regenerate HMAC key (e.g., after tenant switch)
  Future<void> regenerateHmacKey() async {
    final random = Random.secure();
    final keyBytes = List<int>.generate(32, (_) => random.nextInt(256));
    final hmacKey = base64Encode(keyBytes);
    await _secureStorage.saveHmacKey(hmacKey);
  }
}
