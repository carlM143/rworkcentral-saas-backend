# HRIS Billing Page on Real Data — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** The HRIS Billing page shows the company's real subscription, payments and plans, and lets the admin request a plan change that the Super Admin applies.

**Architecture:** Backend adds a central `plan_change_requests` table, an HRIS endpoint `GET /api/admin/billing` (read) and `POST /api/admin/billing/plan-request`, plus Super Admin handling (pending request on the tenant resource, apply via existing update, dismiss endpoint). The HRIS `useTenantBilling` composable is rewritten to load from the API instead of the browser preview; the Super Admin Tenants page shows and resolves requests.

**Tech Stack:** Laravel 11 (PHP 8.2, stancl/tenancy v3, PHPUnit SQLite `:memory:`), Nuxt 4 (HRIS `rworkcentral-saas-frontend`, Super Admin `rworkcentral-super-admin`).

**Spec:** `docs/superpowers/specs/2026-12-21-tenant-billing-page-design.md`

## Global Constraints

- Never commit, stage or stash in any repo: the user commits manually. Each task ends "leave changes unstaged".
- Never run migrate, migrate:fresh, db:wipe, seed or adopt against `rworkcentralSaas_db`. New migrations are only exercised by the SQLite test suite; the user runs `php artisan migrate` themselves.
- Pending/ended companies keep getting HTTP 402 from the backend; the 402 body gains `payment_instructions` (string).
- One pending request per tenant; requesting the current plan → 422; a tenant plan change by the Super Admin marks pending requests `done`.
- Billing API: core in `config/plan_modules.php` routes, privilege `settings:system.view` (same as the Billing menu item).
- "Next payment" = the plan's effective price (promo price when the promo is active), due on `paid_until`.
- Due banner shows from 7 days before `paid_until`.
- Money in API responses: numbers (float), dates `Y-m-d`.

## Review Focus

1. Company with no plan (`plan_id` null, e.g. adopted tenant) — billing endpoint returns `plan: null` and the page shows "No plan assigned — contact us", no crash (Task 1, Task 3).
2. Unlimited plan (`max_employees` 0) — usage shows "Unlimited", no divide-by-zero, "at limit" never true (Task 1 test, Task 3).
3. Plan soft-deleted by the Super Admin while a company is on it — endpoint still returns that plan (withTrashed) and it is not offered in the plans list (Task 1 test).
4. Second request while one is pending — replaces the target, never two pending rows (Task 1 test).
5. A non-admin user without `settings:system.view` calling the billing API — 403 (Task 1 test).

---

## File Structure

Backend (`rworkcentral-saas-backend`):
- Create `database/migrations/2026_12_21_000000_create_plan_change_requests_table.php` (central, alongside the tenants migrations), `app/Models/PlanChangeRequest.php` (CentralConnection).
- Create `config/billing.php` (`payment_instructions` from env `BILLING_PAYMENT_INSTRUCTIONS`, `\n` → newline, sensible default text).
- Create `app/Http/Controllers/Api/Admin/BillingController.php` (`show`, `requestPlan`).
- Modify `routes/api/admin.php` (2 routes), `config/plan_modules.php` (`billing` core), `app/Http/Middleware/EnsureTenantActive.php` (`payment_instructions`), `app/Http/Resources/TenantResource.php` (`plan_request`), `app/Http/Controllers/Api/SuperAdmin/TenantController.php` (`update` marks done; new `dismissPlanRequest`), `routes/api/superAdmin.php`, `.env.example` (`BILLING_PAYMENT_INSTRUCTIONS=`).
- Tests: `tests/Feature/Tenancy/BillingApiTest.php`, `tests/Feature/SuperAdmin/PlanRequestTest.php`.

HRIS frontend (`rworkcentral-saas-frontend`): `app/composables/saas/useTenantBilling.ts` (rewrite), `app/pages/admin/billing/index.vue`, `app/components/saas/BillingBanner.vue`, `app/layouts/admin.vue`, `app/middleware/auth.global.ts`, `app/plugins/api.ts` + the 402 message display; delete `app/pages/admin/billing/payment.vue`; test `tests/billing-view.test.mjs` + `app/utils/billingView.ts`.

Super Admin (`rworkcentral-super-admin`): `app/types/tenant.ts`, `app/composables/saas/useTenants.ts`, `app/pages/super-admin/tenants.vue`.

---

### Task 1: Backend — plan requests table and HRIS billing API

**Files:** migration, `PlanChangeRequest`, `config/billing.php`, `BillingController`, `routes/api/admin.php`, `config/plan_modules.php`, `.env.example`; test `tests/Feature/Tenancy/BillingApiTest.php` (RefreshDatabase + ActsAsTestTenant; see `tests/Feature/Tenancy/PlanModuleGatingTest.php` for signing in an Administrator and setting a plan; call `PlanAccess::flush()` and `$tenant->unsetRelation('plan')` after plan changes).

