<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\TenantUserEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TenantUserEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_user_adds_email_to_lookup(): void
    {
        User::factory()->create(['email' => 'juan@acme.com']);

        $this->assertSame('TEN-TEST', TenantUserEmail::tenantIdFor('juan@acme.com'));
    }

    public function test_lookup_is_case_and_space_insensitive(): void
    {
        User::factory()->create(['email' => 'juan@acme.com']);

        $this->assertSame('TEN-TEST', TenantUserEmail::tenantIdFor('  Juan@ACME.com '));
    }

    public function test_changing_email_moves_lookup(): void
    {
        $user = User::factory()->create(['email' => 'old@acme.com']);
        $user->update(['email' => 'New@acme.com']);

        $this->assertNull(TenantUserEmail::tenantIdFor('old@acme.com'));
        $this->assertSame('TEN-TEST', TenantUserEmail::tenantIdFor('new@acme.com'));
    }

    public function test_deleting_user_removes_lookup(): void
    {
        $user = User::factory()->create(['email' => 'gone@acme.com']);
        $user->delete();

        $this->assertNull(TenantUserEmail::tenantIdFor('gone@acme.com'));
    }

    public function test_email_of_other_tenant_is_refused(): void
    {
        Tenant::create([
            'id' => 'TEN-OTHER',
            'company_name' => 'Other',
            'admin_name' => 'Other Admin',
            'admin_email' => 'admin@other.test',
            'plan_id' => null,
            'status' => 'active',
            'paid_until' => now()->addYear()->toDateString(),
        ]);
        TenantUserEmail::create(['email' => 'shared@other.com', 'tenant_id' => 'TEN-OTHER']);

        $this->expectException(ValidationException::class);
        User::factory()->create(['email' => 'shared@other.com']);
    }

    public function test_refused_email_change_keeps_old_lookup_row(): void
    {
        Tenant::create([
            'id' => 'TEN-OTHER',
            'company_name' => 'Other',
            'admin_name' => 'Other Admin',
            'admin_email' => 'admin@other.test',
            'plan_id' => null,
            'status' => 'active',
            'paid_until' => now()->addYear()->toDateString(),
        ]);
        TenantUserEmail::create(['email' => 'taken@other.com', 'tenant_id' => 'TEN-OTHER']);
        $user = User::factory()->create(['email' => 'mine@acme.com']);

        try {
            $user->update(['email' => 'taken@other.com']);
            $this->fail('ValidationException expected');
        } catch (ValidationException) {
        }

        $this->assertSame('TEN-TEST', TenantUserEmail::tenantIdFor('mine@acme.com'));
        $this->assertSame('TEN-OTHER', TenantUserEmail::tenantIdFor('taken@other.com'));
    }

    public function test_claiming_email_already_owned_by_same_tenant_is_noop(): void
    {
        User::factory()->create(['email' => 'same@acme.com']);

        TenantUserEmail::claim(' SAME@acme.com ', 'TEN-TEST');

        $this->assertSame(1, TenantUserEmail::where('email', 'same@acme.com')->count());
    }
}