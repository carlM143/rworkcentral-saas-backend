<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Central database only: Super Admin account and plans.
 *
 * HRIS tables (roles, privileges, employees, ...) live in each tenant database,
 * so the HRIS seeders in this folder are NOT called here. Tenant provisioning
 * seeds roles and privileges itself (PrivilegeSeeder calls RoleSeeder). To load
 * HRIS demo data into one tenant, see "Seed demo data into a tenant" in README.md.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SuperAdminSeeder::class,
            PlanSeeder::class,
        ]);
    }
}
