<?php

namespace Tests\Feature\Api\V1;


use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_note(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/notes', [
            'title' => 'My first note',
            'description' => 'Some content',
            'status' => 'pending',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'My first note');

        $this->assertDatabaseHas('notes', [
            'title' => 'My first note',
            'user_id' => $user->id,
        ]);
    }

    public function test_create_note_validation_fails(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/notes', [
            'title' => '', // this is requried
            'status' => 'invalid-status', // this is should be completed or pending
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'status']);
    }
    public function test_guest_user_cant_create_note(): void
    {
        $user = User::factory()->create();
        // Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/notes', [
            'title' => 'My first note',
            'description' => 'Some content',
            'status' => 'pending',
        ]);

        $response->assertStatus(401);
    }


}
