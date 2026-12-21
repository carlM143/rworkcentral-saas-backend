<?php

namespace Tests\Unit;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantAccessStateTest extends TestCase
{
    use RefreshDatabase;

    private function make(string $code, string $status, ?string $paidUntil): Tenant
    {
        return Tenant::create([
            'id' => $code,
            'company_name' => 'Acme',
            'admin_name' => 'Admin',
            'admin_email' => 'admin@acme.test',
            'status' => $status,
            'paid_until' => $paidUntil,
        ]);
    }

    public function test_active_and_paid_until_today_is_open(): void
    {
        $tenant = $this->make('TEN-0100', 'active', now()->toDateString());

        $this->assertSame('open', $tenant->accessState());
    }

    public function test_active_and_paid_until_yesterday_is_ended(): void
    {
        $tenant = $this->make('TEN-0100', 'active', now()->subDay()->toDateString());

        $this->assertSame('ended', $tenant->accessState());
    }

    public function test_pending_is_pending_even_if_paid_until_future(): void
    {
        $tenant = $this->make('TEN-0100', 'pending', now()->addYear()->toDateString());

        $this->assertSame('pending', $tenant->accessState());
    }

    public function test_suspended_is_ended(): void
    {
        $tenant = $this->make('TEN-0100', 'suspended', now()->addYear()->toDateString());

        $this->assertSame('ended', $tenant->accessState());
    }

    public function test_next_code_pads_and_increments(): void
    {
        // The test tenant (TEN-TEST) has no numeric part and is ignored.
        $this->assertSame('TEN-0001', Tenant::nextCode());

        $this->make('TEN-0009', 'active', now()->toDateString());

        $this->assertSame('TEN-0010', Tenant::nextCode());
    }
}