**Interfaces — Produces:**
- Table `plan_change_requests`: `id`, `tenant_id` (string, FK tenants.id cascade), `from_plan_id` (nullable FK plans), `to_plan_id` (FK plans), `requested_by_name`, `requested_by_email`, `status` enum-ish string `pending|done|dismissed` default `pending`, `resolved_at` nullable timestamp, timestamps. Model `App\Models\PlanChangeRequest` with consts `STATUS_PENDING|STATUS_DONE|STATUS_DISMISSED`, relations `toPlan()`, `fromPlan()`; `Tenant::planRequests()` hasMany.
- `GET /api/admin/billing` → `{ data: { company_name, status, access, paid_until, next_payment: {amount, due_on}|null, plan: PlanView|null, employees: {used:int, limit:int}, plans: PlanView[], payments: Payment[], pending_request: {id, to_plan_id, to_plan_name, requested_at}|null, payment_instructions: string } }`
  - `PlanView = {id, slug, name, price, effective_price, is_discount_active, discount_percent, discount_label, max_employees, modules: string[], is_current: bool}`; `plans` = active, non-deleted plans in `Plan::ordered()` scope order (use the scope the Super Admin PlanController uses); current plan read with `withTrashed`.
  - `Payment = {id, amount, months, paid_at, period_start, period_end, method, reference}`, newest `paid_at` first.
  - `access` = `Tenant::accessState()`; `employees.used` = `DB::table('employees')->count()` in the tenant DB; `limit` = plan `max_employees` (0 when no plan).
- `POST /api/admin/billing/plan-request` body `{plan_id:int}` → 201 `{data: pending_request}`; 422 when plan is the current one, inactive or deleted.
- Both routes `->middleware('privilege:settings,system.view')`; `config/plan_modules.php` admin routes `'billing' => null`.

- [ ] **Step 1: Write the failing tests** in `BillingApiTest`:
  - `test_returns_real_subscription`: plan (price 3999, max 100, modules [Employees, Payroll]) on tenant, `paid_until` 2027-01-10, one payment → `data.plan.name`, `data.paid_until` = '2027-01-10', `data.next_payment` = `{amount: 3999, due_on: '2027-01-10'}`, `data.employees.limit` = 100, `data.payments.0.reference`, `data.plan.is_current` true, `data.payment_instructions` non-empty string.
  - `test_promo_price_used_for_next_payment`: plan with active `discount_percent` 20 → `next_payment.amount` == plan `effective_price`.
  - `test_no_plan`: `plan_id` null → `data.plan` null, `data.next_payment` null, `data.employees.limit` 0, 200.
  - `test_soft_deleted_current_plan_still_shown_not_offered`.
  - `test_request_plan_creates_pending_and_replaces`: two POSTs with different plans → one `pending` row, `to_plan_id` = second.
  - `test_request_current_plan_is_422`.
  - `test_user_without_privilege_gets_403` (non-admin role with no `settings:system.view`).
- [ ] **Step 2: Run** `php artisan test tests/Feature/Tenancy/BillingApiTest.php` → FAIL (route missing).
- [ ] **Step 3: Implement** migration, model, config, controller, routes, map entry, `.env.example` line.
- [ ] **Step 4: Run** the test file → PASS; `php artisan test --filter=Plan` still green (route coverage test includes the new routes); full `php artisan test --exclude-group=mysql` — compare failures by exact name with `.superpowers/sdd/2026-12-21-tenant-billing-page/baseline-pass.txt` (known: 17 pre-existing + `LeaveRequestTest::test_employee_can_update_leave_dates_and_day_types`, date-dependent).
- [ ] **Step 5: Leave changes unstaged.**

---

### Task 2: Backend — Super Admin resolves requests; 402 carries payment instructions

**Files:** `TenantResource.php`, `TenantController.php`, `routes/api/superAdmin.php`, `EnsureTenantActive.php`; tests `tests/Feature/SuperAdmin/PlanRequestTest.php` (follow an existing test in `tests/Feature/SuperAdmin` for super-admin auth).

**Interfaces:**
- Consumes: `PlanChangeRequest`, `Tenant::planRequests()` (Task 1).
- Produces: `TenantResource` field `plan_request: {id, to_plan_id, to_plan_name, requested_by_name, requested_by_email, requested_at}|null` (latest pending). `POST /api/super-admin/tenants/{tenant}/plan-request/dismiss` → 200, marks pending `dismissed` + `resolved_at`. `TenantController::update` with a changed `plan_id` marks pending requests `done` + `resolved_at`. `EnsureTenantActive::paymentRequired` bodies add `payment_instructions` = `config('billing.payment_instructions')`.

