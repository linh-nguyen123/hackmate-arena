<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase2AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sanctum_ttl_and_cors_configuration_and_preflight(): void
    {
        $this->assertSame(10080, config('sanctum.expiration'));
        $this->assertFalse(config('cors.supports_credentials'));
        $this->assertContains('http://localhost:5173', config('cors.allowed_origins'));
        $this->assertNotContains('*', config('cors.allowed_origins'));

        $preflight = $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'Authorization, Content-Type',
        ])->options('/api/login');

        $this->assertContains($preflight->getStatusCode(), [200, 204]);
        $preflight->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
        $this->assertNull($preflight->headers->get('Access-Control-Allow-Credentials'));
    }

    public function test_register_creates_user_normalizes_email_and_supports_optional_confirmation(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => '  Player One  ',
            'email' => '  NewPlayer@HackMate.VN  ',
            'password' => 'secret123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.name', 'Player One')
            ->assertJsonPath('user.email', 'newplayer@hackmate.vn')
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email', 'created_at', 'updated_at'],
                'token',
            ]);

        $this->assertStringNotContainsString('secret123', $response->getContent());
        $this->assertDatabaseHas('users', [
            'email' => 'newplayer@hackmate.vn',
            'name' => 'Player One',
        ]);

        // Duplicate email (case-insensitive) rejected
        $this->postJson('/api/register', [
            'name' => 'Duplicate',
            'email' => 'NEWPLAYER@hackmate.vn',
            'password' => 'secret123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        // Mismatching confirmation rejected when password_confirmation is provided
        $this->postJson('/api/register', [
            'name' => 'Player Two',
            'email' => 'player2@hackmate.vn',
            'password' => 'secret123',
            'password_confirmation' => 'wrong123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        // Matching confirmation accepted
        $this->postJson('/api/register', [
            'name' => 'Player Two',
            'email' => 'player2@hackmate.vn',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertCreated()->assertJsonPath('user.email', 'player2@hackmate.vn');
    }

    public function test_login_validates_credentials_and_returns_token(): void
    {
        User::create([
            'name' => 'FE Player',
            'email' => 'fe@hackmate.vn',
            'password' => Hash::make('password'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'fe@hackmate.vn',
            'password' => 'wrong-pass',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $this->postJson('/api/login', [
            'email' => 'missing@hackmate.vn',
            'password' => 'password',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $response = $this->postJson('/api/login', [
            'email' => '  FE@HackMate.VN ',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'fe@hackmate.vn')
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email'],
                'token',
            ]);
    }

    public function test_me_requires_authentication_and_returns_current_user(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();

        $user = User::create([
            'name' => 'Auth Check',
            'email' => 'auth@hackmate.vn',
            'password' => Hash::make('password'),
        ]);

        $token = $user->createToken('hackmate-api')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', 'auth@hackmate.vn');
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = User::create([
            'name' => 'Logout Player',
            'email' => 'logout@hackmate.vn',
            'password' => Hash::make('password'),
        ]);

        $login = $this->postJson('/api/login', [
            'email' => 'logout@hackmate.vn',
            'password' => 'password',
        ])->assertOk();

        $token = $login->json('token');

        $this->assertSame(1, $user->tokens()->count());

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertSame(0, $user->tokens()->count());

        app('auth')->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertUnauthorized();
    }
}
