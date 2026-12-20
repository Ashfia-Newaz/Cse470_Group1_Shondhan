<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CaseTip;
use App\Models\HelperPointTransaction;
use App\Models\MatchSuggestion;
use App\Models\MissingCase;
use App\Models\Sighting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F10: User Profile and Helper Points
class HelperPointsTest extends TestCase
{
    use RefreshDatabase;

    private User $family;
    private MissingCase $case;

    protected function setUp(): void
    {
        parent::setUp();
        $area = Area::create(['area_name' => 'Mirpur', 'thana' => 'Mirpur', 'district' => 'Dhaka']);
        $this->family = User::factory()->create();
        $this->case = MissingCase::create([
            'reporter_id' => $this->family->id,
            'full_name' => 'Rafi Ahmed', 'age' => 9, 'gender' => 'male', 'area_id' => $area->id,
            'last_seen_at' => now()->subDays(3), 'status' => 'active',
        ]);
    }

    private function sightingBy(User $user): Sighting
    {
        return Sighting::submitSighting([
            'case_id' => $this->case->id, 'latitude' => 23.8, 'longitude' => 90.36,
            'sighting_time' => now()->subDay(), 'description' => 'Boy in a blue shirt near the bus stand.',
        ], $user->id);
    }

    private function tipBy(?User $user): CaseTip
    {
        return CaseTip::create([
            'case_id' => $this->case->id, 'user_id' => $user?->id,
            'body' => 'I saw him near the Mirpur 10 bus stand.', 'is_anonymous' => true,
        ]);
    }

    public function test_confirmed_sighting_gives_its_reporter_10_points(): void
    {
        $helper = User::factory()->create();
        $match = MatchSuggestion::generateSuggestion($this->case, null, $this->sightingBy($helper));

        $this->actingAs($this->family)->post('/matches/'.$match->id.'/confirm')->assertRedirect();

        $this->assertEquals(10, $helper->fresh()->helper_points);
        $this->assertSame(1, HelperPointTransaction::where('user_id', $helper->id)->count());
    }

    public function test_rejected_sighting_gives_no_points(): void
    {
        $helper = User::factory()->create();
        $match = MatchSuggestion::generateSuggestion($this->case, null, $this->sightingBy($helper));

        $this->actingAs($this->family)->post('/matches/'.$match->id.'/reject')->assertRedirect();

        $this->assertEquals(0, $helper->fresh()->helper_points);
    }

    public function test_useful_tip_gives_5_points_only_once(): void
    {
        $helper = User::factory()->create();
        $tip = $this->tipBy($helper);
        $official = User::factory()->create(['role' => 'official']);

        $this->actingAs($official)->patch('/tips/'.$tip->id.'/status', ['status' => 'useful'])->assertRedirect();
        $this->actingAs($official)->patch('/tips/'.$tip->id.'/status', ['status' => 'reviewed']);
        $this->actingAs($official)->patch('/tips/'.$tip->id.'/status', ['status' => 'useful']);

        $this->assertEquals(5, $helper->fresh()->helper_points);
    }

    public function test_guest_tip_gives_no_points(): void
    {
        $tip = $this->tipBy(null);
        $tip->update(['status' => 'useful']);

        $this->assertSame(0, HelperPointTransaction::count());
    }

    public function test_points_for_the_same_sighting_are_never_given_twice(): void
    {
        $sighting = $this->sightingBy(User::factory()->create());

        $this->assertNotNull(HelperPointTransaction::forConfirmedSighting($sighting));
        $this->assertNull(HelperPointTransaction::forConfirmedSighting($sighting));
    }

    public function test_leaderboard_lists_helpers_by_points(): void
    {
        User::factory()->create(['name' => 'Second Helper', 'helper_points' => 10]);
        User::factory()->create(['name' => 'Top Helper', 'helper_points' => 25]);
        User::factory()->create(['name' => 'No Points Yet']);

        $this->get('/leaderboard')
            ->assertOk()
            ->assertSeeInOrder(['#1 Top Helper', '#2 Second Helper'])
            ->assertDontSee('No Points Yet');
    }

    public function test_own_profile_shows_history_but_public_profile_does_not(): void
    {
        $helper = User::factory()->create();
        HelperPointTransaction::forConfirmedSighting($this->sightingBy($helper));

        $this->actingAs($helper)->get('/profile')->assertOk()->assertSee('Confirmed sighting of Rafi Ahmed');
        $this->actingAs(User::factory()->create())->get('/users/'.$helper->id)
            ->assertOk()->assertSee('10 helper points')->assertDontSee('Confirmed sighting of Rafi Ahmed');
    }

    public function test_user_can_update_their_name_and_guests_need_login(): void
    {
        $this->get('/profile')->assertRedirect('/login');

        $this->actingAs($this->family)->patch('/profile', ['name' => 'Ayesha Rahman'])->assertRedirect('/profile');

        $this->assertSame('Ayesha Rahman', $this->family->fresh()->name);
    }

    public function test_no_points_for_a_sighting_on_your_own_case(): void
    {
        $match = MatchSuggestion::generateSuggestion($this->case, null, $this->sightingBy($this->family));

        $this->actingAs($this->family)->post('/matches/'.$match->id.'/confirm')->assertRedirect();

        $this->assertSame('confirmed', $match->fresh()->status);
        $this->assertEquals(0, $this->family->fresh()->helper_points);
        $this->assertSame(0, HelperPointTransaction::count());
    }
}
