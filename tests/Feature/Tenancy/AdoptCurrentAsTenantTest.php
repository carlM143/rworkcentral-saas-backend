<?php

namespace Tests\Feature\Tenancy;

use App\Console\Commands\AdoptCurrentAsTenant;
use App\Models\Tenant;
use App\Models\TenantUserEmail;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use Tests\MysqlTestCase;

#[Group('mysql')]
class AdoptCurrentAsTenantTest extends MysqlTestCase
{
    private function testDatabases(): array
    {
        return array_map(
            fn ($r) => $r->SCHEMA_NAME,
            DB::select("select SCHEMA_NAME from information_schema.SCHEMATA where SCHEMA_NAME like 'rwc\\_test\\_tenant\\_%'")
        );
    }

    /** Central "the old way": both migration paths in one database. */
    private function seedOldCentral(bool $withAdmin = true): void
    {
        Artisan::call('migrate:fresh', [
            '--path' => ['database/migrations', 'database/migrations/tenant'],
            '--force' => true,
        ]);

        $roleId = DB::table('roles')->insertGetId(['name' => 'Administrator', 'created_at' => now(), 'updated_at' => now()]);

        if ($withAdmin) {
            DB::table('users')->insert([
                'role_id' => $roleId, 'name' => 'Admin', 'email' => 'Admin@Old.com',
                'password' => 'x', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        DB::table('employment_types')->insert(['name' => 'Regular', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_moves_hris_tables_into_tenant_database(): void
    {
        $this->seedOldCentral();
        $companies = DB::table('employment_types')->count();
        $this->assertSame(1, $companies);
        $fksBefore = $this->fkCount(self::CENTRAL, AdoptCurrentAsTenant::CENTRAL_TABLES);
        $this->assertGreaterThan(0, $fksBefore);

        $code = Artisan::call('tenants:adopt-current', ['--force' => true]);
        $this->assertSame(0, $code, Artisan::output());

        $this->assertFalse(Schema::hasTable('employment_types'));
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('plans'));
        $this->assertTrue(Schema::hasTable('personal_access_tokens'));
        $this->assertSame(['rwc_test_tenant_0001'], $this->testDatabases());
        $this->assertSame('TEN-0001', TenantUserEmail::tenantIdFor('admin@old.com'));

        $tenant = Tenant::findOrFail('TEN-0001');
        $this->assertSame('active', $tenant->status);
        $this->assertSame('admin@old.com', $tenant->admin_email);

        $tenant->run(function () {
            $this->assertSame(1, DB::table('employment_types')->count());
            $this->assertTrue(Schema::hasTable('migrations'));

            $this->assertSame(0, Artisan::call('migrate:status', [
                '--path' => 'database/migrations/tenant',
                '--database' => 'tenant',
            ]));
            $this->assertStringNotContainsString('Pending', Artisan::output());
        });

        $this->assertSame($fksBefore, $this->fkCount('rwc_test_tenant_0001'));
        $this->assertSame(1, (int) DB::selectOne("select count(*) c from information_schema.KEY_COLUMN_USAGE where TABLE_SCHEMA = 'rwc_test_tenant_0001' and TABLE_NAME = 'employees' and REFERENCED_TABLE_NAME = 'users'")->c);

        $this->assertFalse(tenancy()->initialized);
    }

    private function fkCount(string $db, array $excludeTables = []): int
    {
        $marks = implode(',', array_fill(0, count($excludeTables) ?: 1, '?'));

        return (int) DB::selectOne(
            "select count(*) c from information_schema.REFERENTIAL_CONSTRAINTS where CONSTRAINT_SCHEMA = ? and TABLE_NAME not in ({$marks})",
            array_merge([$db], $excludeTables ?: ['-'])
        )->c;
    }

    protected function tearDown(): void
    {
        AdoptCurrentAsTenant::$afterCentralDrop = null;
        parent::tearDown();
    }

    public function test_failure_after_first_central_drop_keeps_tenant_and_data(): void
    {
        $this->seedOldCentral();
        AdoptCurrentAsTenant::$afterCentralDrop = function (string $table) {
            throw new \RuntimeException("forced failure after dropping {$table}");
        };

        $this->assertSame(1, Artisan::call('tenants:adopt-current', ['--force' => true]));
        $out = Artisan::output();
        $this->assertStringContainsString('already dropped', $out);
        $this->assertStringContainsString('still to drop', $out);
        $this->assertStringContainsString('rwc_test_tenant_0001', $out);

        $this->assertSame(['rwc_test_tenant_0001'], $this->testDatabases());
        $this->assertSame(1, Tenant::where('id', 'TEN-0001')->count());
        $this->assertSame(1, (int) DB::selectOne('select count(*) c from `rwc_test_tenant_0001`.`employment_types`')->c);
        $this->assertSame(1, (int) DB::selectOne('select count(*) c from `rwc_test_tenant_0001`.`users`')->c);
        $this->assertSame('TEN-0001', TenantUserEmail::tenantIdFor('admin@old.com'));
    }

    public function test_moves_private_files_into_tenant_folder(): void
    {
        $this->seedOldCentral();
        $root = $this->localRoot;
        mkdir($root.'/employees/5/documents', 0777, true);
        file_put_contents($root.'/employees/5/documents/a.pdf', 'A');
        file_put_contents($root.'/.gitignore', '*');
        mkdir($root.'/tenants/OTHER', 0777, true);

        $this->assertSame(0, Artisan::call('tenants:adopt-current', ['--force' => true]), Artisan::output());

        $this->assertFileExists($root.'/tenants/TEN-0001/employees/5/documents/a.pdf');
        $this->assertFileDoesNotExist($root.'/employees/5/documents/a.pdf');
        $this->assertFileExists($root.'/.gitignore');
        $this->assertDirectoryExists($root.'/tenants/OTHER');
    }

    public function test_refuses_when_tenants_not_empty(): void
    {
        $this->seedOldCentral();
        Tenant::create(['id' => 'TEN-0009', 'company_name' => 'X', 'admin_name' => 'a', 'admin_email' => 'a@x.com', 'status' => 'active']);

        $this->assertSame(1, Artisan::call('tenants:adopt-current', ['--force' => true]));
        $this->assertSame([], $this->testDatabases());
        $this->assertTrue(Schema::hasTable('employment_types'));
    }

    public function test_refuses_without_administrator(): void
    {
        $this->seedOldCentral(false);

        $this->assertSame(1, Artisan::call('tenants:adopt-current', ['--force' => true]));
        $this->assertSame([], $this->testDatabases());
        $this->assertSame(0, Tenant::count());
        $this->assertTrue(Schema::hasTable('employment_types'));
    }

    public function test_refuses_without_employees_table(): void
    {
        $this->assertSame(1, Artisan::call('tenants:adopt-current', ['--force' => true]));
        $this->assertSame([], $this->testDatabases());
    }
}
