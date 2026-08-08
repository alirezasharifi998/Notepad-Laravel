<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class SpaAuthTest extends TestCase
{
    use RefreshDatabase;
    public function test_spa_user_can_login(): void
    {
        $user = User::factory()->create(['password' => bcrypt('12345678')]);

        $response = $this->postJson('/spa/login', [
            'email' => $user->email,
            'password' => '12345678',
        ]);

        $response->assertStatus(200);
        $this->assertAuthenticatedAs($user);
    }

    public function test_spa_session_can_access_protected_api_route(): void
    {
        $user = User::factory()->create();

        // simulate an authenticated session (as if cookie auth succeeded)
        $response = $this->actingAs($user, 'web')
            ->getJson('/api/v1/notes');

        $response->assertStatus(200);
    }

    public function test_authenticated_spa_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'web')
            ->postJson('/spa/logout');

        $response->assertStatus(200);
        $this->assertGuest();
    }
}
