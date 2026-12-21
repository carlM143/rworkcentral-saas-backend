<?php

namespace Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use PDOException;

/**
 * Base for the `mysql` group. Does not use RefreshDatabase: it works on the
 * real MySQL server, only touching databases named rwc_test_%.
 */
abstract class MysqlTestCase extends TestCase
{
    protected const CENTRAL = 'rwc_test_central';

    /** Temp private-disk root: tests must never touch the real storage/app. */
    protected string $localRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->localRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rwc_test_local_'.uniqid();
        config(['filesystems.disks.local.root' => $this->localRoot]);

        $cfg = config('database.connections.mysql');

        try {
            $pdo = $this->pdo($cfg);
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.self::CENTRAL.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (PDOException $e) {
            $this->markTestSkipped('MySQL not available');
        }

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => self::CENTRAL,
            'tenancy.database.central_connection' => 'mysql',
            'tenancy.creator.prefix' => 'rwc_test_',
        ]);
        DB::purge('mysql');

        Artisan::call('migrate:fresh', [
            '--path' => 'database/migrations',
            '--force' => true,
        ]);
    }

    protected function tearDown(): void
    {
        try {
            $pdo = $this->pdo(config('database.connections.mysql'));
            foreach ($pdo->query("SHOW DATABASES LIKE 'rwc\\_test\\_tenant\\_%'")->fetchAll(PDO::FETCH_COLUMN) as $db) {
                if (str_starts_with($db, 'rwc_test_tenant_')) {
                    $pdo->exec('DROP DATABASE IF EXISTS `'.$db.'`');
                }
            }
        } catch (PDOException $e) {
            // Server gone: nothing to clean.
        }

        DB::disconnect('mysql');

        File::deleteDirectory($this->localRoot);

        parent::tearDown();
    }

    private function pdo(array $cfg): PDO
    {
        return new PDO(
            sprintf('mysql:host=%s;port=%s', $cfg['host'], $cfg['port']),
            $cfg['username'],
            $cfg['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
        );
    }
}
