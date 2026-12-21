<?php

namespace Tests\Unit;

use App\Tenancy\Creators\CpanelDatabaseCreator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class CpanelDatabaseCreatorTest extends TestCase
{
    private const TOKEN = 'SECRET-TOKEN-123';

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.creator.cpanel' => [
            'host' => 'https://example.com:2083/',
            'username' => 'cpuser',
            'token' => self::TOKEN,
            'db_user' => 'cpuser_app',
        ]]);
    }

    public function test_create_calls_create_database_then_set_privileges_and_returns_prefixed_name(): void
    {
        Http::fake(['*' => Http::response(['status' => 1, 'errors' => null], 200)]);

        $name = (new CpanelDatabaseCreator)->create('tenant_0001');

        $this->assertSame('cpuser_tenant_0001', $name);

        Http::assertSentInOrder([
            fn (Request $r) => str_starts_with($r->url(), 'https://example.com:2083/execute/Mysql/create_database')
                && $r['name'] === 'cpuser_tenant_0001'
                && $r->hasHeader('Authorization', 'cpanel cpuser:'.self::TOKEN),
            fn (Request $r) => str_starts_with($r->url(), 'https://example.com:2083/execute/Mysql/set_privileges_on_database')
                && $r['user'] === 'cpuser_app'
                && $r['database'] === 'cpuser_tenant_0001'
                && $r['privileges'] === 'ALL PRIVILEGES',
        ]);
    }

    public function test_uapi_error_status_throws_without_token_in_message(): void
    {
        Http::fake(['*' => Http::response(['status' => 0, 'errors' => ['Access denied']], 200)]);

        try {
            (new CpanelDatabaseCreator)->create('tenant_0001');
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Access denied', $e->getMessage());
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
        }
    }

    public function test_drop_calls_delete_database(): void
    {
        Http::fake(['*' => Http::response(['status' => 1, 'errors' => null], 200)]);

        (new CpanelDatabaseCreator)->drop('cpuser_tenant_0001');

        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://example.com:2083/execute/Mysql/delete_database')
            && $r['name'] === 'cpuser_tenant_0001');
    }

    public function test_failed_privilege_grant_deletes_the_new_database_and_rethrows(): void
    {
        Http::fake([
            '*create_database*' => Http::response(['status' => 1, 'errors' => null], 200),
            '*set_privileges_on_database*' => Http::response(['status' => 0, 'errors' => ['No such user']], 200),
            '*delete_database*' => Http::response(['status' => 1, 'errors' => null], 200),
        ]);

        try {
            (new CpanelDatabaseCreator)->create('tenant_0001');
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('No such user', $e->getMessage());
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
        }

        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://example.com:2083/execute/Mysql/delete_database')
            && $r['name'] === 'cpuser_tenant_0001');
    }
}
