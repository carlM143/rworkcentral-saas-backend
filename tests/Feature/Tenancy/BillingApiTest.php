<?php

namespace Tests\Feature\Tenancy;

use App\Models\Plan;
use App\Models\PlanChangeRequest;
use App\Models\Role;
use App\Models\TenantPayment;
use App\Models\User;
use App\Support\PlanAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillingApiTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function signInAdmin(): void
    {
        Sanctum::actingAs(User::factory()->create([
            'role_id' => Role::firstOrCreate(['name' => 'Administrator'])->id,
        ]));
    }

    private function makePlan(array $attrs = []): Plan
    {
        $n = ++$this->seq;

        return Plan::create(array_merge([
            'slug' => "billing-plan-{$n}",
            'name' => "Billing Plan {$n}",
            'price' => 1000,
            'max_employees' => 50,
            'modules' => ['Employees'],
            'is_active' => true,
        ], $attrs));
    }

    private function setTenantPlan(?Plan $plan, ?string $paidUntil = null): void
    {
        $tenant = tenant();
        $tenant->plan_id = $plan?->id;
        if ($paidUntil) {
            $tenant->paid_until = $paidUntil;
        }
        $tenant->save();
        $tenant->unsetRelation('plan');
        PlanAccess::flush();
    }

    public function test_returns_real_subscription(): void
    {
        $this->signInAdmin();
        $plan = $this->makePlan(['price' => 3999, 'max_employees' => 100, 'modules' => ['Employees', 'Payroll']]);
        $this->setTenantPlan($plan, '2027-01-10');
        TenantPayment::create([
            'tenant_id' => tenant()->id, 'amount' => 3999, 'months' => 1, 'paid_at' => '2026-12-10',
            'period_start' => '2026-12-10', 'period_end' => '2027-01-10', 'method' => 'gcash', 'reference' => 'REF-123',
        ]);

        $this->getJson('/api/admin/billing')
            ->assertOk()
            ->assertJsonPath('data.company_name', 'Test Tenant')
            ->assertJsonPath('data.plan.name', $plan->name)
            ->assertJsonPath('data.plan.is_current', true)
            ->assertJsonPath('data.plan.modules', ['Employees', 'Payroll'])
            ->assertJsonPath('data.paid_until', '2027-01-10')
            ->assertJsonPath('data.next_payment.amount', 3999)
            ->assertJsonPath('data.next_payment.due_on', '2027-01-10')
            ->assertJsonPath('data.employees.limit', 100)
            ->assertJsonPath('data.employees.used', 0)
            ->assertJsonPath('data.payments.0.reference', 'REF-123')
            ->assertJsonPath('data.payments.0.paid_at', '2026-12-10')
            ->assertJsonPath('data.pending_request', null)
            ->assertJson(fn ($json) => $json->has('data.payment_instructions')->etc());

        $this->assertNotSame('', $this->getJson('/api/admin/billing')->json('data.payment_instructions'));
    }

    public function test_employee_usage_counts_only_active_employees(): void
    {
        $this->signInAdmin();
        $this->setTenantPlan($this->makePlan(['max_employees' => 10]));

        foreach ([[1001, 1], [1002, 1], [1003, 0]] as [$empId, $status]) {
            \Illuminate\Support\Facades\DB::table('employees')->insert([
                'emp_id' => $empId, 'firstname' => 'F'.$empId, 'lastname' => 'L', 'birthday' => '1990-01-01',
                'status' => $status, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->getJson('/api/admin/billing')
            ->assertOk()
            ->assertJsonPath('data.employees.used', 2);
    }

    public function test_promo_price_used_for_next_payment(): void
    {
        $this->signInAdmin();
        $plan = $this->makePlan(['price' => 1000, 'discount_percent' => 20, 'discount_label' => 'Launch']);
        $this->setTenantPlan($plan, now()->addDays(20)->toDateString());

        $this->assertTrue($plan->fresh()->is_discount_active);
        $res = $this->getJson('/api/admin/billing')->assertOk();

        $this->assertEquals($plan->fresh()->effective_price, $res->json('data.next_payment.amount'));
        $this->assertEquals(800, $res->json('data.next_payment.amount'));
        $res->assertJsonPath('data.plan.is_discount_active', true)
            ->assertJsonPath('data.plan.discount_percent', 20);
    }

    public function test_no_plan(): void
    {
        $this->signInAdmin();
        $this->setTenantPlan(null);

        $this->getJson('/api/admin/billing')
            ->assertOk()
            ->assertJsonPath('data.plan', null)
            ->assertJsonPath('data.next_payment', null)
            ->assertJsonPath('data.employees.limit', 0);
    }

    public function test_unlimited_plan_reports_zero_limit(): void
    {
        $this->signInAdmin();
        $this->setTenantPlan($this->makePlan(['max_employees' => 0]));

        $this->getJson('/api/admin/billing')
            ->assertOk()
            ->assertJsonPath('data.employees.limit', 0)
            ->assertJsonPath('data.plan.max_employees', 0);
    }

    public function test_soft_deleted_current_plan_still_shown_not_offered(): void
    {
        $this->signInAdmin();
        $gone = $this->makePlan(['name' => 'Gone Plan']);
        $other = $this->makePlan(['name' => 'Other Plan']);
        $hidden = $this->makePlan(['name' => 'Hidden Plan', 'is_active' => false]);
        $this->setTenantPlan($gone, now()->addDays(10)->toDateString());
        $gone->delete();
        PlanAccess::flush();
        tenant()->unsetRelation('plan');

        $res = $this->getJson('/api/admin/billing')->assertOk()
            ->assertJsonPath('data.plan.name', 'Gone Plan');

        $ids = collect($res->json('data.plans'))->pluck('id')->all();
        $this->assertContains($other->id, $ids);
        $this->assertNotContains($gone->id, $ids);
        $this->assertNotContains($hidden->id, $ids);
    }

    public function test_request_plan_creates_pending_and_replaces(): void
    {
        $this->signInAdmin();
        $current = $this->makePlan();
        $a = $this->makePlan();
        $b = $this->makePlan();
        $this->setTenantPlan($current, now()->addDays(10)->toDateString());

        $this->postJson('/api/admin/billing/plan-request', ['plan_id' => $a->id])
            ->assertCreated()
            ->assertJsonPath('data.to_plan_id', $a->id);
        $this->postJson('/api/admin/billing/plan-request', ['plan_id' => $b->id])
            ->assertCreated()
            ->assertJsonPath('data.to_plan_id', $b->id)
            ->assertJsonPath('data.to_plan_name', $b->name);

        $rows = PlanChangeRequest::where('tenant_id', tenant()->id)->get();
        $this->assertCount(1, $rows);
        $this->assertSame('pending', $rows[0]->status);
        $this->assertSame($b->id, $rows[0]->to_plan_id);
        $this->assertSame($current->id, $rows[0]->from_plan_id);

        $this->getJson('/api/admin/billing')
            ->assertJsonPath('data.pending_request.to_plan_id', $b->id);
    }

    public function test_request_current_plan_is_422(): void
    {
        $this->signInAdmin();
        $current = $this->makePlan();
        $this->setTenantPlan($current);

        $this->postJson('/api/admin/billing/plan-request', ['plan_id' => $current->id])->assertStatus(422);
        $this->assertSame(0, PlanChangeRequest::count());
    }

    public function test_request_inactive_or_deleted_plan_is_422(): void
    {
        $this->signInAdmin();
        $this->setTenantPlan($this->makePlan());
        $inactive = $this->makePlan(['is_active' => false]);
        $deleted = $this->makePlan();
        $deleted->delete();

        $this->postJson('/api/admin/billing/plan-request', ['plan_id' => $inactive->id])->assertStatus(422);
        $this->postJson('/api/admin/billing/plan-request', ['plan_id' => $deleted->id])->assertStatus(422);
        $this->assertSame(0, PlanChangeRequest::count());
    }

    public function test_user_without_privilege_gets_403(): void
    {
        $role = Role::create(['name' => 'No Billing Role']);
        Sanctum::actingAs(User::factory()->create(['role_id' => $role->id]));
        $plan = $this->makePlan();

        $this->getJson('/api/admin/billing')->assertStatus(403);
        $this->postJson('/api/admin/billing/plan-request', ['plan_id' => $plan->id])->assertStatus(403);
    }
}