- [ ] **Step 1: Failing tests:** `test_tenant_resource_shows_pending_request`; `test_changing_plan_marks_request_done`; `test_dismiss_marks_request_dismissed` (and a second dismiss with nothing pending → 404); `test_402_body_has_payment_instructions` (ended tenant hitting an HRIS route; reuse how tests/Feature/Tenancy tests a 402).
- [ ] **Step 2: Run → FAIL.**
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run → PASS;** full suite, same exact-name baseline compare.
- [ ] **Step 5: Leave changes unstaged.**

---

### Task 3: HRIS frontend — Billing page on the API

Repo `rworkcentral-saas-frontend`.

**Files:** rewrite `app/composables/saas/useTenantBilling.ts`; edit `app/pages/admin/billing/index.vue`, `app/components/saas/BillingBanner.vue`, `app/layouts/admin.vue`, `app/middleware/auth.global.ts`; delete `app/pages/admin/billing/payment.vue`; 402 display in `app/plugins/api.ts` (`handleSubscriptionBlocked`) and wherever it shows the message; create `app/utils/billingView.ts`; test `tests/billing-view.test.mjs` (style of `tests/api-url.test.mjs`).

**Interfaces:**
- Consumes: `GET /api/admin/billing`, `POST /api/admin/billing/plan-request` (Task 1), 402 `payment_instructions` (Task 2).
- Produces (`billingView.ts`, pure): `dueBanner(paidUntil: string|null, today: string, amount: number|null): {tone: 'info'|'warn', text: string}|null` — null when no paidUntil or more than 7 days away; 'info' 1–7 days before, 'warn' on the due day; `usage(used: number, limit: number): {label: string, pct: number, atLimit: boolean}` — limit 0 → label "Unlimited", pct 0, atLimit false.

- [ ] **Step 1: Failing node tests** for `dueBanner` (8 days → null; 7 days → info; 0 days → warn; null paidUntil → null) and `usage` (19/100 → pct 19, not at limit; 100/100 → atLimit; 5/0 → "Unlimited").
- [ ] **Step 2: Run** `node --test tests/billing-view.test.mjs` → FAIL.
- [ ] **Step 3: Implement.** `useTenantBilling()` keeps one shared state loaded once per session from the API (`load()`, `refresh()`, `requestPlan(planId)`), exposing `plan`, `plans`, `payments`, `pendingRequest`, `nextPayment`, `limit`, `atLimit`, `usagePct`, `banner`, `paymentInstructions`; remove the preview presets, `localStorage` preview, `markPaid`, HitPay mock and `isLocked`. Page: sections per spec (current plan, employees used + plan modules, plans with "Request this plan" / "Requested" / "Your plan", payment history, "How to pay" modal showing `payment_instructions` with preserved line breaks); no-plan state "No plan assigned — contact us". Remove the preview switcher. `admin.vue`: drop the `SubscriptionLock` lockout (402 handles it). `auth.global.ts` at-limit redirect uses the real `atLimit` (load first; if load fails, do not redirect). 402: show `payment_instructions` under the blocked message.
- [ ] **Step 4: Run** node tests → PASS; `node --test tests/api-url.test.mjs tests/plan-access.test.mjs` → PASS; `npm run build` succeeds; `grep -rn "useTenantBilling\|billing/payment" app` shows no reference to removed members/pages.
- [ ] **Step 5: Leave changes unstaged.**

---

### Task 4: Super Admin app — show and resolve plan requests

Repo `rworkcentral-super-admin`.

**Files:** `app/types/tenant.ts`, `app/composables/saas/useTenants.ts`, `app/pages/super-admin/tenants.vue`.

**Interfaces:**
- Consumes: `TenantResource.plan_request` and `POST /api/super-admin/tenants/{id}/plan-request/dismiss` (Task 2); existing tenant update with `plan_id`.
- Produces: `Tenant.planRequest: {id: number, toPlanId: number, toPlanName: string, requestedByName: string, requestedByEmail: string, requestedAt: string} | null`; `useTenants().dismissPlanRequest(tenantId: string): Promise<void>`; `useTenants().applyPlanRequest(tenantId: string): Promise<void>` (calls the existing update with `plan_id = toPlanId`).

- [ ] **Step 1:** Map `plan_request` in `toTenant`; add the two actions (reload the tenant from the response).
- [ ] **Step 2:** Tenants page: a "Requested: {toPlanName}" chip on the row; in the tenant drawer a "Plan change request" box (who, when, target) with **Apply** and **Dismiss**, toasts on success/failure.
- [ ] **Step 3: Verify** `npm run build` succeeds.
- [ ] **Step 4: Leave changes unstaged.**

---

### Manual check (controller, after Task 4; scratch DB `rwc_scratch_*` only)

Company on Standard with a recorded payment: Billing shows Standard, real price, paid until, payment row; "Request this plan" on Business → appears on Super Admin Tenants → Apply → HRIS Billing after refresh shows Business and the sidebar gains Business modules.
