<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## RWorkCentral: fast `migrate:fresh` (schema dump)

`php artisan migrate:fresh --seed` does not run the 90+ migration files one by one. It loads one SQL file with the whole database structure, `database/schema/mysql-schema.sql`, then runs only the migrations added after it. This takes about 15 seconds instead of about 1 minute.

To load that file, Laravel runs the `mysql` program (and `mysqldump` for `schema:dump`). Each developer must tell Laravel where these programs are.

### One-time setup

1. Find the folder that has `mysql.exe` and `mysqldump.exe`:
   - XAMPP: `C:\xampp\mysql\bin`
   - Laragon: `C:\laragon\bin\mysql\<version>\bin`
   - Already on your PATH (`mysql --version` works in a terminal): skip this setup.
2. Add it to **your own** `.env` (not committed):

   ```
   MYSQL_CLIENT_PATH=C:\xampp\mysql\bin
   ```

   Write the value **without quotes**. Inside double quotes, `.env` reads `\x`, `\m` and `\b` as escape codes and Laravel stops with "The environment file is invalid!".
3. If you cached the config before, run `php artisan config:clear`.
4. Check it: `php artisan migrate:fresh --seed` should show `Loading stored database schemas ... DONE`.

> **Do not skip step 2.** Without it, `migrate:fresh` drops every table first, then fails with
> `'mysql' is not recognized as an internal or external command`, which leaves your database empty.
> Add the line and run the command again to get the database back.

### Daily use

| You want to | Run |
|---|---|
| Rebuild the central database (Super Admin account and plans; no HRIS data) | `php artisan migrate:fresh --seed` |
| Run your new migrations only | `php artisan migrate` |

New migration files work as usual: they run after the schema file loads.

### When to update the schema file

Run `php artisan schema:dump` and commit `database/schema/mysql-schema.sql` when you:

