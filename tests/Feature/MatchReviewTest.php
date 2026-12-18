<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\FoundPerson;
use App\Models\MatchReview;
use App\Models\MatchSuggestion;
use App\Models\MissingCase;
use App\Models\Sighting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F9: Match Review and Confirmation
class MatchReviewTest extends TestCase
{
    use RefreshDatabase;

    private Area $mirpur;
    private User $family;
    private MissingCase $case;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mirpur = Area::create(['area_name' => 'Mirpur', 'thana' => 'Mirpur', 'district' => 'Dhaka']);
        $this->family = User::factory()->create();
        $this->case = MissingCase::create([
            'reporter_id' => $this->family->id,
            'full_name' => 'Rafi Ahmed', 'age' => 9, 'gender' => 'male',
            'identifying_marks' => 'Scar on left cheek',
            'area_id' => $this->mirpur->id,
            'last_seen_at' => now()->subDays(3), 'status' => 'active',
        ]);
    }

    private function foundPersonMatch(): MatchSuggestion
    {
        $person = FoundPerson::create([
            'reporter_id' => User::factory()->create()->id,
            'photo' => 'found-persons/x.jpg', 'gender' => 'male', 'estimated_age' => 10,
            'identifying_marks' => 'scar on cheek', 'area_id' => $this->mirpur->id,
            'description' => 'Boy found near the bus stand.',
            'found_location' => 'Mirpur 10', 'found_at' => now()->subDay(), 'status' => 'open',
        ]);

        return MatchSuggestion::generateSuggestion($this->case, $person);
    }

    private function sightingMatch(): MatchSuggestion
    {
        $sighting = Sighting::submitSighting([
            'case_id' => $this->case->id, 'area_id' => $this->mirpur->id,
            'latitude' => 23.8069, 'longitude' => 90.3687,
            'sighting_time' => now()->subDay(), 'description' => 'Boy in a blue shirt near the bus stand.',
        ], User::factory()->create()->id);

        return MatchSuggestion::generateSuggestion($this->case, null, $sighting);
    }

    public function test_family_confirms_a_found_person_and_the_case_becomes_found(): void
    {
        $match = $this->foundPersonMatch();

        $this->actingAs($this->family)
            ->post('/matches/'.$match->id.'/confirm', ['remarks' => 'We met him at the shelter'])
            ->assertRedirect();

        $this->assertSame('confirmed', $match->fresh()->status);
        $this->assertSame('matched', $match->foundPerson->fresh()->status);
        $this->assertSame('found', $this->case->fresh()->status);

        $review = MatchReview::first();
        $this->assertSame($this->family->id, $review->reviewer_id);
        $this->assertSame('We met him at the shelter', $review->remarks);
    }

    public function test_confirming_rejects_other_pending_found_person_matches_for_the_case(): void
    {
        $right = $this->foundPersonMatch();
        $other = $this->foundPersonMatch(); // a second found person who also scores high

        $this->actingAs($this->family)->post('/matches/'.$right->id.'/confirm')->assertRedirect();

        $this->assertSame('rejected', $other->fresh()->status);
    }

    public function test_official_confirms_a_sighting(): void
    {
        $match = $this->sightingMatch();
        $official = User::factory()->create(['role' => 'official']);

        $this->actingAs($official)->post('/matches/'.$match->id.'/confirm')->assertRedirect();

        $this->assertSame('confirmed', $match->sighting->fresh()->status);
        $this->assertSame('active', $this->case->fresh()->status); // still missing, only seen
    }

    public function test_rejecting_a_sighting_marks_it_rejected(): void
    {
        $match = $this->sightingMatch();

        $this->actingAs($this->family)
            ->post('/matches/'.$match->id.'/reject', ['remarks' => 'Not our son'])
            ->assertRedirect();

        $this->assertSame('rejected', $match->fresh()->status);
        $this->assertSame('rejected', $match->sighting->fresh()->status);
        $this->assertSame('rejected', MatchReview::first()->decision);
    }

    public function test_other_users_cannot_review(): void
    {
        $match = $this->foundPersonMatch();

        $this->post('/matches/'.$match->id.'/confirm')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->post('/matches/'.$match->id.'/confirm')->assertForbidden();

        $this->assertSame('pending', $match->fresh()->status);
    }

    public function test_a_match_can_only_be_reviewed_once(): void
    {
        $match = $this->foundPersonMatch();
        $this->actingAs($this->family)->post('/matches/'.$match->id.'/reject')->assertRedirect();

        $this->actingAs($this->family)->post('/matches/'.$match->id.'/confirm')->assertSessionHas('error');

        $this->assertSame('rejected', $match->fresh()->status);
        $this->assertSame(1, MatchReview::count());
    }

    public function test_case_matches_page_shows_buttons_and_decisions(): void
    {
        $pending = $this->sightingMatch();

        $this->actingAs($this->family)->get('/cases/'.$this->case->id.'/matches')
            ->assertOk()->assertSee('Confirm sighting');

        $this->actingAs($this->family)->post('/matches/'.$pending->id.'/reject', ['remarks' => 'Wrong boy']);

        $this->actingAs($this->family)->get('/cases/'.$this->case->id.'/matches')
            ->assertOk()->assertSee('Rejected by')->assertSee('Wrong boy');
    }
}
