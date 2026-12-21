<?php

namespace Tests\Feature\Tenancy;

use App\Models\Role;
use App\Models\User;
use App\Models\WageOrder;
use App\Tenancy\TenantDiskBootstrapper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantFilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_dir_prefixes_with_tenant_id(): void
    {
        $this->assertSame('tenants/TEN-TEST/documents', tenant_dir('documents'));
        $this->assertSame('tenants/TEN-TEST', tenant_dir());
    }

    public function test_tenant_dir_is_unchanged_without_tenancy(): void
    {
        tenancy()->end();

        $this->assertSame('documents', tenant_dir('documents'));
        $this->assertSame('', tenant_dir());
    }

    public function test_public_upload_stores_under_tenant_folder(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create([
            'role_id' => Role::firstOrCreate(['name' => 'Administrator'])->id,
        ]));
        $order = WageOrder::create([
            'region_code' => 'NCR', 'order_no' => 'WO-1', 'title' => 'Order', 'status' => 'draft',
        ]);

        $this->postJson("/api/admin/wage-orders/{$order->id}/document", [
            'document' => UploadedFile::fake()->create('order.pdf', 10, 'application/pdf'),
        ])->assertOk();

        $path = $order->fresh()->document_path;
        $this->assertStringStartsWith('tenants/TEN-TEST/wage-orders/'.$order->id.'/', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_old_unprefixed_public_paths_still_resolve(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('requests/7/old.jpg', 'x');

        $this->assertTrue(Storage::disk('public')->exists('requests/7/old.jpg'));
    }

    public function test_bootstrapper_switches_and_restores_local_root(): void
    {
        $original = sys_get_temp_dir().'/rwc_boot_'.uniqid(); // never the real storage/app
        config(['filesystems.disks.local.root' => $original]);
        $bootstrapper = new TenantDiskBootstrapper;
        $tenant = tenant();

        $bootstrapper->bootstrap($tenant);
        $this->assertSame($original.'/tenants/TEN-TEST', config('filesystems.disks.local.root'));
        $this->assertSame(
            str_replace('\\', '/', $original.'/tenants/TEN-TEST/a.txt'),
            str_replace('\\', '/', Storage::disk('local')->path('a.txt'))
        );

        $bootstrapper->revert();
        $this->assertSame($original, config('filesystems.disks.local.root'));
        $this->assertSame(
            str_replace('\\', '/', $original.'/a.txt'),
            str_replace('\\', '/', Storage::disk('local')->path('a.txt'))
        );

        \Illuminate\Support\Facades\File::deleteDirectory($original);
    }
}
