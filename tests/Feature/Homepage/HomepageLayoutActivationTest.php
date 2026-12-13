<?php

namespace Tests\Feature\Homepage;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Models\HomepageSetting;
use App\Models\User;
use App\Services\Frontend\HomepageLayoutActivationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomepageLayoutActivationTest extends TestCase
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

    public function test_non_admin_is_rejected(): void
    {
        $this->expectException(AuthorizationException::class);
        app(HomepageLayoutActivationService::class)->activate(User::factory()->create(), HomepageLayoutKey::ClassicNews, $this->version());
    }

    public function test_draft_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        app(HomepageLayoutActivationService::class)->activate($this->admin(), HomepageLayoutKey::MagazineEdition, $this->version());
    }

    public function test_stale_version_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        app(HomepageLayoutActivationService::class)->activate($this->admin(), HomepageLayoutKey::ClassicNews, $this->version() + 1);
    }

    public function test_missing_template_is_rejected(): void
    {
        DB::table('homepage_layouts')->where('key', 'magazine-edition')->update(['status' => 'ready']);
        View::shouldReceive('exists')->with('frontend.homepages.magazine-edition')->andReturn(false);
        $this->expectException(ValidationException::class);
        app(HomepageLayoutActivationService::class)->activate($this->admin(), HomepageLayoutKey::MagazineEdition, $this->version());
    }

    public function test_simple_magazine_can_be_activated(): void
    {
        $actor = $this->admin();
        $version = $this->version();

        $this->assertTrue(
            app(HomepageLayoutActivationService::class)->activate($actor, HomepageLayoutKey::SimpleMagazine, $version)
        );
        $this->assertSame(
            DB::table('homepage_layouts')->where('key', 'simple-magazine')->value('id'),
            HomepageSetting::current()?->active_layout_id
        );
        $this->assertDatabaseHas('homepage_layout_activations', [
            'new_layout_id' => DB::table('homepage_layouts')->where('key', 'simple-magazine')->value('id'),
            'new_version' => $version + 1,
            'action' => 'activate',
        ]);
    }

    public function test_switch_noop_and_restore_are_audited(): void
    {
        $actor = $this->admin();
        $service = app(HomepageLayoutActivationService::class);
        $version = $this->version();
        $count = DB::table('homepage_layout_activations')->count();
        $classic = HomepageSetting::current()?->active_layout_id;
        $this->assertFalse($service->activate($actor, HomepageLayoutKey::ClassicNews, $version));
        DB::table('homepage_layouts')->where('key', 'magazine-edition')->update(['status' => 'ready']);
        View::shouldReceive('exists')->with('frontend.homepages.magazine-edition')->andReturn(true);
        View::shouldReceive('exists')->with('frontend.home')->andReturn(true);
        $this->assertTrue($service->activate($actor, HomepageLayoutKey::MagazineEdition, $version));
        $this->assertSame($version + 1, $this->version());
        $event = DB::table('homepage_layout_activations')->where('new_version', $version + 1)->first();
        $this->assertNotNull($event);
        $this->assertTrue($service->restore($actor, (int) $event->id, $version + 1));
        $this->assertSame($classic, HomepageSetting::current()?->active_layout_id);
        $this->assertSame($version + 2, $this->version());
        $this->assertSame($count + 2, DB::table('homepage_layout_activations')->count());
        $this->assertDatabaseHas('homepage_layout_activations', ['action' => 'restore', 'restored_from_id' => $event->id, 'new_version' => $version + 2]);
    }
}
