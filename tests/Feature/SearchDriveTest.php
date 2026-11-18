<?php

namespace Tests\Feature;

use App\Models\SearchDrive;
use App\Models\Area;
use App\Models\User;
use Database\Seeders\AreaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F15: Search Drive Management
class SearchDriveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AreaSeeder::class);
    }

    private function areaId(string $name): int
    {
        return Area::where('area_name', $name)->value('id');
    }

    private function makeDrive(User $organizer, array $zones = ['Block A', 'Block B']): SearchDrive
    {
        $drive = SearchDrive::create([
            'title' => 'Search for Rafi', 'area_id' => $this->areaId('Mirpur'),
            'drive_date' => now()->addDay()->toDateString(), 'organizer_id' => $organizer->id,
        ]);
        foreach ($zones as $name) {
            $drive->zones()->create(['name' => $name]);
        }

        return $drive;
    }

    public function test_drive_is_created_with_zones_from_textarea(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/drives', [
            'title' => 'Search for Rafi',
            'area_id' => $this->areaId('Mirpur'),
            'drive_date' => now()->addDay()->toDateString(),
            'zones' => "Block A\n\nBlock B\nBlock A\n", // blank line and duplicate are ignored
        ])->assertRedirect();

        $drive = SearchDrive::first();
        $this->assertSame(['Block A', 'Block B'], $drive->zones->pluck('name')->all());
        $this->assertSame('planned', $drive->status);
    }

    public function test_drive_date_cannot_be_in_the_past(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/drives', [
            'title' => 'Old', 'area_id' => $this->areaId('Mirpur'), 'drive_date' => '2020-01-01', 'zones' => 'A',
        ])->assertSessionHasErrors('drive_date');
    }

    public function test_only_volunteers_can_be_assigned_to_zones(): void
    {
        $organizer = User::factory()->create();
        $helper = User::factory()->create();
        $drive = $this->makeDrive($organizer);
        $zone = $drive->zones->first();

        $this->actingAs($organizer)->patch("/zones/{$zone->id}/assign", ['assigned_to' => $helper->id]);
        $this->assertNull($zone->fresh()->assigned_to);

        $this->actingAs($helper)->post("/drives/{$drive->id}/volunteer");
        $this->actingAs($organizer)->patch("/zones/{$zone->id}/assign", ['assigned_to' => $helper->id]);
        $this->assertSame($helper->id, (int) $zone->fresh()->assigned_to);
    }

    public function test_status_follows_zone_coverage(): void
    {
        $organizer = User::factory()->create();
        $drive = $this->makeDrive($organizer);
        [$a, $b] = $drive->zones;

        $this->actingAs($organizer)->patch("/zones/{$a->id}/toggle");
        $this->assertSame('ongoing', $drive->fresh()->status);
        $this->assertSame(50, $drive->fresh()->progressPercent());

        $this->actingAs($organizer)->patch("/zones/{$b->id}/toggle");
        $this->assertSame('completed', $drive->fresh()->status);

        $this->actingAs($organizer)->patch("/zones/{$b->id}/toggle"); // undo
        $this->assertSame('ongoing', $drive->fresh()->status);
    }

    public function test_unassigned_user_cannot_mark_a_zone(): void
    {
        $organizer = User::factory()->create();
        $stranger = User::factory()->create();
        $zone = $this->makeDrive($organizer)->zones->first();

        $this->actingAs($stranger)->patch("/zones/{$zone->id}/toggle")->assertForbidden();
    }

    public function test_withdrawing_frees_assigned_zones(): void
    {
        $organizer = User::factory()->create();
        $helper = User::factory()->create();
        $drive = $this->makeDrive($organizer);
        $drive->volunteers()->attach($helper->id);
        $zone = $drive->zones->first();
        $zone->update(['assigned_to' => $helper->id]);

        $this->actingAs($helper)->post("/drives/{$drive->id}/withdraw");

        $this->assertFalse($drive->hasVolunteer($helper));
        $this->assertNull($zone->fresh()->assigned_to);
    }
}
