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
| Rebuild the database with sample data | `php artisan migrate:fresh --seed` |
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
