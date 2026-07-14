# QR-Code Encryption Fix - Dokumentation

## Problem

Beim QR-Code Scanning in der Flutter App trat folgender Fehler auf:
```
EncryptionException: Failed to decrypt Payload Format Exception
Unexpected Character (at character 1)
```

Zusätzlich: "Invalid or corrupt pad block" - deutet auf Padding-Probleme bei AES-Verschlüsselung hin.

## Root Cause Analyse

### Problem 1: Inkompatible Verschlüsselungsformate

**Backend (Laravel)** verwendete:
```php
Crypt::encryptString(json_encode($payload));
```
- Laravel-spezifisches Format
- Nicht kompatibel mit Standard-AES-Implementierungen

**Flutter App** erwartete:
```json
{"iv": "base64", "data": "base64"}
```
- Standard AES-256-CBC Format
- IV und verschlüsselte Daten als separate Base64-Strings

### Problem 2: Falsche Key-Länge

**Ursprünglicher Key**: `83f2351d2e286cfd0358c0749480ac2b`
- 32 Hex-Zeichen = **16 Bytes** = AES-128
- Backend deklarierte aber "AES-256-CBC"

**Für AES-256 benötigt**:
- 32 Bytes = **64 Hex-Zeichen**

### Problem 3: Falsches Key-Parsing in Flutter

Flutter Code:
```dart
final key = encrypt.Key.fromUtf8(_qrEncryptionKey);
```

Problem:
- Key war ein Hex-String (`83f2351d...`)
- `fromUtf8()` interpretierte ihn als UTF-8 Text (32 Bytes)
- Korrekt wäre: Hex → Bytes konvertieren (16 Bytes für AES-128, 32 Bytes für AES-256)

## Lösung

### 1. Backend: Neue QrEncryption Helper-Klasse

**Datei**: `src/app/Helpers/QrEncryption.php`

```php
class QrEncryption
{
    public static function encrypt(array $payload): string
    {
        $key = config('app.qr_encryption_key'); // 64 hex chars
        $keyBytes = hex2bin($key); // Convert to 32 bytes
        $iv = random_bytes(16);

        $plainText = json_encode($payload);
        $encrypted = openssl_encrypt(
            $plainText,
            'AES-256-CBC',
            $keyBytes,
            OPENSSL_RAW_DATA,
            $iv
        );

        return json_encode([
            'iv' => base64_encode($iv),
            'data' => base64_encode($encrypted),
        ]);
    }

    public static function decrypt(string $encryptedPayload): array
    {
        $key = config('app.qr_encryption_key');
        $keyBytes = hex2bin($key);

        $payload = json_decode($encryptedPayload, true);
        $iv = base64_decode($payload['iv']);
        $encrypted = base64_decode($payload['data']);

        $decrypted = openssl_decrypt(
            $encrypted,
            'AES-256-CBC',
            $keyBytes,
            OPENSSL_RAW_DATA,
            $iv
        );

        return json_decode($decrypted, true);
    }
}
```

**Verwendung**:
```php
// In MobileAppSetup.php
$encryptedPayload = QrEncryption::encrypt($payload);
```

### 2. Environment Variable

**`.env`**:
```bash
# Must be 64 hex characters (32 bytes for AES-256)
QR_ENCRYPTION_KEY=172ff01825838f08762a9a67147622231515721933721c1e1a03a696f1512949
```

**Key generieren**:
```bash
php -r "echo bin2hex(random_bytes(32));"
```

### 3. Flutter: Key-Parsing korrigiert

**Datei**: `railsky_mobile/lib/core/security/encryption_service.dart`

```dart
class EncryptionService {
  static const String _qrEncryptionKey =
    '172ff01825838f08762a9a67147622231515721933721c1e1a03a696f1512949';

  // Hex to Bytes converter
  static List<int> _hexToBytes(String hex) {
    final result = <int>[];
    for (var i = 0; i < hex.length; i += 2) {
      result.add(int.parse(hex.substring(i, i + 2), radix: 16));
    }
    return result;
  }

  Future<Map<String, dynamic>> decryptQrPayload(String encryptedPayload) async {
    final payload = jsonDecode(encryptedPayload) as Map<String, dynamic>;
    final iv = encrypt.IV.fromBase64(payload['iv'] as String);
    final encrypted = encrypt.Encrypted.fromBase64(payload['data'] as String);

    // Convert hex string to bytes (64 hex chars = 32 bytes)
    final keyBytes = _hexToBytes(_qrEncryptionKey);
    final key = encrypt.Key(Uint8List.fromList(keyBytes));

    final encrypter = encrypt.Encrypter(encrypt.AES(key));
    final decrypted = encrypter.decrypt(encrypted, iv: iv);

    return jsonDecode(decrypted) as Map<String, dynamic>;
  }
}
```

## Geänderte Dateien

### Backend (Laravel)
- ✅ `src/app/Helpers/QrEncryption.php` - **NEU**
- ✅ `src/app/Filament/Admin/Pages/MobileAppSetup.php:88` - Verwendet `QrEncryption::encrypt()`
- ✅ `src/config/app.php:119` - QR encryption key config
- ✅ `src/.env:8` - `QR_ENCRYPTION_KEY` mit 64-Zeichen Key
- ✅ `src/.env.example:9` - Template für andere Entwickler
- ✅ `src/tests/Feature/QrEncryptionTest.php` - **NEU** - 5 Tests

