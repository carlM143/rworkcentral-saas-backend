<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\SuperAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    /** The central seeder only creates the Super Admin account and the plans (HRIS seeders run per tenant). */
    public function test_database_seeder_seeds_only_central_data(): void
    {
        $this->seed();

        $this->assertSame(1, SuperAdmin::count());
        $this->assertGreaterThan(0, Plan::count());
    }
}
