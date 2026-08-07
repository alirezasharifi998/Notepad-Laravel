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

    public function test_user_cannot_view_other_users_note(): void
    {
        $owner = User::factory()->create();
        $another = User::factory()->create();

        $note = Note::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($another);

        $response = $this->getJson("/api/v1/notes/{$note->id}");
        $response->assertStatus(403);
    }

    public function test_user_cant_view_non_existence_note(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/notes/99999');

        $response->assertStatus(404);

    }

    public function test_user_can_update_notes(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $note = Note::factory()->create(['user_id' => $user->id, 'status' => 'pending']);

        $response = $this->putJson("/api/v1/notes/{$note->id}", [
            'title' => 'Updated title',
            'description' => 'Updated description',
            'status' => 'completed',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'title' => 'Updated title',
            'status' => 'completed',
        ]);
    }

    public function test_user_can_delete_note(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $note = Note::factory()->create(['user_id' => $user->id]);

        $response = $this->deleteJson("/api/v1/notes/{$note->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }
}
