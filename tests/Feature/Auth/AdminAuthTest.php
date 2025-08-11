<?php

namespace Tests\Feature\Auth;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{

    use RefreshDatabase;

    protected string $loginUrl = '/api/v1/admin/login';
    protected string $profileUrl = '/api/v1/admin/me';
    protected string $logoutUrl = '/api/v1/admin/logout';
    protected string $logoutAllUrl = '/api/v1/admin/logout-all';

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->postJson($this->loginUrl, [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->where('success', true)
                    ->whereType('message', 'string')
                    ->where('data.admin.email', 'admin@example.com')
                    ->whereType('data.token', 'string')
                    ->missing('errors')
            );

        $this->assertEquals(1, $admin->tokens()->count());
    }

    public function test_admin_cannot_login_with_invalid_credentials(): void
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->postJson($this->loginUrl, [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->where('success', false)
                    ->whereType('message', 'string')
                    ->missing('data')
                    ->whereType('errors', 'array')
            );
    }

    public function test_authenticated_admin_can_fetch_profile(): void
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);
        $token = $admin->createToken('admin-session')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson($this->profileUrl);

        $response->assertOk()
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->where('success', true)
                    ->whereType('message', 'string')
                    ->where('data.admin.id', $admin->id)
                    ->missing('errors')
            );
    }

    public function test_guest_cannot_access_admin_profile(): void
    {
        $response = $this->getJson($this->profileUrl);

        $response->assertUnauthorized()
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->missing('success')
                    ->whereType('message', 'string')
                    ->missing('data')
            );
    }

    public function test_admin_can_logout_current_session(): void
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);

        $tokenA = $admin->createToken('device-a')->plainTextToken;
        $tokenB = $admin->createToken('device-b')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->postJson($this->logoutUrl)
            ->assertOk()
            ->assertJson(
                fn(AssertableJson $json) =>
                $json->where('success', true)
                    ->whereType('message', 'string')
                    ->where('data', null)
                    ->missing('errors')
            );

        $admin->refresh();
        $this->assertEquals(1, $admin->tokens()->count());
    }
    public function test_admin_can_logout_from_all_sessions(): void
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);
        $tokenA = $admin->createToken('device-a')->plainTextToken;
        $tokenB = $admin->createToken('device-b')->plainTextToken;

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

        $admin->refresh();
        $this->assertEquals(0, $admin->tokens()->count());
    }
}
