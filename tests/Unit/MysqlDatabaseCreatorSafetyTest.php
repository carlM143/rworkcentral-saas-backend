<?php

namespace Tests\Unit;

use App\Tenancy\Creators\MysqlDatabaseCreator;
use RuntimeException;
use Tests\TestCase;

class MysqlDatabaseCreatorSafetyTest extends TestCase
{
    public function test_drop_rejects_a_name_with_a_trailing_newline(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid database name.');

        (new MysqlDatabaseCreator)->drop("rwc_tenant_0001\n");
    }

    public function test_drop_rejects_unsafe_characters(): void
    {
        $this->expectException(RuntimeException::class);

        (new MysqlDatabaseCreator)->drop('rwc_tenant_0001`; DROP DATABASE x');
    }
}
