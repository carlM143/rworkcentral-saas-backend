<?php

namespace App\Tenancy\Creators;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class MysqlDatabaseCreator implements TenantDatabaseCreator
{
    public function create(string $suffix): string
    {
        $name = config('tenancy.creator.prefix').$suffix;
        $this->assertSafe($name);

        $connection = DB::connection(config('tenancy.database.central_connection'));

        if ($connection->select('select SCHEMA_NAME from information_schema.SCHEMATA where SCHEMA_NAME = ?', [$name])) {
            throw new RuntimeException("Database {$name} already exists.");
        }

        $connection->statement("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        return $name;
    }

    public function drop(string $database): void
    {
        $this->assertSafe($database);

        DB::connection(config('tenancy.database.central_connection'))
            ->statement("DROP DATABASE IF EXISTS `{$database}`");
    }

    private function assertSafe(string $name): void
    {
        if (! preg_match('/^[A-Za-z0-9_]+\z/', $name)) {
            throw new RuntimeException('Invalid database name.');
        }
    }
}
