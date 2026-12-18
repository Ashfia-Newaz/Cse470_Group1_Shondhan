<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CaseComment;
use App\Models\CaseTip;
use App\Models\MissingCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// F1: view, edit and delete a missing person case
class MissingCaseTest extends TestCase
{
    use RefreshDatabase;

    private User $reporter;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->reporter = User::factory()->create();
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function form(array $extra = []): array
    {
        $area = Area::firstOrCreate(['area_name' => 'Mirpur'], ['thana' => 'Mirpur', 'district' => 'Dhaka']);

        return array_merge([
            'full_name' => 'Rafi', 'age' => 12, 'gender' => 'male', 'area_id' => $area->id,
            'last_seen_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ], $extra);
    }

    private function makeCase(string $status, array $extra = []): MissingCase
    {
        return MissingCase::create($this->form(array_merge([
            'status' => $status, 'reporter_id' => $this->reporter->id,
        ], $extra)));
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('a.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));
    }

    public function test_guest_can_open_an_active_case(): void
    {
        $this->get(route('cases.show', $this->makeCase('active')))->assertOk()
            ->assertDontSee('Edit case')->assertDontSee('Delete case')->assertDontSee('View tips');
    }

    public function test_pending_and_rejected_cases_are_private(): void
    {
        foreach (['pending', 'rejected'] as $status) {
            $url = route('cases.show', $this->makeCase($status));
            auth()->logout();
            $this->get($url)->assertForbidden();
            $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
            $this->actingAs($this->reporter)->get($url)->assertOk();
            $this->actingAs($this->userWithRole('official'))->get($url)->assertOk();
            $this->actingAs($this->userWithRole('admin'))->get($url)->assertOk();
        }
    }

    public function test_reporter_can_edit_and_old_photo_is_kept(): void
    {
        $case = $this->makeCase('active', ['photo' => 'cases/old.png']);
        $this->actingAs($this->reporter)->get(route('cases.edit', $case))->assertOk()->assertSee('Rafi');
        $this->put(route('cases.update', $case), $this->form(['age' => 13, 'status' => 'closed']))
            ->assertRedirect(route('cases.show', $case));

        $case->refresh();
        $this->assertSame(13, $case->age);
        $this->assertSame('cases/old.png', $case->photo);
        $this->assertSame('active', $case->status); // the edit form cannot change the status
    }

    public function test_new_photo_replaces_the_old_one(): void
    {
        Storage::disk('public')->put('cases/old.png', 'x');
        $case = $this->makeCase('pending', ['photo' => 'cases/old.png']);
        $this->actingAs($this->reporter)
            ->put(route('cases.update', $case), $this->form(['photo' => $this->photo()]))->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing('cases/old.png');
        Storage::disk('public')->assertExists($case->refresh()->photo);
    }

    public function test_others_cannot_edit_and_finished_cases_are_locked(): void
    {
        $case = $this->makeCase('active');
        $this->put(route('cases.update', $case), $this->form())->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->put(route('cases.update', $case), $this->form())->assertForbidden();

        foreach (['found', 'closed', 'rejected'] as $status) {
            $this->actingAs($this->reporter)->get(route('cases.edit', $this->makeCase($status)))->assertForbidden();
        }
    }

    public function test_reporter_can_delete_only_unpublished_cases(): void
    {
        $pending = $this->makeCase('pending');
        $active = $this->makeCase('active');
        $this->actingAs(User::factory()->create())->delete(route('cases.destroy', $pending))->assertForbidden();
        $this->actingAs($this->reporter)->delete(route('cases.destroy', $active))->assertForbidden();
        $this->delete(route('cases.destroy', $pending))->assertRedirect(route('cases.index'));

        $this->assertModelMissing($pending);
        $this->assertModelExists($active);
    }

    public function test_admin_delete_also_removes_comments_tips_and_photo(): void
    {
        Storage::disk('public')->put('cases/a.png', 'x');
        $case = $this->makeCase('active', ['photo' => 'cases/a.png']);
        CaseComment::create(['case_id' => $case->id, 'user_id' => $this->reporter->id, 'body' => 'Hello']);
        CaseTip::create(['case_id' => $case->id, 'body' => 'Seen near the market']);

        $this->actingAs($this->userWithRole('admin'))->delete(route('cases.destroy', $case));

        $this->assertModelMissing($case);
        $this->assertDatabaseCount('case_comments', 0);
        $this->assertDatabaseCount('case_tips', 0);
        Storage::disk('public')->assertMissing('cases/a.png');
    }
}
