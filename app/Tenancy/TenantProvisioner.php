<?php

namespace App\Tenancy;

use App\Models\Role;
use App\Models\SuperAdmin;
use App\Models\Tenant;
use App\Models\TenantUserEmail;
use App\Models\User;
use App\Notifications\TenantInvite;
use App\Tenancy\Creators\TenantDatabaseCreator;
use Database\Seeders\PrivilegeSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Creates a tenant: database, tables, privileges, admin user and invite.
 */
class TenantProvisioner
{
    /** False when the last provision() created the tenant but the invite mail failed. */
    public bool $inviteSent = true;

    public function __construct(private TenantDatabaseCreator $creator)
    {
    }

    /**
     * @param  array{company_name: string, admin_name: string, admin_email: string, mobile?: ?string, plan_id: int}  $data
     * @param  ?string  $passwordHash  website signup: the admin already chose a password (hashed), so no invite is sent
     */
    public function provision(array $data, ?SuperAdmin $by = null, ?string $passwordHash = null): Tenant
    {
        $email = TenantUserEmail::normalize($data['admin_email']);

        $this->assertEmailFree($email);

        $tenant = Tenant::create([
            'id' => Tenant::nextCode(),
            'company_name' => $data['company_name'],
            'admin_name' => $data['admin_name'],
            'admin_email' => $email,
            'mobile' => $data['mobile'] ?? null,
            'plan_id' => $data['plan_id'],
            'status' => Tenant::STATUS_PENDING,
        ]);

        $name = null;

        try {
            $name = $this->creator->create('tenant_'.substr((string) $tenant->id, 4));
            $tenant->database = $name;
            $tenant->setInternal('db_name', $name);
            $tenant->save();

            $this->migrateTenant($tenant);

            $this->inTenant($tenant, function () {
                Artisan::call('db:seed', [
                    '--class' => PrivilegeSeeder::class,
                    '--database' => 'tenant',
                    '--force' => true,
                ]);
            });

            $this->inTenant($tenant, function () use ($data, $email, $passwordHash) {
                User::create([
                    'role_id' => Role::where('name', 'Administrator')->firstOrFail()->id,
                    'name' => $data['admin_name'],
                    'email' => $email,
                    'password' => $passwordHash ?? Str::random(40),
                ]);
            });
        } catch (Throwable $e) {
            // A failed callback may leave tenancy initialized: end it before dropping.
            if (tenancy()->initialized) {
                tenancy()->end();
            }

            if ($name !== null) {
                try {
                    $this->creator->drop($name);
                } catch (Throwable) {
                    Log::error('Could not drop tenant database after a failed provision: '.$name);
                }
            }

            try {
                $tenant->delete(); // the email lookup row cascades
            } catch (Throwable) {
                Log::error('Could not delete tenant row after a failed provision: '.$tenant->id);
            }

            throw new RuntimeException('Could not create the tenant database: '.$e->getMessage(), 0, $e);
        }

        // Website signup: the admin signs in with the password they chose.
        if ($passwordHash !== null) {
            $this->inviteSent = false;

            return $tenant;
        }

        // The tenant exists and works at this point: a mail problem must not undo or fail it.
        try {
            $this->sendInvite($tenant);
            $this->inviteSent = true;
        } catch (Throwable $e) {
            $this->inviteSent = false;

            if (tenancy()->initialized) {
                tenancy()->end();
            }

            Log::warning('Tenant created but the invite email could not be sent', [
                'tenant_id' => $tenant->id,
                'company_name' => $tenant->company_name,
                'admin_email' => $tenant->admin_email,
                'error' => $e->getMessage(),
            ]);
        }

        return $tenant;
    }

    /** Like Tenant::run(), but always restores the previous context, even when the callback throws. */
    private function inTenant(Tenant $tenant, callable $callback): mixed
    {
        $original = tenant();

        tenancy()->initialize($tenant);

        try {
            return $callback($tenant);
        } finally {
            if ($original) {
                tenancy()->initialize($original);
            } else {
                tenancy()->end();
            }
        }
    }

    public function migrateTenant(Tenant $tenant): void
    {
        $this->inTenant($tenant, function () {
            $code = Artisan::call('migrate', config('tenancy.migration_parameters') + ['--database' => 'tenant']);

            if ($code !== 0) {
                throw new RuntimeException('Tenant migration failed: '.trim(Artisan::output()));
            }
        });
    }

    public function sendInvite(Tenant $tenant): void
    {
        $this->inTenant($tenant, function () use ($tenant) {
            $user = User::where('email', $tenant->admin_email)->firstOrFail();
            $token = Password::broker('invites')->createToken($user);
            $user->notify(new TenantInvite($tenant, $token));
        });
    }

    public function assertEmailFree(string $email): void
    {
        $taken = TenantUserEmail::tenantIdFor($email) !== null
            || SuperAdmin::whereRaw('lower(trim(email)) = ?', [$email])->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'admin_email' => 'This email is already in use.',
            ]);
        }
    }
}
