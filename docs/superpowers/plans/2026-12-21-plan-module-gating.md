# Plan Module Gating Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A tenant's plan modules limit what every HRIS user (Administrator included) sees and can call.

**Architecture:** One backend map (`config/plan_modules.php`) ties HRIS privileges and API path prefixes to plan module names. `App\Support\PlanAccess` reads the current tenant's plan and answers "is this privilege / path allowed". `User::hasPrivilege`, a new `plan.module` middleware on the `/api/admin` and `/api/employee` groups, the auth payload and `RoleController` all ask `PlanAccess`. The HRIS frontend receives a `plan_denied` list and its `can()` honours it before the Administrator bypass.

**Tech Stack:** Laravel 11 (PHP 8.2), stancl/tenancy v3, PHPUnit (SQLite `:memory:` suite), Nuxt 4 HRIS frontend (`node --test`).

**Spec:** `docs/superpowers/specs/2026-12-21-plan-module-gating-design.md`

## Global Constraints

- Never commit, stage or stash: the user commits manually. Each task's last step is "leave changes unstaged".
- Never run migrate:fresh, db:wipe, seed or adopt against `rworkcentralSaas_db`. Tests use the SQLite `:memory:` suite.
- Plan module names are exactly the strings in `App\Models\Plan::MODULES`.
- No tenant, or a tenant with null `plan_id` (or a missing plan row) = every module allowed (today's behaviour).
- The plan check sits above the Administrator bypass.
- Blocked API call: HTTP 403, JSON `{"message": "This module is not included in your plan."}`.
- No data is deleted on downgrade; a role's stored privileges of a blocked module survive a role save and come back on upgrade.

## Review Focus

1. A new admin/employee route added later with an unknown first path segment — the route coverage test (Task 2) must fail so it gets classified; at runtime an unknown segment is allowed.
2. Two tenants in one PHP process (queue worker, tests) — `PlanAccess`'s memo is keyed by tenant id, so tenant B never gets tenant A's modules (Task 1 test).
3. Administrator on Starter opening `/admin/roles` — `settings.roles` is blocked (Roles & Permissions not in Starter): 403 on the API, menu item hidden (Tasks 2, 4).
4. Saving a role on a downgraded plan keeps that role's blocked privileges (Task 3 test).
5. Longest-prefix route match: `reports/contributions/*` is Government Reports, `reports/payroll` is Reports & Analytics (Task 2 test).

---

## File Structure

Backend (`rworkcentral-saas-backend`):
- Create `config/plan_modules.php` — the map (privileges + routes).
- Create `app/Support/PlanAccess.php` — reads the current tenant's plan; all decisions.
- Create `app/Http/Middleware/EnsurePlanModule.php` — alias `plan.module`.
- Modify `app/Models/User.php` (`hasPrivilege`), `bootstrap/app.php` (alias + group middleware), `routes/api.php`, `app/Http/Controllers/Api/Auth/AuthController.php` (`formatUser`), `app/Http/Controllers/Api/Admin/RoleController.php`.
- Tests: `tests/Unit/PlanAccessTest.php`, `tests/Feature/Tenancy/PlanModuleGatingTest.php`, `tests/Feature/Tenancy/PlanRouteCoverageTest.php`.

Frontend (`../rworkcentral-saas-frontend`):
- Create `app/utils/planAccess.ts` — pure `isPlanDenied(denied, module, name)`.
- Modify `app/composables/useAuth.ts` (`AuthUser.plan_denied`, `can`).
- Test: `tests/plan-access.test.mjs`.

---

### Task 1: Plan map, PlanAccess, privilege gate

**Files:**
- Create: `config/plan_modules.php`, `app/Support/PlanAccess.php`
- Modify: `app/Models/User.php` (`hasPrivilege`)
- Test: `tests/Unit/PlanAccessTest.php` (extends `Tests\TestCase`, uses `RefreshDatabase` + `ActsAsTestTenant`)

**Interfaces:**
- Produces:
  - `config('plan_modules.privileges')`: `array<string, ?string>` keyed `module` or `module.feature` → plan module name; `null` = core (always on). Feature entries override module entries. A key with an "also" rule uses an array value: `'employee_portal.leave' => ['Employee Portal', 'Leave Management']` (all required).
  - `config('plan_modules.routes')`: `['admin' => [pathPrefix => ?string|array], 'employee' => [...]]`; employee-area entries need `Employee Portal` as well (PlanAccess adds it, the map does not repeat it).
  - `PlanAccess::allowedModules(): ?array` — `null` = all.
  - `PlanAccess::allows(string|array|null $planModules): bool`
  - `PlanAccess::allowsPrivilege(string $module, string $name): bool`
  - `PlanAccess::allowsPath(string $area, string $path): bool` — `$path` is the URI after `api/{area}/`.
  - `PlanAccess::deniedPrivilegeKeys(): array<int,string>` — `"module:name"` for every `PrivilegeCatalog::all()` row the plan blocks.
  - `PlanAccess::flush(): void` — clears the memo (tests).

- [ ] **Step 1: Write the map** `config/plan_modules.php`, copying the spec's Mapping table into `privileges`, plus `'portal.employee' => 'Employee Portal'`, `'portal' => null`, `'dashboard' => null`, `'departments' => null`, `'settings' => null`, `'settings.roles' => 'Roles & Permissions'`. `routes` (prefix → plan module; `null` = core):
  - admin, core: `account, attendance-qr, calendar-events, companies, company, dashboard, departments, employment-types, global-search, locations, notifications, pending-requests, positions, salary-types, schedule-types, settings, system-users, upcoming-events`
  - `roles` → Roles & Permissions
  - Employees: `employees, employee-department-transfers, employee-salary-rates, salary-adjustments, employment-documents, drivers, trip-tickets, vehicles`
  - Timekeeping: `time-logs, time-log-corrections, late-adjustments, manual-time-entries`
  - Schedules: `work-schedules, switch-rest-day-requests, work-calendar`
  - Leave Management: `leave-types, leave-policies, leave-requests, leave-credit-balances, leave-credit-transactions`
  - Approval Center: `leave-approvals, supervisor-approvals, overtime-requests, undertime-requests`
  - Official Business: `oba-requests`
  - Payroll: `payroll, payroll-generation, payroll-groups, payroll-history, payroll-periods, payroll-readiness, payslips, employee-payrolls, withholding-tax, wage-adjustments, wage-orders, regional-rates`
  - Contributions: `contribution-types, contribution-rate-schedules, contribution-rate-brackets, contribution-deduction-settings, contribution-change-logs`
  - Loans: `loan-types, employee-loans, employee-loan-transactions`
  - Holiday Management: `holidays, holiday-coverage, holiday-pay-rules, holiday-pays`
  - Work From Home: `wfh-requests, wfh-documents, wfh-trackers`
  - Evaluations: `evaluation-requests, evaluation-templates, evaluation-template-categories`
  - Employee Lifecycle: `lifecycle`
  - Reports & Analytics: `reports`; Government Reports: `reports/contributions`
  - employee, core (portal only): `profile, calendar`; Timekeeping: `attendance, time-logs, time-log-correction-requests, overtime-requests, undertime-requests`; Leave Management: `leave-credits, leave-requests, leave-types`; Loans: `loans`; Payroll: `payslips`; Official Business: `oba-requests`; Work From Home: `wfh-requests`; Evaluations: `evaluations`

- [ ] **Step 2: Write the failing tests** in `tests/Unit/PlanAccessTest.php`. Helper `planTenant(array $modules)` creates a `Plan` (slug unique, `modules` = `$modules`) and sets it on the test tenant, then `PlanAccess::flush()`.

```php
public function test_no_plan_allows_everything(): void
{   // test tenant has plan_id null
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
    $this->assertFalse(PlanAccess::allowsPrivilege('compensation', /* first compensation name from config */ ...));
    $this->assertTrue(PlanAccess::allowsPrivilege('dashboard', 'dashboard.view'));
    $this->assertFalse(PlanAccess::allowsPrivilege('settings', 'roles.view'));
    $this->assertTrue(PlanAccess::allowsPrivilege('settings', 'company.view'));
    $this->assertContains('payroll:payroll_groups.view', PlanAccess::deniedPrivilegeKeys());
}

public function test_feature_rules(): void
{
    $this->planTenant(['Approval Center', 'Employee Portal']);
    $this->assertTrue(PlanAccess::allowsPrivilege('approvals', 'leaves.view'));
    $this->assertFalse(PlanAccess::allowsPrivilege('approvals', 'oba.view'));          // Official Business
    $this->assertFalse(PlanAccess::allowsPrivilege('employee_portal', 'leave.view'));   // needs Leave Management too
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
{   // a privilege whose name has no "feature." prefix (actionsOf explicit name) is resolved via PrivilegeCatalog::all()
    $this->planTenant(['Employees']);
    $this->assertFalse(PlanAccess::allowsPrivilege('timekeeping', 'view'));
}

public function test_paths_longest_prefix(): void
{
    $this->planTenant(['Reports & Analytics', 'Employee Portal']);
    $this->assertTrue(PlanAccess::allowsPath('admin', 'reports/payroll'));
    $this->assertFalse(PlanAccess::allowsPath('admin', 'reports/contributions/sss'));
    $this->assertTrue(PlanAccess::allowsPath('admin', 'dashboard/stats'));
    $this->assertTrue(PlanAccess::allowsPath('admin', 'no-such-segment'));   // unknown = allowed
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
{   // plan A on TEN-TEST, then a second tenant TEN-TWO with plan B initialized in the same process (no flush)
    // assert allowedModules() follows the tenant that is initialized
}

public function test_administrator_is_limited_by_plan(): void
{   // User with role 'administrator'; plan ['Employees']
    $this->assertTrue($admin->hasPrivilege('employees', 'directory.view'));
    $this->assertFalse($admin->hasPrivilege('payroll', 'payroll_groups.view'));
}
```

Fill the elided values from `config/privileges.php` (real names only).

- [ ] **Step 3: Run, expect FAIL** — `php artisan test tests/Unit/PlanAccessTest.php` → class `PlanAccess` not found.

- [ ] **Step 4: Implement `App\Support\PlanAccess`.** Plan lookup: `tenant()?->plan` (central `Plan`, `modules` array). Memo: `private static array $memo` keyed by tenant id (`'_none'` when no tenant). Privilege resolution order: `module.feature` key, then `module` key, then (key absent) allowed. Feature of a name: from `PrivilegeCatalog::all()` row with that module+name (memoized `[module][name] => feature`); fallback = text before the first `.`. `allows()`: `null` → true; string → in allowed; array → all in allowed; when `allowedModules()` is null → true.

- [ ] **Step 5: Gate `User::hasPrivilege`** — first line: `if (! PlanAccess::allowsPrivilege($module, $name)) return false;` (before the Administrator bypass).

- [ ] **Step 6: Run, expect PASS**, then the whole SQLite suite: `php artisan test --exclude-group=mysql` — no new failures against `.superpowers/sdd/2026-12-18-multi-tenancy/baseline-pass.txt` (17 known failures).

- [ ] **Step 7: Leave changes unstaged** (user commits manually).

---

### Task 2: Block API routes outside the plan

**Files:**
- Create: `app/Http/Middleware/EnsurePlanModule.php`
- Modify: `bootstrap/app.php` (alias `plan.module`; add to the middleware priority list after `EnsureTenantActive`, before auth), `routes/api.php` (add `plan.module:admin` to the `admin` group, `plan.module:employee` to the `employee` group)
- Test: `tests/Feature/Tenancy/PlanModuleGatingTest.php`, `tests/Feature/Tenancy/PlanRouteCoverageTest.php`

**Interfaces:**
- Consumes: `PlanAccess::allowsPath(string $area, string $path): bool`
- Produces: middleware `plan.module:{area}`; the 403 body from Global Constraints.

- [ ] **Step 1: Write the failing tests.**

`PlanModuleGatingTest` (RefreshDatabase + ActsAsTestTenant, Sanctum-authenticated Administrator):
```php
public function test_blocked_admin_route_returns_403(): void
{   // plan ['Employees']
    $this->getJson('/api/admin/payroll-groups')
        ->assertStatus(403)
        ->assertJson(['message' => 'This module is not included in your plan.']);
}
public function test_allowed_admin_route_passes(): void
{   // plan ['Employees'] → /api/admin/employees is not 403
    $this->assertNotSame(403, $this->getJson('/api/admin/employees')->status());
}
public function test_roles_blocked_without_roles_and_permissions(): void
{   // plan = Starter's module list → GET /api/admin/roles is 403
}
public function test_government_reports_split(): void
{   // plan ['Reports & Analytics'] → reports/payroll not 403, reports/contributions/sss 403
}
public function test_employee_routes_need_employee_portal(): void
{   // plan ['Payroll'] → GET /api/employee/payslips 403; plan ['Payroll','Employee Portal'] → not 403
}
public function test_no_plan_blocks_nothing(): void
{   // plan_id null → /api/admin/payroll-groups not 403
}
```

`PlanRouteCoverageTest`:
```php
public function test_every_admin_and_employee_route_is_classified(): void
{   // for every Route::getRoutes() uri matching ^api/(admin|employee)/(.+), some config('plan_modules.routes')[area] prefix
    // matches it (prefix == path or path starts with prefix.'/'); collect misses; assertSame([], $misses)
}
```

- [ ] **Step 2: Run, expect FAIL** — `php artisan test tests/Feature/Tenancy/PlanModuleGatingTest.php tests/Feature/Tenancy/PlanRouteCoverageTest.php`.

- [ ] **Step 3: Implement `EnsurePlanModule::handle(Request $request, Closure $next, string $area)`**: path = `$request->path()` with `api/{area}/` stripped; if `! PlanAccess::allowsPath($area, $path)` → `response()->json(['message' => 'This module is not included in your plan.'], 403)`. Register alias and group middleware.

- [ ] **Step 4: Run, expect PASS**; fix any coverage misses by adding the prefix to the map under the module its controller belongs to. Then the full SQLite suite, same baseline check as Task 1.

- [ ] **Step 5: Leave changes unstaged.**

---

### Task 3: Auth payload and Roles & Permissions

**Files:**
- Modify: `app/Http/Controllers/Api/Auth/AuthController.php` (`formatUser`), `app/Http/Controllers/Api/Admin/RoleController.php` (`catalog`, `show`, `updatePrivileges`, `summary` counts)
- Test: add to `tests/Feature/Tenancy/PlanModuleGatingTest.php`

**Interfaces:**
- Consumes: `PlanAccess::allowedModules()`, `PlanAccess::allowsPrivilege()`, `PlanAccess::deniedPrivilegeKeys()`
- Produces: `formatUser()` adds `'plan_modules' => ?string[]` and `'plan_denied' => string[]` (`"module:name"`); its `privileges` list excludes denied ones. Frontend Task 4 reads `plan_denied`.

- [ ] **Step 1: Write the failing tests.**
```php
public function test_me_returns_plan_denied(): void
{   // plan ['Employees']; GET /api/me (the route auth.php uses for formatUser)
    // assertJsonPath('data.user.plan_modules', ['Employees']) — use the payload path formatUser actually sits under
    // plan_denied contains 'payroll:payroll_groups.view', not 'employees:directory.view'
    // privileges[] has no module 'payroll'
}
public function test_me_no_plan_has_null_modules_and_empty_denied(): void {}
public function test_roles_catalog_hides_blocked_privileges(): void
{   // plan = Starter list + 'Roles & Permissions'; GET /api/admin/roles/catalog → no 'loans' and no 'wfh' module entries; 'payroll' entries present
}
public function test_role_save_keeps_blocked_privileges(): void
{   // role has loans:types.view (stored); plan without Loans; PUT updatePrivileges with only an employees privilege id
    // → role still has loans:types.view and the employees one; a submitted blocked id is NOT added
}
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** `formatUser`: filter `$privileges` with `PlanAccess::allowsPrivilege`, add the two keys. `RoleController::catalog` and `show`: drop rows/ids whose privilege is not allowed; locked (administrator) counts use allowed privileges only. `updatePrivileges`: sync = (submitted ids that are allowed) ∪ (role's current ids that are not allowed).

- [ ] **Step 4: Run, expect PASS**; full SQLite suite, baseline check.

- [ ] **Step 5: Leave changes unstaged.**

---

### Task 4: HRIS frontend honours the plan

Work in `../rworkcentral-saas-frontend`.

**Files:**
- Create: `app/utils/planAccess.ts`
- Modify: `app/composables/useAuth.ts`
- Test: `tests/plan-access.test.mjs`

**Interfaces:**
- Consumes: `user.plan_denied: string[]` from Task 3 (missing → `[]`).
- Produces: `isPlanDenied(denied: readonly string[] | undefined, module: string, name: string): boolean` — true when `denied` contains `${module}:${name}`.

- [ ] **Step 1: Write the failing test** `tests/plan-access.test.mjs` (same style as `tests/api-url.test.mjs`, importing the TS util the way that test does):
```js
test('denied key blocks', () => assert.equal(isPlanDenied(['payroll:payroll_groups.view'], 'payroll', 'payroll_groups.view'), true))
test('other key passes', () => assert.equal(isPlanDenied(['payroll:payroll_groups.view'], 'employees', 'directory.view'), false))
test('missing list passes', () => assert.equal(isPlanDenied(undefined, 'payroll', 'x'), false))
```

- [ ] **Step 2: Run, expect FAIL** — `node --test tests/plan-access.test.mjs`.

- [ ] **Step 3: Implement** the util; in `useAuth.ts` add `plan_denied?: string[]` to `AuthUser`, and in `can()` return false when `isPlanDenied(user.value?.plan_denied, module, privilege)` — placed before `if (isAdministrator.value) return true`. Portal checks (`hasPortalPrivilege`, line ~138/151 and the admin shortcut at ~143/174) must also respect `portal:employee` / `portal:admin` denial. Sidebar (`layouts/admin.vue`, `layouts/employee.vue`), `auth.global.ts` and `middleware/employee.ts` already go through `can`/`canAny`, so they need no change — verify by reading them.

- [ ] **Step 4: Run, expect PASS**, then `npm run build` succeeds.

- [ ] **Step 5: Manual check** (scratch DB only, `rwc_scratch_*`, `php artisan serve --no-reload`): tenant on Starter → Administrator sidebar has no Loans, WFH, Evaluations, Lifecycle, Reports, Roles & Permissions; switching the tenant to Business in the Super Admin app and refreshing shows them.

- [ ] **Step 6: Leave changes unstaged.**
