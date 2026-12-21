<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTenantActive;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Tenant;
use App\Models\TenantUserEmail;
use App\Models\User;
use App\Support\LoginGuard;
use App\Support\PlanAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Fixed bcrypt hash (cost 12, of a random throwaway string), checked
     * when the email belongs to no company, so that answer takes as long as
     * a wrong password. Fixed so no new hash is computed per request.
     */
    private const DUMMY_HASH = '$2y$12$CrPwwzTrc22RlZU4hwGor.3E14VyTgVQWzmiPQmZfj5KgN.Esk2kq';

    /**
     * Authenticate user and issue Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->safe()->only([
            'email',
            'password',
        ]);

        // Find the company from the email (central lookup).
        $tenantId = TenantUserEmail::tenantIdFor($credentials['email']);
        $tenant = $tenantId !== null ? Tenant::find($tenantId) : null;

        if (! $tenant) {
            // Same work and same answer as a wrong password, so the response
            // does not tell whether the email exists.
            Hash::check($credentials['password'], self::DUMMY_HASH);

            return $this->incorrectCredentials();
        }

        // Run the sign-in against that company's database, then restore the
        // earlier context (none, on a real request), whatever the outcome.
        $previous = tenancy()->initialized ? tenant() : null;

        try {
            tenancy()->initialize($tenant);

            return $this->loginInTenant($request, $credentials, $tenant);
        } finally {
            if ($previous) {
                tenancy()->initialize($previous);
            } elseif (tenancy()->initialized) {
                tenancy()->end();
            }
        }
    }

    /**
     * The sign-in itself, inside the company's tenant context.
     */
    private function loginInTenant(LoginRequest $request, array $credentials, Tenant $tenant): JsonResponse
    {
        // Trimmed and lower-cased, like the central lookup (MySQL compares
        // emails case-insensitively, so mixed-case stored emails still match).
        $user = User::query()
            ->where('email', TenantUserEmail::normalize($credentials['email']))
            ->first();

        // Locked after too many wrong passwords (Settings › System Settings).
        if ($locked = $this->guard(fn () => LoginGuard::ensureNotLocked($user))) {
            return $this->refuse($locked, 423, ['locked' => true]);
        }

        // Validate credentials. A lookup row whose user is missing from the
        // tenant database still pays for one bcrypt check (equal timing).
        if (
            !Hash::check(
                $credentials['password'],
                // Only a missing user gets the dummy hash: a user without a
                // password checks against '' and always fails.
                $user ? (string) $user->password : self::DUMMY_HASH
            ) ||
            !$user
        ) {
            LoginGuard::failed($user);

            // This attempt reached the limit: say so instead of "incorrect".
            if ($user && ($locked = $this->guard(fn () => LoginGuard::ensureNotLocked($user->fresh())))) {
                return $this->refuse($locked, 423, ['locked' => true]);
            }

            return $this->incorrectCredentials();
        }

        // Subscription gate: checked only after the password is right, so it
        // does not reveal which emails exist. No token, and no failed attempt.
        $access = $tenant->accessState();
        if ($access !== 'open') {
            return EnsureTenantActive::paymentRequired($access);
        }

        // Maintenance mode: only administrators may sign in.
        if ($blocked = $this->guard(fn () => LoginGuard::ensureNotInMaintenance($user))) {
            return $this->refuse($blocked, 503, ['maintenance' => true]);
        }

        LoginGuard::succeeded($user);

        // Format user and permissions before creating token.
        $formattedUser = $this->formatUser($user);

        // Generate Sanctum token.
        $tokenName = $request->validated('device_name')
            ?? 'api-token';

        $token = $user
            ->createToken($tokenName)
            ->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'user' => $formattedUser,
                'token' => $token,
                'token_type' => 'Bearer',
                // The HRIS app sends tenant.id as X-Tenant on every request.
                'tenant' => [
                    'id' => $tenant->id,
                    'company_name' => $tenant->company_name,
                    'access' => $access,
                ],
            ],
        ], 200);
    }

    private function incorrectCredentials(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'The provided credentials are incorrect.',
        ], 401);
    }

    /**
     * Get the currently authenticated user.
     * Always return latest role and permissions.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Authenticated user retrieved.',
            'data' => [
                'user' => $this->formatUser($user),
            ],
        ], 200);
    }

    /**
     * Revoke current Sanctum access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $token = $user->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logout successful.',
        ], 200);
    }

    /**
     * Return safe user data with role and privileges.
     */
    private function formatUser(User $user): array
    {
        // Load fresh role and privilege relationships.
        $user->load([
            'role.privileges',
            'employee',
        ]);

        $role = $user->role;

        $privileges = [];

        if ($role) {
            $privileges = $role->privileges
                // Privileges of modules the company's plan does not include.
                ->filter(fn ($privilege) => PlanAccess::allowsPrivilege($privilege->module, $privilege->name))
                ->map(function ($privilege) {
                    return [
                        'id' => $privilege->id,
                        'module' => $privilege->module,
                        'name' => $privilege->name,
                        'description' => $privilege->description,
                    ];
                })
                ->values()
                ->all();
        }

        return [
            'id' => $user->id,

            'employee_id' => $user->employee?->id,

            'name' => $user->name,

            'email' => $user->email,

            'role' => $role
                ? [
                    'id' => $role->id,
                    'name' => $role->name,
                ]
                : null,

            'privileges' => $privileges,

            // The company's plan: allowed module names (null = all) and the
            // "module:name" privileges it blocks (even for Administrator).
            'plan_modules' => PlanAccess::allowedModules(),
            'plan_denied' => PlanAccess::deniedPrivilegeKeys(),

            // "Require a new password every N days" (Settings › System Settings)
            'password_expired' => LoginGuard::passwordExpired($user),
        ];
    }

    /**
     * Run a LoginGuard check; return its message when it refuses, or null.
     */
    private function guard(callable $check): ?string
    {
        try {
            $check();
        } catch (ValidationException $e) {
            return collect($e->errors())->flatten()->first() ?? $e->getMessage();
        }

        return null;
    }

    private function refuse(string $message, int $status, array $extra = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            ...$extra,
        ], $status);
    }
}
