<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;
    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'test user',
            'email' => 'test@test.com',
            'password' => '12345678',
            'repeat_password' => '12345678',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => ['user' => ['name', 'email', 'created_at'], 'token'],
            ]);

        $this->assertDatabaseHas('users', ['email' => 'test@test.com']);
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@test.com',
            'password' => bcrypt('12345678'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'test@test.com',
            'password' => '12345678',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['message', 'data' => ['user', 'token']]);
    }
    public function test_user_cant_login_with_incorrect_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@test.com',
            'password' => bcrypt('12345678'),
        ]);
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'test@test.com',
            'password' => 'sljfowjoifwj',
        ]);
        // echo $response -> status();

        $response->assertStatus(401);
    }

    public function test_user_can_logout_and_acc_token_is_removed(): void
    {
        $user = User::factory()->create([
            'email' => 'test@test.com',
            'password' => bcrypt('12345678'),
        ]);

        // get token
        $token = $user->createToken('auth_token')->plainTextToken;
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_guest_user_cant_logout()
    {
        $response = $this->postJson('/api/v1/auth/logout');
        $response->assertStatus(401);
    }
}