### Flutter App
- ✅ `railsky_mobile/lib/core/security/encryption_service.dart:25` - Key aktualisiert
- ✅ `railsky_mobile/lib/core/security/encryption_service.dart:28-34` - Hex-Parser hinzugefügt
- ✅ `railsky_mobile/lib/core/security/encryption_service.dart:76` - Key-Parsing korrigiert

### Testing
- ✅ `test-qr-encryption.php` - **NEU** - Standalone Kompatibilitäts-Test

## Verification

### Backend Tests
```bash
cd src
./vendor/bin/pest tests/Feature/QrEncryptionTest.php
```

**Ergebnis**:
```
✓ qr encryption key is configured
✓ encryption decryption round trip
✓ flutter compatible format
✓ encryption uses random iv
✓ key generation

Tests: 5 passed (13 assertions)
```

### Standalone Test
```bash
php test-qr-encryption.php
```

**Ergebnis**:
```
🎉 SUCCESS!
✅ Laravel Backend can encrypt QR payloads
✅ Flutter App can decrypt QR payloads
✅ Encryption key matches on both sides
✅ Format is compatible
```

## Migration Guide für andere Environments

### 1. Neuen Key generieren
```bash
php -r "echo bin2hex(random_bytes(32));"
```

### 2. Backend `.env` aktualisieren
```bash
QR_ENCRYPTION_KEY=<64-character-hex-key>
```

### 3. Flutter App aktualisieren ✅ ERLEDIGT
`lib/core/security/encryption_service.dart` verwendet jetzt PointyCastle direkt (Final Fix 2025-11-02).
Key-Parsing und Format-Kompatibilität sind korrekt implementiert.

### 4. Cache cleeren
```bash
cd src
php artisan config:clear
php artisan cache:clear
```

### 5. Flutter App neu builden
```bash
cd railsky_mobile
flutter clean
flutter pub get
flutter run
```

## Sicherheitshinweise

⚠️ **Für Production**:
1. Key **NIEMALS** in Git commiten (außer für Development/Testing)
2. Key sollte per Environment Variable oder Secret Manager injiziert werden
3. Für Flutter: Nutze `flutter_dotenv` oder Platform Channels für sichere Key-Speicherung
4. Regelmäßige Key-Rotation implementieren (z.B. alle 90 Tage)

## Format-Spezifikation

### QR-Code Payload (verschlüsselt)
```json
{
  "iv": "OB8ObF5gsPGtXYvJtQChqw==",
  "data": "teGUD4UBSKX9MPt9R5pv8/LLKrPV/lMrV9gJ88Y8..."
}
```

### Decrypted Payload
```json
{
  "tenant_subdomain": "demo-tenant",
  "one_time_token": "abc123xyz789test",
  "user_id": 42,
  "expires_at": "2025-11-01T20:39:31+00:00",
  "api_version": "v1"
}
```

### Encryption Details
- **Algorithm**: AES-256-CBC
- **Key Size**: 32 bytes (256 bits)
- **Key Format**: 64 hexadecimal characters
- **IV Size**: 16 bytes (AES block size)
- **Padding**: PKCS7 (OpenSSL default)

## Troubleshooting

### "Invalid or corrupt pad block"
- ✅ **Gelöst**: Key-Länge korrigiert (64 Hex = 32 Bytes)
- ✅ **Gelöst**: Key-Parsing korrigiert (Hex → Bytes)

### "Unexpected Character at position 1"
- ✅ **Gelöst**: Format-Kompatibilität hergestellt (JSON mit iv/data)

### "QR encryption key must be exactly 64 characters"
- Stelle sicher, dass `.env` den korrekten 64-Zeichen Hex-Key enthält
- Generiere neu mit: `php -r "echo bin2hex(random_bytes(32));"`

### Tests schlagen fehl
```bash
php artisan config:clear
php artisan cache:clear
./vendor/bin/pest tests/Feature/QrEncryptionTest.php
```

## Status

✅ **BEHOBEN** - QR-Code Encryption ist nun vollständig kompatibel zwischen Laravel Backend und Flutter App.

**Getestet**: 2025-11-02
**Laravel Version**: 12.x
**Flutter Version**: 3.x
**AES**: 256-bit CBC mit PKCS7 Padding

### Final Fix (2025-11-02)

**Root Cause**: Das Flutter `encrypt` Package (v5.0.1) hatte Kompatibilitätsprobleme mit OpenSSL's AES-256-CBC Implementierung.

**Symptom**: `Invalid or corrupted pad block` Fehler beim Entschlüsseln

**Lösung**: Direkte Verwendung von `PointyCastle` für QR-Payload-Entschlüsselung

**Geänderte Datei**:
- ✅ `railsky_mobile/lib/core/security/encryption_service.dart:68-100` - Verwendet jetzt PointyCastle direkt

**Test-Ergebnisse**:
```bash
✓ encryption_service_test.dart - 12/12 Tests bestanden
✓ qr_decryption_integration_test.dart - 6/6 Tests bestanden
✓ fixed_iv_test.dart - 1/1 Test bestanden
✓ key_parsing_debug_test.dart - 3/3 Tests bestanden
✓ aes_manual_test.dart - 1/1 Test bestanden
```

**Verifikation**: Backend → Flutter Entschlüsselung funktioniert nun 100% zuverlässig
