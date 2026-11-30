<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Donor One',
            'email' => 'donor@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'donor',
        ], $overrides);
    }

    public function test_user_can_register_and_gets_a_token(): void
    {
        $this->postJson('/api/register', $this->registerPayload())
            ->assertCreated()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email', 'role', 'status']])
            ->assertJsonPath('user.role', 'donor')
            ->assertJsonPath('user.status', 'active')
            ->assertJsonMissingPath('user.password');

        $this->assertDatabaseHas('users', ['email' => 'donor@example.com', 'role' => 'donor']);
    }

    public function test_nobody_can_self_register_as_admin(): void
    {
        $this->postJson('/api/register', $this->registerPayload(['role' => 'admin']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_register_validates_password_and_unique_email(): void
    {
        User::factory()->create(['email' => 'donor@example.com']);

        $this->postJson('/api/register', $this->registerPayload([
            'password' => 'short', 'password_confirmation' => 'other',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_user_can_log_in(): void
    {
        User::factory()->beneficiary()->create(['email' => 'ben@example.com']);

        $this->postJson('/api/login', ['email' => 'ben@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token'])
            ->assertJsonPath('user.role', 'beneficiary');
    }

    public function test_login_with_wrong_password_fails(): void
    {
        User::factory()->create(['email' => 'ben@example.com']);

        $this->postJson('/api/login', ['email' => 'ben@example.com', 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        User::factory()->suspended()->create(['email' => 'bad@example.com']);

        $this->postJson('/api/login', ['email' => 'bad@example.com', 'password' => 'password'])
            ->assertForbidden();
    }

    public function test_suspended_user_with_existing_token_is_blocked(): void
    {
        Sanctum::actingAs(User::factory()->suspended()->create());

        $this->getJson('/api/me')->assertForbidden();
    }

    public function test_me_returns_the_current_user_and_requires_a_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();

        $user = User::factory()->donor()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/me')->assertOk()->assertJsonPath('id', $user->id);
    }

    public function test_logout_revokes_the_token(): void
    {
        User::factory()->create(['email' => 'a@example.com']);
        $token = $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'password'])->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_profile_update_and_password_change(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/profile', ['name' => 'New Name', 'phone' => '0599000000'])
            ->assertOk()->assertJsonPath('name', 'New Name');

        $this->putJson('/api/profile', ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->putJson('/api/profile', [
            'current_password' => 'password',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertOk();

        $this->assertTrue(password_verify('newpass123', $user->fresh()->password));
    }

    public function test_donor_is_blocked_from_admin_routes(): void
    {
        Sanctum::actingAs(User::factory()->donor()->create());
        $this->getJson('/api/admin/ping')->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/admin/ping')->assertOk();
    }

    public function test_forgot_and_reset_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->postJson('/api/forgot-password', ['email' => 'reset@example.com'])->assertOk();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'brandnew123',
            'password_confirmation' => 'brandnew123',
        ])->assertOk();

        $this->postJson('/api/login', ['email' => 'reset@example.com', 'password' => 'brandnew123'])->assertOk();
    }
}
