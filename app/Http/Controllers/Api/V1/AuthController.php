<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/v1/auth/login",
     *     tags={"Authentication"},
     *     summary="User Login",
     *     description="Logs in a user and returns an API token.",
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="User credentials",
     *
     *         @OA\JsonContent(
     *             required={"email", "password", "device_name"},
     *
     *             @OA\Property(property="email", type="string", format="email", example="test@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password"),
     *             @OA\Property(property="device_name", type="string", example="My iPhone")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Login successful",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="token", type="string", example="1|aBcDeFgHiJkLmNoPqRsTuVwXyZ"),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="email", type="string", format="email", example="test@example.com"),
     *                 @OA\Property(property="tenant_id", type="string", example="tenant1"),
     *                 @OA\Property(property="user_type", type="string", example="employee"),
     *                 @OA\Property(property="locale", type="string", example="en"),
     *                 @OA\Property(property="timezone", type="string", example="UTC")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="message", type="string", example="The provided credentials are incorrect."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden",
     *
     *          @OA\JsonContent(
     *
     *              @OA\Property(property="message", type="string", example="Your account is deactivated. Please contact support.")
     *          )
     *      )
     * )
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'required|string',
            'two_factor_code' => 'nullable|string|min:6|max:8',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Check if user is active
        if (! $user->is_active) {
            return response()->json([
                'message' => 'Your account is deactivated. Please contact support.',
            ], 403);
        }

        // Check if tenant is active
        if ($user->tenant && ! $user->tenant->isActive()) {
            return response()->json([
                'message' => 'Your organization account is deactivated. Please contact support.',
            ], 403);
        }

        // Enforce 2FA when enabled
        if ($user->has2FAEnabled()) {
            $code = $request->input('two_factor_code');
            if (empty($code)) {
                return response()->json([
                    'message' => 'Two-factor authentication code required.',
                    'requires_2fa' => true,
                ], 401);
            }

            $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);
            if (! $google2fa->verifyKey($user->google2fa_secret, $code)) {
                return response()->json([
                    'message' => 'Invalid two-factor authentication code.',
                    'requires_2fa' => true,
                ], 401);
            }
        }

        // Create token
        $token = $user->createToken($request->device_name)->plainTextToken;

        // Update last login
        $user->update(['last_login_at' => now()]);

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'tenant_id' => $user->tenant_id,
                'employee_id' => $user->employee_id,
                'user_type' => $user->user_type,
                'locale' => $user->locale,
                'timezone' => $user->timezone,
            ],
        ]);
    }

    /**
     * Logout and revoke current token
     *
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request)
    {
        // Revoke current token
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Logout from all devices (revoke all tokens)
     *
     * POST /api/v1/auth/logout-all
     */
    public function logoutAll(Request $request)
    {
        // Revoke all tokens for the user
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Logged out from all devices successfully.',
        ]);
    }

    /**
     * Get current user info
     *
     * GET /api/v1/auth/me
     */
    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'tenant_id' => $user->tenant_id,
                'employee_id' => $user->employee_id,
                'user_type' => $user->user_type,
                'locale' => $user->locale,
                'timezone' => $user->timezone,
                'is_active' => $user->is_active,
                'last_login_at' => $user->last_login_at,
            ],
        ]);
    }

    /**
     * Return the list of active modules for the current tenant.
     * Flutter uses this to build the module selector screen.
     *
     * GET /api/v1/user/modules
     */
    public function modules(Request $request): \Illuminate\Http\JsonResponse
    {
        $tenant = current_tenant();

        // Map backend item_codes → Flutter AppModule enum names
        $moduleMap = [
            'personal_management' => 'personnel',   // actual item_code in DB
            'personnel_module' => 'personnel',   // alias
            'infrastructure_module' => 'infrastructure',
        ];

        $active = collect($tenant?->getActiveModules() ?? [])
            ->map(fn (string $code) => $moduleMap[$code] ?? null)
            ->filter()
            ->values();

        return response()->json(['modules' => $active]);
    }

    /**
     * Exchange One-Time-Token (from QR-Code) for device-bound Sanctum Token
     *
     * POST /api/v1/auth/exchange-onboarding-token
     */
    public function exchangeOnboardingToken(Request $request)
    {
        $validated = $request->validate([
            'one_time_token' => 'required|string',
            'device_id' => 'required|string|max:255',
            'device_name' => 'nullable|string|max:255',
        ]);

        // 1. Validate One-Time-Token in central DB
        $centralDb = DB::connection('central');
        $onboardingToken = $centralDb->table('onboarding_tokens')
            ->where('token', hash('sha256', $validated['one_time_token']))
            ->where('expires_at', '>', now())
            ->where('used', false)
            ->first();

        if (! $onboardingToken) {
            Log::warning('Invalid or expired onboarding token attempt', [
                'token_hash' => hash('sha256', $validated['one_time_token']),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'error' => 'Invalid or expired onboarding token',
            ], 401);
        }

        // 2. Initialize Tenant from token
        try {
            $tenant = \App\Models\Tenant::find($onboardingToken->tenant_id);
            if (! $tenant) {
                return response()->json(['error' => 'Tenant not found'], 404);
            }

            tenancy()->initialize($tenant);
        } catch (\Exception $e) {
            Log::error('Tenant initialization failed during token exchange', [
                'tenant_id' => $onboardingToken->tenant_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Tenant initialization failed'], 500);
        }

        // 3. Get User from Tenant-DB
        $user = User::find($onboardingToken->user_id);
        if (! $user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        // Check if user is active
        if (! $user->is_active) {
            return response()->json([
                'error' => 'User account is deactivated',
            ], 403);
        }

        // 4. Mark token as used (in central DB)
        $centralDb->table('onboarding_tokens')
            ->where('id', $onboardingToken->id)
            ->update([
                'used' => true,
                'used_at' => now(),
                'used_by_device_id' => $validated['device_id'],
            ]);

        // 5. Create device-bound Sanctum Token (in Tenant-DB)
        $token = $user->createToken(
            name: $validated['device_name'] ?? 'Mobile Device',
            abilities: ['*'],
            expiresAt: now()->addYear()
        );

        // 6. Store Device-ID in token metadata
        $token->accessToken->forceFill([
            'device_id' => $validated['device_id'],
            'device_name' => $validated['device_name'] ?? null,
            'device_bound_at' => now(),
        ])->save();

        // 7. Update last login
        $user->update(['last_login_at' => now()]);

        // 8. Log successful token exchange
        Log::info('QR-Code onboarding successful', [
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'device_id' => $validated['device_id'],
        ]);

        // 9. Return Token + User Info
        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'employee_id' => $user->employee_id,
                'tenant_subdomain' => $tenant->id, // For API base URL
                'tenant_name' => $tenant->name ?? $tenant->id,
                'locale' => $user->locale,
                'timezone' => $user->timezone,
            ],
        ]);
    }

    /**
     * Refresh token (create new token and revoke old one)
     *
     * POST /api/v1/auth/refresh
     */
    public function refresh(Request $request)
    {
        $request->validate([
            'device_name' => 'required|string',
        ]);

        $user = $request->user();

        // Revoke current token
        $request->user()->currentAccessToken()->delete();

        // Create new token
        $token = $user->createToken($request->device_name)->plainTextToken;

        return response()->json([
            'token' => $token,
        ]);
    }
}
