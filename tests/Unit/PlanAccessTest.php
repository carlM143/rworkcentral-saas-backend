<?php

namespace Tests\Unit;

use App\Models\Plan;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlanAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanAccessTest extends TestCase
{
    use RefreshDatabase;

    private int $planSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        PlanAccess::flush();
    }

    private function makePlan(array $modules): Plan
    {
        $this->planSeq++;

        return Plan::create([
            'slug' => 'test-plan-'.$this->planSeq,
            'name' => 'Test Plan '.$this->planSeq,
            'price' => 100,
            'modules' => $modules,
        ]);
    }

    private function planTenant(array $modules): void
    {
        $tenant = tenant();
        $tenant->plan_id = $this->makePlan($modules)->id;
        $tenant->save();
        $tenant->unsetRelation('plan');
        PlanAccess::flush();
    }

    public function test_no_plan_allows_everything(): void
    {
        $this->assertNull(PlanAccess::allowedModules());
        $this->assertTrue(PlanAccess::allowsPrivilege('payroll', 'payroll_groups.view'));
        $this->assertSame([], PlanAccess::deniedPrivilegeKeys());
    }

    public function test_plan_blocks_modules_outside_it(): void
    {
        $this->planTenant(['Employees', 'Employee Portal', 'Timekeeping']);
        $this->assertTrue(PlanAccess::allowsPrivilege('employees', 'directory.view'));
        $this->assertTrue(PlanAccess::allowsPrivilege('drivers', 'directory.view'));
        $this->assertFalse(PlanAccess::allowsPrivilege('payroll', 'payroll_groups.view'));
        $this->assertFalse(PlanAccess::allowsPrivilege('compensation', 'wage_orders.view'));
        $this->assertTrue(PlanAccess::allowsPrivilege('dashboard', 'dashboard.view'));
        $this->assertFalse(PlanAccess::allowsPrivilege('settings', 'roles.view'));
        $this->assertTrue(PlanAccess::allowsPrivilege('settings', 'company.view'));
        $this->assertContains('payroll:payroll_groups.view', PlanAccess::deniedPrivilegeKeys());
    }

    public function test_feature_rules(): void
    {
        $this->planTenant(['Approval Center', 'Employee Portal']);
        $this->assertTrue(PlanAccess::allowsPrivilege('approvals', 'leaves.view'));
        $this->assertFalse(PlanAccess::allowsPrivilege('approvals', 'oba.view'));
        $this->assertFalse(PlanAccess::allowsPrivilege('employee_portal', 'leave.view'));
        $this->assertTrue(PlanAccess::allowsPrivilege('employee_portal', 'dashboard.view'));
        $this->assertTrue(PlanAccess::allowsPrivilege('portal', 'employee'));
    }

    public function test_employee_portal_off_blocks_employee_sign_in(): void
    {
        $this->planTenant(['Employees']);
        $this->assertFalse(PlanAccess::allowsPrivilege('portal', 'employee'));
        $this->assertTrue(PlanAccess::allowsPrivilege('portal', 'admin'));
    }

    public function test_explicit_action_names_resolve_their_feature(): void
    {
        $this->planTenant(['Employees']);
        $this->assertFalse(PlanAccess::allowsPrivilege('timekeeping', 'view'));
    }

    public function test_paths_longest_prefix(): void
    {
        $this->planTenant(['Reports & Analytics', 'Employee Portal']);
        $this->assertTrue(PlanAccess::allowsPath('admin', 'reports/payroll'));
        $this->assertFalse(PlanAccess::allowsPath('admin', 'reports/contributions/sss'));
        $this->assertTrue(PlanAccess::allowsPath('admin', 'dashboard/stats'));
        $this->assertFalse(PlanAccess::allowsPath('admin', 'no-such-segment'));
        $this->assertTrue(PlanAccess::allowsPath('admin', 'supervisor-approvals/{id}'));
        $this->assertTrue(PlanAccess::allowsPath('employee', 'profile'));
        $this->assertFalse(PlanAccess::allowsPath('employee', 'payslips'));
    }

    public function test_employee_area_needs_employee_portal(): void
    {
        $this->planTenant(['Payroll']);
        $this->assertFalse(PlanAccess::allowsPath('employee', 'payslips'));
        $this->assertFalse(PlanAccess::allowsPath('employee', 'profile'));
    }

    public function test_memo_is_per_tenant(): void
    {
        $this->planTenant(['Employees']);
        $this->assertSame(['Employees'], PlanAccess::allowedModules());

        $two = Tenant::create([
            'id' => 'TEN-TWO',
            'company_name' => 'Two',
            'admin_name' => 'Two Admin',
            'admin_email' => 'admin@two.test',
            'plan_id' => $this->makePlan(['Payroll', 'Loans'])->id,
            'status' => 'active',
            'paid_until' => now()->addYear()->toDateString(),
        ]);

        // No flush: the memo must follow the initialized tenant.
        tenancy()->initialize($two);
        $this->assertSame(['Payroll', 'Loans'], PlanAccess::allowedModules());

        tenancy()->initialize(Tenant::find('TEN-TEST'));
        $this->assertSame(['Employees'], PlanAccess::allowedModules());
    }

    public function test_administrator_is_limited_by_plan(): void
    {
        $this->planTenant(['Employees']);
        $admin = User::factory()->create([
            'role_id' => Role::firstOrCreate(['name' => 'Administrator'])->id,
        ]);

        $this->assertTrue($admin->hasPrivilege('employees', 'directory.view'));
        $this->assertFalse($admin->hasPrivilege('payroll', 'payroll_groups.view'));
    }

    public function test_unmapped_path_is_allowed_without_a_plan(): void
    {
        $this->assertTrue(PlanAccess::allowsPath('admin', 'no-such-segment'));
    }

    public function test_soft_deleted_plan_still_gates(): void
    {
        $this->planTenant(['Employees']);
        Plan::find(tenant()->plan_id)->delete();
        tenant()->unsetRelation('plan');
        PlanAccess::flush();

        $this->assertSame(['Employees'], PlanAccess::allowedModules());
        $this->assertFalse(PlanAccess::allowsPrivilege('payroll', 'payroll_groups.view'));
    }

    public function test_missing_plan_row_means_all_modules(): void
    {
        $tenant = tenant();
        $tenant->plan_id = 999999;
        // Not saved: the FK would reject a plan_id with no row.
        $tenant->unsetRelation('plan');
        PlanAccess::flush();

        $this->assertNull(PlanAccess::allowedModules());
    }
}
