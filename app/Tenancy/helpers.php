<?php

if (! function_exists('tenant_dir')) {
    /**
     * Directory for tenant files on shared disks (the `public` disk).
     * With tenancy initialized: `tenants/{id}/{dir}`. Otherwise `$dir` unchanged.
     */
    function tenant_dir(string $dir = ''): string
    {
        if (! function_exists('tenancy') || ! tenancy()->initialized) {
            return $dir;
        }

        return 'tenants/'.tenant('id').($dir !== '' ? '/'.$dir : '');
    }
}
