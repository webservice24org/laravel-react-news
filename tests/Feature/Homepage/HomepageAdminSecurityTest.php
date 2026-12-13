<?php

namespace Tests\Feature\Homepage;

use App\Models\HomepageSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomepageAdminSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Admin', 'web'));

        return $user;
    }

    private function ready(): int
    {
        View::addLocation(base_path('tests/Fixtures/HomepageActivationEndpoint'));
        $this->assertTrue(View::exists('frontend.homepages.magazine-edition'));
        DB::table('homepage_layouts')->where('key', 'magazine-edition')->update(['status' => 'ready']);

        return (int) HomepageSetting::current()?->version;
    }

    public function test_stale_and_unavailable_restoration_preserve_selection_and_audit(): void
    {
        $this->actingAs($this->admin());
        $version = $this->ready();
        $this->post('/admin/homepage-designs/activate', ['layout' => 'magazine-edition', 'version' => $version])->assertRedirect(route('admin.homepage-designs.index'));
        $id = DB::table('homepage_layout_activations')->where('new_version', $version + 1)->value('id');
        $this->assertNotNull($id);
        $before = DB::table('homepage_settings')->get()->toJson();
        $audit = DB::table('homepage_layout_activations')->orderBy('id')->get()->toJson();
        $this->postJson('/admin/homepage-designs/restore', ['history_id' => $id, 'version' => $version])->assertUnprocessable()->assertJsonValidationErrors('version');
        DB::table('homepage_layouts')->where('key', 'classic-news')->update(['status' => 'draft']);
        $this->postJson('/admin/homepage-designs/restore', ['history_id' => $id, 'version' => $version + 1])->assertUnprocessable()->assertJsonValidationErrors('layout');
        $this->assertSame($before, DB::table('homepage_settings')->get()->toJson());
        $this->assertSame($audit, DB::table('homepage_layout_activations')->orderBy('id')->get()->toJson());
    }

    public function test_history_pagination_and_actor_integrity(): void
    {
        $actor = $this->admin();
        $this->actingAs($actor);
        $version = $this->ready();
        $count = DB::table('homepage_layout_activations')->count();
        for ($i = 0; $i < 21; $i++) {
            $this->post('/admin/homepage-designs/activate', ['layout' => $i % 2 === 0 ? 'magazine-edition' : 'classic-news', 'version' => $version + $i, 'user_id' => 999])->assertRedirect(route('admin.homepage-designs.index'));
        }
        $this->getJson('/admin/homepage-designs/history?page=1')->assertOk()->assertJsonPath('version', $version + 21)->assertJsonPath('history.total', $count + 21)->assertJsonCount(20, 'history.data')->assertJsonPath('history.data.0.new_version', $version + 21)->assertJsonPath('history.data.19.new_version', $version + 2)->assertJsonPath('history.data.0.user_id', (int) $actor->getKey())->assertJsonMissingPath('history.data.0.email');
        $this->getJson('/admin/homepage-designs/history?page=2')->assertOk()->assertJsonPath('history.data.0.new_version', $version + 1);
        $this->getJson('/admin/homepage-designs/history?page=0')->assertUnprocessable()->assertJsonValidationErrors('page');
        $this->getJson('/admin/homepage-designs/history?page=100001')->assertUnprocessable()->assertJsonValidationErrors('page');
        $this->assertSame(21, DB::table('homepage_layout_activations')->where('new_version', '>', $version)->where('user_id', $actor->getKey())->count());
    }

    public function test_restoration_replay_is_idempotent_only_at_current_version(): void
    {
        $this->actingAs($this->admin());
        $version = $this->ready();
        $this->post('/admin/homepage-designs/activate', ['layout' => 'magazine-edition', 'version' => $version])->assertRedirect(route('admin.homepage-designs.index'));
        $id = DB::table('homepage_layout_activations')->where('new_version', $version + 1)->value('id');
        $this->assertNotNull($id);
        $this->post('/admin/homepage-designs/restore', ['history_id' => $id, 'version' => $version + 1])->assertRedirect(route('admin.homepage-designs.index'));
        $before = DB::table('homepage_layout_activations')->orderBy('id')->get()->toJson();
        $this->postJson('/admin/homepage-designs/restore', ['history_id' => $id, 'version' => $version + 1])->assertUnprocessable()->assertJsonValidationErrors('version');
        $this->post('/admin/homepage-designs/restore', ['history_id' => $id, 'version' => $version + 2])->assertRedirect(route('admin.homepage-designs.index'));
        $this->assertSame($before, DB::table('homepage_layout_activations')->orderBy('id')->get()->toJson());
        $this->assertSame($version + 2, HomepageSetting::current()?->version);
    }
}
