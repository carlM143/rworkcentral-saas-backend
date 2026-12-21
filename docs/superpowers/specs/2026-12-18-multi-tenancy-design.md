# Multi-tenancy: one database per client (step 1: create tenant databases)

Date: 2026-12-18 · Status: draft for review

## Why

RWorkCentral (HRIS + payroll) was built for one company. It is becoming a subscription product: the
platform owner (Super Admin) sells plans to client companies (tenants). Each client's HR and payroll
data must be kept apart from every other client's.

## Decided

| Decision | Choice | Decided by |
|---|---|---|
| Isolation | **One database per tenant**, plus one central database | User (option A) |
| Library | `stancl/tenancy` v3 (Laravel 11 support) | User (option A) |
| Hosting | cPanel, unlimited MySQL databases. Live: create databases through the cPanel UAPI | User |
| Who creates tenants | **Super Admin only**, from Tenants › Add tenant. No client self sign-up | User |
| Where the create code lives | `App\Http\Controllers\Api\SuperAdmin\TenantController`, under `/api/super-admin/tenants`. **Not** in `Api/frontend` | User |
| Starting data of a new tenant database | **Deferred**: decide after the database creation works (see "Left open") | User |

## Goals (this step)

1. Split the database:
   - **Central database:** platform tables.
   - **Tenant databases:** all HRIS tables, one copy per tenant.
2. Super Admin creates a tenant. That creates its database, loads the tables, and creates the tenant's admin user.
3. The HRIS (rworkcentral-saas-frontend) keeps working for a tenant: login, then every API call runs against that tenant's database.
4. Access depends on the tenant's status: locked until the first payment, open while active, locked when it ends.
5. Works locally (XAMPP MySQL) and on cPanel, switched by `.env`.

## Non-goals (later steps)

- HitPay payment links and webhooks. Payments are recorded manually by Super Admin.
- Plan limits, such as max employees or modules per plan.
- The tenant's own subdomain.
- Wiring the super-admin app's Tenants page to the new API (it uses sample data now). Its own step, right after this.
- Deleting a tenant's database from the UI.

## Anti-goals (a failure even if it "works")

- Any request that can read or write another tenant's data.
- A tenant request that silently falls back to the central database. It must fail closed: no tenant identified → 401/404, never "use the default connection".
- The cPanel API token committed to git or sent to the frontend.
- Changing the login page's look. The user only notices that it still works.

## Constraints found in the code

- **No tenant column anywhere.** `companies` is a company *inside* one client: branches, holidays, departments. It stays a tenant table.
- **About 60 unique keys assume one client** (`users.email`, `employees.emp_id`, `leave_types.leave_code`, ...). With one database per tenant they stay unchanged.
- **195 raw `DB::table` queries.** With one database per tenant they work unchanged, because the default connection points to the tenant database.
- **Global API middleware** reads the signed-in user on every request: `EnsureNotInMaintenance`, `EnsurePasswordNotExpired`, `LogSlowRequests`. `system_settings` (maintenance mode, password rules) becomes **per tenant**, so these must run after the tenant is identified on HRIS routes. On central routes they must not touch tenant tables.
- **`AppServiceProvider`** limits Sanctum tokens by area: a Super Admin token only on `/api/super-admin/*`. Super Admin tokens live in the central database, HRIS tokens in the tenant database.
- **Cache and queue use the `database` driver** (`cache` and `jobs` tables). There are 2 `Cache::` uses and no queued jobs yet.
- **62 `Storage::` uses.** Uploaded files must go to a per-tenant folder.
- **SQLite feature tests** `require` migration files by path (`database_path('migrations/'.$name)`) in 5 test files. Those paths change when the HRIS migrations move.
- **Schema dump:** `database/schema/mysql-schema.sql` (from commit 451d8ee) loads all 111 tables in about 11 seconds. `migrate:fresh` uses it, and `MYSQL_CLIENT_PATH` points to the `mysql` program.
- **HRIS frontend:** every API call goes through one plugin (`app/plugins/api.ts`, `onRequest` sets `Authorization`). The tenant header can be added there.

## Approaches considered

