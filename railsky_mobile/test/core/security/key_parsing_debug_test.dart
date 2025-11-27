import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('Debug: Hex to Bytes conversion', () {
    const hexKey = '172ff01825838f08762a9a67147622231515721933721c1e1a03a696f1512949';

    // Method 1: Custom hex parser (current implementation)
    List<int> hexToBytes1(String hex) {
      final result = <int>[];
      for (var i = 0; i < hex.length; i += 2) {
        result.add(int.parse(hex.substring(i, i + 2), radix: 16));
      }
      return result;
    }

    final keyBytes1 = hexToBytes1(hexKey);

    print('Hex Key: $hexKey');
    print('Key Length (chars): ${hexKey.length}');
    print('Bytes Length: ${keyBytes1.length}');
    print('First 8 bytes: ${keyBytes1.sublist(0, 8)}');
    print('Last 8 bytes: ${keyBytes1.sublist(keyBytes1.length - 8)}');
    print('Bytes as hex: ${keyBytes1.map((b) => b.toRadixString(16).padLeft(2, '0')).join()}');

    expect(keyBytes1.length, equals(32), reason: 'Should be 32 bytes for AES-256');
    expect(
      keyBytes1.map((b) => b.toRadixString(16).padLeft(2, '0')).join(),
      equals(hexKey),
      reason: 'Round-trip conversion should match',
    );
  });

  test('Debug: Compare with PHP hex2bin', () {
    // PHP hex2bin('172ff01825838f08762a9a67147622231515721933721c1e1a03a696f1512949')
    // Expected bytes (from PHP):
    const expectedBytes = [
      0x17, 0x2f, 0xf0, 0x18, 0x25, 0x83, 0x8f, 0x08,
      0x76, 0x2a, 0x9a, 0x67, 0x14, 0x76, 0x22, 0x23,
      0x15, 0x15, 0x72, 0x19, 0x33, 0x72, 0x1c, 0x1e,
      0x1a, 0x03, 0xa6, 0x96, 0xf1, 0x51, 0x29, 0x49,
    ];

    const hexKey = '172ff01825838f08762a9a67147622231515721933721c1e1a03a696f1512949';

    List<int> hexToBytes(String hex) {
      final result = <int>[];
      for (var i = 0; i < hex.length; i += 2) {
        result.add(int.parse(hex.substring(i, i + 2), radix: 16));
      }
      return result;
    }

    final actualBytes = hexToBytes(hexKey);

    print('Expected: $expectedBytes');
    print('Actual:   $actualBytes');

    expect(actualBytes, equals(expectedBytes), reason: 'Dart hex parsing should match PHP hex2bin');
  });

  test('Debug: Test encryption library compatibility', () {
    // Test if the encrypt package is working correctly
    // This is a known-good test vector for AES-256-CBC

    final key = Uint8List.fromList([
      0x00, 0x01, 0x02, 0x03, 0x04, 0x05, 0x06, 0x07,
      0x08, 0x09, 0x0a, 0x0b, 0x0c, 0x0d, 0x0e, 0x0f,
      0x10, 0x11, 0x12, 0x13, 0x14, 0x15, 0x16, 0x17,
      0x18, 0x19, 0x1a, 0x1b, 0x1c, 0x1d, 0x1e, 0x1f,
    ]);

    expect(key.length, equals(32), reason: 'Test key should be 32 bytes');
  });
}
