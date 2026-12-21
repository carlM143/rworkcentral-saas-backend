<?php

namespace Tests\Feature\SuperAdmin;

use App\Http\Resources\TenantResource;
use App\Models\Plan;
use App\Models\SuperAdmin;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantProvisioner;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\MysqlTestCase;

#[Group('mysql')]
class TenantControllerTest extends MysqlTestCase
{
    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $admin = SuperAdmin::create(['name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'secret-pass-1', 'is_active' => true]);
        Sanctum::actingAs($admin, ['*']);

        $this->plan = $this->makePlan('basic', true);
    }

    private function makePlan(string $slug, bool $active, bool $trashed = false): Plan
    {
        $plan = Plan::forceCreate([
            'slug' => $slug, 'name' => ucfirst($slug), 'price' => 100,
            'max_employees' => 10, 'modules' => json_encode([]), 'is_active' => $active,
        ]);

        if ($trashed) {
            $plan->delete();
        }

        return $plan;
    }

    /** A tenant row without a database (employees stays null). */
    private function makeTenant(string $id, string $status, ?string $paidUntil, array $extra = []): Tenant
    {
        return Tenant::forceCreate(array_merge([
            'id' => $id,
            'company_name' => "Company $id",
            'admin_name' => "Admin $id",
            'admin_email' => strtolower($id).'@example.com',
            'plan_id' => $this->plan->id,
            'status' => $status,
            'paid_until' => $paidUntil,
        ], $extra));
    }

    public function test_store_creates_tenant_and_returns_201(): void
    {
        $res = $this->postJson('/api/super-admin/tenants', [
            'company_name' => 'Acme Inc',
            'admin_name' => 'Juan Dela Cruz',
            'admin_email' => 'Juan@Acme.com',
            'mobile' => '09170000000',
            'plan_id' => $this->plan->id,
        ]);

        $res->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', 'TEN-0001')
            ->assertJsonPath('data.company_name', 'Acme Inc')
            ->assertJsonPath('data.admin_email', 'juan@acme.com')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.access', 'pending')
            ->assertJsonPath('data.plan.slug', 'basic')
            ->assertJsonPath('data.database', 'rwc_test_tenant_0001')
            ->assertJsonPath('data.employees', 0)
            ->assertJsonPath('data.payments', []);

        $this->assertDatabaseHas('tenants', ['id' => 'TEN-0001']);
    }

    public function test_store_returns_201_with_invite_sent_false_when_mail_fails(): void
    {
        // Real notification channel manager, with a listener that fails like a broken SMTP server.
        Notification::swap(new \Illuminate\Notifications\ChannelManager(app()));
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Notifications\Events\NotificationSending::class,
            fn () => throw new \Symfony\Component\Mailer\Exception\TransportException('Connection refused')
        );

        $res = $this->postJson('/api/super-admin/tenants', [
            'company_name' => 'Acme Inc',
            'admin_name' => 'Juan Dela Cruz',
            'admin_email' => 'juan@acme.com',
            'plan_id' => $this->plan->id,
        ]);

        $res->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('invite_sent', false)
            ->assertJsonPath('message', 'Tenant created, but the invite email could not be sent. Use Resend invite.')
            ->assertJsonPath('data.id', 'TEN-0001');

        $this->assertDatabaseHas('tenants', ['id' => 'TEN-0001']);
        $this->assertSame('TEN-0001', \App\Models\TenantUserEmail::tenantIdFor('juan@acme.com'));
        $this->assertFalse(tenancy()->initialized);
    }

    public function test_store_validation_422_for_missing_fields_and_inactive_plan(): void
    {
        $this->postJson('/api/super-admin/tenants', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['company_name', 'admin_name', 'admin_email', 'plan_id']);

        $hidden = $this->makePlan('hidden', false);
        $gone = $this->makePlan('gone', true, true);

        foreach ([$hidden, $gone] as $plan) {
            $this->postJson('/api/super-admin/tenants', [
                'company_name' => 'Acme', 'admin_name' => 'Juan', 'admin_email' => 'j@acme.com',
                'plan_id' => $plan->id,
            ])->assertStatus(422)->assertJsonValidationErrors(['plan_id']);
        }

        $this->assertSame(0, Tenant::count());
    }

    public function test_record_payment_extends_from_paid_until_when_in_future(): void
    {
        $paidUntil = now()->addDays(10)->startOfDay();
        $this->makeTenant('TEN-0001', 'active', $paidUntil->toDateString());

        $res = $this->postJson('/api/super-admin/tenants/TEN-0001/payments', [
            'amount' => 1500, 'months' => 1, 'reference' => 'REF-1',
        ]);

        $expected = $paidUntil->copy()->addMonthNoOverflow()->toDateString();

        $res->assertCreated()
            ->assertJsonPath('data.paid_until', $expected)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.access', 'open')
            ->assertJsonPath('data.payments.0.period_start', $paidUntil->toDateString())
            ->assertJsonPath('data.payments.0.period_end', $expected)
            ->assertJsonPath('data.payments.0.method', 'manual')
            ->assertJsonPath('data.payments.0.reference', 'REF-1');
    }

    public function test_record_payment_starts_today_when_expired(): void
    {
        $this->makeTenant('TEN-0001', 'pending', null);
        $this->makeTenant('TEN-0002', 'active', now()->subDays(40)->toDateString());

        $expected = now()->startOfDay()->addMonthsNoOverflow(2)->toDateString();

        foreach (['TEN-0001', 'TEN-0002'] as $id) {
            $this->postJson("/api/super-admin/tenants/$id/payments", ['amount' => 100, 'months' => 2])
                ->assertCreated()
                ->assertJsonPath('data.paid_until', $expected)
                ->assertJsonPath('data.status', 'active')
                ->assertJsonPath('data.payments.0.period_start', now()->toDateString());
        }
    }

