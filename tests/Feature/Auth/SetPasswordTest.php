<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SetPasswordTest extends TestCase
{
    use RefreshDatabase;

    private const INVALID = ['success' => false, 'message' => 'This link is invalid or has expired.'];

    private function invitedUser(): array
    {
        $user = User::factory()->create([
            'email' => 'owner@acme.test',
            'password' => 'unused-random-password',
            'role_id' => Role::firstOrCreate(['name' => 'Administrator'])->id,
        ]);

        return [$user, Password::broker('invites')->createToken($user)];
    }

    private function body(string $token, array $over = []): array
    {
        return $over + [
            'tenant' => 'TEN-TEST',
            'email' => 'owner@acme.test',
            'token' => $token,
            'password' => 'Brand-New-1',
            'password_confirmation' => 'Brand-New-1',
        ];
    }

    public function test_valid_token_sets_password_and_user_can_login(): void
    {
        [, $token] = $this->invitedUser();

        $this->withHeaders(['X-Tenant' => ''])
            ->postJson('/api/password/set', $this->body($token))
            ->assertOk()
            ->assertExactJson(['success' => true, 'message' => 'Password set. You can now sign in.']);

        $this->assertTrue(tenancy()->initialized);

        $this->postJson('/api/login', ['email' => 'owner@acme.test', 'password' => 'Brand-New-1'])
            ->assertOk()
            ->assertJsonPath('data.tenant.id', 'TEN-TEST');
    }

    public function test_bad_token_returns_422_generic(): void
    {
        $this->invitedUser();

        $this->postJson('/api/password/set', $this->body('not-the-token'))
            ->assertStatus(422)
            ->assertExactJson(self::INVALID);
    }

    public function test_unknown_tenant_returns_422_generic(): void
    {
        [, $token] = $this->invitedUser();

        $this->postJson('/api/password/set', $this->body($token, ['tenant' => 'TEN-9999']))
            ->assertStatus(422)
            ->assertExactJson(self::INVALID);
    }

    public function test_token_cannot_be_reused(): void
    {
        [, $token] = $this->invitedUser();

        $this->postJson('/api/password/set', $this->body($token))->assertOk();

        $this->postJson('/api/password/set', $this->body($token, [
            'password' => 'Another-Pass-2',
            'password_confirmation' => 'Another-Pass-2',
        ]))->assertStatus(422)->assertExactJson(self::INVALID);
    }

    public function test_password_validation_errors_return_422_with_fields(): void
    {
        [, $token] = $this->invitedUser();

        $this->postJson('/api/password/set', $this->body($token, [
            'password' => 'short',
            'password_confirmation' => 'short',
        ]))->assertStatus(422)->assertJsonValidationErrors(['password']);

        $this->postJson('/api/password/set', $this->body($token, [
            'password_confirmation' => 'Different-1',
        ]))->assertStatus(422)->assertJsonValidationErrors(['password']);

        $this->postJson('/api/password/set', ['tenant' => 'TEN-TEST'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'token', 'password']);

        // A failed password check does not use up the token.
        $this->postJson('/api/password/set', $this->body($token))->assertOk();
    }
}
