<?php

namespace Tests\Concerns;

use App\Models\Tenant;

trait ActsAsTestTenant
{
    /**
     * Makes the (single SQLite) test database behave as one tenant's
     * database: tenancy is initialized with no bootstrappers, and every
     * request carries the X-Tenant header.
     */
    protected function actAsTestTenant(string $code = 'TEN-TEST'): Tenant
    {
        config(['tenancy.bootstrappers' => []]);

        $tenant = Tenant::find($code) ?? Tenant::create([
            'id' => $code,
            'company_name' => 'Test Tenant',
            'admin_name' => 'Test Admin',
            'admin_email' => 'admin@test-tenant.test',
            'plan_id' => null,
            'status' => 'active',
            'paid_until' => now()->addYear()->toDateString(),
        ]);

        tenancy()->initialize($tenant);
        $this->withHeader('X-Tenant', $code);

        return $tenant;
    }

    /**
     * For tests that build their own partial schema (no RefreshDatabase):
     * adds the central plans, tenants and tenant_user_emails tables, then
     * acts as the test tenant, so HRIS routes (X-Tenant required) can be called.
     */
    protected function actAsTestTenantWithCentralTables(string $code = 'TEN-TEST'): Tenant
    {
        foreach ([
            '2026_12_18_000002_create_plans_table.php',
            '2026_12_19_000000_create_tenants_table.php',
            '2026_12_19_000001_create_tenant_user_emails_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }

        return $this->actAsTestTenant($code);
    }
}
