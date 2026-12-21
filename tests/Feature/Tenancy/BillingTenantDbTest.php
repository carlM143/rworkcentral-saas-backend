<?php

namespace Tests\Feature\Tenancy;

use App\Models\Plan;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantProvisioner;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\MysqlTestCase;

/**
 * Real MySQL: the billing endpoints inside a real tenant (central plans table
 * must be read through the central connection, not the tenant DB).
 */
#[Group('mysql')]
class BillingTenantDbTest extends MysqlTestCase
{
    private Tenant $tenant;

    private Plan $other;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $plan = Plan::create(['slug' => 'basic', 'name' => 'Basic', 'price' => 500, 'max_employees' => 10, 'modules' => ['Employees'], 'is_active' => true]);
        $this->other = Plan::create(['slug' => 'pro', 'name' => 'Pro', 'price' => 900, 'max_employees' => 50, 'modules' => ['Employees'], 'is_active' => true]);

        $this->tenant = app(TenantProvisioner::class)->provision([
            'company_name' => 'Billing Co',
            'admin_name' => 'Bill Admin',
            'admin_email' => 'bill@billing.test',
            'plan_id' => $plan->id,
        ]);
        $this->tenant->forceFill([
            'status' => Tenant::STATUS_ACTIVE,
            'paid_until' => now()->addMonth()->toDateString(),
        ])->save();

        tenancy()->initialize($this->tenant);
        try {
            $user = User::factory()->create([
                'role_id' => Role::firstOrCreate(['name' => 'Administrator'])->id,
            ]);
            $this->token = $user->createToken('test')->plainTextToken;
        } finally {
            tenancy()->end();
        }
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    private function headers(): array
    {
        return ['Authorization' => 'Bearer '.$this->token, 'X-Tenant' => $this->tenant->id];
    }

    public function test_billing_show_and_plan_request_work_in_a_real_tenant(): void
    {
        $this->withHeaders($this->headers())->getJson('/api/admin/billing')
            ->assertOk()
            ->assertJsonPath('data.plan.name', 'Basic')
            ->assertJsonPath('data.employees.limit', 10);

        $this->withHeaders($this->headers())
            ->postJson('/api/admin/billing/plan-request', ['plan_id' => $this->other->id])
            ->assertCreated()
            ->assertJsonPath('data.to_plan_id', $this->other->id);
    }
}