| | Approach | Trade-off | |
|---|---|---|---|
| A | One database per tenant, using `stancl/tenancy` | Least code change; strongest isolation. Needs a cPanel database creator, plus one extra deploy command (`tenants:migrate`) | **Picked** |
| B | One database per tenant, built by hand | No dependency, but cache, storage, queue and tests per tenant must all be built and kept correct by us | Rejected |
| C | One shared database with `tenant_id` | About 100 tables to change, 60 unique keys, 195 raw queries to audit. One missed filter leaks payroll data between clients | Rejected |

Login: **find the tenant from the email** (the page does not change). Picked over a subdomain (needs wildcard
DNS and SSL on cPanel) and a company-code field (changes the page). Assistant's call; the user did not object.

## Design

### Databases

- **Central** (`DB_DATABASE`, locally `rworkcentralSaas_db`):
  - Platform tables: `super_admins`, `plans`, `request_demo`, plus new `tenants`, `domains` (stancl; unused for now), `tenant_user_emails`, `tenant_payments`.
  - Framework tables: `migrations`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.
  - `personal_access_tokens`, for Super Admin tokens.
- **Tenant** (name `{prefix}tenant_{code}`, e.g. local `rwc_tenant_0001`, cPanel `cpuser_tenant_0001`):
  - Every other current table: the HRIS, including `users`, `roles`, `privileges`, `system_settings`, `companies`.
  - Its own `personal_access_tokens` (HRIS tokens), `migrations`, and `password_reset_tokens`.

### Migrations

- **Central migrations** stay in `database/migrations/`: super admins, plans, request demo, tenants, framework tables.
- **Tenant migrations** move to `database/migrations/tenant/`: all current HRIS migrations, unchanged.
- **Two schema dumps:**
  - `database/schema/mysql-schema.sql`: central.
  - `database/schema/tenant-schema.sql`: tenant.
  - A new tenant database is created from `tenant-schema.sql` (`migrate --database=tenant --schema-path=...`), then any newer tenant migrations run.
- **Commands:**
  - `php artisan migrate`: central only.
  - `php artisan tenants:migrate`: every tenant database.
  - The README "fast migrate:fresh" section gains a tenant section.
- **Tests:** the five SQLite tests that `require` migration files change their path to `migrations/tenant/`.

### Central tables (new)

