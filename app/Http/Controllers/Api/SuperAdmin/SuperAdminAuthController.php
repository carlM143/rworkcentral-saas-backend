<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\SuperAdminLoginRequest;
use App\Models\SuperAdmin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Super Admin sign-in: POST /api/super-admin/login, GET /me, POST /logout.
 * Separate from the HRIS login (AuthController, `users` table).
 */
class SuperAdminAuthController extends Controller
{
    /** Wrong passwords allowed per email + IP before a pause */
    private const MAX_ATTEMPTS = 5;

    private const LOCK_SECONDS = 60;

    public function login(SuperAdminLoginRequest $request): JsonResponse
    {
        $email = Str::lower(trim($request->validated('email')));
        $password = $request->validated('password');
        $throttleKey = 'super-admin-login:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'success' => false,
                'message' => "Too many sign-in attempts. Try again in {$seconds} second(s).",
                'retry_after' => $seconds,
            ], 429);
        }

        $admin = SuperAdmin::query()->where('email', $email)->first();

        // Check a hash even for unknown emails, so the response time does not
        // reveal which emails have an account.
        $passwordOk = Hash::check($password, $admin?->password ?? Hash::make(Str::random(32)));

        if (! $admin || ! $passwordOk) {
            RateLimiter::hit($throttleKey, self::LOCK_SECONDS);

            return response()->json([
                'success' => false,
                'message' => 'Incorrect email or password.',
            ], 401);
        }

        if (! $admin->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'This Super Admin account is disabled.',
            ], 403);
        }

        RateLimiter::clear($throttleKey);

        $admin->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $expiresAt = $request->boolean('remember') ? now()->addDays(30) : now()->addHours(12);

        $token = $admin->createToken(
            $request->validated('device_name') ?? 'super-admin',
            ['super-admin'],
            $expiresAt,
        );

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'user' => $this->formatAdmin($admin),
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt->toIso8601String(),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Authenticated Super Admin retrieved.',
            'data' => [
                'user' => $this->formatAdmin($request->user()),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful.',
        ]);
    }

    private function formatAdmin(SuperAdmin $admin): array
    {
        return [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'super-admin',
            'last_login_at' => $admin->last_login_at?->toIso8601String(),
        ];
    }
}
