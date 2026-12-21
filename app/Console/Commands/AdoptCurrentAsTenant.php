<?php

namespace App\Console\Commands;

use App\Models\SuperAdmin;
use App\Models\Tenant;
use App\Models\TenantUserEmail;
use App\Tenancy\Creators\TenantDatabaseCreator;
use App\Tenancy\LocalFilesMover;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * One-time command for developers whose local central database still holds
 * every HRIS table: moves those tables into a new tenant database (TEN-0001).
 */
class AdoptCurrentAsTenant extends Command
{
    /** Tables that stay in the central database (the 13 tables of mysql-schema.sql). */
    public const CENTRAL_TABLES = [
        'cache', 'cache_locks', 'failed_jobs', 'jobs', 'job_batches', 'migrations',
        'personal_access_tokens', 'plans', 'request_demo', 'super_admins',
        'tenants', 'tenant_payments', 'tenant_user_emails',
    ];

    /** Central tables that are copied (not moved) into the tenant database. */
    private const COPIED_TABLES = ['cache', 'cache_locks', 'personal_access_tokens'];

    protected $signature = 'tenants:adopt-current {--code=TEN-0001} {--company=RWEB Solutions Corp.} {--force}';

    protected $description = 'Move the HRIS tables of the current central database into a new tenant database';

    /**
     * Test-only hook. Never set outside tests.
     * Called with the table name right after each central DROP.
     */
    public static ?\Closure $afterCentralDrop = null;

    private Connection $central;

    private Connection $tenantConn;

