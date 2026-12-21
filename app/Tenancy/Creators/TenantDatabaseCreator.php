<?php

namespace App\Tenancy\Creators;

interface TenantDatabaseCreator
{
    /**
     * Create the database for a tenant.
     *
     * @param  string  $suffix  like "tenant_0001"
     * @return string The full database name actually created.
     */
    public function create(string $suffix): string;

    public function drop(string $database): void;
}
