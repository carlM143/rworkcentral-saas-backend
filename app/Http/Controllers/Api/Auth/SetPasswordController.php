<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantUserEmail;
use App\Support\LoginGuard;
use App\Support\SystemSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

/**
 * "Set your password" from the tenant invite email. Central route: the
 * company comes from the body, not from X-Tenant.
 */
class SetPasswordController extends Controller
{
    private const INVALID = 'This link is invalid or has expired.';

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tenant' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed'],
        ]);

        $tenant = Tenant::find($data['tenant']);

        if (! $tenant) {
            return $this->invalid();
        }

        $previous = tenancy()->initialized ? tenant() : null;

        try {
            tenancy()->initialize($tenant);

            // The company's own password rules (Settings › System Settings).
            $request->validate(['password' => [SystemSettings::passwordRule()]]);

            $status = Password::broker('invites')->reset([
                'email' => TenantUserEmail::normalize($data['email']),
                'password' => $data['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $data['token'],
            ], function ($user, $password) {
                $user->forceFill(['password' => $password])->save();
                LoginGuard::passwordChanged($user);
            });

            if ($status !== Password::PASSWORD_RESET) {
                return $this->invalid();
            }

            return response()->json([
                'success' => true,
                'message' => 'Password set. You can now sign in.',
            ]);
        } finally {
            if ($previous) {
                tenancy()->initialize($previous);
            } elseif (tenancy()->initialized) {
                tenancy()->end();
            }
        }
    }

    private function invalid(): JsonResponse
    {
        return response()->json(['success' => false, 'message' => self::INVALID], 422);
    }
}