    public function test_turn_on_with_past_paid_until_sets_pending(): void
    {
        $this->makeTenant('TEN-0001', 'suspended', now()->subDays(5)->toDateString());
        $this->makeTenant('TEN-0002', 'suspended', now()->addDays(5)->toDateString());

        $this->putJson('/api/super-admin/tenants/TEN-0001', ['status' => 'active'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.access', 'pending');

        $this->putJson('/api/super-admin/tenants/TEN-0002', ['status' => 'active'])
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.access', 'open');
    }

    public function test_turn_off_sets_suspended_and_access_ended(): void
    {
        $this->makeTenant('TEN-0001', 'active', now()->addDays(5)->toDateString());

        $this->putJson('/api/super-admin/tenants/TEN-0001', ['status' => 'suspended'])
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended')
            ->assertJsonPath('data.access', 'ended');

        $this->putJson('/api/super-admin/tenants/TEN-0001', ['admin_email' => 'new@example.com', 'company_name' => 'Renamed'])
            ->assertOk()
            ->assertJsonPath('data.company_name', 'Renamed')
            ->assertJsonPath('data.admin_email', 'ten-0001@example.com');
    }

    public function test_index_filters_by_access_and_returns_counts(): void
    {
        $this->makeTenant('TEN-0001', 'active', now()->addDays(5)->toDateString());
        $this->makeTenant('TEN-0002', 'active', now()->addDays(1)->toDateString());
        $this->makeTenant('TEN-0003', 'pending', null);
        $this->makeTenant('TEN-0004', 'suspended', now()->addDays(5)->toDateString());
        $this->makeTenant('TEN-0005', 'active', now()->subDay()->toDateString());

        $res = $this->getJson('/api/super-admin/tenants?access=open')->assertOk();
        $res->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.counts', ['all' => 5, 'open' => 2, 'pending' => 1, 'ended' => 2]);
        $this->assertEqualsCanonicalizing(['TEN-0001', 'TEN-0002'], array_column($res->json('data'), 'id'));
        $this->assertNull($res->json('data.0.employees'));

        $ended = $this->getJson('/api/super-admin/tenants?access=ended')->assertOk();
        $this->assertEqualsCanonicalizing(['TEN-0004', 'TEN-0005'], array_column($ended->json('data'), 'id'));

        // search narrows the counts, access does not
        $this->getJson('/api/super-admin/tenants?search=ten-0003&access=open')
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.counts', ['all' => 1, 'open' => 0, 'pending' => 1, 'ended' => 0]);

        $this->getJson('/api/super-admin/tenants?per_page=2')->assertOk()
            ->assertJsonPath('meta.per_page', 2)->assertJsonPath('meta.last_page', 3);

        $this->getJson('/api/super-admin/tenants/TEN-9999')->assertNotFound();
    }

    public function test_store_hides_internal_error_details_on_provisioning_failure(): void
    {
        $this->mock(TenantProvisioner::class)
            ->shouldReceive('provision')
            ->andThrow(new RuntimeException('SQLSTATE[HY000] host=10.0.0.5 user=root secret'));

        $res = $this->postJson('/api/super-admin/tenants', [
            'company_name' => 'Acme', 'admin_name' => 'Juan', 'admin_email' => 'j@acme.com',
            'plan_id' => $this->plan->id,
        ]);

        $res->assertStatus(500)->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Could not create the tenant. Please try again or check the server log.');
        $this->assertStringNotContainsString('SQLSTATE', $res->getContent());
        $this->assertStringNotContainsString('10.0.0.5', $res->getContent());
    }

    public function test_record_payment_paid_at_allows_tomorrow_but_not_two_days_ahead(): void
    {
        $this->makeTenant('TEN-0001', 'pending', null);

        $this->postJson('/api/super-admin/tenants/TEN-0001/payments', [
            'amount' => 100, 'paid_at' => now()->addDay()->toDateString(),
        ])->assertCreated();

        $this->postJson('/api/super-admin/tenants/TEN-0001/payments', [
            'amount' => 100, 'paid_at' => now()->addDays(2)->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['paid_at']);
    }

    public function test_employee_count_failure_returns_null_and_restores_current_tenant(): void
    {
        $current = $this->makeTenant('TEN-0001', 'active', null, ['database' => 'rwc_test_tenant_0001']);
        $broken = $this->makeTenant('TEN-0002', 'active', null, ['database' => 'rwc_test_tenant_missing']);

        tenancy()->initialize($current);

        try {
            $json = (new TenantResource($broken))->resolve(request());

            $this->assertNull($json['employees']);
            $this->assertSame('TEN-0001', tenant()?->id);
        } finally {
            tenancy()->end();
        }

        // No tenant was current: tenancy ends again afterwards.
        $json = (new TenantResource($broken))->resolve(request());
        $this->assertNull($json['employees']);
        $this->assertFalse(tenancy()->initialized);
    }

    public function test_hris_user_token_cannot_call_tenant_endpoints(): void
    {
        Sanctum::actingAs((new User)->forceFill(['id' => 1]), ['*']);

        // EnsureSuperAdmin returns 401 for a token that is not a SuperAdmin.
        $this->getJson('/api/super-admin/tenants')->assertStatus(401);
        $this->postJson('/api/super-admin/tenants', [])->assertStatus(401);
    }
}