- **edit a migration that already exists** (for example, move a column into a table's create migration), or
- delete or merge migrations.

The schema file is a snapshot: if it is not updated, `migrate:fresh` still builds the old structure. Run it on a database that is fully migrated, with `php artisan migrate:status` showing no Pending migrations.

`mysqldump: unknown variable 'column-statistics=0'` is a harmless MariaDB warning: the dump still succeeds.

### Notes

- Do not use `php artisan schema:dump --prune`: it deletes the migration files, and some tests load them.
- Tests use SQLite and do not use this file.
- To go back to running every migration, delete the `database/schema/` folder.

## Multi-tenancy (local)

Each company (tenant) has its own database. The central database (`DB_DATABASE`) only keeps the platform tables: super admins, plans, demo requests, tenants, payments and the email lookup. The HRIS tables (employees, payroll, and so on) live in each tenant's database, for example `rwc_tenant_0001`.

### Set up your local database

Pick one:

- **You already have a local database full of HRIS data.** Do these first, in order:

  1. Back up. With XAMPP: `C:\xampp\mysql\bin\mysqldump -u root rworkcentralSaas_db > backup.sql`.
  2. Run `php artisan migrate`, so the `tenants`, `tenant_user_emails` and `tenant_payments` tables exist.
  3. Stop `php artisan serve`, the frontend, any queue worker and the scheduler. They must stay off while the command runs.
  4. Check the old database has no triggers: run `SHOW TRIGGERS;` in it (expect none). Triggers would be left behind when the tables move.

  Then run this once: `php artisan tenants:adopt-current`. It creates tenant `TEN-0001` and moves all the HRIS tables and data into its own database. It asks you to confirm first (add `--force` to skip the question). It stops without changing anything if a tenant already exists, if there is no Administrator user, or if the HRIS tables are not in central. If the command stops with an error after it has started changing central, it tells you which tables were already moved and what to finish by hand; your data is safe in the tenant database.

  If the command was killed before that point (central is untouched), the tenant database `rwc_tenant_0001` and the tenant row are left over. Remove them by hand, then run the command again: `DROP DATABASE rwc_tenant_0001;` and `DELETE FROM tenants WHERE id = 'TEN-0001';`
- **You are starting fresh.** Run `php artisan migrate:fresh --seed`. It only creates the central tables, the Super Admin account and the plans. Then create a tenant from the Super Admin screen; for demo HRIS data see "Seed demo data into a tenant" below.

### Everyday commands

- After pulling new tenant migrations (the ones in `database/migrations/tenant`): `php artisan tenants:migrate`
- Run any command in every tenant: `php artisan tenants:run <command>`
- Normal `php artisan migrate` only touches the central database.

### New `.env` keys

Copy these from `.env.example`:

- `TENANT_DB_CREATOR`: `mysql` for local work. The live server uses `cpanel`.
- `TENANT_DB_PREFIX`: prefix for tenant database names (default `rwc_`, giving `rwc_tenant_0001`).
- `HRIS_URL`: address of the HRIS frontend, used in invite links (default `http://localhost:3000`).
- `CPANEL_*`: only needed on the live server. Never commit the API token.

### Updating the tenant schema file

`database/schema/tenant-schema.sql` is the quick-load structure for new tenant databases. Update it, and commit it, when you edit or merge existing tenant migrations. Do it on a scratch tenant database that is fully migrated (`php artisan tenants:migrate` shows nothing pending): point a connection at it and run `php artisan schema:dump --path=database/schema/tenant-schema.sql`. Do not dump from a real company's database.


### Seed demo data into a tenant

`php artisan db:seed` only seeds the central database: the Super Admin account and the plans. The HRIS demo seeders (`EmployeeSeeder`, `CompanySeeder`, and so on) fill tenant tables, so run them inside a tenant, after the tenant exists (create it from the Super Admin screen):

```
php artisan tenants:seed --tenants=TEN-0001 --class=Database\\Seeders\\UserSeeder --force
php artisan tenants:seed --tenants=TEN-0001 --class=Database\\Seeders\\CompanySeeder --force
```

Both forms work with this version of the tenancy package; `tenants:seed` is the simpler one. `php artisan tenants:run db:seed --tenants=TEN-0001 --option="class=Database\\Seeders\\DepartmentSeeder" --option="force=1"` does the same. Some seeders need others first (for example Company before Department), so follow the order that the old `DatabaseSeeder` list used. A new tenant already gets its roles and privileges (`PrivilegeSeeder` calls `RoleSeeder`).

## Deploy on cPanel

1. Install packages: `composer install --no-dev -o`. If `vendor/` is uploaded instead, run `composer dump-autoload` on the server. Both load `app/Tenancy/helpers.php`.
2. PHP must be able to run `mysql` (used to load the tenant schema): `proc_open` must not be in `disable_functions`, and `which mysql` must work in the cPanel Terminal. Set `MYSQL_CLIENT_PATH` only if it is not on the PATH. Set PHP `max_execution_time` to at least 120, because "Add tenant" creates a database and runs the schema.
3. Live `.env` keys (never commit the live `.env`):
   - `TENANT_DB_CREATOR=cpanel`
   - `CPANEL_HOST` (for example `https://host:2083`), `CPANEL_USERNAME`, `CPANEL_API_TOKEN` (live `.env` only)
   - `DB_USERNAME`: the MySQL user that is granted on each tenant database
   - `HRIS_URL`, the `MAIL_*` keys, `APP_TIMEZONE=UTC`
   - `SESSION_DRIVER=file`, `CACHE_STORE=database`
   - CORS must allow the HRIS origin
4. Deploy order: `php artisan migrate --force`, then `php artisan db:seed --force` (first deploy only), then `php artisan tenants:migrate --force`, then `php artisan config:cache`, `php artisan route:cache`, and `php artisan storage:link` if the link is missing.
5. If the live central database already holds HRIS data: back it up first, then run `php artisan tenants:adopt-current` there, following the same steps as the local setup above.
6. Smoke test: create a scratch tenant, open the invite, set a password, record a payment, sign in, upload a file. Then remove the scratch tenant row and its database by hand.

### Sessions

There is no central `sessions` table: it moved to the tenant migrations with the users table. Use `SESSION_DRIVER=file` (the default in `.env.example`); the API uses tokens, so only the web welcome page uses a session. If your own `.env` still says `SESSION_DRIVER=database`, change it to `file`, or `GET /` returns a 500.
## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
