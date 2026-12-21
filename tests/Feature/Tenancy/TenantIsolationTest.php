<?php

namespace Tests\Feature\Tenancy;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantProvisioner;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\MysqlTestCase;

/**
 * Real MySQL: two tenants, each with its own database. A token lives only in
 * the database of the tenant that issued it.
 */
#[Group('mysql')]
class TenantIsolationTest extends MysqlTestCase
{
    private Tenant $a;

    private Tenant $b;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $plan = Plan::forceCreate(['slug' => 'basic', 'name' => 'Basic', 'price' => 0, 'modules' => json_encode([])]);
        $provisioner = app(TenantProvisioner::class);

        $this->a = $this->activate($provisioner->provision([
            'company_name' => 'Acme Inc',
            'admin_name' => 'Ana Admin',
            'admin_email' => 'ana@acme.test',
            'plan_id' => $plan->id,
        ]));
        $this->b = $this->activate($provisioner->provision([
            'company_name' => 'Beta Corp',
            'admin_name' => 'Ben Admin',
            'admin_email' => 'ben@beta.test',
            'plan_id' => $plan->id,
        ]));

        // A user with a token, in tenant A's database only.
        tenancy()->initialize($this->a);
        try {
            $user = User::factory()->create(['email' => 'worker@acme.test']);
            $this->token = $user->createToken('test')->plainTextToken;
        } finally {
            tenancy()->end();
        }
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    private function activate(Tenant $tenant): Tenant
    {
        $tenant->forceFill([
            'status' => Tenant::STATUS_ACTIVE,
            'paid_until' => now()->addMonth()->toDateString(),
        ])->save();

        return $tenant->fresh();
    }

    public function test_token_from_other_tenant_is_rejected(): void
    {
        $this->assertNotSame($this->a->id, $this->b->id);

        $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
            'X-Tenant' => $this->b->id,
        ])->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_same_token_with_own_tenant_works(): void
    {
        $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
            'X-Tenant' => $this->a->id,
        ])->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'worker@acme.test');
    }

    public function test_token_without_tenant_header_is_rejected(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer '.$this->token])
            ->getJson('/api/me')
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.']);
    }
}
