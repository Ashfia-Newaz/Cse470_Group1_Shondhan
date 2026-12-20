<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Follow;
use App\Models\MissingCase;
use App\Models\User;
use Database\Seeders\AreaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F13: Follow System
class FollowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AreaSeeder::class);
    }

    private function makeCase(string $status = 'active'): MissingCase
    {
        return MissingCase::create([
            'full_name' => 'Rafi', 'age' => 9, 'gender' => 'male',
            'area_id' => Area::first()->id, 'last_seen_at' => now()->subDay(), 'status' => $status,
        ]);
    }

    private function official(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'official', 'is_verified' => true])->save();

        return $user;
    }

    public function test_guest_cannot_follow(): void
    {
        $this->post('/follows', ['target_type' => 'case', 'target_id' => $this->makeCase()->id])->assertRedirect('/login');
        $this->assertSame(0, Follow::count());
    }

    public function test_user_can_follow_and_unfollow_a_case(): void
    {
        $user = User::factory()->create();
        $case = $this->makeCase();
        $target = ['target_type' => 'case', 'target_id' => $case->id];

        $this->actingAs($user)->post('/follows', $target)->assertRedirect();
        $this->assertTrue(Follow::isFollowing($user, 'case', $case->id));

        $this->actingAs($user)->delete('/follows', $target)->assertRedirect();
        $this->assertFalse(Follow::isFollowing($user, 'case', $case->id));
    }

    public function test_following_twice_keeps_one_row(): void
    {
        $user = User::factory()->create();
        $target = ['target_type' => 'area', 'target_id' => Area::first()->id];

        $this->actingAs($user)->post('/follows', $target);
        $this->actingAs($user)->post('/follows', $target);

        $this->assertSame(1, Follow::count());
    }

    public function test_only_verified_accounts_can_be_followed(): void
    {
        $user = User::factory()->create();
        $normal = User::factory()->create();
        $official = $this->official();

        $this->actingAs($user)->post('/follows', ['target_type' => 'user', 'target_id' => $normal->id])->assertNotFound();
        $this->actingAs($user)->post('/follows', ['target_type' => 'user', 'target_id' => $official->id])->assertRedirect();

        $this->assertTrue(Follow::isFollowing($user, 'user', $official->id));
        $this->assertFalse(Follow::isFollowing($user, 'user', $normal->id));
    }

    public function test_pending_case_and_unknown_type_cannot_be_followed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/follows', ['target_type' => 'case', 'target_id' => $this->makeCase('pending')->id])->assertNotFound();
        $this->actingAs($user)->post('/follows', ['target_type' => 'sighting', 'target_id' => 1])->assertSessionHasErrors('target_type');
        $this->assertSame(0, Follow::count());
    }

    public function test_following_page_lists_what_the_user_follows(): void
    {
        $user = User::factory()->create();
        $case = $this->makeCase();
        $official = $this->official();
        Follow::followTarget($user, 'case', $case->id);
        Follow::followTarget($user, 'area', Area::where('area_name', 'Uttara')->value('id'));
        Follow::followTarget($user, 'user', $official->id);

        $this->actingAs($user)->get('/following')
            ->assertOk()
            ->assertSee('Rafi')
            ->assertSee('Uttara')
            ->assertSee($official->name);
    }

    public function test_followers_of_returns_everyone_following_a_case(): void
    {
        $case = $this->makeCase();
        [$a, $b, $c] = User::factory()->count(3)->create();
        Follow::followTarget($a, 'case', $case->id);
        Follow::followTarget($b, 'case', $case->id);

        $ids = Follow::followersOf('case', $case->id)->pluck('id')->sort()->values()->all();

        $this->assertSame([$a->id, $b->id], $ids);
    }
}
