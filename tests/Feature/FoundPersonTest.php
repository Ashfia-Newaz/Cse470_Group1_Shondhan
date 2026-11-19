<?php

namespace Tests\Feature;

use App\Models\FoundPerson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// F7: Found Person Posts
class FoundPersonTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'photo' => UploadedFile::fake()->create('face.jpg', 200, 'image/jpeg'),
            'gender' => 'female',
            'estimated_age' => 65,
            'description' => 'Elderly woman, cannot remember her address. Speaks Bangla.',
            'found_location' => 'Kamalapur Railway Station',
            'found_at' => now()->subHours(3)->format('Y-m-d H:i'),
        ], $overrides);
    }

    private function makePost(User $user, array $overrides = []): FoundPerson
    {
        return FoundPerson::create(array_merge([
            'reporter_id' => $user->id, 'photo' => 'found-persons/x.jpg', 'gender' => 'male',
            'description' => 'Small boy, says his name is Rafi.', 'found_location' => 'Mirpur 10',
            'found_at' => now()->subDay(), 'status' => 'open',
        ], $overrides));
    }

    public function test_user_can_post_a_found_person(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/found-persons', $this->validData())->assertRedirect();

        $post = FoundPerson::first();
        $this->assertSame('open', $post->status);
        $this->assertSame($user->id, $post->reporter_id);
        $this->assertSame('About 65', $post->ageLabel());
        Storage::disk('public')->assertExists($post->photo);
    }

    public function test_photo_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/found-persons', $this->validData(['photo' => null]))
            ->assertSessionHasErrors('photo');
    }

    public function test_estimated_age_is_optional_but_must_be_realistic(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/found-persons', $this->validData(['estimated_age' => 150]))
            ->assertSessionHasErrors('estimated_age');
        $this->actingAs($user)->post('/found-persons', $this->validData(['estimated_age' => null]))
            ->assertSessionHasNoErrors();
    }

    public function test_list_shows_only_open_posts_by_default(): void
    {
        $user = User::factory()->create();
        $this->makePost($user, ['found_location' => 'Open Place']);
        $this->makePost($user, ['found_location' => 'Closed Place', 'status' => 'closed']);

        $this->get('/found-persons')->assertOk()->assertSee('Open Place')->assertDontSee('Closed Place');
        $this->get('/found-persons?status=closed')->assertOk()->assertSee('Closed Place');
    }

    public function test_owner_can_update_status_but_others_cannot(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $post = $this->makePost($owner);

        $data = [
            'gender' => 'male', 'description' => 'Small boy, says his name is Rafi.',
            'found_location' => 'Mirpur 10', 'found_at' => now()->subDay()->format('Y-m-d H:i'),
            'status' => 'matched',
        ];

        $this->actingAs($other)->put('/found-persons/' . $post->id, $data)->assertForbidden();
        $this->actingAs($owner)->put('/found-persons/' . $post->id, $data)->assertRedirect();
        $this->assertSame('matched', $post->fresh()->status);
    }

    public function test_pages_load(): void
    {
        $user = User::factory()->create();
        $post = $this->makePost($user);

        $this->get('/found-persons/' . $post->id)->assertOk()->assertSee('Mirpur 10');
        $this->actingAs($user)->get('/found-persons/create')->assertOk();
        $this->actingAs($user)->get('/found-persons/' . $post->id . '/edit')->assertOk();
    }
}
