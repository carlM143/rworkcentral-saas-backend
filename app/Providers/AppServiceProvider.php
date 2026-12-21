<?php

namespace App\Providers;

use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\SuperAdmin;
use App\Models\UndertimeRequest;
use App\Models\User;
use App\Models\WorkFromHome;
use App\Observers\DepartmentHeadApprovalObserver;
use App\Observers\TenantUserEmailObserver;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // artisan migrate:fresh / schema:dump run the mysql and mysqldump
        // programs: find them in MYSQL_CLIENT_PATH when they are not on the PATH.
        // Also for web requests: "Add tenant" loads the tenant schema with mysql.
        self::prependToPath((string) config('database.client_path'));

        // Each token works only in its own app: a Super Admin token on
        // /api/super-admin/*, a company admin or employee token everywhere else.
        Sanctum::authenticateAccessTokensUsing(function ($accessToken, bool $isValid): bool {
            if (! $isValid) {
                return false;
            }

            $isSuperAdminToken = $accessToken->tokenable instanceof SuperAdmin;
            $onSuperAdminApi = request()->is('api/super-admin', 'api/super-admin/*');

            return $isSuperAdminToken === $onSuperAdminApi;
        });

        Gate::define('manage-salary-adjustments', function (User $user) {

            $role = $user->role;

            if (!$role) {
                return false;
            }

            $roleName = strtolower(trim((string) (
                $role->role_name
                ?? $role->name
                ?? $role->role_code
                ?? $role->code
                ?? ''
            )));

            return in_array($roleName, [
                'admin',
                'administrator',
                'super admin',
                'hr',
                'hr administrator',
                'human resources',
            ], true);
        });

        // Supervisor (first-level) approval of employee requests:
        // requests filed in the employee portal go to the supervisor first,
        // then HR gives the final approval.
        LeaveRequest::observe(DepartmentHeadApprovalObserver::class);
        OvertimeRequest::observe(DepartmentHeadApprovalObserver::class);
        UndertimeRequest::observe(DepartmentHeadApprovalObserver::class);
        WorkFromHome::observe(DepartmentHeadApprovalObserver::class);

        // Undo central email claims made inside a rolled back tenant transaction.
        Event::listen(TransactionRolledBack::class, [TenantUserEmailObserver::class, 'handleRollback']);
    }

    /**
     * Put a folder at the front of PATH, once, for this process and the child
     * processes it starts (mysql for the tenant schema). Windows may hand us
     * both "Path" and "PATH" (artisan serve adds a second spelling): a child
     * gets both and may read the stale one, so every spelling is removed and
     * one "PATH" is set. $_ENV and $_SERVER are kept in step, since Symfony
     * Process builds the child's environment from them as well.
     */
    public static function prependToPath(string $dir): void
    {
        if ($dir === '' || ! is_dir($dir)) {
            return;
        }

        $current = getenv('PATH') ?: '';
        $parts = $current === '' ? [] : explode(PATH_SEPARATOR, $current);
        $norm = fn (string $p) => rtrim(strtolower(str_replace('\\', '/', $p)), '/');
        $present = in_array($norm($dir), array_map($norm, $parts), true);

        $spellings = fn () => array_values(array_filter(
            array_keys(getenv()),
            fn ($k) => strcasecmp((string) $k, 'path') === 0
        ));

        // Already first, one spelling, and visible to child processes: nothing to do.
        // (artisan serve sets getenv() but not $_SERVER, which Symfony Process also reads.)
        if ($present && count($spellings()) <= 1 && $norm($parts[0]) === $norm($dir) && ($_SERVER['PATH'] ?? null) === $current) {
            return;
        }

        $path = $present ? $current : $dir.($current === '' ? '' : PATH_SEPARATOR.$current);

        for ($i = 0; $i < 5 && $spellings(); $i++) {
            putenv($spellings()[0]); // unset
        }
        putenv("PATH={$path}");

        foreach (array_keys($_ENV) as $key) {
            if (strcasecmp((string) $key, 'path') === 0) {
                unset($_ENV[$key]);
            }
        }
        foreach (array_keys($_SERVER) as $key) {
            if (strcasecmp((string) $key, 'path') === 0) {
                unset($_SERVER[$key]);
            }
        }
        $_ENV['PATH'] = $path;
        // Symfony Process, on Windows, keeps only the variables that are also in $_SERVER.
        $_SERVER['PATH'] = $path;

        // Same filter drops the rest of the Windows basics when only some of
        // them are in $_SERVER: without PATHEXT and SystemRoot, cmd.exe does
        // not find "mysql" (no ".exe") and mysql cannot open a socket.
        foreach (['SystemRoot', 'windir', 'PATHEXT', 'COMSPEC', 'SystemDrive', 'TEMP', 'TMP'] as $name) {
            $value = getenv($name);
            if ($value === false && in_array($name, ['SystemRoot', 'windir'], true) && PHP_OS_FAMILY === 'Windows' && is_dir('C:\\Windows')) {
                putenv("{$name}=C:\\Windows"); // artisan serve drops it
                $value = 'C:\\Windows';
            }
            if ($value !== false && ! array_key_exists($name, $_SERVER)) {
                $_SERVER[$name] = $value;
            }
        }
    }
}
