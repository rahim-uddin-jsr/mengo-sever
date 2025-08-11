<?php

namespace Tests\Feature\Auth;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

class UserAuthTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    protected string $registerUrl = '/api/v1/user/register';
    protected string $loginUrl = '/api/v1/user/login';
    protected string $profileUrl = '/api/v1/user/me';
    protected string $logoutUrl = '/api/v1/user/logout';
    protected string $logoutAllUrl = '/api/v1/user/logout-all';

    public function test_user_can_register(): void
    {
        $payload = [
            'name' => 'Rahim Uddin',
            'email' => 'rahim6@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $response = $this->postJson($this->registerUrl, $payload);

        $response->assertCreated()
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->where('success', true)
                    ->whereType('message', 'string')
                    ->whereType('data.user.id', 'integer')
                    ->where('data.user.email', 'rahim6@example.com')
                    ->whereType('data.token', 'string')
                    ->missing('errors')
            );

        $this->assertDatabaseHas('users', ['email' => 'rahim6@example.com']);
    }
    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->postJson($this->loginUrl, [
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->where('success', true)
                    ->whereType('message', 'string')
                    ->where('data.user.email', 'user@example.com')
                    ->whereType('data.token', 'string')
                    ->missing('errors')
            );

        $this->assertEquals(1, $user->tokens()->count());
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->postJson($this->loginUrl, [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->where('success', false)
                    ->whereType('message', 'string')
                    ->whereType('errors', 'array')
                    ->missing('data')
            );
    }

    public function test_authenticated_user_can_fetch_profile(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson($this->profileUrl);

        $response->assertOk()
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->where('success', true)
                    ->whereType('message', 'string')
                    ->where('data.id', $user->id)
                    ->missing('errors')
            );
    }
    public function test_guest_cannot_fetch_profile(): void
    {
        $response = $this->getJson($this->profileUrl);

        $response->assertUnauthorized()
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->whereType('message', 'string')
                    ->missing('data')
            );
    }
    public function test_user_can_logout_current_session(): void
    {
        $user = User::factory()->create();
        $tokenA = $user->createToken('device-a')->plainTextToken;
        $tokenB = $user->createToken('device-b')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->postJson($this->logoutUrl)
            ->assertOk()
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->where('success', true)
                    ->whereType('message', 'string')
                    ->where('data', null)
            );

        $user->refresh();
        $this->assertEquals(1, $user->tokens()->count(), 'Only current token should be revoked');
    }

    public function test_user_can_logout_from_all_sessions(): void
    {
        $user = User::factory()->create();
        $tokenA = $user->createToken('device-a')->plainTextToken;
        $tokenB = $user->createToken('device-b')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->postJson($this->logoutAllUrl)
            ->assertOk()
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->where('success', true)
                    ->whereType('message', 'string')
                    ->where('data', null)
                    ->missing('errors')
            );

        $user->refresh();
        $this->assertEquals(0, $user->tokens()->count(), 'All tokens should be revoked');
    }
}
