<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;
use Tests\Concerns\ActsAsTestTenant;

abstract class TestCase extends BaseTestCase
{
    use ActsAsTestTenant;

    protected function setUp(): void
    {
        parent::setUp();

        // The plan memo is static; never let one test's plan leak into the next.
        \App\Support\PlanAccess::flush();

        // Tables exist after parent::setUp(), so the fake tenant can be created.
        if (in_array(RefreshDatabase::class, class_uses_recursive($this), true)) {
            $this->actAsTestTenant();
        }
    }

    /**
     * Central and tenant migrations share one SQLite database in tests.
     *
     * The RefreshDatabase trait's own migrateFreshUsing() takes precedence over
     * any override in this parent class, so the full set is migrated here,
     * before the trait runs; the trait then sees the database as migrated.
     */
    protected function setUpTraits()
    {
        if (
            in_array(RefreshDatabase::class, class_uses_recursive($this), true)
            && ! RefreshDatabaseState::$migrated
        ) {
            // Never let the test bootstrap wipe a real database.
            if (config('database.default') !== 'sqlite'
                || config('database.connections.sqlite.database') !== ':memory:') {
                throw new RuntimeException(
                    'Refusing to run migrate:fresh: tests must use the sqlite :memory: database.'
                );
            }

            $this->artisan('migrate:fresh', [
                '--path' => ['database/migrations', 'database/migrations/tenant'],
                '--realpath' => false,
            ]);

            $this->app[Kernel::class]->setArtisan(null);

            RefreshDatabaseState::$migrated = true;
        }

        return parent::setUpTraits();
    }
}
