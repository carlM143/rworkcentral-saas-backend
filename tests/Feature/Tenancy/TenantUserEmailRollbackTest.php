<?php

namespace Tests\Feature\Tenancy;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantUserEmail;
use App\Models\User;
use App\Tenancy\TenantProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\MysqlTestCase;

/**
 * Central and tenant are separate databases here, so a tenant rollback can not
 * undo the central lookup by itself: the observer has to do it.
 */
#[Group('mysql')]
class TenantUserEmailRollbackTest extends MysqlTestCase
{
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $plan = Plan::forceCreate(['slug' => 'basic', 'name' => 'Basic', 'price' => 0, 'modules' => json_encode([])]);
        $this->tenant = app(TenantProvisioner::class)->provision([
            'company_name' => 'Acme', 'admin_name' => 'Admin', 'admin_email' => 'admin@acme.com', 'plan_id' => $plan->id,
        ]);
    }

    public function test_user_created_in_a_failed_transaction_leaves_no_lookup_row(): void
    {
        $this->tenant->run(function () {
            try {
                DB::transaction(function () {
                    User::create([
                        'role_id' => User::first()->role_id, 'name' => 'Pedro', 'email' => 'Pedro@acme.com', 'password' => 'secret-pass-1',
                    ]);
                    $this->assertSame('TEN-0001', TenantUserEmail::tenantIdFor('pedro@acme.com'));
                    throw new RuntimeException('later step failed');
                });
                $this->fail('Expected RuntimeException');
            } catch (RuntimeException) {
            }

            $this->assertNull(User::where('email', 'pedro@acme.com')->first());
        });

        $this->assertNull(TenantUserEmail::tenantIdFor('pedro@acme.com'));
    }

    public function test_committed_transaction_keeps_the_claim(): void
    {
        $this->tenant->run(function () {
            DB::transaction(fn () => User::create([
                'role_id' => User::first()->role_id, 'name' => 'Pedro', 'email' => 'pedro@acme.com', 'password' => 'secret-pass-1',
            ]));
        });

        $this->assertSame('TEN-0001', TenantUserEmail::tenantIdFor('pedro@acme.com'));
    }

    public function test_email_change_in_a_failed_transaction_keeps_old_and_drops_new(): void
    {
        $this->tenant->run(function () {
            try {
                DB::transaction(function () {
                    User::where('email', 'admin@acme.com')->first()->update(['email' => 'new@acme.com']);
                    throw new RuntimeException('later step failed');
                });
                $this->fail('Expected RuntimeException');
            } catch (RuntimeException) {
            }

            $this->assertNotNull(User::where('email', 'admin@acme.com')->first());
        });

        $this->assertSame('TEN-0001', TenantUserEmail::tenantIdFor('admin@acme.com'));
        $this->assertNull(TenantUserEmail::tenantIdFor('new@acme.com'));
    }

    public function test_email_change_in_a_committed_transaction_moves_the_lookup(): void
    {
        $this->tenant->run(function () {
            DB::transaction(fn () => User::where('email', 'admin@acme.com')->first()->update(['email' => 'new@acme.com']));
        });

        $this->assertNull(TenantUserEmail::tenantIdFor('admin@acme.com'));
        $this->assertSame('TEN-0001', TenantUserEmail::tenantIdFor('new@acme.com'));
    }
}
