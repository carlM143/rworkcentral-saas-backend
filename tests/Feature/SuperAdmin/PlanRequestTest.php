<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Plan;
use App\Models\PlanChangeRequest;
use App\Models\SuperAdmin;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlanRequestTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function makePlan(string $name): Plan
    {
        $n = ++$this->seq;

        return Plan::create([
            'slug' => "pr-plan-{$n}",
            'name' => $name,
            'price' => 1000 * $n,
            'max_employees' => 50,
            'modules' => ['Employees'],
            'is_active' => true,
        ]);
    }

    private function signInSuperAdmin(): void
    {
        Sanctum::actingAs(SuperAdmin::create([
            'name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'secret-pass-1', 'is_active' => true,
        ]), ['*']);
    }

    /** @return array{0: Tenant, 1: Plan, 2: Plan, 3: PlanChangeRequest} */
    private function tenantWithRequest(): array
    {
        $from = $this->makePlan('Starter');
        $to = $this->makePlan('Business');
        $tenant = Tenant::forceCreate([
            'id' => 'TEN-0050',
            'company_name' => 'Plan Co',
            'admin_name' => 'Owner',
            'admin_email' => 'ten-0050@example.test',
            'plan_id' => $from->id,
            'status' => 'active',
            'paid_until' => now()->addMonth()->toDateString(),
        ]);
        $req = $tenant->planRequests()->create([
            'from_plan_id' => $from->id,
            'to_plan_id' => $to->id,
            'requested_by_name' => 'Hannah HR',
            'requested_by_email' => 'hannah@plan.test',
            'status' => PlanChangeRequest::STATUS_PENDING,
        ]);

        return [$tenant, $from, $to, $req];
    }

    public function test_tenant_resource_employee_count_excludes_inactive(): void
    {
        foreach ([[2001, 1], [2002, 0], [2003, 1]] as [$empId, $status]) {
            \Illuminate\Support\Facades\DB::table('employees')->insert([
                'emp_id' => $empId, 'firstname' => 'F'.$empId, 'lastname' => 'L', 'birthday' => '1990-01-01',
                'status' => $status, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Same shared SQLite database stands in for the tenant database.
        $tenant = tenant();
        $tenant->setAttribute('database', 'shared');
        $resource = new \App\Http\Resources\TenantResource($tenant);
        $count = new \ReflectionMethod($resource, 'countEmployees');

        $this->assertSame(2, $count->invoke($resource));
    }

    public function test_tenant_resource_shows_pending_request(): void
    {
        $this->signInSuperAdmin();
        [$tenant, , $to, $req] = $this->tenantWithRequest();

        $this->getJson("/api/super-admin/tenants/{$tenant->id}")
            ->assertOk()
            ->assertJsonPath('data.plan_request.id', $req->id)
            ->assertJsonPath('data.plan_request.to_plan_id', $to->id)
            ->assertJsonPath('data.plan_request.to_plan_name', 'Business')
            ->assertJsonPath('data.plan_request.requested_by_name', 'Hannah HR')
            ->assertJsonPath('data.plan_request.requested_by_email', 'hannah@plan.test')
            ->assertJsonPath('data.plan_request.requested_at', $req->updated_at->toIso8601String());

        $row = collect($this->getJson('/api/super-admin/tenants')->assertOk()->json('data'))
            ->firstWhere('id', $tenant->id);
        $this->assertSame('Business', $row['plan_request']['to_plan_name']);

        $req->update(['status' => PlanChangeRequest::STATUS_DISMISSED]);

        $this->getJson("/api/super-admin/tenants/{$tenant->id}")
            ->assertOk()
            ->assertJsonPath('data.plan_request', null);
    }

    public function test_changing_plan_marks_request_done(): void
    {
        $this->signInSuperAdmin();
        [$tenant, $from, $to, $req] = $this->tenantWithRequest();

        // Same plan keeps the request pending.
        $this->putJson("/api/super-admin/tenants/{$tenant->id}", ['plan_id' => $from->id, 'company_name' => 'Renamed'])
            ->assertOk();
        $this->assertSame(PlanChangeRequest::STATUS_PENDING, $req->fresh()->status);

        $this->putJson("/api/super-admin/tenants/{$tenant->id}", ['plan_id' => $to->id])
            ->assertOk()
            ->assertJsonPath('data.plan.id', $to->id)
            ->assertJsonPath('data.plan_request', null);

        $req->refresh();
        $this->assertSame(PlanChangeRequest::STATUS_DONE, $req->status);
        $this->assertNotNull($req->resolved_at);
    }

    public function test_dismiss_marks_request_dismissed(): void
    {
        $this->signInSuperAdmin();
        [$tenant, $from, , $req] = $this->tenantWithRequest();

        $this->postJson("/api/super-admin/tenants/{$tenant->id}/plan-request/dismiss")
            ->assertOk()
            ->assertJsonPath('data.plan_request', null);

        $req->refresh();
        $this->assertSame(PlanChangeRequest::STATUS_DISMISSED, $req->status);
        $this->assertNotNull($req->resolved_at);
        $this->assertSame($from->id, $tenant->fresh()->plan_id);

        $this->postJson("/api/super-admin/tenants/{$tenant->id}/plan-request/dismiss")
            ->assertStatus(404)
            ->assertExactJson(['success' => false, 'message' => 'No pending plan request.']);
    }

    public function test_dismiss_requires_super_admin(): void
    {
        [$tenant] = $this->tenantWithRequest();

        $this->postJson("/api/super-admin/tenants/{$tenant->id}/plan-request/dismiss")
            ->assertUnauthorized();
    }

    public function test_402_body_has_payment_instructions(): void
    {
        Sanctum::actingAs(\App\Models\User::factory()->create([
            'role_id' => \App\Models\Role::firstOrCreate(['name' => 'Administrator'])->id,
        ]));
        Tenant::forceCreate([
            'id' => 'TEN-0051', 'company_name' => 'Ended Co', 'admin_name' => 'Owner',
            'admin_email' => 'ten-0051@example.test', 'status' => 'active',
            'paid_until' => now()->subDay()->toDateString(),
        ]);
        Tenant::forceCreate([
            'id' => 'TEN-0052', 'company_name' => 'Pending Co', 'admin_name' => 'Owner',
            'admin_email' => 'ten-0052@example.test', 'status' => 'pending',
        ]);
        config(['billing.payment_instructions' => "Pay by GCash\nthen send the receipt."]);

        $this->withHeaders(['X-Tenant' => 'TEN-0051'])
            ->getJson('/api/admin/billing')
            ->assertStatus(402)
            ->assertExactJson([
                'success' => false,
                'subscription' => 'ended',
                'message' => 'Your subscription has ended. Please contact us to renew.',
                'payment_instructions' => "Pay by GCash\nthen send the receipt.",
            ]);

        $this->withHeaders(['X-Tenant' => 'TEN-0052'])
            ->getJson('/api/me')
            ->assertStatus(402)
            ->assertExactJson([
                'success' => false,
                'subscription' => 'pending',
                'message' => 'Your subscription is awaiting payment.',
                'payment_instructions' => "Pay by GCash\nthen send the receipt.",
            ]);
    }
}
