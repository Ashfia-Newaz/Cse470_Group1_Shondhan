<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Community;
use App\Models\MissingCase;
use App\Models\User;
use Database\Seeders\AreaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F12: Area Feed with Search and Filters
class FeedTest extends TestCase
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

    private function makeCase(string $name, array $extra = []): MissingCase
    {
        return MissingCase::create(array_merge([
            'full_name' => $name, 'age' => 10, 'gender' => 'male',
            'area_id' => $this->areaId('Mirpur'), 'last_seen_at' => now()->subDay(), 'status' => 'active',
        ], $extra));
    }

    private function names(string $url, ?User $user = null): array
    {
        $request = $user ? $this->actingAs($user) : $this;

        return collect($request->get($url)->assertOk()->viewData('cases')->items())->pluck('full_name')->all();
    }

    public function test_feed_shows_open_cases_newest_first_and_hides_pending_and_rejected(): void
    {
        $this->makeCase('Older')->forceFill(['created_at' => now()->subDays(3)])->save();
        $this->makeCase('Newer');
        $this->makeCase('Pending', ['status' => 'pending']);
        $this->makeCase('Rejected', ['status' => 'rejected']);

        $this->assertSame(['Newer', 'Older'], $this->names('/feed'));
    }

    public function test_filter_by_area(): void
    {
        $this->makeCase('Mirpur Case');
        $this->makeCase('Uttara Case', ['area_id' => $this->areaId('Uttara')]);

        $this->assertSame(['Uttara Case'], $this->names('/feed?area='.$this->areaId('Uttara')));
    }

    public function test_filter_by_age_range(): void
    {
        $this->makeCase('Child', ['age' => 8]);
        $this->makeCase('Teen', ['age' => 15]);
        $this->makeCase('Adult', ['age' => 40]);

        $this->assertSame(['Teen'], $this->names('/feed?min_age=12&max_age=18'));
    }

    public function test_search_by_name(): void
    {
        $this->makeCase('Rafi Ahmed');
        $this->makeCase('Mina Akter');

        $this->assertSame(['Rafi Ahmed'], $this->names('/feed?q=rafi'));
    }

    public function test_filter_by_status(): void
    {
        $this->makeCase('Still Missing');
        $this->makeCase('Found Boy', ['status' => 'found']);

        $this->assertSame(['Found Boy'], $this->names('/feed?status=found'));
        $this->assertNotContains('Found Boy', $this->names('/feed'));
    }

    public function test_logged_in_user_sees_own_area_by_default(): void
    {
        $user = User::factory()->create();
        $community = Community::create(['name' => 'Uttara Watch', 'area_id' => $this->areaId('Uttara'), 'created_by' => $user->id]);
        $community->members()->attach($user->id);
        $this->makeCase('Mirpur Case');
        $this->makeCase('Uttara Case', ['area_id' => $this->areaId('Uttara')]);

        $this->assertSame(['Uttara Case'], $this->names('/feed', $user));
        // Choosing "All areas" turns the default off
        $this->assertCount(2, $this->names('/feed?area=', $user));
    }

    public function test_feed_is_paginated(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeCase('Case '.$i);
        }

        $this->assertCount(10, $this->names('/feed'));
        $this->assertCount(2, $this->names('/feed?page=2'));
    }
}
