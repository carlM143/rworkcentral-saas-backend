<?php

namespace Database\Seeders;

use App\Models\SuperAdmin;
use Illuminate\Database\Seeder;

/**
 * The first Super Admin account (platform owner portal).
 *
 *   SUPER_ADMIN_EMAIL=...  SUPER_ADMIN_PASSWORD=...  in .env, then
 *   php artisan db:seed --class=SuperAdminSeeder
 *
 * Local/testing only: without those values it uses the demo account shown on
 * the Super Admin login page. Elsewhere a password must be set in .env.
 * An existing account is left as it is (its password is not reset).
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $isLocal = app()->environment('local', 'testing');

        $email = strtolower(trim((string) env('SUPER_ADMIN_EMAIL', 'superadmin@gmail.com')));
        $password = (string) env('SUPER_ADMIN_PASSWORD', $isLocal ? 'superadmin123' : '');
        $name = (string) env('SUPER_ADMIN_NAME', 'Platform Owner');

        if ($password === '') {
            $this->command?->warn('SuperAdminSeeder skipped: set SUPER_ADMIN_PASSWORD in .env.');

            return;
        }

        $admin = SuperAdmin::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password, 'is_active' => true],
        );

        $this->command?->info($admin->wasRecentlyCreated
            ? "Super Admin created: {$email}"
            : "Super Admin already exists: {$email} (unchanged)");
    }
}