    public function handle(TenantDatabaseCreator $creator): int
    {
        $this->central = DB::connection(config('tenancy.database.central_connection'));
        $centralDb = $this->central->getDatabaseName();
        $this->assertSafeName($centralDb);

        $code = (string) $this->option('code');
        if (! preg_match('/^TEN-\d{4}$/', $code)) {
            $this->error('The code must look like TEN-0001.');

            return self::FAILURE;
        }

        $missing = array_diff(['tenants', 'tenant_user_emails', 'tenant_payments'], $this->baseTables($centralDb));
        if ($missing) {
            $this->error('The central tables are missing: '.implode(', ', $missing).'. Run php artisan migrate first. Nothing was changed.');

            return self::FAILURE;
        }

        if (Tenant::query()->exists()) {
            $this->error('The tenants table is not empty. Nothing was changed.');

            return self::FAILURE;
        }

        if (! $this->tableExists($centralDb, 'employees')) {
            $this->error('The central database has no employees table. Nothing to adopt.');

            return self::FAILURE;
        }

        $admin = $this->central->table('users')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->where('roles.name', 'Administrator')
            ->orderBy('users.id')
            ->select('users.name', 'users.email')
            ->first();

        if (! $admin) {
            $this->error('There is no Administrator user. Nothing was changed.');

            return self::FAILURE;
        }

        if (! $this->option('force')
            && ! $this->confirm("Move the HRIS tables of `{$centralDb}` into a new tenant {$code}? This changes the central database. Back up first (mysqldump), and stop the app (php artisan serve), the queue worker and the scheduler while it runs.")) {
            $this->info('Cancelled.');

            return self::FAILURE;
        }

        $baseTables = $this->baseTables($centralDb);
        $moved = array_values(array_diff($baseTables, self::CENTRAL_TABLES));
        $copied = array_values(array_intersect(self::COPIED_TABLES, $baseTables));

        $tenant = Tenant::create([
            'id' => $code,
            'company_name' => (string) $this->option('company'),
            'admin_name' => $admin->name,
            'admin_email' => TenantUserEmail::normalize($admin->email),
            'status' => Tenant::STATUS_ACTIVE,
            'paid_until' => now()->addYear()->toDateString(),
        ]);

        $tenantDb = null;
        $fkOff = false;
        $centralTouched = false;

        try {
            $tenantDb = $creator->create('tenant_'.substr($code, 4));
            $this->assertSafeName($tenantDb);
            $tenant->database = $tenantDb;
            $tenant->setInternal('db_name', $tenantDb);
            $tenant->save();

            $this->central->statement('SET FOREIGN_KEY_CHECKS=0');
            $fkOff = true;

            // Connection whose default database is the tenant one, so DDL keeps its foreign keys.
            config(['database.connections.adopt_tenant' => array_merge(
                config('database.connections.'.config('tenancy.database.central_connection')),
                ['database' => $tenantDb]
            )]);
            DB::purge('adopt_tenant');
            $this->tenantConn = DB::connection('adopt_tenant');
            $this->tenantConn->statement('SET FOREIGN_KEY_CHECKS=0');

            // Copy first. Nothing in central is changed until every copy is verified.
            foreach (array_merge($moved, $copied) as $table) {
                $this->copyTable($centralDb, $tenantDb, $table);
            }

            $tenantMigrations = $this->tenantMigrationNames();
            $this->copyMigrations($centralDb, $tenantDb, $tenantMigrations);

            $this->verify($centralDb, $tenantDb, array_merge($moved, $copied));

            // Fill the lookup from the tenant users (direct queries: no User observer involved).
            foreach ($this->central->select("select `email` from `{$tenantDb}`.`users`") as $row) {
                TenantUserEmail::claim($row->email, $code);
            }

            // Everything is copied and verified: from here the tenant database holds the
            // only copy of the data, so a failure must never remove it.
            $centralTouched = true;
            $this->central->table($tenantDb.'.personal_access_tokens')
                ->where('tokenable_type', SuperAdmin::class)
                ->delete();
            $this->central->table('personal_access_tokens')
                ->where('tokenable_type', '!=', SuperAdmin::class)
                ->delete();

            $tenantOnly = array_diff(
                $tenantMigrations,
                $this->migrationNames(database_path('migrations'))
            );
            if ($tenantOnly) {
                $this->central->table('migrations')->whereIn('migration', array_values($tenantOnly))->delete();
            }

            foreach ($moved as $table) {
                $this->central->statement("DROP TABLE `{$centralDb}`.`{$table}`");
                if (self::$afterCentralDrop) {
                    (self::$afterCentralDrop)($table);
                }
            }
        } catch (Throwable $e) {
            $this->restoreForeignKeys($fkOff);
            $fkOff = false;

            if ($centralTouched) {
                $left = array_values(array_intersect($moved, $this->baseTables($centralDb)));
                $gone = array_values(array_diff($moved, $left));
                $this->error('Adopt stopped part way: '.$e->getMessage());
                $this->error('Central tables already dropped ('.count($gone).'): '.($gone ? implode(', ', $gone) : 'none'));
                $this->error('Central tables still to drop ('.count($left).'): '.($left ? implode(', ', $left) : 'none'));
                $this->error("Your data is safe in the tenant database `{$tenantDb}` (tenant {$code}). Nothing was rolled back.");
                $this->error('To finish by hand: drop the remaining tables above from central, and delete the tenant-only migration rows from the central `migrations` table. If the failure happened during the token or migration-row steps, also finish the personal_access_tokens split (delete the Super Admin tokens from the tenant copy, and the other tokens from central) and the migrations-row move (delete from central the migration rows whose files exist only in database/migrations/tenant).');

                return self::FAILURE;
            }

            if ($tenantDb !== null) {
                try {
                    $creator->drop($tenantDb);
                } catch (Throwable) {
                    Log::error('Could not drop tenant database after a failed adopt: '.$tenantDb);
                }
            }

            try {
                $tenant->delete(); // the lookup rows cascade
            } catch (Throwable) {
                Log::error('Could not delete tenant row after a failed adopt: '.$code);
            }

            $this->error('Adopt failed, nothing was dropped from central: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $this->restoreForeignKeys($fkOff);
            DB::purge('adopt_tenant');
        }

        $this->moveLocalFiles($code);

        $this->info("Tenant: {$code}");
        $this->info("Database: {$tenantDb}");
        $this->info('Tables moved: '.count($moved));

        return self::SUCCESS;
    }

    /**
     * After the point of no return: the private files (employee documents, photos,
     * evaluation forms) lived in the shared local root. Tenant code now reads them
     * from {root}/tenants/{code}, so move them there. The public disk is not touched.
     */
    private function moveLocalFiles(string $code): void
    {
        $root = (string) config('filesystems.disks.local.root');

        try {
            $result = (new LocalFilesMover)->move($root, $code);
            $this->info("Private files moved into {$root}/tenants/{$code}: {$result['moved']} moved, {$result['skipped']} skipped (already there).");
            Log::info('Adopt: private files moved', ['tenant' => $code, 'root' => $root] + $result);
        } catch (Throwable $e) {
            Log::error('Adopt: could not move private files: '.$e->getMessage());
            $this->error('The database was adopted, but moving the private files failed: '.$e->getMessage());
            $this->error("Move everything in {$root} (except the tenants folder) into {$root}/tenants/{$code} by hand.");
        }
    }

    private function restoreForeignKeys(bool $off): void
    {
        if ($off) {
            $this->central->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function copyTable(string $from, string $to, string $table): void
    {
        $this->createLike($from, $table);
        $this->central->statement("INSERT INTO `{$to}`.`{$table}` SELECT * FROM `{$from}`.`{$table}`");
    }

    /** Re-creates a central table in the tenant database with its full DDL (foreign keys included). */
    private function createLike(string $from, string $table): void
    {
        $row = (array) $this->central->selectOne("SHOW CREATE TABLE `{$from}`.`{$table}`");
        $this->tenantConn->statement($row['Create Table']);
    }

    /** @param  string[]  $names */
    private function copyMigrations(string $from, string $to, array $names): void
    {
        $this->createLike($from, 'migrations');

        if ($names) {
            $marks = implode(',', array_fill(0, count($names), '?'));
            $this->central->insert(
                "INSERT INTO `{$to}`.`migrations` SELECT * FROM `{$from}`.`migrations` WHERE `migration` IN ({$marks})",
                array_values($names)
            );
        }
    }

    /** @param  string[]  $tables */
    private function verify(string $from, string $to, array $tables): void
    {
        foreach ($tables as $table) {
            $a = $this->central->selectOne("select count(*) as c from `{$from}`.`{$table}`")->c;
            $b = $this->central->selectOne("select count(*) as c from `{$to}`.`{$table}`")->c;

            if ((int) $a !== (int) $b) {
                throw new RuntimeException("Row count differs for {$table}: central {$a}, tenant {$b}.");
            }
        }
    }

    /** @return string[] */
    private function baseTables(string $db): array
    {
        return array_map(
            fn ($r) => $r->TABLE_NAME,
            $this->central->select(
                "select TABLE_NAME from information_schema.TABLES where TABLE_SCHEMA = ? and TABLE_TYPE = 'BASE TABLE' order by TABLE_NAME",
                [$db]
            )
        );
    }

    private function tableExists(string $db, string $table): bool
    {
        return in_array($table, $this->baseTables($db), true);
    }

    /** Names (without .php) of the migrations in the tenant directory. */
    private function tenantMigrationNames(): array
    {
        return $this->migrationNames(database_path('migrations/tenant'));
    }

    private function migrationNames(string $dir): array
    {
        $names = [];
        foreach (File::glob($dir.'/*.php') as $file) {
            $names[] = basename($file, '.php');
        }

        return $names;
    }

    private function assertSafeName(string $name): void
    {
        if (! preg_match('/^[A-Za-z0-9_]+\z/', $name)) {
            throw new RuntimeException('Unsafe database name: '.$name);
        }
    }
}
