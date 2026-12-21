# Multi-tenancy (one database per tenant): implementation plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Super Admin creates a tenant, which gets its own MySQL database, admin user and invite. HRIS logins and requests run against that tenant's database, gated by the subscription status.

**Architecture:** `stancl/tenancy` v3.
- **Central database:** the current `DB_DATABASE`. It holds platform tables and a tenant registry.
- **Tenant databases:** each holds the HRIS tables, loaded from `database/schema/tenant-schema.sql`.
- **Identifying the tenant:** login finds it from the email (central `tenant_user_emails`). Later requests send `X-Tenant: TEN-0001`. A route middleware initializes tenancy before `auth:sanctum`.
- **Creating databases:** behind an interface: `mysql` locally, cPanel UAPI on the live server.

**Tech Stack:**
- Laravel 11.56, PHP 8.2, MySQL/MariaDB 10.4 (XAMPP), `stancl/tenancy` ^3.9, Sanctum 4.
- Tests: PHPUnit with SQLite `:memory:`, plus a MySQL group.
- HRIS frontend: Nuxt 4 SPA in `../rworkcentral-saas-frontend`.

**Spec:** `docs/superpowers/specs/2026-12-18-multi-tenancy-design.md` (read it; the "Calls made after the builder review" section overrides earlier sections).

## Global Constraints

- **No commits.** The user commits manually. Each task ends with a checkpoint: report the files changed and the test results, and stop for the user.
- **Fail closed.** A tenant route with no tenant, or an unknown tenant → 401 `{"success":false,"message":"Unauthenticated."}`. It must never fall back to the central database.
- **Tenant code format:** `TEN-` + 4 digits (`TEN-0001`). It is also the stancl tenant `id`.
- **Tenant database name:**
  - Local: `{TENANT_DB_PREFIX}tenant_{4 digits}` (prefix default `rwc_`) → `rwc_tenant_0001`.
  - cPanel: `{CPANEL_USERNAME}_tenant_{4 digits}`.
- **Tenant `status` values:** `pending`, `active`, `suspended`. **Access state** (computed): `open` | `pending` | `ended`.
  - `open` when `status = active` and `paid_until >= today`.
  - `pending` when `status = pending`.
  - `ended` otherwise.
- **402 bodies:**
  - pending: `{"success":false,"subscription":"pending","message":"Your subscription is awaiting payment."}`
  - ended: `{"success":false,"subscription":"ended","message":"Your subscription has ended. Please contact us to renew."}`
- **Invite link:** `{HRIS_URL}/auth/set-password?tenant={code}&email={email}&token={token}`. `HRIS_URL` default `http://localhost:3000`. Expiry 72 h (4320 min).
- **cPanel API token:** never logged, never returned by an API, never committed.
- **Tests:**
  - No test that passes today may fail after. Baseline: 17 passing, recorded in Task 1.
  - MySQL tests are `#[Group('mysql')]`, and skip themselves when MySQL is unreachable.
- **Response shape** follows existing controllers: `{ success, message, data[, meta] }`.

## Review Focus

