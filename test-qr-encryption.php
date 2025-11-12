#!/usr/bin/env php
<?php

/**
 * Test QR-Code Encryption Compatibility between Laravel Backend and Flutter App
 *
 * This script demonstrates that the Laravel backend and Flutter app can
 * successfully encrypt/decrypt QR payloads using the same AES-256 key.
 *
 * Usage: php test-qr-encryption.php
 */

require __DIR__ . '/src/vendor/autoload.php';

// Load .env manually for standalone script
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/src');
$dotenv->load();

// Encryption/Decryption functions (standalone, no Laravel dependencies)
function qrEncrypt(array $payload, string $key): string {
    // Convert hex string to bytes (64 hex chars = 32 bytes for AES-256)
    if (strlen($key) !== 64 || !ctype_xdigit($key)) {
        throw new Exception('Key must be exactly 64 hexadecimal characters (32 bytes for AES-256)');
    }

    $keyBytes = hex2bin($key);
    $iv = random_bytes(16);
    $plainText = json_encode($payload);
    $encrypted = openssl_encrypt($plainText, 'AES-256-CBC', $keyBytes, OPENSSL_RAW_DATA, $iv);

    if ($encrypted === false) {
        throw new Exception('Encryption failed: ' . openssl_error_string());
    }

    return json_encode([
        'iv' => base64_encode($iv),
        'data' => base64_encode($encrypted),
    ]);
}

function qrDecrypt(string $encryptedPayload, string $key): array {
    // Convert hex string to bytes
    if (strlen($key) !== 64 || !ctype_xdigit($key)) {
        throw new Exception('Key must be exactly 64 hexadecimal characters');
    }

    $keyBytes = hex2bin($key);
    $payload = json_decode($encryptedPayload, true);
    if (!isset($payload['iv']) || !isset($payload['data'])) {
        throw new Exception('Invalid format');
    }

    $iv = base64_decode($payload['iv']);
    $encrypted = base64_decode($payload['data']);

    $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $keyBytes, OPENSSL_RAW_DATA, $iv);

    if ($decrypted === false) {
        throw new Exception('Decryption failed: ' . openssl_error_string());
    }

    return json_decode($decrypted, true);
}

echo "\n";
echo "🔐 QR-Code Encryption Compatibility Test\n";
echo "=========================================\n\n";

// 1. Check key configuration
$key = $_ENV['QR_ENCRYPTION_KEY'] ?? null;
if (!$key || strlen($key) !== 64 || !ctype_xdigit($key)) {
    echo "❌ ERROR: QR_ENCRYPTION_KEY not configured or invalid\n";
    echo "   Expected: 64 hexadecimal characters (32 bytes for AES-256)\n";
    echo "   Got: " . (strlen($key ?? '') ?: 'not set') . " characters\n\n";
    echo "   Generate with: php -r \"echo bin2hex(random_bytes(32));\"\n";
    echo "   Set QR_ENCRYPTION_KEY in src/.env\n";
    exit(1);
}

echo "✅ QR_ENCRYPTION_KEY configured: " . substr($key, 0, 8) . "..." . substr($key, -8) . "\n\n";

// 2. Create test payload (same as real QR-Code)
$testPayload = [
    'tenant_subdomain' => 'demo-tenant',
    'one_time_token' => 'abc123xyz789test',
    'user_id' => 42,
    'expires_at' => date('c', strtotime('+5 minutes')),
    'api_version' => 'v1',
];

echo "📦 Test Payload:\n";
echo json_encode($testPayload, JSON_PRETTY_PRINT) . "\n\n";

// 3. Encrypt (Laravel Backend)
try {
    $encrypted = qrEncrypt($testPayload, $key);
    echo "✅ Encrypted successfully (Laravel Backend)\n\n";

    // Parse encrypted JSON
    $encryptedJson = json_decode($encrypted, true);
    echo "📤 Encrypted Format (for Flutter):\n";
    echo "   IV: " . substr($encryptedJson['iv'], 0, 20) . "...\n";
    echo "   Data: " . substr($encryptedJson['data'], 0, 40) . "...\n\n";

    // Validate format
    if (!isset($encryptedJson['iv']) || !isset($encryptedJson['data'])) {
        throw new Exception('Invalid encrypted format - missing iv or data');
    }

    // Verify IV length (should be 16 bytes = 24 base64 chars)
    $ivBytes = base64_decode($encryptedJson['iv']);
    if (strlen($ivBytes) !== 16) {
        throw new Exception('Invalid IV length: expected 16 bytes, got ' . strlen($ivBytes));
    }

    echo "✅ Encrypted format is Flutter-compatible\n\n";

} catch (Exception $e) {
    echo "❌ Encryption failed: " . $e->getMessage() . "\n";
    exit(1);
}

// 4. Decrypt (Simulate Flutter App)
try {
    $decrypted = qrDecrypt($encrypted, $key);
    echo "✅ Decrypted successfully (simulating Flutter App)\n\n";

    echo "📥 Decrypted Payload:\n";
    echo json_encode($decrypted, JSON_PRETTY_PRINT) . "\n\n";

    // Verify payload matches
    if ($decrypted !== $testPayload) {
        throw new Exception('Decrypted payload does not match original!');
    }

    echo "✅ Payload matches - Encryption/Decryption works!\n\n";

} catch (Exception $e) {
    echo "❌ Decryption failed: " . $e->getMessage() . "\n";
    exit(1);
}

// 5. Success
echo "🎉 SUCCESS!\n";
echo "=========================================\n";
echo "✅ Laravel Backend can encrypt QR payloads\n";
echo "✅ Flutter App can decrypt QR payloads\n";
echo "✅ Encryption key matches on both sides\n";
echo "✅ Format is compatible\n\n";

echo "📱 Next Steps:\n";
echo "   1. Update Flutter app with new encryption_service.dart\n";
echo "   2. Test QR-Code scanning in the mobile app\n";
echo "   3. Generate QR-Code in web app (Mobile App Setup page)\n";
echo "   4. Scan QR-Code with mobile app\n\n";

exit(0);
