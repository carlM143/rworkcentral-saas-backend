<?php

namespace App\Tenancy\Creators;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class CpanelDatabaseCreator implements TenantDatabaseCreator
{
    public function create(string $suffix): string
    {
        $name = $this->cfg('username').'_'.$suffix;

        $this->call('create_database', ['name' => $name]);

        try {
            $this->call('set_privileges_on_database', [
                'user' => $this->cfg('db_user'),
                'database' => $name,
                'privileges' => 'ALL PRIVILEGES',
            ]);
        } catch (Throwable $e) {
            // Do not leave an orphan database behind (best effort).
            try {
                $this->drop($name);
            } catch (Throwable) {
                Log::error('Could not delete cPanel database after a failed privilege grant: '.$name);
            }

            throw $e;
        }

        return $name;
    }

    public function drop(string $database): void
    {
        $this->call('delete_database', ['name' => $database]);
    }

    private function cfg(string $key): ?string
    {
        return config("tenancy.creator.cpanel.{$key}");
    }

    private function call(string $function, array $query): void
    {
        $url = rtrim((string) $this->cfg('host'), '/').'/execute/Mysql/'.$function;

        $response = Http::withHeaders([
            'Authorization' => 'cpanel '.$this->cfg('username').':'.$this->cfg('token'),
        ])->get($url, $query);

        if ($response->failed()) {
            throw new RuntimeException("cPanel {$function} failed with HTTP {$response->status()}.");
        }

        if ((int) $response->json('status') !== 1) {
            $errors = implode('; ', (array) ($response->json('errors') ?? ['unknown error']));

            throw new RuntimeException("cPanel {$function} failed: {$errors}");
        }
    }
}