1. **A valid token of tenant A sent with `X-Tenant: TEN-B`** → 401 (the token does not exist in B's database). Test: Task 7, `test_token_from_other_tenant_is_rejected` (mysql).
2. **Login email with different case or spaces** (`  Juan@ACME.com `) → finds the tenant. Lookup and storage both lower-case and trim. Test: Task 4, `test_lookup_is_case_and_space_insensitive`.
3. **Creating a tenant whose admin email already belongs to another tenant or to a super admin** → 422 on `admin_email`. No database created. Test: Task 5, `test_rejects_email_used_by_other_tenant_or_super_admin`.
4. **The schema load fails halfway through provisioning** → the database is dropped, the tenant row and email row are gone, and the call returns 500. Test: Task 5, `test_failure_after_database_created_cleans_up` (mysql).
5. **Login with a correct password for a tenant whose `paid_until` was yesterday** → 402 `ended`, and no token is created. Test: Task 7, `test_login_for_expired_tenant_returns_402_without_token`.

---

## File structure

**Backend: new files**

| Path | What it is |
|---|---|
| `config/tenancy.php` | Published by stancl, then edited |
| `app/Providers/TenancyServiceProvider.php` | Published by stancl, then edited: no auto create or migrate jobs |
| `app/Models/Tenant.php` | Central tenant model |
| `app/Models/TenantUserEmail.php` | Central email → tenant lookup |
| `app/Models/TenantPayment.php` | Central payment record |
| `app/Tenancy/Creators/TenantDatabaseCreator.php` | Interface |
| `app/Tenancy/Creators/MysqlDatabaseCreator.php` | Local creator |
| `app/Tenancy/Creators/CpanelDatabaseCreator.php` | cPanel UAPI creator |
| `app/Tenancy/TenantProvisioner.php` | Create, migrate, seed, admin user, invite |
| `app/Tenancy/TenantDiskBootstrapper.php` | Per-tenant `local` disk root |
| `app/Tenancy/helpers.php` | `tenant_dir()` |
| `app/Observers/TenantUserEmailObserver.php` | Keeps the email lookup in sync with tenant `User` |
| `app/Http/Middleware/IdentifyTenantFromHeader.php` | Alias `tenant` |
| `app/Http/Middleware/EnsureTenantActive.php` | Alias `tenant.active` |
| `app/Http/Controllers/Api/SuperAdmin/TenantController.php` | Super Admin tenant endpoints |
| `app/Http/Controllers/Api/Auth/SetPasswordController.php` | Public set-password endpoint |
| `app/Notifications/TenantInvite.php` | Invite email |
| `app/Console/Commands/AdoptCurrentAsTenant.php` | One-time `tenants:adopt-current` |
| `database/migrations/tenant/` | All HRIS migrations, moved |
| `database/migrations/2026_12_19_000000_create_tenants_table.php` | Replaces stancl's published one |
| `database/migrations/2026_12_19_000001_create_tenant_user_emails_table.php` | |
| `database/migrations/2026_12_19_000002_create_tenant_payments_table.php` | |
| `database/schema/tenant-schema.sql` | Tenant schema dump |
| `tests/Concerns/ActsAsTestTenant.php` | SQLite tests: a fake current tenant |
| `tests/MysqlTestCase.php` | Base class for the `mysql` group |

**Backend: modified files**
- `bootstrap/app.php`, `bootstrap/providers.php`
- `routes/api.php`, `routes/api/auth.php`, `routes/api/superAdmin.php`
- `config/auth.php`, `config/database.php`, `config/app.php`, `config/queue.php`
- `app/Http/Controllers/Api/Auth/AuthController.php`
- `app/Models/{User,SuperAdmin,Plan,RequestDemo}.php`
- `tests/TestCase.php`, plus 4 tests that `require` migrations
- `database/schema/mysql-schema.sql`
- `.env.example`, `README.md`

**HRIS frontend** (`../rworkcentral-saas-frontend`): `app/composables/useAuth.ts`, `app/plugins/api.ts`, `app/middleware/auth.global.ts`, `app/pages/auth/login.vue`, new `app/pages/auth/set-password.vue`.

---

### Task 1: Split migrations into central and tenant, and keep the SQLite tests green

**Files:**
- Move: every file in `database/migrations/` **except** these, which stay central:
  - `0001_01_01_000001_create_cache_table.php`
  - `0001_01_01_000002_create_jobs_table.php`
  - `2026_10_21_064457_create_personal_access_tokens_table.php`
  - `2026_12_18_000000_create_super_admins_table.php`
  - `2026_12_18_000001_create_request_demo_table.php`
  - `2026_12_18_000002_create_plans_table.php`

  They move to `database/migrations/tenant/`. Use `git mv` so history follows.
- Copy (both places): the cache and personal_access_tokens migrations also go into `database/migrations/tenant/`. The tenant needs its own `cache`, `cache_locks` and HRIS tokens.
- Create: `tests/Concerns/ActsAsTestTenant.php`.
- Modify:
  - `tests/TestCase.php`
  - `tests/Feature/Admin/{AttendanceReportTest,LifecycleConfigurationTest,LifecycleEvaluationDocumentTest,LifecycleWorkflowTest}.php`
  - `config/queue.php`

**Interfaces:**
- Produces: the folder `database/migrations/tenant/`.
- Produces: `TestCase::migrateFreshUsing(): array`, which adds `'--path' => ['database/migrations', 'database/migrations/tenant']`. Every `RefreshDatabase` test then gets central and tenant tables in one SQLite database.
- Produces: trait `ActsAsTestTenant` (filled in by Task 2; an empty trait here).

- [ ] **Step 1: Record the baseline.**
  Run `php artisan test 2>&1 | tail -5`, then `php artisan test --list-tests`. Save the names of the passing tests to the scratchpad (`baseline-pass.txt`). Expected: 17 passed.
- [ ] **Step 2: Move the migrations** as listed above.
- [ ] **Step 3: Fix the test paths.**
  - In the 4 tests, change `database_path('migrations/'.$migration)` to `database_path('migrations/tenant/'.$migration)`.
  - Add `migrateFreshUsing()` to `TestCase` with `'--path'` and `'--realpath' => false`, keeping the parent options (`--drop-views`, `--seed` handling).
- [ ] **Step 4: Point the queue at central.**
  In `config/queue.php`, set the `database` connection to `'connection' => env('DB_QUEUE_CONNECTION', env('DB_CONNECTION', 'mysql'))`. Queued jobs then always go to the central `jobs` table.
- [ ] **Step 5: Run the suite.**
  `php artisan test`. Expected: every test in `baseline-pass.txt` still passes.
- [ ] **Step 6: Check local MySQL is untouched.**
  `php artisan migrate:status` shows no Pending. The central database still has all its tables: they are dropped only by Task 6's command.
- [ ] **Step 7: Checkpoint** (no commit).

### Task 2: Install stancl/tenancy, the Tenant model and the central tables

**Files:**
- Create:
  - `config/tenancy.php`, `app/Providers/TenancyServiceProvider.php` (via `php artisan tenancy:install`)
  - `app/Models/Tenant.php`, `app/Models/TenantPayment.php`
  - The two central migrations (`create_tenants_table`, `create_tenant_payments_table`)
  - Tests: `tests/Unit/TenantAccessStateTest.php`, `tests/Concerns/ActsAsTestTenant.php` (filled in)
- Delete, from what stancl publishes: `routes/tenant.php`, its `create_domains_table` migration, and its `create_tenants_table` (replaced by ours).
- Modify: `bootstrap/providers.php` (register `TenancyServiceProvider`), and `app/Models/{SuperAdmin,Plan,RequestDemo}.php` (add `use Stancl\Tenancy\Database\Concerns\CentralConnection;`).

**Interfaces:**
- **`App\Models\Tenant`**
  - Extends `Stancl\Tenancy\Database\Models\Tenant` and implements `Stancl\Tenancy\Contracts\TenantWithDatabase`. It uses `HasDatabase`; it does not use `HasDomains`.
  - `getCustomColumns(): array` → `['id','company_name','admin_name','admin_email','mobile','plan_id','status','paid_until','database','created_at','updated_at']`.
  - Casts: `paid_until` → `date`.
  - `accessState(): string` → `'open'|'pending'|'ended'`, per Global Constraints.
  - `static nextCode(): string` → `'TEN-'` plus the zero-padded (max numeric part + 1), padded to 4 digits.
  - `plan(): BelongsTo`, `payments(): HasMany`.
- **`App\Models\TenantPayment`** (CentralConnection): fillable `tenant_id, amount, months, paid_at, period_start, period_end, method, reference, recorded_by`.
- **`tests/Concerns/ActsAsTestTenant`:** `actAsTestTenant(string $code = 'TEN-TEST'): Tenant`. It:
  1. sets `config(['tenancy.bootstrappers' => []])`;
  2. creates the tenant (`status = active`, `paid_until = +1 year`, `plan_id = null`) if it doesn't exist;
  3. calls `tenancy()->initialize($tenant)`;
  4. calls `$this->withHeader('X-Tenant', $code)`.
- **`TestCase::setUp`:** calls `actAsTestTenant()` when the test class uses `RefreshDatabase`.

- [ ] **Step 1: Install the package.**
  `composer require stancl/tenancy:^3.9`, then `php artisan tenancy:install`, then delete the files listed above.
- [ ] **Step 2: Configure `config/tenancy.php`.**
  - `tenant_model => App\Models\Tenant::class`
  - `id_generator => null`
  - `database.central_connection => env('DB_CONNECTION', 'mysql')`
  - `database.template_tenant_connection => null`
  - `bootstrappers => [DatabaseTenancyBootstrapper, QueueTenancyBootstrapper, App\Tenancy\TenantDiskBootstrapper]`. The third class arrives in Task 10: **add it then**, not now.
  - `migration_parameters => ['--force' => true, '--path' => [database_path('migrations/tenant')], '--realpath' => true, '--schema-path' => database_path('schema/tenant-schema.sql')]`
  - `seeder_parameters => ['--class' => 'Database\Seeders\PrivilegeSeeder']`
  - Remove the domain-related `central_domains` usage.
- [ ] **Step 3: Disable stancl's automatic jobs.**
  In `TenancyServiceProvider::events()`, remove the `JobPipeline` for `TenantCreated` (`CreateDatabase`, `MigrateDatabase`) and the one for `TenantDeleted` (`DeleteDatabase`). Task 5 does these explicitly. Keep the tenancy-initialized and ended events.
- [ ] **Step 4: Write `TenantAccessStateTest`.**
  - `test_active_and_paid_until_today_is_open`
  - `test_active_and_paid_until_yesterday_is_ended`
  - `test_pending_is_pending_even_if_paid_until_future`
  - `test_suspended_is_ended`
  - `test_next_code_pads_and_increments`: with `TEN-0009` existing → `TEN-0010`; none existing → `TEN-0001`.

  These run on the SQLite `RefreshDatabase`. Run them and confirm they FAIL (class missing).
- [ ] **Step 5: Create the central migrations.**
  - **`tenants`:**
    - `id` string(20) primary, `company_name`, `admin_name`, `admin_email` (index), `mobile` nullable
    - `plan_id` nullable FK `plans` `nullOnDelete`
    - `status` string(20) default `pending`, `paid_until` date nullable, `database` string(100) nullable
    - `data` json nullable, timestamps
  - **`tenant_payments`:**
    - id, `tenant_id` string(20) FK `tenants` cascade
    - `amount` decimal(10,2), `months` unsignedTinyInteger, `paid_at` date
    - `period_start` date, `period_end` date
    - `method` string(20) default `manual`, `reference` nullable
    - `recorded_by` FK `super_admins` nullable `nullOnDelete`, timestamps

  Then create the models.
- [ ] **Step 6: Run the tests.**
  `php artisan test --filter=TenantAccessStateTest` → PASS. Then the full suite: the baseline still passes.
- [ ] **Step 7: Migrate local central.**
  `php artisan migrate` creates `tenants` and `tenant_payments` locally.
- [ ] **Step 8: Checkpoint.**

### Task 3: Tenant database creators (mysql and cPanel)

**Files:**
- Create: `app/Tenancy/Creators/{TenantDatabaseCreator,MysqlDatabaseCreator,CpanelDatabaseCreator}.php`, `tests/Unit/CpanelDatabaseCreatorTest.php`, `tests/Feature/Tenancy/MysqlDatabaseCreatorTest.php`, `tests/MysqlTestCase.php`
- Modify:
  - `config/tenancy.php`: add a `creator` block
  - `app/Providers/TenancyServiceProvider.php`: bind the interface
  - `.env.example`

**Interfaces:**
- **`TenantDatabaseCreator`:**
  - `create(string $suffix): string`. `$suffix` is like `tenant_0001`. Returns the full database name actually created.
  - `drop(string $database): void`
- **`config('tenancy.creator')`:**
  - `driver => env('TENANT_DB_CREATOR','mysql')`
  - `prefix => env('TENANT_DB_PREFIX','rwc_')`
  - `cpanel => ['host' => env('CPANEL_HOST'), 'username' => env('CPANEL_USERNAME'), 'token' => env('CPANEL_API_TOKEN'), 'db_user' => env('DB_USERNAME')]`
- **`MysqlDatabaseCreator`:** name = `prefix.suffix`.
  - `CREATE DATABASE \`name\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` on the central connection.
  - Throws `RuntimeException` if the database exists.
  - `drop` → `DROP DATABASE IF EXISTS`.
- **`CpanelDatabaseCreator`:** name = `{username}_{suffix}`.
  - `Http::withHeaders(['Authorization' => "cpanel {username}:{token}"])->get("{host}/execute/Mysql/create_database", ['name' => $name])`
  - then `.../Mysql/set_privileges_on_database` with `['user' => db_user, 'database' => $name, 'privileges' => 'ALL PRIVILEGES']`
  - `drop` → `.../Mysql/delete_database`
  - The UAPI returns HTTP 200 with `{"status":0,"errors":[...]}` on failure. Treat `status != 1` as failure, and throw `RuntimeException` with the errors joined. **Never put the token in the message.**
- **`tests/MysqlTestCase`:**
  - `setUp()` switches `database.default` to `mysql` with database `rwc_test_central`.
  - It creates `rwc_test_central` through PDO if missing (credentials from `config('database.connections.mysql')`), then runs `migrate:fresh` (central path).
  - It calls `markTestSkipped('MySQL not available')` on a connection error.
  - `tearDown()` drops every database matching `rwc_test_tenant_%`.
  - Tests use `TENANT_DB_PREFIX=rwc_test_`.

- [ ] **Step 1: Write the unit tests** with `Http::fake`:
  - `test_create_calls_create_database_then_set_privileges_and_returns_prefixed_name` → returns `cpuser_tenant_0001`, and `Http::assertSentInOrder` covers both URLs.
  - `test_uapi_error_status_throws_without_token_in_message`: a fake response `{"status":0,"errors":["Access denied"]}` → `RuntimeException`. The message contains `Access denied` and not the token.
  - `test_drop_calls_delete_database`

  Run them → FAIL.
- [ ] **Step 2: Implement the cPanel creator.** Run → PASS.
- [ ] **Step 3: Write the mysql test.**
  `MysqlDatabaseCreatorTest` (group mysql): `test_creates_and_drops_database` checks `SHOW DATABASES LIKE 'rwc_test_tenant_0001'` before and after. Then implement the mysql creator and the binding by driver. Run with `php artisan test --group=mysql` → PASS.
- [ ] **Step 4: `.env.example`** gets `TENANT_DB_CREATOR`, `TENANT_DB_PREFIX`, `CPANEL_HOST`, `CPANEL_USERNAME`, `CPANEL_API_TOKEN=` (empty, with a "live .env only" comment).
- [ ] **Step 5: Checkpoint.**

### Task 4: Email → tenant lookup, kept in sync

**Files:**
- Create: `database/migrations/2026_12_19_000001_create_tenant_user_emails_table.php`, `app/Models/TenantUserEmail.php`, `app/Observers/TenantUserEmailObserver.php`, `tests/Feature/Tenancy/TenantUserEmailTest.php`
- Modify: `app/Models/User.php` (`#[ObservedBy(TenantUserEmailObserver::class)]`)

**Interfaces:**
- **Table `tenant_user_emails`:** id, `email` string unique, `tenant_id` string(20) FK `tenants` cascade, timestamps.
- **`TenantUserEmail`** (CentralConnection):
  - `static normalize(string $email): string` → `strtolower(trim($email))`
  - `static tenantIdFor(string $email): ?string`
  - `static claim(string $email, string $tenantId): void` throws `ValidationException` on key `email` with *"This email is already used by another company."* when the email belongs to another tenant. It is a no-op for the same tenant.
  - `static release(string $email, string $tenantId): void`
- **Observer** (only acts when `tenancy()->initialized`):
  - `creating` → `claim`
  - `updating` with a dirty email → `claim` the new, `release` the old
  - `deleted` → `release`

- [ ] **Step 1: Write the tests** (SQLite, `RefreshDatabase`; the test tenant is current):
  - `test_creating_user_adds_email_to_lookup`
  - `test_lookup_is_case_and_space_insensitive`: user `juan@acme.com`; `tenantIdFor('  Juan@ACME.com ')` → `'TEN-TEST'`
  - `test_changing_email_moves_lookup`
  - `test_deleting_user_removes_lookup`
  - `test_email_of_other_tenant_is_refused`: a lookup row for `TEN-OTHER`, then creating a user with that email throws `ValidationException`

  Run → FAIL.
- [ ] **Step 2: Implement** the migration, model and observer. Run → PASS. Full suite: the baseline is still green (the existing user factories now also write lookup rows).
- [ ] **Step 3: Checkpoint.**

### Task 5: TenantProvisioner (create database, tables, roles, admin, invite)

**Files:**
- Create: `app/Tenancy/TenantProvisioner.php`, `app/Notifications/TenantInvite.php`, `database/schema/tenant-schema.sql`, `tests/Feature/Tenancy/TenantProvisionerTest.php`
- Modify:
  - `config/auth.php`: add the `invites` broker
  - `config/app.php`: `'hris_url' => env('HRIS_URL', 'http://localhost:3000')`
  - `.env.example` (`HRIS_URL`)
  - `database/schema/mysql-schema.sql`: re-dump central only

**Interfaces:**
- **`TenantProvisioner::provision(array $data, ?SuperAdmin $by = null): Tenant`**
  - `$data` keys: `company_name, admin_name, admin_email, mobile?, plan_id`.
  - Throws `ValidationException` (`admin_email`) when the email is in `tenant_user_emails` or `super_admins`. This check happens before creating anything.
  - Otherwise, in order:
    1. create the tenant row (`nextCode()`, `pending`);
    2. `creator->create('tenant_'.digits)`, then save `database` and `setInternal('db_name', $name)`;
    3. `migrateTenant($tenant)`;
    4. `$tenant->run(fn () => Artisan::call('db:seed', ['--class' => PrivilegeSeeder::class, '--database' => 'tenant', '--force' => true]))`;
    5. inside `$tenant->run`, create the `User` (role `Administrator`, `password = Str::random(40)`, name, email);
    6. send the invite.
  - Steps 2–5 are in a `try`. On a `Throwable`: `creator->drop($name)` if created (log the name with `Log::error` if the drop throws), delete the tenant (its email row cascades), and rethrow as `RuntimeException('Could not create the tenant database: '.$e->getMessage(), 0, $e)`.
- **`TenantProvisioner::migrateTenant(Tenant $tenant): void`** → `$tenant->run(fn () => Artisan::call('migrate', config('tenancy.migration_parameters') + ['--database' => 'tenant']))`. It throws when the exit code is not 0.
- **`TenantProvisioner::sendInvite(Tenant $tenant): void`** → inside `$tenant->run`: find the admin user by `admin_email`, `Password::broker('invites')->createToken($user)`, `$user->notify(new TenantInvite($tenant, $token))`.
- **`TenantInvite`** (mail):
  - Subject *"Your RWorkCentral account is ready"*.
  - Body: the company name, a **"Set your password"** button to the invite link (Global Constraints), and *"This link expires in 3 days."*
- **`config/auth.php`:** `passwords.invites = ['provider' => 'users', 'table' => 'password_reset_tokens', 'expire' => 4320, 'throttle' => 0]`.

- [ ] **Step 1: Generate `tenant-schema.sql`.**
  1. Create scratch database `rwc_schema_tenant`.
  2. `DB_DATABASE=rwc_schema_tenant php artisan migrate --path=database/migrations/tenant --force`
  3. `DB_DATABASE=rwc_schema_tenant php artisan schema:dump --path=database/schema/tenant-schema.sql`
  4. Drop the scratch database.

  Re-dump central the same way: scratch database plus the default path → `database/schema/mysql-schema.sql`. Check it: `grep -c "CREATE TABLE"` → the tenant file has the HRIS tables plus `cache`/`cache_locks`/`personal_access_tokens`. The central file has only `cache, cache_locks, failed_jobs, jobs, job_batches, migrations, personal_access_tokens, plans, request_demo, super_admins, tenants, tenant_payments, tenant_user_emails`.
- [ ] **Step 2: Write the tests** (group mysql, `MysqlTestCase`, `Notification::fake()`):
  - `test_provision_creates_database_with_tables_admin_and_invite`: database `rwc_test_tenant_0001` exists; inside `$tenant->run`: `Schema::hasTable('employees')`, `User::where('email', ...)` has role `Administrator`; `Notification::assertSentTo` `TenantInvite`; the tenant is `pending`; the lookup row exists.
  - `test_rejects_email_used_by_other_tenant_or_super_admin`: a super admin with that email → `ValidationException`, and no new database (`SHOW DATABASES LIKE 'rwc_test_tenant_%'` is empty).
  - `test_failure_after_database_created_cleans_up`: set `config(['tenancy.migration_parameters.--schema-path' => base_path('tests/Fixtures/none.sql'), 'tenancy.migration_parameters.--path' => [base_path('tests/Fixtures/failing-migration')]])`. The schema file does not exist, so migrations run, and `tests/Fixtures/failing-migration/2000_01_01_000000_fail.php` has an `up()` that throws `RuntimeException('boom')`. Expect `RuntimeException`, with no database, no tenant row and no lookup row left.

  Run → FAIL.
- [ ] **Step 3: Implement** the provisioner and the notification. Run `php artisan test --group=mysql` → PASS. Run the full suite → the baseline is green.
- [ ] **Step 4: Checkpoint.**

### Task 6: `tenants:adopt-current`: make the current local data tenant TEN-0001

**Files:** Create `app/Console/Commands/AdoptCurrentAsTenant.php` and `tests/Feature/Tenancy/AdoptCurrentAsTenantTest.php` (mysql). Modify `README.md`.

**Interfaces:**
- **Signature:** `tenants:adopt-current {--code=TEN-0001} {--company=RWEB Solutions Corp.} {--force}`
- **Refuses** (exit 1, message) when:
  - `tenants` is not empty;
  - or central has no `employees` table.
- **Otherwise:**
  1. Asks for confirmation, unless `--force`.
  2. Creates the database through the creator (suffix `tenant_0001`).
  3. Creates the tenant row (`active`, `paid_until` = today + 1 year, admin name and email from the first Administrator user).
  4. For every central table **not** in the central list (Task 5 Step 1): `CREATE TABLE tenantdb.t LIKE central.t` and `INSERT INTO tenantdb.t SELECT * FROM central.t`, with `FOREIGN_KEY_CHECKS=0`.
  5. Copies `cache`, `cache_locks` and `personal_access_tokens` the same way.
  6. In the tenant: deletes `personal_access_tokens` where `tokenable_type = App\Models\SuperAdmin`. In central: deletes the others.
  7. Creates the tenant `migrations` table and inserts the central `migrations` rows whose names exist in `database/migrations/tenant`. Deletes those rows from central.
  8. Drops the moved tables from central.
  9. Fills `tenant_user_emails` from tenant `users`.
  10. Prints the tenant code, database and number of tables moved.

- [ ] **Step 1: Write the test** (mysql). Seed central the old way: migrate both paths into `rwc_test_central` and insert one Administrator user and one employee. Then `test_moves_hris_tables_into_tenant_database`:
  - central `Schema::hasTable('employees')` is false;
  - inside the tenant, the employee row exists;
  - the lookup has the admin email;
  - `php artisan migrate:status --path=database/migrations/tenant` inside the tenant shows no Pending.

  Run → FAIL.
- [ ] **Step 2: Implement.** Run → PASS.
- [ ] **Step 3: README.** Add a "Multi-tenancy (local)" section:
  - one-time `php artisan tenants:adopt-current`, **or** `migrate:fresh --seed` then create a tenant from Super Admin;
  - `php artisan tenants:migrate` after pulling new tenant migrations;
  - `php artisan tenants:run <command>`;
  - the new `.env` keys;
  - re-dumping `tenant-schema.sql` (`schema:dump --path=...` on a fully migrated scratch tenant database).
- [ ] **Step 4: Run it on the local database** (only after the user says yes in the checkpoint message): `php artisan tenants:adopt-current`.
- [ ] **Step 5: Checkpoint.**

### Task 7: Tenant routing, subscription gate and login by email

Apply this task together with Task 8 (the HRIS frontend). Between them the HRIS app cannot log in.

**Files:**
- Create: `app/Http/Middleware/{IdentifyTenantFromHeader,EnsureTenantActive}.php`, `tests/Feature/Tenancy/TenantRoutingTest.php` (SQLite) and `tests/Feature/Tenancy/TenantIsolationTest.php` (mysql)
- Modify:
  - `bootstrap/app.php`: aliases, priority; remove `EnsureNotInMaintenance` and `EnsurePasswordNotExpired` from the global api append
  - `routes/api.php`, `routes/api/auth.php`
  - `app/Http/Controllers/Api/Auth/AuthController.php`
  - `tests/Feature/Auth/LoginTest.php`, if its body or response assertions need the new `tenant` key

**Interfaces:**
- **`IdentifyTenantFromHeader::handle($request, $next, string $mode = 'required')`:**
  - Reads `X-Tenant`.
  - A known tenant → `tenancy()->initialize($tenant)`.
  - Missing or unknown, with `required` → 401 (Global Constraints body).
  - With `optional` → continue without tenancy.
- **`EnsureTenantActive`:** `tenant()->accessState()`; `pending` / `ended` → 402 bodies.
- **Priority:** `$middleware->prependToPriorityList(before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, prepend: IdentifyTenantFromHeader::class)`, and the same for `EnsureTenantActive`, placed after it.
- **Routes:**
  - **Central (no tenancy):** `/ping`, `frontend.php`, the super-admin group, `POST /login` (moved out of `auth.php`), `POST /password/set` (Task 9).
  - **`GET /system-status`:** `tenant:optional`. With no tenant → defaults: in `SystemSettingController::status`, guard `tenancy()->initialized`.
  - **Group `['tenant', 'tenant.active', EnsureNotInMaintenance::class, EnsurePasswordNotExpired::class]`:** `auth.php` (me, logout), the admin group, the employee group. Each keeps its own `auth:sanctum`.
- **`AuthController::login`:**
  1. `TenantUserEmail::tenantIdFor($email)`. If null → the existing 401 "The provided credentials are incorrect." (after a dummy `Hash::check`, for equal timing).
  2. Otherwise `tenancy()->initialize(Tenant::find($id))`, then the existing logic (locked, credentials, maintenance).
  3. **After the password is verified and before creating a token:** if `accessState() !== 'open'` → the 402 body.
  4. Success `data` adds `tenant: { id, company_name, access }`.

- [ ] **Step 1: Write `TenantRoutingTest`** (SQLite; the test tenant is current via `ActsAsTestTenant`):
  - `test_missing_tenant_header_returns_401_on_admin_route`: `withHeaders(['X-Tenant' => ''])` → 401
  - `test_unknown_tenant_returns_401`: `X-Tenant: TEN-9999` → 401
  - `test_pending_tenant_returns_402_pending`
  - `test_suspended_tenant_returns_402_ended`
  - `test_login_finds_tenant_by_email_and_returns_tenant_in_response`
  - `test_login_unknown_email_returns_401_same_message`
  - `test_login_for_expired_tenant_returns_402_without_token`: `paid_until` = yesterday; `personal_access_tokens` count unchanged
  - `test_super_admin_routes_do_not_initialize_tenancy`: GET `/api/super-admin/ping` with `X-Tenant` → 200, and `tenancy()->initialized` is false after it
  - `test_system_status_without_tenant_returns_defaults`

  Run → FAIL.
- [ ] **Step 2: Write `TenantIsolationTest`** (mysql): provision two tenants through `TenantProvisioner`, then create a user with a token in A.
  - `test_token_from_other_tenant_is_rejected`: A's token + `X-Tenant: B` → 401
  - `test_same_token_with_own_tenant_works`: A's token + `X-Tenant: A` on `/api/me` → 200

  Run → FAIL.
- [ ] **Step 3: Implement** the middleware, routes and login.
  Run `php artisan test` (the baseline plus the new SQLite tests) and `php artisan test --group=mysql` → PASS.
- [ ] **Step 4: Check with curl** against `php artisan serve --port=8110`:
  - login as the TEN-0001 admin → 200 with `tenant.id`;
  - `GET /api/me` with the token and no header → 401;
  - with `X-Tenant: TEN-0001` → 200.

  Stop the server.
- [ ] **Step 5: Checkpoint.**

### Task 8: HRIS frontend: remember the tenant, send X-Tenant, show 402

**Files** (in `../rworkcentral-saas-frontend`): modify `app/composables/useAuth.ts`, `app/plugins/api.ts` and `app/pages/auth/login.vue`, plus the employee login page if it has its own submit.

**Interfaces:**
- **Storage key `rworkcentral-tenant`:** the tenant id. It is saved by the same function that saves `rworkcentral-token` (`useAuth.ts` ~line 244: add it to the cleared-keys list and set it from `options.tenant`). Logout removes it.
- **`api.ts` `onRequest`:** sets `X-Tenant` from `sessionStorage` ?? `localStorage` `rworkcentral-tenant` when present. The `clearSignIn` filter regex adds `tenant`.
- **Login pages:** on a 402, show `response._data.message` in the existing error area.

- [ ] **Step 1: Implement.** Then run `npx nuxi typecheck` (or the project's lint) → no new errors.
- [ ] **Step 2: Browser check** (Playwright, `channel: 'msedge'`, frontend on port 3110, backend on port 8110):
  - admin login → `/admin` loads data;
  - reload → still loads;
  - set TEN-0001 to `pending` in the database, then login → the message *"Your subscription is awaiting payment."* shows;
  - restore it.

  No page errors.
- [ ] **Step 3: Checkpoint.**

### Task 9: Super Admin tenant endpoints, invite and set password

**Files:**
- Create: `app/Http/Controllers/Api/SuperAdmin/TenantController.php`, `app/Http/Controllers/Api/Auth/SetPasswordController.php`, `tests/Feature/SuperAdmin/TenantControllerTest.php` (mysql), `tests/Feature/Auth/SetPasswordTest.php` (SQLite)
- Frontend: create `../rworkcentral-saas-frontend/app/pages/auth/set-password.vue`; modify `app/middleware/auth.global.ts` (public route) and `app/plugins/api.ts` (`loginPaths`)
- Modify: `routes/api/superAdmin.php`, `routes/api.php`

**Interfaces** (all under `auth:sanctum` + `super-admin`, prefix `/api/super-admin`, names `super-admin.tenants.*`):

| Route | Method | Behavior |
|---|---|---|
| `GET /tenants` | `index` | Filters `search` (code, company, admin name/email), `access` (`open`/`pending`/`ended`), `plan_id`, `per_page` (1–100, default 15). `meta` adds `counts: {all, open, pending, ended}` |
| `GET /tenants/{tenant}` | `show` | |
| `POST /tenants` | `store` | Validates `company_name` required max:255, `admin_name` required max:255, `admin_email` required email max:255, `mobile` nullable max:30, `plan_id` required exists:plans,id (active, not deleted). Then `TenantProvisioner::provision(..., $request->user())` → 201. A `RuntimeException` → 500 `{success:false, message}` |
| `PUT /tenants/{tenant}` | `update` | `company_name`, `admin_name`, `mobile`, `plan_id`, `status` (`active`\|`suspended`). Setting `active` follows `turnOn`: `paid_until >= today ? active : pending`. `admin_email` is **not** editable here |
| `POST /tenants/{tenant}/payments` | `recordPayment` | `amount` required numeric min:0, `months` integer 1–12 default 1, `paid_at` date default today, `reference` nullable max:100. Start = max(today, `paid_until`); `paid_until` = start + months; `status` = `active`; creates a `TenantPayment` with `recorded_by` → 201 |
| `POST /tenants/{tenant}/resend-invite` | `resendInvite` | `TenantProvisioner::sendInvite` → 200 |

Tenant JSON: `{ id, company_name, admin_name, admin_email, mobile, plan: {id, slug, name, price} | null, status, access, paid_until (Y-m-d|null), database, created_at }`.

**`POST /api/password/set`** (central, `throttle:10,1`):
- Body: `{ tenant, email, token, password, password_confirmation }`. `password` is required, confirmed, min:8.
- An unknown tenant, or a broker result other than `PASSWORD_RESET` → 422 `{ message: 'This link is invalid or has expired.' }`. The same message for all, so it doesn't say which part was wrong.
- Success: inside tenancy, `Password::broker('invites')->reset(...)` sets the password and `password_changed_at` → 200 `{ message: 'Password set. You can now sign in.' }`.

**Frontend page `/auth/set-password`:**
- Reads `tenant`, `email` and `token` from the query.
- Password and confirm fields; POSTs.
- On success → `/auth/login` with a toast.
- On error → shows the message.
- Same layout and styles as `login.vue`.

- [ ] **Step 1: Write `TenantControllerTest`** (mysql):
  - `test_store_creates_tenant_and_returns_201`
  - `test_store_validation_422_for_missing_fields_and_inactive_plan`
  - `test_record_payment_extends_from_paid_until_when_in_future`: `paid_until` = today + 10 days, `months` 1 → today + 10 days + 1 month
  - `test_record_payment_starts_today_when_expired`
  - `test_turn_on_with_past_paid_until_sets_pending`
  - `test_index_filters_by_access_and_returns_counts`
  - `test_hris_token_cannot_call_tenant_endpoints`: 401

  **`SetPasswordTest`** (SQLite, test tenant):
  - `test_valid_token_sets_password_and_user_can_login`
  - `test_bad_token_returns_422_generic`
  - `test_unknown_tenant_returns_422_generic`

  Run → FAIL.
- [ ] **Step 2: Implement** the backend. Run both groups → PASS.
- [ ] **Step 3: Frontend page.** Implement the page, then do a browser check:
  - create a tenant via curl;
  - take the link from `storage/logs/laravel.log`;
  - set the password on the page;
  - log in → 402 pending (expected, not paid);
  - record a payment via curl;
  - log in → `/admin`.
- [ ] **Step 4: Checkpoint.**

### Task 10: Per-tenant files

**Files:**
- Create: `app/Tenancy/TenantDiskBootstrapper.php`, `app/Tenancy/helpers.php` (autoload via `composer.json` `autoload.files`), `tests/Feature/Tenancy/TenantFilesTest.php`
- Modify: `config/tenancy.php` (bootstrapper list), and every upload call site found below.

**Interfaces:**
- **`tenant_dir(string $dir = ''): string`** → `'tenants/'.tenant('id').($dir !== '' ? '/'.$dir : '')` when tenancy is initialized, otherwise `$dir`.
- **`TenantDiskBootstrapper`** (implements `Stancl\Tenancy\Contracts\TenancyBootstrapper`):
  - `bootstrap()` sets `filesystems.disks.local.root` to the original root + `/tenants/{id}` and calls `Storage::forgetDisk('local')`;
  - `revert()` restores it.
  - The `public` disk is untouched.

- [ ] **Step 1: Write the tests** (SQLite, test tenant, `Storage::fake('public')`):
  - `test_tenant_dir_prefixes_with_tenant_id`: `tenant_dir('documents')` → `tenants/TEN-TEST/documents`
  - `test_document_upload_stores_under_tenant_folder`: use the existing employee document upload endpoint (find it with the grep below); assert the stored path starts with `tenants/TEN-TEST/`

  Run → FAIL.
- [ ] **Step 2: Implement** the helper and bootstrapper.
  Then change each **write** to the `public` disk found by:

  `grep -rnE "store(As|Publicly)?\(|putFile(As)?\(|->put\(" app --include=*.php | grep -i "public"`

  Each one passes its directory through `tenant_dir()`. Reads use the stored path and need no change.
- [ ] **Step 3: Run the tests.** → PASS, and the baseline is green.
- [ ] **Step 4: Browser check:** upload a document in the HRIS, open it → it loads from `/storage/tenants/TEN-0001/...`.
- [ ] **Step 5: Checkpoint.** Tell the user that the files uploaded before this task stay where they were. TEN-0001's old paths keep working, because they are stored without a prefix and the public disk root is unchanged.

---

## Spec coverage

| Spec item | Task |
|---|---|
| Central/tenant split, schema dumps, tests | 1, 5 |
| stancl, `tenants`, `tenant_payments` | 2 |
| Database creators (mysql/cPanel), `.env` | 3 |
| `tenant_user_emails` and sync | 4 |
| Create flow, rollback, roles/privileges seed, admin, invite | 5 |
| Local data → TEN-0001, README | 6 |
| Header identification, 402 gate, login by email, middleware order, system-status | 7 |
| HRIS frontend changes | 8, 9 |
| Super Admin endpoints, payments, turn-on rule, set password | 9 |
| Per-tenant files (`public` subfolder, `local` root) | 10 |
| Queue to central | 1 |
| Cache isolation: the tenant `cache` table, through the default connection | 1 (migration copy), 2 (database bootstrapper) |
| `tenants:run` for console commands | 6 (README) |

**Deviation from the spec:** no `domains` table (stancl's), because subdomains are a non-goal (YAGNI).
