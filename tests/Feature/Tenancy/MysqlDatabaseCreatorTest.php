<?php

namespace Tests\Feature\Tenancy;

use App\Tenancy\Creators\MysqlDatabaseCreator;
use App\Tenancy\Creators\TenantDatabaseCreator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\MysqlTestCase;

#[Group('mysql')]
class MysqlDatabaseCreatorTest extends MysqlTestCase
{
    private function exists(string $name): bool
    {
        return count(DB::select('select SCHEMA_NAME from information_schema.SCHEMATA where SCHEMA_NAME = ?', [$name])) === 1;
    }

    public function test_creates_and_drops_database(): void
    {
        $creator = new MysqlDatabaseCreator;

        $this->assertFalse($this->exists('rwc_test_tenant_0001'));

        $name = $creator->create('tenant_0001');

        $this->assertSame('rwc_test_tenant_0001', $name);
        $this->assertTrue($this->exists($name));

        $creator->drop($name);

        $this->assertFalse($this->exists($name));
    }

    public function test_create_throws_when_database_exists(): void
    {
        $creator = new MysqlDatabaseCreator;
        $creator->create('tenant_0002');

        $this->expectException(RuntimeException::class);
        $creator->create('tenant_0002');
    }

    public function test_interface_is_bound_by_driver(): void
    {
        config(['tenancy.creator.driver' => 'mysql']);
        $this->assertInstanceOf(MysqlDatabaseCreator::class, app(TenantDatabaseCreator::class));

        config(['tenancy.creator.driver' => 'bogus']);
        $this->expectException(InvalidArgumentException::class);
        app(TenantDatabaseCreator::class);
    }
}
