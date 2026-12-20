<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\MissingCase;
use App\Models\Sighting;
use App\Models\User;
use Database\Seeders\AreaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F11: Case and Sighting Map View
class MapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AreaSeeder::class);
    }

    private function makeCase(string $name, string $status = 'active', string $area = 'Mirpur', $lastSeen = null): MissingCase
    {
        return MissingCase::create([
            'full_name' => $name, 'age' => 9, 'gender' => 'male',
            'area_id' => Area::where('area_name', $area)->value('id'),
            'last_seen_at' => $lastSeen ?? now()->subDay(), 'status' => $status,
        ]);
    }

    private function makeSighting(MissingCase $case, $when = null, string $status = 'pending'): Sighting
    {
        return Sighting::create([
            'case_id' => $case->id, 'reporter_id' => User::factory()->create()->id,
            'description' => 'Seen near the bus stand', 'latitude' => 23.8069, 'longitude' => 90.3687,
            'sighting_time' => $when ?? now()->subHour(), 'status' => $status,
        ]);
    }

    private function pinTitles(string $url): array
    {
        return collect($this->get($url)->assertOk()->viewData('pins'))->pluck('title')->all();
    }

    public function test_map_page_shows_open_cases_and_their_sightings(): void
    {
        $rafi = $this->makeCase('Rafi');
        $this->makeSighting($rafi);

        $titles = $this->pinTitles('/map');

        $this->assertContains('Rafi (9)', $titles);
        $this->assertContains('Sighting: Rafi', $titles);
    }

    public function test_pending_cases_and_rejected_sightings_are_hidden(): void
    {
        $this->makeSighting($this->makeCase('Hidden', 'pending'));
        $this->makeSighting($this->makeCase('Rafi'), null, 'rejected');

        $titles = $this->pinTitles('/map');

        $this->assertNotContains('Hidden (9)', $titles);
        $this->assertNotContains('Sighting: Hidden', $titles);
        $this->assertNotContains('Sighting: Rafi', $titles);
    }

    public function test_found_case_has_no_case_pin(): void
    {
        $this->makeCase('Found Boy', 'found');

        $this->assertNotContains('Found Boy (9)', $this->pinTitles('/map'));
    }

    public function test_filter_by_case(): void
    {
        $rafi = $this->makeCase('Rafi');
        $mina = $this->makeCase('Mina', 'active', 'Uttara');
        $this->makeSighting($mina);

        $titles = $this->pinTitles('/map?case='.$rafi->id);

        $this->assertContains('Rafi (9)', $titles);
        $this->assertNotContains('Mina (9)', $titles);
        $this->assertNotContains('Sighting: Mina', $titles);
    }

    public function test_last_7_days_filter(): void
    {
        $old = $this->makeCase('Old Case', 'active', 'Mirpur', now()->subDays(20));
        $this->makeSighting($old, now()->subDays(10));
        $new = $this->makeCase('New Case');
        $this->makeSighting($new, now()->subDays(2));

        $titles = $this->pinTitles('/map?recent=1');

        $this->assertNotContains('Old Case (9)', $titles);
        $this->assertNotContains('Sighting: Old Case', $titles);
        $this->assertContains('New Case (9)', $titles);
        $this->assertContains('Sighting: New Case', $titles);
    }
}
