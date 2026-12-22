<?php

namespace Database\Seeders;

use App\Models\SuperAdmin;
use Illuminate\Database\Seeder;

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
