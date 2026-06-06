<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    // Create a test tenant using factory
    $this->tenant = Tenant::factory()->create([
        'slug' => 'test-tenant',
    ]);

    // Initialize tenant context
    tenancy()->initialize($this->tenant);

    // Create a test user in tenant database
    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'name' => 'Test User',
        'is_active' => true,
    ]);
});

afterEach(function () {
    // Clean up tenant
    tenancy()->end();
});

describe('QR-Code Onboarding Token Exchange', function () {
    test('can exchange valid onboarding token for device-bound Sanctum token', function () {
        // 1. Create onboarding token in central DB
        $oneTimeToken = Str::random(64);
        $expiresAt = now()->addMinutes(5);

        DB::connection('central')->table('onboarding_tokens')->insert([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'token' => hash('sha256', $oneTimeToken),
            'expires_at' => $expiresAt,
            'used' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Exchange token via API
        $deviceId = 'test-device-12345';
        $deviceName = 'Test Android Device';

        $response = $this->postJson('/api/v1/auth/exchange-onboarding-token', [
            'one_time_token' => $oneTimeToken,
            'device_id' => $deviceId,
            'device_name' => $deviceName,
        ]);

        // 3. Assert successful response
        $response->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'token_type',
                'expires_at',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'tenant_subdomain',
                    'tenant_name',
                    'locale',
                    'timezone',
                ],
            ]);

        // 4. Assert token is marked as used in central DB
        $tokenRecord = DB::connection('central')->table('onboarding_tokens')
            ->where('token', hash('sha256', $oneTimeToken))
            ->first();

        expect($tokenRecord->used)->toBeTruthy(); // SQLite returns 1, PostgreSQL returns true
        expect($tokenRecord->used_by_device_id)->toBe($deviceId);
        expect($tokenRecord->used_at)->not->toBeNull();

        // 5. Assert device-bound Sanctum token was created
        tenancy()->initialize($this->tenant);

        $sanctumToken = $this->user->tokens()->first();
        expect($sanctumToken)->not->toBeNull();
        expect($sanctumToken->device_id)->toBe($deviceId);
        expect($sanctumToken->device_name)->toBe($deviceName);
        expect($sanctumToken->device_bound_at)->not->toBeNull();
    });

    test('rejects expired onboarding token', function () {
        // Create expired token
        $oneTimeToken = Str::random(64);
        $expiresAt = now()->subMinutes(1); // Already expired

        DB::connection('central')->table('onboarding_tokens')->insert([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'token' => hash('sha256', $oneTimeToken),
            'expires_at' => $expiresAt,
            'used' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Try to exchange expired token
        $response = $this->postJson('/api/v1/auth/exchange-onboarding-token', [
            'one_time_token' => $oneTimeToken,
            'device_id' => 'test-device-12345',
            'device_name' => 'Test Device',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Invalid or expired onboarding token',
            ]);
    });

    test('rejects already used onboarding token', function () {
        // Create already used token
        $oneTimeToken = Str::random(64);

        DB::connection('central')->table('onboarding_tokens')->insert([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'token' => hash('sha256', $oneTimeToken),
            'expires_at' => now()->addMinutes(5),
            'used' => true, // Already used
            'used_at' => now()->subMinutes(2),
            'used_by_device_id' => 'other-device',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Try to reuse token
        $response = $this->postJson('/api/v1/auth/exchange-onboarding-token', [
            'one_time_token' => $oneTimeToken,
            'device_id' => 'test-device-12345',
            'device_name' => 'Test Device',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Invalid or expired onboarding token',
            ]);
    });

    test('rejects token for inactive user', function () {
        // Create valid token for inactive user
        $oneTimeToken = Str::random(64);

        DB::connection('central')->table('onboarding_tokens')->insert([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'token' => hash('sha256', $oneTimeToken),
            'expires_at' => now()->addMinutes(5),
            'used' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Deactivate user
        tenancy()->initialize($this->tenant);
        $this->user->update(['is_active' => false]);

        // Try to exchange token
        $response = $this->postJson('/api/v1/auth/exchange-onboarding-token', [
            'one_time_token' => $oneTimeToken,
            'device_id' => 'test-device-12345',
            'device_name' => 'Test Device',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'error' => 'User account is deactivated',
            ]);
    });

    test('validates required fields', function () {
        $response = $this->postJson('/api/v1/auth/exchange-onboarding-token', [
            // Missing all required fields
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['one_time_token', 'device_id']);
    });

    test('device_name is optional', function () {
        // Create valid token
        $oneTimeToken = Str::random(64);

        DB::connection('central')->table('onboarding_tokens')->insert([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'token' => hash('sha256', $oneTimeToken),
            'expires_at' => now()->addMinutes(5),
            'used' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Exchange without device_name
        $response = $this->postJson('/api/v1/auth/exchange-onboarding-token', [
            'one_time_token' => $oneTimeToken,
            'device_id' => 'test-device-12345',
            // device_name omitted
        ]);

        $response->assertStatus(200);

        // Assert default device name was used
        tenancy()->initialize($this->tenant);
        $sanctumToken = $this->user->tokens()->first();
        expect($sanctumToken->name)->toBe('Mobile Device');
    });
});

describe('Device Binding Middleware', function () {
    test('allows request with correct device-id header', function () {
        tenancy()->initialize($this->tenant);

        // Create device-bound token
        $deviceId = 'test-device-12345';
        $token = $this->user->createToken('Test Device');
        $token->accessToken->forceFill([
            'device_id' => $deviceId,
            'device_name' => 'Test Device',
            'device_bound_at' => now(),
        ])->save();

        // Make authenticated request with correct device-id
        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token->plainTextToken,
            'X-Device-ID' => $deviceId,
        ])->getJson('/api/v1/auth/me');

        $response->assertStatus(200);
    });

    test('rejects request with incorrect device-id header', function () {
        tenancy()->initialize($this->tenant);

        // Create device-bound token
        $deviceId = 'test-device-12345';
        $token = $this->user->createToken('Test Device');
        $token->accessToken->forceFill([
            'device_id' => $deviceId,
            'device_name' => 'Test Device',
            'device_bound_at' => now(),
        ])->save();

        // Make authenticated request with WRONG device-id
        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token->plainTextToken,
            'X-Device-ID' => 'wrong-device-id',
        ])->getJson('/api/v1/auth/me');

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Device binding validation failed. Token revoked.',
                'code' => 'DEVICE_MISMATCH',
            ]);

        // Assert token was revoked
        $this->user->refresh();
        expect($this->user->tokens()->count())->toBe(0);
    });

    test('rejects request without device-id header for device-bound token', function () {
        tenancy()->initialize($this->tenant);

        // Create device-bound token
        $deviceId = 'test-device-12345';
        $token = $this->user->createToken('Test Device');
        $token->accessToken->forceFill([
            'device_id' => $deviceId,
            'device_name' => 'Test Device',
            'device_bound_at' => now(),
        ])->save();

        // Make authenticated request WITHOUT device-id header
        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token->plainTextToken,
            // X-Device-ID omitted
        ])->getJson('/api/v1/auth/me');

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Device binding validation failed. Token revoked.',
            ]);
    });

    test('allows request without device-id for non-device-bound token', function () {
        tenancy()->initialize($this->tenant);

        // Create normal token (NOT device-bound)
        $token = $this->user->createToken('Web Browser');
        // No device_id set

        // Make authenticated request without device-id
        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token->plainTextToken,
        ])->getJson('/api/v1/auth/me');

        $response->assertStatus(200);
    });
});
