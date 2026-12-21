<?php

namespace Tests\Feature\Tenancy;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\SystemSettings;
use App\Tenancy\TenantProvisioner;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\MysqlTestCase;

/**
 * Real MySQL, with the `database` cache store as in production
 * (CACHE_STORE=database, DB_CONNECTION=mysql). A settings change saved on a
 * tenant route must be seen by the central /login route.
 *
 * Each request is a new PHP process in production, so the cache store is
 * forgotten before every request here: it is resolved again, as it would be.
 */
#[Group('mysql')]
class TenantSettingsCacheTest extends MysqlTestCase
{
    private Tenant $tenant;

    private array $savedEnv = [];

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        // Evaluate config/cache.php as production does: DB_CONNECTION=mysql
        // (phpunit.xml forces sqlite for the other tests).
        $this->setEnv('DB_CONNECTION', 'mysql');
        config(['cache' => require config_path('cache.php')]);
        config(['cache.default' => 'database']);
        Cache::forgetDriver('database');

        $plan = Plan::forceCreate(['slug' => 'basic', 'name' => 'Basic', 'price' => 0, 'modules' => json_encode([])]);
        $tenant = app(TenantProvisioner::class)->provision([
            'company_name' => 'Acme Inc',
            'admin_name' => 'Ana Admin',
            'admin_email' => 'ana@acme.test',
            'plan_id' => $plan->id,
        ]);
        $tenant->forceFill(['status' => 'active', 'paid_until' => now()->addMonth()->toDateString()])->save();
        $this->tenant = $tenant->fresh();

        tenancy()->initialize($this->tenant);
        try {
            User::where('email', 'ana@acme.test')->firstOrFail()
                ->forceFill(['password' => 'Admin-pass-1'])->save();
            // Not an administrator: maintenance mode refuses this sign-in.
            User::factory()->create(['email' => 'worker@acme.test', 'password' => 'Worker-pass-1', 'role_id' => null]);
        } finally {
            tenancy()->end();
        }
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        foreach ($this->savedEnv as $key => $value) {
            $this->setEnv($key, $value, remember: false);
        }

        parent::tearDown();
    }

    private function setEnv(string $key, ?string $value, bool $remember = true): void
    {
        if ($remember && ! array_key_exists($key, $this->savedEnv)) {
            $this->savedEnv[$key] = $_SERVER[$key] ?? $_ENV[$key] ?? (getenv($key) === false ? null : getenv($key));
        }

        if ($value === null) {
            unset($_SERVER[$key], $_ENV[$key]);
            putenv($key);

            return;
        }

        $_SERVER[$key] = $_ENV[$key] = $value;
        putenv("{$key}={$value}");
    }

    /** As if this request ran in a new PHP process. */
    private function newRequest(): void
    {
        // A new process starts with no tenant (the test process keeps the
        // tenancy a tenant route left on).
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Cache::forgetDriver('database');
        // The rate limiter (throttle:10,1 on /login) keeps the store it was
        // built with; a new process builds it again, before tenancy starts.
        $this->app->forgetInstance(RateLimiter::class);
        $this->app['auth']->forgetGuards();
    }

    private function login(string $email, string $password)
    {
        $this->newRequest();

        return $this->postJson('/api/login', ['email' => $email, 'password' => $password]);
    }

    public function test_cache_store_is_pinned_to_the_central_connection(): void
    {
        $this->assertSame('mysql', config('cache.stores.database.connection'));
        $this->assertSame('mysql', config('cache.stores.database.lock_connection'));
    }

    public function test_settings_saved_on_tenant_route_are_seen_by_login(): void
    {
        // 1. Login reads (and caches) the settings: maintenance is off.
        $this->login('worker@acme.test', 'Worker-pass-1')->assertOk();

        // 2. The administrator turns maintenance on through the tenant route.
        $token = $this->login('ana@acme.test', 'Admin-pass-1')->assertOk()->json('data.token');

        $settings = SystemSettings::defaults();
        $settings['maintenance'] = ['enabled' => true, 'message' => 'Back at noon.'];

        $this->newRequest();
        $this->withHeaders(['Authorization' => 'Bearer '.$token, 'X-Tenant' => $this->tenant->id])
            ->putJson('/api/admin/settings/system', $settings)
            ->assertOk()
            ->assertJsonPath('data.maintenance.enabled', true);

        // 3. Login sees the new value: only administrators may sign in.
        $this->withHeaders(['Authorization' => '', 'X-Tenant' => ''])
            ->login('worker@acme.test', 'Worker-pass-1')
            ->assertStatus(503)
            ->assertJsonPath('maintenance', true)
            ->assertJsonPath('message', 'Back at noon.');

        // The cached copy lives in the central cache table, under the tenant's key.
        // (Login restored the no-tenant context; end() is only a safeguard.)
        tenancy()->end();
        $this->assertTrue(
            DB::connection('mysql')->table('cache')
                ->where('key', 'like', '%system_settings.v1:'.$this->tenant->id)
                ->exists()
        );
    }
}
