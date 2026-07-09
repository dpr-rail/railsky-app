<?php

namespace Tests\Feature;

use App\Helpers\QrEncryption;
use Tests\TestCase;

class QrEncryptionTest extends TestCase
{
    /**
     * Test QR encryption key is configured
     */
    public function test_qr_encryption_key_is_configured(): void
    {
        $this->assertTrue(
            QrEncryption::isKeyValid(),
            'QR_ENCRYPTION_KEY must be set in .env and be exactly 32 characters'
        );
    }

    /**
     * Test encryption and decryption round-trip
     */
    public function test_encryption_decryption_round_trip(): void
    {
        $payload = [
            'server_url' => 'https://test.example.com',
            'one_time_token' => 'abc123xyz',
            'user_id' => 42,
            'expires_at' => now()->addMinutes(5)->toIso8601String(),
            'api_version' => 'v1',
        ];

        // Encrypt
        $encrypted = QrEncryption::encrypt($payload);

        // Verify it's JSON with 'iv' and 'data' keys
        $json = json_decode($encrypted, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('iv', $json);
        $this->assertArrayHasKey('data', $json);

        // Decrypt
        $decrypted = QrEncryption::decrypt($encrypted);

        // Verify payload matches
        $this->assertEquals($payload, $decrypted);
    }

    /**
     * Test Flutter-compatible format (base64 encoded IV and data)
     */
    public function test_flutter_compatible_format(): void
    {
        $payload = [
            'server_url' => 'https://test.example.com',
            'one_time_token' => 'token123',
            'user_id' => 1,
            'expires_at' => now()->toIso8601String(),
            'api_version' => 'v1',
        ];

        $encrypted = QrEncryption::encrypt($payload);
        $json = json_decode($encrypted, true);

        // Both IV and data must be valid base64
        $this->assertNotFalse(base64_decode($json['iv'], true));
        $this->assertNotFalse(base64_decode($json['data'], true));

        // IV must be 16 bytes (AES block size)
        $ivBytes = base64_decode($json['iv']);
        $this->assertEquals(16, strlen($ivBytes));
    }

    /**
     * Test that different encryptions produce different IVs (randomness)
     */
    public function test_encryption_uses_random_iv(): void
    {
        $payload = ['test' => 'data'];

        $encrypted1 = QrEncryption::encrypt($payload);
        $encrypted2 = QrEncryption::encrypt($payload);

        // Same payload should produce different encrypted results (due to random IV)
        $this->assertNotEquals($encrypted1, $encrypted2);

        // But both should decrypt to the same payload
        $this->assertEquals($payload, QrEncryption::decrypt($encrypted1));
        $this->assertEquals($payload, QrEncryption::decrypt($encrypted2));
    }

    /**
     * Test key generation
     */
    public function test_key_generation(): void
    {
        $key = QrEncryption::generateKey();

        // Should be exactly 64 characters (hex encoded 32 bytes for AES-256)
        $this->assertEquals(64, strlen($key));

        // Should be valid hexadecimal
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $key);
    }
}
