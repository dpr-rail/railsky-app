<?php

namespace App\Helpers;

use Exception;

/**
 * QR-Code Encryption Helper
 *
 * AES-256 encryption compatible with Flutter mobile app
 * Format: {"iv": "base64", "data": "base64"}
 */
class QrEncryption
{
    /**
     * Encrypt payload for QR-Code
     *
     * @param array $payload
     * @return string JSON with IV and encrypted data (both base64)
     * @throws Exception
     */
    public static function encrypt(array $payload): string
    {
        $key = config('app.qr_encryption_key');

        if (!$key) {
            throw new Exception('QR encryption key not set. Set QR_ENCRYPTION_KEY in .env');
        }

        // Convert hex string to bytes (64 hex chars = 32 bytes for AES-256)
        if (strlen($key) !== 64 || !ctype_xdigit($key)) {
            throw new Exception('QR encryption key must be exactly 64 hexadecimal characters (32 bytes for AES-256). Got: ' . strlen($key) . ' characters');
        }

        $keyBytes = hex2bin($key);
        if ($keyBytes === false || strlen($keyBytes) !== 32) {
            throw new Exception('Failed to decode hex key. Ensure QR_ENCRYPTION_KEY is valid hexadecimal.');
        }

        // Generate random IV (16 bytes for AES)
        $iv = random_bytes(16);

        // Encrypt with AES-256-CBC
        $plainText = json_encode($payload);
        $encrypted = openssl_encrypt(
            $plainText,
            'AES-256-CBC',
            $keyBytes,
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($encrypted === false) {
            throw new Exception('Encryption failed: ' . openssl_error_string());
        }

        // Return Flutter-compatible format
        return json_encode([
            'iv' => base64_encode($iv),
            'data' => base64_encode($encrypted),
        ]);
    }

    /**
     * Decrypt QR-Code payload (for testing)
     *
     * @param string $encryptedPayload JSON with IV and data
     * @return array Decrypted payload
     * @throws Exception
     */
    public static function decrypt(string $encryptedPayload): array
    {
        $key = config('app.qr_encryption_key');

        if (!$key) {
            throw new Exception('QR encryption key not set');
        }

        // Convert hex string to bytes
        if (strlen($key) !== 64 || !ctype_xdigit($key)) {
            throw new Exception('QR encryption key must be exactly 64 hexadecimal characters');
        }

        $keyBytes = hex2bin($key);

        $payload = json_decode($encryptedPayload, true);

        if (!isset($payload['iv']) || !isset($payload['data'])) {
            throw new Exception('Invalid encrypted payload format. Expected {"iv": "...", "data": "..."}');
        }

        $iv = base64_decode($payload['iv']);
        $encrypted = base64_decode($payload['data']);

        $decrypted = openssl_decrypt(
            $encrypted,
            'AES-256-CBC',
            $keyBytes,
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($decrypted === false) {
            throw new Exception('Decryption failed: ' . openssl_error_string());
        }

        $result = json_decode($decrypted, true);

        if ($result === null) {
            throw new Exception('Failed to decode decrypted JSON');
        }

        return $result;
    }

    /**
     * Validate encryption key
     *
     * @return bool
     */
    public static function isKeyValid(): bool
    {
        $key = config('app.qr_encryption_key');
        return $key && strlen($key) === 64 && ctype_xdigit($key);
    }

    /**
     * Generate a random 64-character encryption key (32 bytes for AES-256)
     *
     * @return string
     */
    public static function generateKey(): string
    {
        return bin2hex(random_bytes(32)); // 32 bytes = 64 hex characters
    }
}
