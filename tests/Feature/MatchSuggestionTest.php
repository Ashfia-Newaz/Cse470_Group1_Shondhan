<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\FoundPerson;
use App\Models\MatchSuggestion;
use App\Models\MissingCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// F8: Smart Match Suggestions
class MatchSuggestionTest extends TestCase
{
    use RefreshDatabase;

    private Area $mirpur;
    private User $family;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mirpur = Area::create(['area_name' => 'Mirpur', 'thana' => 'Mirpur', 'district' => 'Dhaka']);
        $this->family = User::factory()->create();
    }

    private function makeCase(array $overrides = []): MissingCase
    {
        return MissingCase::create(array_merge([
            'reporter_id' => $this->family->id,
            'full_name' => 'Rafi Ahmed', 'age' => 9, 'gender' => 'male',
            'identifying_marks' => 'Scar on left cheek, blue shirt',
            'area_id' => $this->mirpur->id,
            'last_seen_at' => now()->subDays(3), 'status' => 'active',
        ], $overrides));
    }

    private function makeFoundPerson(array $overrides = []): FoundPerson
    {
        return FoundPerson::create(array_merge([
            'reporter_id' => User::factory()->create()->id,
            'photo' => 'found-persons/x.jpg', 'gender' => 'male', 'estimated_age' => 10,
            'identifying_marks' => 'small scar on his cheek',
            'area_id' => $this->mirpur->id,
            'description' => 'Boy found crying near the bus stand.',
            'found_location' => 'Mirpur 10', 'found_at' => now()->subDay(), 'status' => 'open',
        ], $overrides));
    }

    public function test_full_match_scores_100(): void
    {
        $result = MatchSuggestion::calculateScore($this->makeCase(), $this->makeFoundPerson());

        // gender 25 + time 15 + age 25 + area 20 + marks (scar, cheek) 15
        $this->assertSame(100, $result['score']);
        $this->assertContains('Same gender (+25)', $result['factors']);
    }

    public function test_different_gender_or_found_before_missing_is_not_a_match(): void
    {
        $case = $this->makeCase();

        $this->assertNull(MatchSuggestion::calculateScore($case, $this->makeFoundPerson(['gender' => 'female'])));
        $this->assertNull(MatchSuggestion::calculateScore($case, $this->makeFoundPerson(['found_at' => now()->subDays(10)])));
    }

    public function test_posting_a_found_person_creates_a_suggestion_for_open_cases_only(): void
    {
        Storage::fake('public');
        $open = $this->makeCase();
        $pending = $this->makeCase(['full_name' => 'Not Verified Yet', 'status' => 'pending']);

        $this->actingAs(User::factory()->create())->post('/found-persons', [
            'photo' => UploadedFile::fake()->create('face.jpg', 200, 'image/jpeg'),
            'gender' => 'male', 'estimated_age' => 10,
            'identifying_marks' => 'scar on cheek',
            'description' => 'Boy found crying near the bus stand.',
            'area_id' => $this->mirpur->id,
            'found_location' => 'Mirpur 10', 'found_at' => now()->subDay()->format('Y-m-d H:i'),
        ])->assertRedirect();

        $this->assertSame(1, MatchSuggestion::where('case_id', $open->id)->count());
        $this->assertSame(0, MatchSuggestion::where('case_id', $pending->id)->count());
    }

    public function test_low_score_is_not_suggested(): void
    {
        // Only gender (25) and time (15) match: 40 is below the minimum of 50
        $case = $this->makeCase();
        $person = $this->makeFoundPerson(['estimated_age' => 40, 'area_id' => null, 'identifying_marks' => null]);

        $this->assertNull(MatchSuggestion::generateSuggestion($case, $person));
        $this->assertSame(0, MatchSuggestion::count());
    }

    public function test_reporting_a_sighting_creates_a_suggestion(): void
    {
        $case = $this->makeCase();

        $this->actingAs(User::factory()->create())->post('/sightings', [
            'case_id' => $case->id,
            'latitude' => 23.8069, 'longitude' => 90.3687,
            'area_id' => $this->mirpur->id,
            'sighting_time' => now()->subDay()->format('Y-m-d H:i'),
            'description' => 'Boy in a blue shirt near the bus stand.',
        ])->assertRedirect();

        $match = MatchSuggestion::where('case_id', $case->id)->whereNotNull('sighting_id')->first();
        $this->assertNotNull($match);
        $this->assertSame(100.0, $match->match_score); // same area 50 + seen within 7 days 50
    }

    public function test_a_confirmed_suggestion_is_never_changed(): void
    {
        $case = $this->makeCase();
        $person = $this->makeFoundPerson();
        MatchSuggestion::generateSuggestion($case, $person)->update(['status' => 'confirmed']);

        MatchSuggestion::generateSuggestion($case, $person);

        $this->assertSame('confirmed', MatchSuggestion::first()->status);
    }

    public function test_only_family_officials_and_admins_see_a_cases_matches(): void
    {
        $case = $this->makeCase();
        $this->makeFoundPerson();

        $this->get('/cases/'.$case->id.'/matches')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/cases/'.$case->id.'/matches')->assertForbidden();
        $this->actingAs($this->family)->get('/cases/'.$case->id.'/matches')->assertOk()->assertSee('Mirpur 10');
        $this->actingAs(User::factory()->create(['role' => 'official']))->get('/cases/'.$case->id.'/matches')->assertOk();
    }

    public function test_my_matches_page_lists_only_my_cases(): void
    {
        $this->makeCase();
        $this->makeCase(['full_name' => 'Someone Else', 'reporter_id' => User::factory()->create()->id]);
        $this->makeFoundPerson();

        $this->actingAs($this->family)->get('/matches')
            ->assertOk()
            ->assertSee('Rafi Ahmed')
            ->assertDontSee('Someone Else');
    }

    public function test_same_area_counts_when_the_form_sends_the_area_as_text(): void
    {
        $case = $this->makeCase();

        // A real browser form sends every value as text
        $sighting = \App\Models\Sighting::submitSighting([
            'case_id' => (string) $case->id, 'area_id' => (string) $this->mirpur->id,
            'latitude' => '23.8', 'longitude' => '90.36',
            'sighting_time' => now()->subDay()->format('Y-m-d H:i'),
            'description' => 'Boy in a blue shirt near the bus stand.',
        ], User::factory()->create()->id);

        $match = MatchSuggestion::generateSuggestion($case, null, $sighting);

        $this->assertSame(100.0, $match->match_score);
        $this->assertContains('Seen in the same area (+50)', $match->matching_factors);
    }
}
