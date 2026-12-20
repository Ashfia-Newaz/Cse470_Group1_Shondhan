<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\MissingCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F4: Case Poster with QR Code
class CasePosterTest extends TestCase
{
    use RefreshDatabase;

    private function makeCase(string $status, array $extra = []): MissingCase
    {
        $area = Area::firstOrCreate(['area_name' => 'Mirpur'], ['thana' => 'Mirpur', 'district' => 'Dhaka']);

        return MissingCase::create(array_merge([
            'full_name' => 'Rafi Ahmed', 'age' => 12, 'gender' => 'male', 'area_id' => $area->id,
            'last_seen_at' => now()->subDay(), 'status' => $status,
        ], $extra));
    }

    public function test_guest_can_open_the_poster_of_an_open_case(): void
    {
        foreach (['active', 'sighting'] as $status) {
            $case = $this->makeCase($status, ['gd_number' => 'GD-123']);
            $this->get(route('cases.poster', $case))->assertOk()
                ->assertSee('Rafi Ahmed')->assertSee('Mirpur')->assertSee('GD-123')
                ->assertSee('<svg', false)->assertSee(route('cases.show', $case));
        }
    }

    public function test_pending_and_rejected_cases_have_no_public_poster(): void
    {
        foreach (['pending', 'rejected'] as $status) {
            $this->get(route('cases.poster', $this->makeCase($status)))->assertForbidden();
        }
    }

    public function test_reporter_must_wait_for_verification(): void
    {
        $user = User::factory()->create();
        $case = $this->makeCase('pending', ['reporter_id' => $user->id]);

        $this->actingAs($user)->get(route('cases.poster', $case))
            ->assertRedirect(route('cases.show', $case))->assertSessionHas('error');
    }

    public function test_found_and_closed_cases_have_no_poster(): void
    {
        foreach (['found', 'closed'] as $status) {
            $case = $this->makeCase($status);
            $this->get(route('cases.poster', $case))->assertRedirect(route('cases.show', $case));
            $this->get(route('cases.show', $case))->assertOk()->assertDontSee('Print poster');
        }
    }

    public function test_case_page_shows_the_poster_button_for_open_cases(): void
    {
        $this->get(route('cases.show', $this->makeCase('active')))->assertSee('Print poster')->assertSee('Report a sighting');
    }
}
