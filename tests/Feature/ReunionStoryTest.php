<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\MissingCase;
use App\Models\ReunionStory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F5: Reunion Stories and Front Page
class ReunionStoryTest extends TestCase
{
    use RefreshDatabase;

    private User $family;
    private User $admin;

    private array $story = [
        'title'   => 'Rafi is home again',
        'content' => 'A shopkeeper saw the poster and reported a sighting. We found him the same evening.',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->family = User::factory()->create();
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['role' => 'admin'])->save();
    }

    private function makeCase(string $status, array $extra = []): MissingCase
    {
        $area = Area::firstOrCreate(['area_name' => 'Mirpur'], ['thana' => 'Mirpur', 'district' => 'Dhaka']);

        return MissingCase::create(array_merge([
            'full_name' => 'Rafi Ahmed', 'age' => 30, 'gender' => 'male', 'area_id' => $area->id,
            'last_seen_at' => now()->subDays(30), 'status' => $status, 'reporter_id' => $this->family->id,
        ], $extra));
    }

    public function test_story_is_public_only_after_admin_approval(): void
    {
        $case = $this->makeCase('found');
        $this->actingAs($this->family)->post(route('stories.store', $case), $this->story)->assertSessionHasNoErrors();
        $story = ReunionStory::first();
        $this->assertSame('pending', $story->status);

        $this->get(route('stories.show', $story))->assertOk(); // the writer can see it
        auth()->logout();
        $this->get(route('stories.show', $story))->assertForbidden();
        $this->get('/')->assertOk()->assertDontSee($this->story['title']);
        $this->get(route('stories.index'))->assertDontSee($this->story['title']);

        $this->actingAs($this->admin)->get('/')->assertSee('waiting for approval');
        $this->get(route('stories.admin'))->assertOk()->assertSee($this->story['title']);
        $this->patch(route('stories.approve', $story))->assertSessionHas('success');
        $this->assertSame($this->admin->id, $story->fresh()->approved_by);

        auth()->logout();
        foreach (['/', route('stories.index'), route('stories.show', $story)] as $url) {
            $this->get($url)->assertOk()->assertSee($this->story['title']);
        }
        $this->get(route('cases.show', $case))->assertOk()->assertSee('Read the reunion story');
    }

    public function test_only_the_reporter_of_a_found_or_closed_case_can_write(): void
    {
        $this->post(route('stories.store', $this->makeCase('found')), $this->story)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->post(route('stories.store', $this->makeCase('found')), $this->story)->assertForbidden();

        $this->actingAs($this->family);
        foreach (['pending', 'active', 'sighting', 'rejected'] as $status) {
            $this->get(route('stories.create', $this->makeCase($status)))->assertForbidden();
        }
        $this->get(route('stories.create', $this->makeCase('closed')))->assertOk();
    }

    public function test_rejected_story_can_be_edited_and_sent_again(): void
    {
        $case = $this->makeCase('closed');
        $story = ReunionStory::submitStory($case, $this->family, $this->story);
        $this->actingAs($this->admin)->patch(route('stories.reject', $story), ['rejection_reason' => 'Remove the phone number']);
        $this->assertSame('rejected', $story->fresh()->status);

        $this->actingAs($this->family)->get(route('stories.create', $case))->assertSee('Remove the phone number');
        $this->post(route('stories.store', $case), ['title' => 'New title'] + $this->story);
        $this->assertDatabaseCount('reunion_stories', 1);
        $this->assertSame('pending', $story->fresh()->status);
        $this->assertNull($story->fresh()->rejection_reason);
    }

    public function test_approved_story_cannot_be_edited_but_the_writer_can_delete_it(): void
    {
        $case = $this->makeCase('found');
        $story = ReunionStory::submitStory($case, $this->family, $this->story);
        $story->approveStory($this->admin);

        $this->actingAs($this->family)->post(route('stories.store', $case), $this->story)->assertForbidden();
        $this->actingAs(User::factory()->create())->delete(route('stories.destroy', $story))->assertForbidden();
        $this->actingAs($this->family)->delete(route('stories.destroy', $story))->assertRedirect();
        $this->assertDatabaseCount('reunion_stories', 0);
    }

    public function test_only_admins_can_review(): void
    {
        $story = ReunionStory::submitStory($this->makeCase('found'), $this->family, $this->story);
        $official = User::factory()->create();
        $official->forceFill(['role' => 'official'])->save();

        foreach ([$this->family, $official] as $user) {
            $this->actingAs($user)->get(route('stories.admin'))->assertForbidden();
            $this->patch(route('stories.approve', $story))->assertForbidden();
        }
    }

    public function test_front_page_shows_only_open_urgent_cases(): void
    {
        $this->makeCase('active', ['full_name' => 'Child Case', 'age' => 8]);
        $this->makeCase('sighting', ['full_name' => 'Elderly Case', 'age' => 70]);
        $this->makeCase('active', ['full_name' => 'Recent Case', 'last_seen_at' => now()->subDays(2)]);
        $this->makeCase('active', ['full_name' => 'Old Adult Case']);
        $this->makeCase('pending', ['full_name' => 'Pending Child', 'age' => 5]);
        $this->makeCase('found', ['full_name' => 'Found Child', 'age' => 5]);

        $this->get('/')->assertOk()
            ->assertSee('Child Case')->assertSee('Elderly Case')->assertSee('Recent Case')
            ->assertDontSee('Old Adult Case')->assertDontSee('Pending Child')->assertDontSee('Found Child');
    }

    public function test_deleting_a_case_deletes_its_story(): void
    {
        $case = $this->makeCase('closed');
        ReunionStory::submitStory($case, $this->family, $this->story);
        $case->deleteCase();
        $this->assertDatabaseCount('reunion_stories', 0);
    }
}
