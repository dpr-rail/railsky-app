import 'dart:typed_data';
import 'package:flutter_test/flutter_test.dart';
import 'package:mockito/mockito.dart';
import 'package:mockito/annotations.dart';
import 'package:railsky_mobile/core/security/signature_hmac_service.dart';
import 'package:railsky_mobile/core/storage/secure_storage_service.dart';

import 'signature_hmac_service_test.mocks.dart';

@GenerateMocks([SecureStorageService])
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('SignatureHmacService - BSI-TR-03185 Integrity Validation', () {
    late SignatureHmacService hmacService;
    late MockSecureStorageService mockSecureStorage;
    late String testHmacKey;

    setUp(() async {
      mockSecureStorage = MockSecureStorageService();
      hmacService = SignatureHmacService(mockSecureStorage);

      // Generate a test HMAC key for consistent mocking
      testHmacKey =
          'dGVzdF9obWFjX2tleV8xMjM0NTY3ODkwMTIzNDU2Nzg5MA=='; // Base64 encoded 32-byte key

      // Mock the secure storage behavior
      when(mockSecureStorage.getHmacKey()).thenAnswer((_) async => testHmacKey);
      when(mockSecureStorage.saveHmacKey(any)).thenAnswer((_) async => {});
    });

    test('should generate HMAC for signature data', () async {
      final signatureData = Uint8List.fromList([1, 2, 3, 4, 5]);

      final hmac = await hmacService.generateHmac(signatureData);

      expect(hmac, isNotEmpty);
      expect(hmac, isA<String>());
    });

    test('should produce consistent HMAC for same data', () async {
      final data = Uint8List.fromList([10, 20, 30, 40]);

      final hmac1 = await hmacService.generateHmac(data);
      final hmac2 = await hmacService.generateHmac(data);

      expect(
        hmac1,
        equals(hmac2),
        reason: 'HMAC should be deterministic for same input',
      );
    });

    test('should verify valid HMAC', () async {
      final signatureData = Uint8List.fromList([5, 10, 15, 20]);

      final hmac = await hmacService.generateHmac(signatureData);
      final isValid = await hmacService.verifyHmac(signatureData, hmac);

      expect(isValid, isTrue);
    });

    test('should reject tampered signature data', () async {
      final originalData = Uint8List.fromList([1, 2, 3, 4, 5]);

      final hmac = await hmacService.generateHmac(originalData);

      // Tamper the data
      final tamperedData = Uint8List.fromList([1, 2, 99, 4, 5]);
      final isValid = await hmacService.verifyHmac(tamperedData, hmac);

      expect(
        isValid,
        isFalse,
        reason: 'Tampered data should fail HMAC verification',
      );
    });

    test('should reject invalid HMAC string', () async {
      final data = Uint8List.fromList([1, 2, 3, 4]);
      const invalidHmac = 'invalid-hmac-value';

      final isValid = await hmacService.verifyHmac(data, invalidHmac);

      expect(isValid, isFalse);
    });

    test('should handle large signature data', () async {
      // Simulate 100KB signature image
      final largeData = Uint8List.fromList(
        List.generate(102400, (i) => i % 256),
      );

      final hmac = await hmacService.generateHmac(largeData);

      expect(hmac, isNotEmpty);
      expect(hmac, isA<String>());
    });

    test('should handle empty signature data', () async {
      final emptyData = Uint8List(0);

      expect(() => hmacService.generateHmac(emptyData), returnsNormally);

      final hmac = await hmacService.generateHmac(emptyData);
      expect(hmac, isNotEmpty);
    });
  });
}
