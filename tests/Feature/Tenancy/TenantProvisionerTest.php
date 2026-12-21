<?php

namespace Tests\Feature\Tenancy;

use App\Models\Plan;
use App\Models\SuperAdmin;
use App\Models\Tenant;
use App\Models\TenantUserEmail;
use App\Models\User;
use App\Notifications\TenantInvite;
use App\Tenancy\TenantProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\MysqlTestCase;

#[Group('mysql')]
class TenantProvisionerTest extends MysqlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function data(string $email = 'Juan@Acme.com'): array
    {
        $plan = Plan::query()->first() ?? Plan::forceCreate(['slug' => 'basic', 'name' => 'Basic', 'price' => 0, 'modules' => json_encode([])]);

        return [
            'company_name' => 'Acme Inc',
            'admin_name' => 'Juan Dela Cruz',
            'admin_email' => $email,
            'mobile' => '09170000000',
            'plan_id' => $plan->id,
        ];
    }

    private function testDatabases(): array
    {
        return array_map(
            fn ($r) => $r->SCHEMA_NAME,
            DB::select("select SCHEMA_NAME from information_schema.SCHEMATA where SCHEMA_NAME like 'rwc\\_test\\_tenant\\_%'")
        );
    }

    public function test_provision_creates_database_with_tables_admin_and_invite(): void
    {
        $tenant = app(TenantProvisioner::class)->provision($this->data());

        $this->assertSame('TEN-0001', $tenant->id);
        $this->assertSame(['rwc_test_tenant_0001'], $this->testDatabases());
        $this->assertSame('pending', $tenant->fresh()->status);
        $this->assertSame('rwc_test_tenant_0001', $tenant->fresh()->database);
        $this->assertSame('TEN-0001', TenantUserEmail::tenantIdFor('juan@acme.com'));

        $tenant->run(function () {
            $this->assertTrue(Schema::hasTable('employees'));
            $user = User::where('email', 'juan@acme.com')->first();
            $this->assertNotNull($user);
            $this->assertSame('Administrator', $user->role->name);
            $this->assertGreaterThan(0, DB::table('privileges')->count());
            $this->assertSame(1, DB::table('password_reset_tokens')->where('email', 'juan@acme.com')->count());
            Notification::assertSentTo($user, TenantInvite::class);
        });
    }

    public function test_rejects_email_used_by_other_tenant_or_super_admin(): void
    {
        SuperAdmin::create(['name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'secret-pass-1']);

        try {
            app(TenantProvisioner::class)->provision($this->data('  Owner@Example.com '));
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('admin_email', $e->errors());
        }

        $this->assertSame([], $this->testDatabases());
        $this->assertSame(0, Tenant::count());

        app(TenantProvisioner::class)->provision($this->data('juan@acme.com'));

        $this->expectException(ValidationException::class);
        app(TenantProvisioner::class)->provision($this->data('JUAN@acme.com'));
    }

    public function test_failure_after_database_created_cleans_up(): void
    {
        config([
            'tenancy.migration_parameters.--schema-path' => base_path('tests/Fixtures/none.sql'),
            'tenancy.migration_parameters.--path' => [base_path('tests/Fixtures/failing-migration')],
        ]);

        try {
            app(TenantProvisioner::class)->provision($this->data());
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Could not create the tenant database', $e->getMessage());
        }

        $this->assertSame([], $this->testDatabases());
        $this->assertSame(0, Tenant::count());
        $this->assertSame(0, TenantUserEmail::count());
        $this->assertFalse(tenancy()->initialized);
    }

    public function test_mail_failure_leaves_tenancy_ended(): void
    {
        $provisioner = app(TenantProvisioner::class);

        // Admin row missing makes sendInvite fail inside the tenant callback.
        $tenant = $provisioner->provision($this->data());
        $tenant->run(fn () => User::query()->delete());

        try {
            $provisioner->sendInvite($tenant);
            $this->fail('Expected an exception');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $this->assertFalse(tenancy()->initialized);
        }
    }
}
