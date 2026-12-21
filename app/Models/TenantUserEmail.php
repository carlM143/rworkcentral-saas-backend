<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Central lookup: login email -> tenant id.
 */
class TenantUserEmail extends Model
{
    use CentralConnection;

    protected $fillable = ['email', 'tenant_id'];

    public static function normalize(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function tenantIdFor(string $email): ?string
    {
        return static::where('email', static::normalize($email))->value('tenant_id');
    }

    public static function claim(string $email, string $tenantId): bool
    {
        $email = static::normalize($email);
        $existing = static::tenantIdFor($email);

        if ($existing === $tenantId) {
            return false;
        }

        if ($existing !== null) {
            throw ValidationException::withMessages([
                'email' => 'This email is already used by another company.',
            ]);
        }

        static::create(['email' => $email, 'tenant_id' => $tenantId]);

        return true;
    }

    public static function release(string $email, string $tenantId): void
    {
        static::where('email', static::normalize($email))
            ->where('tenant_id', $tenantId)
            ->delete();
    }
}
