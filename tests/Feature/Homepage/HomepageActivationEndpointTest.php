<?php

namespace Tests\Feature\Homepage;

use App\Models\HomepageSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomepageActivationEndpointTest extends TestCase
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

    private function version(): int
    {
        return (int) HomepageSetting::current()?->version;
    }

    public function test_guest_cannot_access_endpoints(): void
    {
        $this->post('/admin/homepage-designs/activate')->assertRedirect(route('login'));
        $this->post('/admin/homepage-designs/restore')->assertRedirect(route('login'));
        $this->get('/admin/homepage-designs/history')->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_endpoints(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/admin/homepage-designs/activate')->assertForbidden();
        $this->post('/admin/homepage-designs/restore')->assertForbidden();
        $this->get('/admin/homepage-designs/history')->assertForbidden();
    }

    public function test_invalid_draft_and_stale_requests_do_not_mutate(): void
    {
        $this->actingAs($this->admin());
        $before = DB::table('homepage_settings')->get()->toJson();
        $count = DB::table('homepage_layout_activations')->count();
        $this->postJson('/admin/homepage-designs/activate', ['layout' => 'unknown', 'version' => $this->version()])->assertUnprocessable()->assertJsonValidationErrors('layout');
        $this->postJson('/admin/homepage-designs/activate', ['layout' => 'magazine-edition', 'version' => $this->version()])->assertUnprocessable()->assertJsonValidationErrors('layout');
        $this->postJson('/admin/homepage-designs/activate', ['layout' => 'classic-news', 'version' => $this->version() + 1])->assertUnprocessable()->assertJsonValidationErrors('version');
        $this->postJson('/admin/homepage-designs/restore', ['history_id' => 0, 'version' => $this->version()])->assertUnprocessable();
        $this->postJson('/admin/homepage-designs/restore', ['history_id' => 2147483647, 'version' => $this->version()])->assertNotFound();
        $this->assertSame($before, DB::table('homepage_settings')->get()->toJson());
        $this->assertSame($count, DB::table('homepage_layout_activations')->count());
    }

    public function test_activation_noop_restoration_and_history(): void
    {
        $actor = $this->admin();
        $this->actingAs($actor);
        $version = $this->version();
        $count = DB::table('homepage_layout_activations')->count();
        $this->post('/admin/homepage-designs/activate', ['layout' => 'classic-news', 'version' => $version])->assertRedirect(route('admin.homepage-designs.index'));
        $this->assertSame($count, DB::table('homepage_layout_activations')->count());
        DB::table('homepage_layouts')->where('key', 'magazine-edition')->update(['status' => 'ready']);
        View::addLocation(base_path('tests/Fixtures/HomepageActivationEndpoint'));
        $this->assertTrue(View::exists('frontend.homepages.magazine-edition'));
        $this->post('/admin/homepage-designs/activate', ['layout' => 'magazine-edition', 'version' => $version, 'user_id' => 999])->assertRedirect(route('admin.homepage-designs.index'));
        $event = DB::table('homepage_layout_activations')->where('new_version', $version + 1)->first();
        $this->assertNotNull($event);
        $this->assertSame((int) $actor->getKey(), (int) $event->user_id);
        $this->post('/admin/homepage-designs/restore', ['history_id' => $event->id, 'version' => $version + 1])->assertRedirect(route('admin.homepage-designs.index'));
        $this->getJson('/admin/homepage-designs/history')->assertOk()->assertJsonPath('version', $version + 2)->assertJsonPath('history.data.0.action', 'restore');
        $this->assertSame($count + 2, DB::table('homepage_layout_activations')->count());
    }
}
