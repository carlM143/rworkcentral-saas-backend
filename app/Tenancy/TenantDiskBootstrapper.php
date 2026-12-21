<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\Storage;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

/**
 * Moves the private `local` disk root to {root}/tenants/{id} while a tenant
 * is active. The `public` disk is not touched (its paths go through tenant_dir()).
 */
class TenantDiskBootstrapper implements TenancyBootstrapper
{
    private ?string $originalRoot = null;

    public function bootstrap(Tenant $tenant): void
    {
        // Guard against bootstrapping twice (tenant switch without revert).
        $this->originalRoot ??= config('filesystems.disks.local.root');

        config(['filesystems.disks.local.root' => rtrim($this->originalRoot, '/\\').'/tenants/'.$tenant->getTenantKey()]);
        Storage::forgetDisk('local');
    }

    public function revert(): void
    {
        if ($this->originalRoot !== null) {
            config(['filesystems.disks.local.root' => $this->originalRoot]);
            $this->originalRoot = null;
        }

        Storage::forgetDisk('local');
    }
}
