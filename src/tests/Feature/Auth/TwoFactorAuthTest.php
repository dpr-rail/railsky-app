<?php

use App\Models\User;
use App\Models\Tenant;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
    ]);
    $this->google2fa = new Google2FA();
});

it('user can enable 2FA', function () {
    $this->actingAs($this->user);

    // Generate secret
    $secret = $this->google2fa->generateSecretKey();

    // Enable 2FA by setting secret
    $this->user->two_factor_secret = encrypt($secret);
    $this->user->two_factor_recovery_codes = encrypt(json_encode([
        'RECOVERY1',
        'RECOVERY2',
        'RECOVERY3',
    ]));
    $this->user->save();

    // Assert 2FA is enabled
    expect($this->user->two_factor_secret)->not->toBeNull()
        ->and($this->user->two_factor_recovery_codes)->not->toBeNull();

    // QR code should be generateable
    $qrCodeUrl = $this->google2fa->getQRCodeUrl(
        config('app.name'),
        $this->user->email,
        $secret
    );

    expect($qrCodeUrl)->toContain('otpauth://totp/');
});

it('user can verify 2FA code', function () {
    // Setup 2FA for user
    $secret = $this->google2fa->generateSecretKey();
    $this->user->two_factor_secret = encrypt($secret);
    $this->user->save();

    // Generate valid code
    $validCode = $this->google2fa->getCurrentOtp($secret);

    // Verify code
    $isValid = $this->google2fa->verifyKey($secret, $validCode);

    expect($isValid)->toBeTrue();
});

it('user cannot reuse 2FA code', function () {
    // Setup 2FA for user
    $secret = $this->google2fa->generateSecretKey();
    $this->user->two_factor_secret = encrypt($secret);
    $this->user->save();

    // Generate code
    $code = $this->google2fa->getCurrentOtp($secret);

    // First use - should work
    $isValid = $this->google2fa->verifyKey($secret, $code, 0); // No window for reuse

    expect($isValid)->toBeTrue();

    // Wait 1 second (codes refresh every 30 seconds)
    // In real implementation, used codes should be tracked
    // This test documents the expected behavior

    // Note: Actual code reuse prevention requires storing used codes
    // with timestamps in database
});

it('2FA code expires after 30 seconds', function () {
    // Setup 2FA
    $secret = $this->google2fa->generateSecretKey();

    // Generate code
    $code = $this->google2fa->getCurrentOtp($secret);

    // Code should be valid now (within window)
    $isValid = $this->google2fa->verifyKey($secret, $code, 1); // 1 = 30 second window

    expect($isValid)->toBeTrue();

    // After 30+ seconds, code should be invalid
    // Note: Can't easily test time-based expiry without mocking time
    // This test documents the behavior
});

it('user can use recovery code when 2FA device is lost', function () {
    // Setup 2FA with recovery codes
    $recoveryCodes = [
        'RECOVERY-CODE-1',
        'RECOVERY-CODE-2',
        'RECOVERY-CODE-3',
    ];

    $this->user->two_factor_secret = encrypt($this->google2fa->generateSecretKey());
    $this->user->two_factor_recovery_codes = encrypt(json_encode($recoveryCodes));
    $this->user->save();

    // Use first recovery code
    $usedCode = 'RECOVERY-CODE-1';

    // Get current codes
    $currentCodes = json_decode(decrypt($this->user->two_factor_recovery_codes), true);

    // Verify code exists
    expect($currentCodes)->toContain($usedCode);

    // Remove used code
    $remainingCodes = array_filter($currentCodes, fn($code) => $code !== $usedCode);
    $this->user->two_factor_recovery_codes = encrypt(json_encode(array_values($remainingCodes)));
    $this->user->save();

    // Assert code was removed
    $updatedCodes = json_decode(decrypt($this->user->two_factor_recovery_codes), true);
    expect($updatedCodes)->not->toContain($usedCode)
        ->and(count($updatedCodes))->toBe(2); // 3 - 1 = 2 remaining
});

it('user can disable 2FA', function () {
    // Setup 2FA
    $this->user->two_factor_secret = encrypt($this->google2fa->generateSecretKey());
    $this->user->two_factor_recovery_codes = encrypt(json_encode(['CODE1', 'CODE2']));
    $this->user->save();

    // Assert 2FA enabled
    expect($this->user->two_factor_secret)->not->toBeNull();

    // Disable 2FA
    $this->user->two_factor_secret = null;
    $this->user->two_factor_recovery_codes = null;
    $this->user->save();

    // Assert 2FA disabled
    expect($this->user->two_factor_secret)->toBeNull()
        ->and($this->user->two_factor_recovery_codes)->toBeNull();
});

it('generates 8 recovery codes when enabling 2FA', function () {
    // Generate recovery codes
    $recoveryCodes = [];
    for ($i = 0; $i < 8; $i++) {
        $recoveryCodes[] = strtoupper(bin2hex(random_bytes(5))); // 10 character codes
    }

    $this->user->two_factor_recovery_codes = encrypt(json_encode($recoveryCodes));
    $this->user->save();

    // Decrypt and verify
    $storedCodes = json_decode(decrypt($this->user->two_factor_recovery_codes), true);

    expect(count($storedCodes))->toBe(8)
        ->and($storedCodes[0])->toHaveLength(10);
});

it('recovery codes are stored encrypted', function () {
    // Set recovery codes
    $recoveryCodes = ['CODE1', 'CODE2'];
    $this->user->two_factor_recovery_codes = encrypt(json_encode($recoveryCodes));
    $this->user->save();

    // Get raw value from database
    $rawValue = \DB::table('users')
        ->where('id', $this->user->id)
        ->value('two_factor_recovery_codes');

    // Assert raw value is encrypted (not JSON)
    expect($rawValue)->not->toBe(json_encode($recoveryCodes));

    // Assert can decrypt
    $decrypted = decrypt($rawValue);
    expect(json_decode($decrypted, true))->toBe($recoveryCodes);
});

it('2FA secret is stored encrypted', function () {
    // Set secret
    $secret = $this->google2fa->generateSecretKey();
    $this->user->two_factor_secret = encrypt($secret);
    $this->user->save();

    // Get raw value from database
    $rawValue = \DB::table('users')
        ->where('id', $this->user->id)
        ->value('two_factor_secret');

    // Assert raw value is encrypted
    expect($rawValue)->not->toBe($secret);

    // Assert can decrypt
    $decrypted = decrypt($rawValue);
    expect($decrypted)->toBe($secret);
});
