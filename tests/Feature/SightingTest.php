<?php

namespace Tests\Feature;

use App\Models\MissingCase;
use App\Models\Sighting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// F6: Sighting Reports
class SightingTest extends TestCase
{
    use RefreshDatabase;

    private function makeCase(string $status = 'active'): MissingCase
    {
        return MissingCase::create([
            'full_name' => 'Rafi Ahmed', 'age' => 9, 'gender' => 'male',
            'last_seen_area' => 'Mirpur', 'last_seen_at' => now()->subDay(), 'status' => $status,
        ]);
    }

    private function validData(MissingCase $case, array $overrides = []): array
    {
        return array_merge([
            'case_id' => $case->id,
            'latitude' => 23.8069, 'longitude' => 90.3687,
            'location_text' => 'Mirpur 10 roundabout',
            'sighting_time' => now()->subHour()->format('Y-m-d H:i'),
            'description' => 'Boy in a blue shirt near the bus stand.',
        ], $overrides);
    }

    public function test_guest_cannot_report_a_sighting(): void
    {
        $this->post('/sightings', $this->validData($this->makeCase()))->assertRedirect('/login');
        $this->assertSame(0, Sighting::count());
    }

    public function test_user_can_report_a_sighting_with_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $case = $this->makeCase();

        $this->actingAs($user)->post('/sightings', $this->validData($case, [
            'photo' => UploadedFile::fake()->create('seen.jpg', 200, 'image/jpeg'),
        ]))->assertRedirect();

        $sighting = Sighting::first();
        $this->assertSame($case->id, $sighting->case_id);
        $this->assertSame($user->id, $sighting->reporter_id);
        $this->assertSame('pending', $sighting->status);
        Storage::disk('public')->assertExists($sighting->photo);
    }

    public function test_map_pin_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/sightings', $this->validData($this->makeCase(), ['latitude' => '', 'longitude' => '']))
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_sighting_time_cannot_be_in_the_future(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/sightings', $this->validData($this->makeCase(), ['sighting_time' => now()->addDay()->format('Y-m-d H:i')]))
            ->assertSessionHasErrors('sighting_time');
    }

    public function test_cannot_report_sighting_for_pending_or_closed_case(): void
    {
        $user = User::factory()->create();

        foreach (['pending', 'rejected', 'closed'] as $status) {
            $this->actingAs($user)
                ->post('/sightings', $this->validData($this->makeCase($status)))
                ->assertSessionHasErrors('case_id');
        }
        $this->assertSame(0, Sighting::count());
    }

    public function test_pages_load(): void
    {
        $user = User::factory()->create();
        $case = $this->makeCase();
        $sighting = Sighting::create($this->validData($case, ['reporter_id' => $user->id, 'sighting_time' => now()->subHour()]));

        $this->get('/sightings')->assertOk()->assertSee('Rafi Ahmed');
        $this->get('/sightings?case=' . $case->id)->assertOk();
        $this->get('/sightings/' . $sighting->id)->assertOk()->assertSee('Mirpur 10 roundabout');
        $this->actingAs($user)->get('/sightings/create?case=' . $case->id)->assertOk()->assertSee('Rafi Ahmed');
    }

    public function test_only_reporter_can_delete(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $sighting = Sighting::create($this->validData($this->makeCase(), ['reporter_id' => $owner->id, 'sighting_time' => now()->subHour()]));

        $this->actingAs($other)->delete('/sightings/' . $sighting->id)->assertForbidden();
        $this->actingAs($owner)->delete('/sightings/' . $sighting->id)->assertRedirect();
        $this->assertSame(0, Sighting::count());
    }

    public function test_reporter_can_edit_pending_sighting_but_others_cannot(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $case = $this->makeCase();
        $sighting = Sighting::create($this->validData($case, ['reporter_id' => $owner->id, 'sighting_time' => now()->subHour()]));

        $changes = $this->validData($case, ['description' => 'Updated: he was wearing a red cap.']);

        $this->actingAs($other)->put('/sightings/' . $sighting->id, $changes)->assertForbidden();
        $this->actingAs($owner)->get('/sightings/' . $sighting->id . '/edit')->assertOk();
        $this->actingAs($owner)->put('/sightings/' . $sighting->id, $changes)->assertRedirect();
        $this->assertSame('Updated: he was wearing a red cap.', $sighting->fresh()->description);
    }

    public function test_confirmed_sighting_cannot_be_edited(): void
    {
        $owner = User::factory()->create();
        $sighting = Sighting::create($this->validData($this->makeCase(), [
            'reporter_id' => $owner->id, 'sighting_time' => now()->subHour(), 'status' => 'confirmed',
        ]));

        $this->actingAs($owner)->get('/sightings/' . $sighting->id . '/edit')->assertForbidden();
    }
}