- **`tenants`** (stancl's model, extended):
  - Columns: `id` (string; the tenant code, e.g. `TEN-0001`), `company_name`, `admin_name`, `admin_email`, `mobile` (nullable), `plan_id` (FK `plans`), `status` (`pending` | `active` | `suspended`), `paid_until` (date, nullable), `database` (name actually created), `data` (json, stancl), timestamps.
  - "Awaiting payment" = `pending`; "No access" = `suspended`, or `active` with `paid_until` in the past.
- **`tenant_user_emails`:** `email` (unique), `tenant_id` (FK). The login lookup.
  - Kept in sync by an observer on the tenant `User` model (created, updated email, deleted).
  - An email can belong to one tenant only. Super Admin create and HRIS user create are refused if the email already belongs to another tenant.
- **`tenant_payments`:** `tenant_id`, `amount`, `paid_at`, `period_start`, `period_end`, `method` (`manual` for now), `reference`, `recorded_by` (super admin id), timestamps.

### Creating a tenant (Super Admin)

`POST /api/super-admin/tenants` with `{ company_name, admin_name, admin_email, mobile?, plan_id }`
(`TenantController@store`, guarded by `auth:sanctum` + `super-admin`):

1. Validate.
   - `admin_email` must not be in `tenant_user_emails` (or in `super_admins`).
   - `plan_id` must be an active plan.
2. Create the `tenants` row: next code `TEN-000N`, status `pending`.
3. **Create the database**, through a `TenantDatabaseCreator` interface chosen by `TENANT_DB_CREATOR`:
   - `mysql` (local): `CREATE DATABASE` through the central connection.
   - `cpanel` (live): cPanel UAPI over HTTPS with `CPANEL_HOST`, `CPANEL_USERNAME`, `CPANEL_API_TOKEN`.
     - `Mysql/create_database` creates the database.
     - `Mysql/set_privileges_on_database` (ALL) gives the existing app database user (`DB_USERNAME`) access, so one user reaches every tenant database.
     - cPanel's username prefix is added to the name.
4. Load `tenant-schema.sql` into it, then run newer tenant migrations.
5. Seed what the admin needs to sign in: the **Administrator role + privileges** (RoleSeeder, PrivilegeSeeder). Everything else is deferred.
6. Create the tenant's admin `User` (Administrator role, random unusable password). The observer adds the email to `tenant_user_emails`.
7. Send the **invite email**: a set-password link to the HRIS page `/auth/set-password` with the tenant code, email and token. It uses the Laravel password reset broker in the tenant database, with a 72-hour expiry. Locally `MAIL_MAILER=log`. See "Calls made after the builder review" §2.
8. Return the tenant (201).

**If any of steps 3–6 fails:**
- Drop the database if it was created, and delete the tenant row.
- Return 500 with a clear message.
- A database the cleanup could not drop is logged by name, for manual removal.

**Run synchronously** (about 15 seconds). No queue worker is needed on cPanel for this.

### Other Super Admin tenant endpoints

| Endpoint | Purpose |
|---|---|
| `GET /tenants` | List, with search, status filter and plan filter |
| `GET /tenants/{id}` | One tenant |
| `PUT /tenants/{id}` | Edit company, contact, plan. Also `status: suspended` to block, or back to `active` |
| `POST /tenants/{id}/payments` | Record a manual payment: extends `paid_until` and sets `active` |
| `POST /tenants/{id}/resend-invite` | Send the invite again |

No delete endpoint in this step.

### Identifying the tenant on HRIS requests

- **Login** `POST /api/login` (same body as today):
  - Look up `email` in `tenant_user_emails` (central).
  - Not found → the same 401 "credentials are incorrect" as today, so no email enumeration.
  - Found → initialize tenancy, run the existing `AuthController@login` logic in the tenant database.
  - The response adds `tenant: { id, company_name, status }`.
- **Every other HRIS request:** header `X-Tenant: TEN-0001`.
  - Middleware initializes tenancy from the header (stancl `InitializeTenancyByRequestData`, header mode).
  - Missing or unknown tenant → 401, never the central database.
  - It runs **before** `auth:sanctum`, so the token is checked in the tenant database.
  - It applies to `/api/admin/*`, `/api/employee/*`, `/api/me`, `/api/logout`, `/api/system-status`. `system-status` is public but per tenant: without a tenant header it returns defaults.
- **Subscription gate** (`EnsureTenantActive`, after tenancy):
  - `pending` → 402 `{ subscription: 'pending', message: 'Your subscription is awaiting payment.' }`.
  - `suspended`, or past `paid_until` → 402 `{ subscription: 'ended', ... }`.
  - Login itself also returns these, so the login page can show the message.
- **HRIS frontend** (`rworkcentral-saas-frontend`):
  - Store `tenant.id` from the login response next to the token.
  - Send `X-Tenant` in the existing `onRequest`.
  - Show the 402 message on the login page.

### Per-tenant isolation (stancl bootstrappers)

- **Database:** on.
- **Cache:**
  - The cache uses the `database` driver, and stancl's cache tagging needs a store that supports tags.
  - Instead, cache keys get a tenant prefix, and the `cache` table lives in the tenant database.
  - The builder picks one; either is fine, as long as no key is shared.
- **Filesystem:** per tenant for the `local` disk. The `public` disk uses a per-tenant subfolder instead (see "Calls made after the builder review" §3).
- **Queue:** on. Jobs carry the tenant; none exist yet.

### Central routes and middleware

- **Super Admin, request demo, plans, ping:** never initialize tenancy.
- **`EnsureNotInMaintenance` and `EnsurePasswordNotExpired`:** skip when tenancy is not initialized. They read `system_settings`, which is now a tenant table.
- **The Sanctum token-area rule in `AppServiceProvider`** stays. On tenant requests, the token table is the tenant's.

### Local migration of existing data

A one-time command, `php artisan tenants:adopt-current --code=TEN-0001 --company="RWEB Solutions Corp."`:
1. Creates tenant TEN-0001.
2. Copies every tenant table from the central database into `rwc_tenant_0001`.
3. Drops those tables from central.
4. Fills `tenant_user_emails`.

This keeps the current sample HRIS data as the first tenant. Run once per developer machine.
A developer who prefers can `migrate:fresh` instead: central fresh, then create a tenant from Super Admin.

### Config (`.env`)

```
TENANT_DB_CREATOR=mysql            # mysql (local) | cpanel (live)
TENANT_DB_PREFIX=rwc_              # local prefix; cPanel adds "cpuser_" itself
CPANEL_HOST=https://example.com:2083
CPANEL_USERNAME=
CPANEL_API_TOKEN=                  # live .env only, never committed
```

## Testing

- **Feature tests:**
  - Creating a tenant makes a database with the tables and an admin user.
  - Login by email reaches the right tenant.
  - Tenant A's token with `X-Tenant: B` gets 401.
  - A missing header gets 401.
  - `pending` and `suspended` get 402.
  - Super Admin routes don't initialize tenancy.
  - Failure mid-create leaves no database and no tenant row.
- These tests need MySQL, which can create databases, not SQLite `:memory:`. Run them against a `rwc_test_*` MySQL database and skip them when MySQL is not available.
- The cPanel creator gets a unit test with a faked HTTP client. A real cPanel run is a manual check on the live server.
- **Manual:**
  - Create a tenant from the API.
  - Open the invite link from `storage/logs/laravel.log`.
  - Set the password, log in to the HRIS.
  - Record a payment, then use the system.

## Calls made after the builder review

These are the assistant's calls, for the user to check.

1. **Existing HRIS feature tests (about 38 files, SQLite, `RefreshDatabase`).**
   - Keep them on SQLite.
   - Add a test helper (trait) that runs the tenant migrations (`database/migrations/tenant`) on the default SQLite connection and marks a fake tenant as current, so `X-Tenant` and tenancy initialization are bypassed.
   - The MySQL-only tests (listed under Testing) cover real database creation and switching.
   - About 149 tests already fail before this work (MySQL `information_schema` on SQLite). The rule is "no test that passes today fails after".
2. **Invite / set password: in scope.** The Tenants page says "the login invite goes to this email".
   - **Backend (public, tenant found from the link):**
     - `POST /api/password/set` with `{ tenant, email, token, password, password_confirmation }`.
     - The tenant code is in the link. An unknown tenant, or a bad or expired token, gets one generic error (fail closed).
   - **HRIS frontend:**
     - New page `/auth/set-password?tenant=TEN-0001&email=...&token=...`.
     - Its URL base comes from `HRIS_URL` in the backend `.env` (default `http://localhost:3000`).
     - On success → the login page.
   - **The same endpoint and page serve "Forgot password" later** (not built now).
3. **Uploaded files.**
   - Keep one `public` disk with a per-tenant subfolder (`storage/app/public/tenants/{id}/...`). The stancl filesystem bootstrapper stays **off** for the `public` disk.
   - The upload code stores paths under that folder, and URLs stay plain `/storage/...` links. This is the same exposure as today: anyone with the URL can open it.
   - The frontend's hard-coded `/storage/${file_path}` (`useEmployeePortal.ts`) keeps working if the stored path includes the tenant folder.
   - Signed or private URLs are a later security step.
   - The `local` (private) disk is per tenant.
4. **Manual payment and access.**
   - `POST /tenants/{id}/payments` takes `{ amount, months (1-12, default 1), paid_at?, reference? }`.
   - `period_start` is the later of today and the current `paid_until`. `period_end` = `period_start` + `months`. `paid_until` = `period_end`, and status becomes `active`.
   - **Turning access back on** (`PUT status: active`) follows the Tenants page (`tenants.vue` `turnOn`): `active` if `paid_until >= today`, otherwise `pending`.
   - **The gate:**
     - open = `status == active` and `paid_until >= today`;
     - `pending` → "awaiting payment";
     - anything else → "ended".
5. **Console commands that read HRIS tables** (`schedules:apply-revisions`, wage adjustments).
   - Nothing schedules them today.
   - They run per tenant with `php artisan tenants:run <command>`. No code change; documented in the README.

## Left open (decide later)

1. **Starting data of a new tenant:** which setup data to seed (leave types, holiday types, contribution and tax tables, salary and schedule types, ...) besides roles and privileges. The user decides after step 1 works.
2. **Government reference tables:** SSS, PhilHealth, Pag-IBIG brackets and withholding tax tables are the same for every client. Today they are tenant tables (copied per tenant). They could later move to central.
3. **Deploy on cPanel:** run `php artisan migrate` and `php artisan tenants:migrate` (Terminal or a cron job) on each release.

## Left to the builder

- **Plan layout:** files, classes, test layout, and the order of the work, as long as the HRIS keeps working at the end of every commit that touches routing.
- **Exact stancl configuration:** the tenancy routes file vs our existing route files.
- **Cache isolation method** (see above).
