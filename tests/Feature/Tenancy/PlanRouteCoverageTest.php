<?php

namespace Tests\Feature\Tenancy;

use App\Support\PlanAccess;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PlanRouteCoverageTest extends TestCase
{
    public function test_every_admin_and_employee_route_is_classified(): void
    {
        $misses = [];
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            if (! preg_match('#^api/(admin|employee)/(.+)$#', $route->uri(), $m)) {
                continue;
            }

            [, $area, $path] = $m;
            $checked++;

            if (PlanAccess::matchedPrefix($area, $path) === null) {
                $misses[$route->uri()] = $route->uri();
            }
        }

        $this->assertGreaterThan(100, $checked, 'Expected the admin and employee routes to be registered');
        $this->assertSame([], array_values($misses), 'Routes with no plan_modules.routes prefix');
    }
}
