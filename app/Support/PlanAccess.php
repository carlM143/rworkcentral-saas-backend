<?php

namespace App\Support;

/**
 * Answers "does the current tenant's plan include this?" for HRIS
 * privileges and API paths, using config/plan_modules.php.
 *
 * No tenant, no plan or a missing plan row = every module allowed.
 */
class PlanAccess
{
    /** @var array<string, ?array<int, string>> tenant id => allowed modules (null = all) */
    private static array $memo = [];

    /** @var array<string, array<string, string>>|null module => name => feature */
    private static ?array $features = null;

    /**
     * Plan module names the current tenant may use; null = all.
     *
     * @return array<int, string>|null
     */
    public static function allowedModules(): ?array
    {
        $tenant = function_exists('tenant') ? tenant() : null;
        $key = $tenant ? (string) $tenant->getTenantKey() : '_none';

        if (! array_key_exists($key, self::$memo)) {
            $modules = null;

            if ($tenant && $tenant->plan_id) {
                // withTrashed: a soft-deleted plan keeps gating; only a missing row = all modules.
                $plan = $tenant->plan()->withTrashed()->first();
                $modules = $plan ? array_values((array) $plan->modules) : null;
            }

            self::$memo[$key] = $modules;
        }

        return self::$memo[$key];
    }

    /** @param string|array<int, string>|null $planModules */
    public static function allows(string|array|null $planModules): bool
    {
        $allowed = self::allowedModules();

        if ($planModules === null || $allowed === null) {
            return true;
        }

        foreach ((array) $planModules as $module) {
            if (! in_array($module, $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    public static function allowsPrivilege(string $module, string $name): bool
    {
        $map = config('plan_modules.privileges', []);
        $feature = self::featureOf($module, $name);

        $key = "{$module}.{$feature}";
        if (array_key_exists($key, $map)) {
            return self::allows($map[$key]);
        }
        if (array_key_exists($module, $map)) {
            return self::allows($map[$module]);
        }

        return true;
    }

    /**
     * The plan_modules.routes key that classifies $path (the route template
     * after "api/{area}/"), longest prefix first, or null when unmapped.
     */
    public static function matchedPrefix(string $area, string $path): ?string
    {
        $routes = config("plan_modules.routes.{$area}", []);
        $segments = explode('/', trim($path, '/'));

        // Longest prefix first: "reports/contributions" before "reports".
        for ($i = count($segments); $i >= 1; $i--) {
            $prefix = implode('/', array_slice($segments, 0, $i));
            if (array_key_exists($prefix, $routes)) {
                return $prefix;
            }
        }

        return null;
    }

    /**
     * $path is the route template after "api/{area}/". With a plan set, a
     * path no prefix classifies is denied (fail closed); no plan allows all.
     */
    public static function allowsPath(string $area, string $path): bool
    {
        if (self::allowedModules() === null) {
            return true;
        }

        $prefix = self::matchedPrefix($area, $path);
        if ($prefix === null) {
            return false;
        }

        $required = (array) config("plan_modules.routes.{$area}", [])[$prefix];

        if ($area === 'employee') {
            $required[] = 'Employee Portal';
        }

        return self::allows($required === [] ? null : array_values(array_unique($required)));
    }

    /** @return array<int, string> "module:name" of every privilege the plan blocks. */
    public static function deniedPrivilegeKeys(): array
    {
        if (self::allowedModules() === null) {
            return [];
        }

        $denied = [];
        foreach (PrivilegeCatalog::all() as $row) {
            if (! self::allowsPrivilege($row['module'], $row['name'])) {
                $denied[] = "{$row['module']}:{$row['name']}";
            }
        }

        return $denied;
    }

    public static function flush(): void
    {
        self::$memo = [];
        self::$features = null;
    }

    private static function featureOf(string $module, string $name): string
    {
        if (self::$features === null) {
            self::$features = [];
            foreach (PrivilegeCatalog::all() as $row) {
                self::$features[$row['module']][$row['name']] = $row['feature'];
            }
        }

        return self::$features[$module][$name] ?? explode('.', $name)[0];
    }
}
