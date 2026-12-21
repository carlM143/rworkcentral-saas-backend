<?php

namespace Tests\Feature\Tenancy;

use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantUserEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * SQLite: central and tenant tables share one database, and the test tenant
 * TEN-TEST (active) is current, with X-Tenant: TEN-TEST on every request.
 */
class TenantRoutingTest extends TestCase
{
    use RefreshDatabase;

    private const UNAUTHENTICATED = ['success' => false, 'message' => 'Unauthenticated.'];

    private function admin(): User
    {
        return User::factory()->create([
            'email' => 'admin@acme.test',
            'password' => 'password',
            'role_id' => Role::firstOrCreate(['name' => 'Administrator'])->id,
        ]);
    }

    private function otherTenant(string $id, string $status, ?string $paidUntil): Tenant
    {
        return Tenant::create([
            'id' => $id,
            'company_name' => "Company {$id}",
            'admin_name' => 'Owner',
            'admin_email' => strtolower($id).'@example.test',
            'status' => $status,
            'paid_until' => $paidUntil,
        ]);
    }

    public function test_missing_tenant_header_returns_401_on_admin_route(): void
    {
        Sanctum::actingAs($this->admin());

        $this->withHeaders(['X-Tenant' => ''])
            ->getJson('/api/admin/settings/system')
            ->assertUnauthorized()
            ->assertExactJson(self::UNAUTHENTICATED);
    }

    public function test_unknown_tenant_returns_401(): void
    {
        Sanctum::actingAs($this->admin());

        $this->withHeaders(['X-Tenant' => 'TEN-9999'])
            ->getJson('/api/admin/settings/system')
            ->assertUnauthorized()
            ->assertExactJson(self::UNAUTHENTICATED);

        $this->withHeaders(['X-Tenant' => 'TEN-9999'])
            ->getJson('/api/me')
            ->assertUnauthorized()
            ->assertExactJson(self::UNAUTHENTICATED);
    }

    public function test_pending_tenant_returns_402_pending(): void
    {
        Sanctum::actingAs($this->admin());
        $this->otherTenant('TEN-0002', 'pending', null);

        $this->withHeaders(['X-Tenant' => 'TEN-0002'])
            ->getJson('/api/me')
            ->assertStatus(402)
            ->assertExactJson([
                'success' => false,
                'subscription' => 'pending',
                'message' => 'Your subscription is awaiting payment.',
                'payment_instructions' => config('billing.payment_instructions'),
            ]);
    }

    public function test_suspended_tenant_returns_402_ended(): void
    {
        Sanctum::actingAs($this->admin());
        $this->otherTenant('TEN-0003', 'suspended', now()->addMonth()->toDateString());

        $this->withHeaders(['X-Tenant' => 'TEN-0003'])
            ->getJson('/api/employee/profile')
            ->assertStatus(402)
            ->assertExactJson([
                'success' => false,
                'subscription' => 'ended',
                'message' => 'Your subscription has ended. Please contact us to renew.',
                'payment_instructions' => config('billing.payment_instructions'),
            ]);
    }

    public function test_active_tenant_reaches_the_route(): void
    {
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'admin@acme.test');
    }

    public function test_login_finds_tenant_by_email_and_returns_tenant_in_response(): void
    {
        $user = $this->admin();

        $this->withHeaders(['X-Tenant' => ''])
            ->postJson('/api/login', ['email' => '  ADMIN@Acme.test ', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.tenant', [
                'id' => 'TEN-TEST',
                'company_name' => 'Test Tenant',
                'access' => 'open',
            ])
            ->assertJsonStructure(['data' => ['token', 'token_type']]);

        // Login restores the context it found (the test tenant here).
        $this->assertTrue(tenancy()->initialized);
        $this->assertSame('TEN-TEST', tenant('id'));
    }

    public function test_login_unknown_email_returns_401_same_message(): void
    {
        $this->admin();

        $unknown = $this->postJson('/api/login', ['email' => 'nobody@nowhere.test', 'password' => 'password']);
        $wrong = $this->postJson('/api/login', ['email' => 'admin@acme.test', 'password' => 'wrong-password']);

        $unknown->assertUnauthorized();
        $wrong->assertUnauthorized();
        $this->assertSame($wrong->json(), $unknown->json());
        $this->assertSame([
            'success' => false,
            'message' => 'The provided credentials are incorrect.',
        ], $unknown->json());
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_with_stale_lookup_row_still_checks_a_hash(): void
    {
        // The lookup row points at the tenant, but no such user is there.
        TenantUserEmail::create(['email' => 'ghost@acme.test', 'tenant_id' => 'TEN-TEST']);

        Hash::shouldReceive('check')->once()->andReturnFalse();

        $this->postJson('/api/login', ['email' => 'ghost@acme.test', 'password' => 'password'])
            ->assertUnauthorized()
            ->assertExactJson([
                'success' => false,
                'message' => 'The provided credentials are incorrect.',
            ]);
    }

    public function test_login_for_expired_tenant_returns_402_without_token(): void
    {
        $user = $this->admin();
        Tenant::whereKey('TEN-TEST')->update(['paid_until' => now()->subDay()->toDateString()]);
        $before = DB::table('personal_access_tokens')->count();

        $this->postJson('/api/login', ['email' => 'admin@acme.test', 'password' => 'password'])
            ->assertStatus(402)
            ->assertExactJson([
                'success' => false,
                'subscription' => 'ended',
                'message' => 'Your subscription has ended. Please contact us to renew.',
                'payment_instructions' => config('billing.payment_instructions'),
            ]);

        $this->assertSame($before, DB::table('personal_access_tokens')->count());
        // A correct password is not a failed attempt.
        $this->assertSame(0, (int) $user->fresh()->failed_login_attempts);
    }

    public function test_login_for_pending_tenant_returns_402_pending(): void
    {
        $this->admin();
        Tenant::whereKey('TEN-TEST')->update(['status' => 'pending']);

        $this->postJson('/api/login', ['email' => 'admin@acme.test', 'password' => 'password'])
            ->assertStatus(402)
            ->assertJsonPath('subscription', 'pending');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_failed_login_leaves_no_tenancy_behind(): void
    {
        $this->admin();
        tenancy()->end();

        $this->postJson('/api/login', ['email' => 'admin@acme.test', 'password' => 'wrong-password'])
            ->assertUnauthorized();

        $this->assertFalse(tenancy()->initialized);
    }

    public function test_super_admin_routes_do_not_initialize_tenancy(): void
    {
        tenancy()->end();

        $this->withHeaders(['X-Tenant' => 'TEN-TEST'])
            ->getJson('/api/super-admin/ping')
            ->assertOk();

        $this->assertFalse(tenancy()->initialized);
    }

    public function test_system_status_without_tenant_returns_defaults(): void
    {
        // The test tenant's own settings differ from the defaults.
        DB::table('system_settings')->insert([
            'group' => 'general',
            'value' => json_encode(['system_name' => 'Acme HR']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson('/api/system-status')
            ->assertOk()
            ->assertJsonPath('data.system_name', 'Acme HR');

        $this->withHeaders(['X-Tenant' => ''])
            ->getJson('/api/system-status')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.system_name', 'RWorkCentral HRIS')
            ->assertJsonPath('data.maintenance.enabled', false);

        $this->assertFalse(tenancy()->initialized);
    }
}
