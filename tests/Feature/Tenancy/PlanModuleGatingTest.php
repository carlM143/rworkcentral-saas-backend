<?php

namespace Tests\Feature\Tenancy;

use App\Models\Plan;
use App\Models\Privilege;
use App\Models\Role;
use App\Models\User;
use App\Support\PlanAccess;
use Database\Seeders\PrivilegeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlanModuleGatingTest extends TestCase
{
    use RefreshDatabase;

    private int $planSeq = 0;

    private const DENIED = 'This module is not included in your plan.';

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->name() !== 'test_unauthenticated_call_stays_401') {
            $this->signIn();
        }
    }

    private function signIn(): void
    {
        Sanctum::actingAs(User::factory()->create([
            'role_id' => Role::firstOrCreate(['name' => 'Administrator'])->id,
        ]));
    }

    private function planTenant(?array $modules): void
    {
        $tenant = tenant();
        $tenant->plan_id = $modules === null ? null : Plan::create([
            'slug' => 'gate-plan-'.(++$this->planSeq),
            'name' => 'Gate Plan '.$this->planSeq,
            'price' => 100,
            'modules' => $modules,
        ])->id;
        $tenant->save();
        $tenant->unsetRelation('plan');
        PlanAccess::flush();
    }

    public function test_blocked_admin_route_returns_403(): void
    {
        $this->planTenant(['Employees']);

        $this->getJson('/api/admin/payroll-groups')
            ->assertStatus(403)
            ->assertJson(['message' => self::DENIED]);
    }

    public function test_allowed_admin_route_passes(): void
    {
        $this->planTenant(['Employees']);

        $this->assertNotSame(403, $this->getJson('/api/admin/employees')->status());
    }

    public function test_roles_blocked_without_roles_and_permissions(): void
    {
        $starter = ['Employees', 'Employee Portal', 'Timekeeping', 'Schedules', 'Leave Management',
            'Holiday Management', 'Payroll', 'Contributions', 'Approval Center'];
        $this->planTenant($starter);

        $this->getJson('/api/admin/roles')
            ->assertStatus(403)
            ->assertJson(['message' => self::DENIED]);

        $this->planTenant([...$starter, 'Roles & Permissions']);
        $this->assertNotSame(403, $this->getJson('/api/admin/roles')->status());
    }

    public function test_government_reports_split(): void
    {
        $this->planTenant(['Reports & Analytics']);

        $this->assertNotSame(403, $this->getJson('/api/admin/reports/payroll')->status());
        $this->getJson('/api/admin/reports/contributions/sss')->assertStatus(403);
    }

    public function test_employee_routes_need_employee_portal(): void
    {
        $this->planTenant(['Payroll']);
        $this->getJson('/api/employee/payslips')
            ->assertStatus(403)
            ->assertJson(['message' => self::DENIED]);

        $this->planTenant(['Payroll', 'Employee Portal']);
        $this->assertNotSame(403, $this->getJson('/api/employee/payslips')->status());
    }

    public function test_no_plan_blocks_nothing(): void
    {
        $this->planTenant(null);

        $this->assertNotSame(403, $this->getJson('/api/admin/payroll-groups')->status());
    }

    private const STARTER = ['Employees', 'Employee Portal', 'Timekeeping', 'Schedules', 'Leave Management',
        'Holiday Management', 'Payroll', 'Contributions', 'Approval Center'];

    /** Sign in as a non-admin role holding the given "module:name" privileges. */
    private function signInWithPrivileges(array $keys): Role
    {
        $this->seed(PrivilegeSeeder::class);
        $role = Role::create(['name' => 'Gate Role '.uniqid()]);
        $role->privileges()->sync(Privilege::query()->get()
            ->filter(fn ($p) => in_array("{$p->module}:{$p->name}", $keys, true))->pluck('id')->all());
        Sanctum::actingAs(User::factory()->create(['role_id' => $role->id]));

        return $role;
    }

    public function test_me_returns_plan_denied(): void
    {
        $this->signInWithPrivileges(['payroll:payroll_groups.view', 'employees:directory.view']);
        $this->planTenant(['Employees']);

        $res = $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.user.plan_modules', ['Employees']);

        $denied = $res->json('data.user.plan_denied');
        $this->assertContains('payroll:payroll_groups.view', $denied);
        $this->assertNotContains('employees:directory.view', $denied);

        $modules = collect($res->json('data.user.privileges'))->pluck('module')->all();
        $this->assertNotContains('payroll', $modules);
        $this->assertContains('employees', $modules);
    }

    public function test_me_no_plan_has_null_modules_and_empty_denied(): void
    {
        $this->signInWithPrivileges(['payroll:payroll_groups.view']);
        $this->planTenant(null);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.user.plan_modules', null)
            ->assertJsonPath('data.user.plan_denied', []);
    }

    public function test_login_returns_plan_denied(): void
    {
        $this->planTenant(['Employees']);
        $user = User::factory()->create([
            'email' => 'gate-login@example.com',
            'password' => 'password',
        ]);

        $res = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password']);

        $res->assertOk()->assertJsonPath('data.user.plan_modules', ['Employees']);
        $this->assertContains('payroll:payroll_groups.view', $res->json('data.user.plan_denied'));
    }

    public function test_roles_catalog_hides_blocked_privileges(): void
    {
        $this->seed(PrivilegeSeeder::class);
        $this->planTenant([...self::STARTER, 'Roles & Permissions']);

        $res = $this->getJson('/api/admin/roles/catalog')->assertOk();
        $keys = collect($res->json('data.modules'))->pluck('key')->all();

        $this->assertNotContains('loans', $keys);
        $this->assertNotContains('wfh', $keys);
        $this->assertContains('payroll', $keys);
    }

    public function test_role_save_keeps_blocked_privileges(): void
    {
        $this->seed(PrivilegeSeeder::class);
        $this->planTenant([...self::STARTER, 'Roles & Permissions']);

        $loans = Privilege::where(['module' => 'loans', 'name' => 'types.view'])->firstOrFail();
        $loansNew = Privilege::where(['module' => 'loans', 'name' => 'types.create'])->firstOrFail();
        $emp = Privilege::where(['module' => 'employees', 'name' => 'directory.view'])->firstOrFail();
        $role = Role::create(['name' => 'Kept Role']);
        $role->privileges()->sync([$loans->id]);

        $this->putJson("/api/admin/roles/{$role->id}/privileges", [
            'privilege_ids' => [$emp->id, $loansNew->id],
        ])->assertOk();

        $ids = $role->fresh()->privileges()->pluck('privileges.id')->all();
        $this->assertContains($loans->id, $ids);
        $this->assertContains($emp->id, $ids);
        $this->assertNotContains($loansNew->id, $ids);
    }

    public function test_administrator_role_counts_only_allowed_privileges(): void
    {
        $this->seed(PrivilegeSeeder::class);
        $this->planTenant([...self::STARTER, 'Roles & Permissions']);

        $admin = Role::firstOrCreate(['name' => 'Administrator']);
        $res = $this->getJson("/api/admin/roles/{$admin->id}")->assertOk();

        $this->assertLessThan(Privilege::count(), $res->json('data.privileges_count'));
        $this->assertNotContains(
            Privilege::where(['module' => 'loans', 'name' => 'types.view'])->value('id'),
            $res->json('data.privilege_ids'),
        );
    }

    public function test_unauthenticated_call_stays_401(): void
    {
        $this->planTenant(['Employees']);
        $this->getJson('/api/admin/payroll-groups')->assertStatus(401);
        $this->getJson('/api/employee/payslips')->assertStatus(401);
    }

    public function test_encoded_path_cannot_bypass_the_gate(): void
    {
        $this->planTenant(['Employees']);

        foreach (['/api/admin/%77fh-requests', '/api/admin/evaluation%2Dtemplates'] as $url) {
            $this->getJson($url)
                ->assertStatus(403)
                ->assertJson(['message' => self::DENIED]);
        }
    }

    public function test_supervisor_approvals_is_core(): void
    {
        $this->planTenant(['Employees']);

        $response = $this->getJson('/api/admin/supervisor-approvals');

        $this->assertNotSame(self::DENIED, $response->json('message'));
    }
}
