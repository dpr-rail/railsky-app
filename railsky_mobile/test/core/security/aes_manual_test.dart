import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter_test/flutter_test.dart';
import 'package:pointycastle/export.dart';

void main() {
  test('Manual AES-256-CBC decryption with PointyCastle', () {
    // Backend data
    const hexKey = '172ff01825838f08762a9a67147622231515721933721c1e1a03a696f1512949';
    const ivBase64 = 'AAAAAAAAAAAAAAAAAAAAAA==';
    const dataBase64 =
        'YRG83NomIElWfXgzFdKvKYL+G7PGP9g2eXdbXEpCuNDxlYxpiRUfip43Ym36W0OUpuzpe3x60YI7UZY7TRMdv5TJmqG5zcWBgIHDHFvVp4sjjqPdDhQb2YOJpMML88SgNmEI4jZGYVaCIVqa1BZQidsEZMYyr3uIagG885fq9+qEuYSP/Ginhb4FDmA4AMNl';

    // Convert hex key to bytes
    List<int> hexToBytes(String hex) {
      final result = <int>[];
      for (var i = 0; i < hex.length; i += 2) {
        result.add(int.parse(hex.substring(i, i + 2), radix: 16));
      }
      return result;
    }

    final keyBytes = Uint8List.fromList(hexToBytes(hexKey));
    final iv = Uint8List.fromList(base64.decode(ivBase64));
    final encryptedData = Uint8List.fromList(base64.decode(dataBase64));

    print('Key length: ${keyBytes.length} bytes');
    print('IV length: ${iv.length} bytes');
    print('Encrypted data length: ${encryptedData.length} bytes');
    print('Key (hex): ${keyBytes.map((b) => b.toRadixString(16).padLeft(2, '0')).join()}');
    print('IV (hex): ${iv.map((b) => b.toRadixString(16).padLeft(2, '0')).join()}');

    try {
      // Initialize AES engine
      final cipher = PaddedBlockCipherImpl(
        PKCS7Padding(),
        CBCBlockCipher(AESEngine()),
      );

      // Initialize with key and IV
      final params = PaddedBlockCipherParameters(
        ParametersWithIV(KeyParameter(keyBytes), iv),
        null,
      );

      cipher.init(false, params); // false = decrypt mode

      // Decrypt
      final decrypted = cipher.process(encryptedData);

      final decryptedString = utf8.decode(decrypted);
      print('Decrypted successfully!');
      print('Decrypted string: $decryptedString');

      final json = jsonDecode(decryptedString);
      print('Parsed JSON: $json');

      expect(json['tenant_subdomain'], 'demo-tenant');
      expect(json['one_time_token'], 'test-token-123');
      expect(json['user_id'], 1);
    } catch (e, stackTrace) {
      print('Decryption failed: $e');
      print('Stack trace: $stackTrace');
      rethrow;
    }
  });
}
