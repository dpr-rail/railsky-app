import 'dart:convert';
import 'dart:math';
import 'dart:typed_data';
import 'package:encrypt/encrypt.dart' as encrypt;
import 'package:pointycastle/export.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

part 'encryption_service.g.dart';

@riverpod
EncryptionService encryptionService(EncryptionServiceRef ref) {
  return EncryptionService();
}

/// Service for AES-256 encryption/decryption
///
/// BSI-TR-03185 PROD.DEV.S.3 compliant
/// Used for:
/// - QR-Code payload decryption
/// - Signature encryption
/// - Isar database encryption key generation
class EncryptionService {
  // Shared secret key for QR-Code decryption (must match backend QR_ENCRYPTION_KEY)
  // Backend location: .env → QR_ENCRYPTION_KEY
  // Must be 64 hex characters (32 bytes for AES-256)
  static const String _qrEncryptionKey = '172ff01825838f08762a9a67147622231515721933721c1e1a03a696f1512949';

  /// Convert hex string to bytes
  static List<int> _hexToBytes(String hex) {
    final result = <int>[];
    for (var i = 0; i < hex.length; i += 2) {
      result.add(int.parse(hex.substring(i, i + 2), radix: 16));
    }
    return result;
  }

  // ============================================
  // Key Generation
  // ============================================

  /// Generate random 256-bit (32-byte) encryption key
  List<int> generateEncryptionKey() {
    final random = Random.secure();
    return List<int>.generate(32, (_) => random.nextInt(256));
  }

  // ============================================
  // String Encryption/Decryption (for QR payload)
  // ============================================

  /// Encrypt string with AES-256
  /// Returns JSON with IV and encrypted data (both base64)
  Future<String> encryptString(String plainText, List<int> key) async {
    final keyObj = encrypt.Key(Uint8List.fromList(key));
    final iv = encrypt.IV.fromSecureRandom(16); // Random IV

    final encrypter = encrypt.Encrypter(encrypt.AES(keyObj));
    final encrypted = encrypter.encrypt(plainText, iv: iv);

    // Return IV + Encrypted data (both base64)
    return jsonEncode({
      'iv': iv.base64,
      'data': encrypted.base64,
    });
  }

  /// Decrypt QR-Code payload (AES-256)
  /// QR payload format: {"iv": "base64", "data": "base64"}
  Future<Map<String, dynamic>> decryptQrPayload(String encryptedPayload) async {
    try {
      final payload = jsonDecode(encryptedPayload) as Map<String, dynamic>;
      final ivBytes = base64Decode(payload['iv'] as String);
      final encryptedData = base64Decode(payload['data'] as String);

      // Use shared secret key (embedded in app, same as backend)
      // Convert hex string to bytes (64 hex chars = 32 bytes for AES-256)
      final keyBytes = Uint8List.fromList(_hexToBytes(_qrEncryptionKey));
      final iv = Uint8List.fromList(ivBytes);

      // Use PointyCastle directly (encrypt package has compatibility issues with OpenSSL)
      final cipher = PaddedBlockCipherImpl(
        PKCS7Padding(),
        CBCBlockCipher(AESEngine()),
      );

      final params = PaddedBlockCipherParameters(
        ParametersWithIV(KeyParameter(keyBytes), iv),
        null,
      );

      cipher.init(false, params); // false = decrypt mode

      // Decrypt
      final decrypted = cipher.process(Uint8List.fromList(encryptedData));
      final decryptedString = utf8.decode(decrypted);

      return jsonDecode(decryptedString) as Map<String, dynamic>;
    } catch (e) {
      throw EncryptionException('Failed to decrypt QR payload: $e');
    }
  }

  // ============================================
  // Binary Data Encryption/Decryption (for signatures)
  // ============================================

  /// Encrypt binary data (e.g. signature image)
  /// IV is prepended to encrypted data
  Future<Uint8List> encryptBytes(Uint8List plainBytes, List<int> key) async {
    final keyObj = encrypt.Key(Uint8List.fromList(key));
    final iv = encrypt.IV.fromSecureRandom(16);

    final encrypter = encrypt.Encrypter(encrypt.AES(keyObj));
    final encrypted = encrypter.encryptBytes(plainBytes, iv: iv);

    // Prepend IV to encrypted data
    return Uint8List.fromList([...iv.bytes, ...encrypted.bytes]);
  }

  /// Decrypt binary data
  /// Expects IV as first 16 bytes
  Future<Uint8List> decryptBytes(Uint8List encryptedBytes, List<int> key) async {
    if (encryptedBytes.length < 16) {
      throw EncryptionException('Encrypted data too short (missing IV)');
    }

    final keyObj = encrypt.Key(Uint8List.fromList(key));

    // Extract IV (first 16 bytes)
    final iv = encrypt.IV(Uint8List.fromList(encryptedBytes.sublist(0, 16)));
    final encrypted = encrypt.Encrypted(Uint8List.fromList(encryptedBytes.sublist(16)));

    final encrypter = encrypt.Encrypter(encrypt.AES(keyObj));
    return Uint8List.fromList(encrypter.decryptBytes(encrypted, iv: iv));
  }

  // ============================================
  // Validation
  // ============================================

  /// Validate encryption key length (must be 32 bytes for AES-256)
  bool isValidKeyLength(List<int> key) {
    return key.length == 32;
  }
}

/// Custom exception for encryption errors
class EncryptionException implements Exception {
  final String message;

  EncryptionException(this.message);

  @override
  String toString() => 'EncryptionException: $message';
}
