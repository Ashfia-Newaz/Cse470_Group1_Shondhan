<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Area;
use App\Models\User;
use Database\Seeders\AreaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F14: Area Communities and Discussions
class CommunityTest extends TestCase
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

    private function makeCommunity(User $creator, array $extra = []): Community
    {
        $community = Community::create($extra + [
            'name' => 'Mirpur Neighbours', 'area_id' => $this->areaId('Mirpur'), 'created_by' => $creator->id,
        ]);
        $community->members()->attach($creator->id);

        return $community;
    }

    public function test_guest_cannot_create_a_community(): void
    {
        $this->post('/communities', ['name' => 'X', 'area_id' => $this->areaId('Mirpur')])->assertRedirect('/login');
    }

    public function test_user_creates_community_and_joins_automatically(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/communities', ['name' => 'Mirpur Neighbours', 'area_id' => $this->areaId('Mirpur')])
            ->assertRedirect();

        $community = Community::first();
        $this->assertTrue($community->hasMember($user));
    }

    public function test_area_must_be_from_the_list(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/communities', ['name' => 'Nowhere', 'area_id' => 99999])
            ->assertSessionHasErrors('area_id');
    }

    public function test_list_can_be_filtered_by_area(): void
    {
        $user = User::factory()->create();
        $this->makeCommunity($user);
        $this->makeCommunity($user, ['name' => 'Uttara Watch', 'area_id' => $this->areaId('Uttara')]);

        $this->get('/communities?area='.$this->areaId('Uttara'))
            ->assertSee('Uttara Watch')
            ->assertDontSee('Mirpur Neighbours');
    }

    public function test_non_member_cannot_post_but_member_can(): void
    {
        $creator = User::factory()->create();
        $other = User::factory()->create();
        $community = $this->makeCommunity($creator);
        $post = ['body' => 'Anyone free on Friday?'];

        $this->actingAs($other)->post("/communities/{$community->id}/discussions", $post)->assertForbidden();

        $this->actingAs($other)->post("/communities/{$community->id}/join");
        $this->actingAs($other)->post("/communities/{$community->id}/discussions", $post)->assertRedirect();

        $this->assertDatabaseHas('discussions', ['body' => 'Anyone free on Friday?', 'user_id' => $other->id]);
    }

    public function test_member_can_reply_to_a_discussion(): void
    {
        $creator = User::factory()->create();
        $community = $this->makeCommunity($creator);
        $discussion = $community->discussions()->create(['user_id' => $creator->id, 'body' => 'B']);

        $this->actingAs($creator)
            ->post("/discussions/{$discussion->id}/replies", ['body' => 'I can help'])
            ->assertRedirect();

        $this->assertSame(1, $discussion->replies()->count());
    }

    public function test_creator_cannot_leave_own_community(): void
    {
        $creator = User::factory()->create();
        $community = $this->makeCommunity($creator);

        $this->actingAs($creator)->post("/communities/{$community->id}/leave");

        $this->assertTrue($community->hasMember($creator));
    }

    public function test_only_creator_can_delete_community(): void
    {
        $creator = User::factory()->create();
        $other = User::factory()->create();
        $community = $this->makeCommunity($creator);

        $this->actingAs($other)->delete("/communities/{$community->id}")->assertForbidden();
        $this->actingAs($creator)->delete("/communities/{$community->id}")->assertRedirect('/communities');

        $this->assertDatabaseMissing('communities', ['id' => $community->id]);
    }
}
