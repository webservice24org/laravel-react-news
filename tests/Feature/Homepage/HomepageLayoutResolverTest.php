<?php

namespace Tests\Feature\Homepage;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Services\Frontend\HomepageLayoutResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class HomepageLayoutResolverTest extends TestCase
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

    private function selectMagazine(string $status, string $key = 'magazine-edition'): void
    {
        $id = DB::table('homepage_layouts')->where('key', 'magazine-edition')->value('id');
        DB::table('homepage_layouts')->where('id', $id)->update(['status' => $status, 'key' => $key]);
        DB::table('homepage_settings')->where('id', 1)->update(['active_layout_id' => $id]);
    }

    private function assertClassic(): void
    {
        $this->assertSame(HomepageLayoutKey::ClassicNews, app(HomepageLayoutResolver::class)->resolve()->key);
    }

    public function test_classic_default(): void
    {
        $this->assertClassic();
    }

    public function test_draft_falls_back(): void
    {
        $this->selectMagazine('draft');
        $this->assertClassic();
    }

    public function test_unknown_key_falls_back(): void
    {
        $this->selectMagazine('ready', 'unknown-layout');
        $this->assertClassic();
    }

    public function test_missing_template_falls_back(): void
    {
        $this->selectMagazine('ready');
        View::shouldReceive('exists')->once()->with('frontend.homepages.magazine-edition')->andReturn(false);
        $this->assertClassic();
    }

    public function test_ready_registered_template_resolves(): void
    {
        $this->selectMagazine('ready');
        View::shouldReceive('exists')->once()->with('frontend.homepages.magazine-edition')->andReturn(true);
        $this->assertSame(HomepageLayoutKey::MagazineEdition, app(HomepageLayoutResolver::class)->resolve()->key);
    }

    public function test_ready_simple_magazine_resolves_to_its_registered_view(): void
    {
        $id = DB::table('homepage_layouts')->where('key', 'simple-magazine')->value('id');
        DB::table('homepage_settings')->where('id', 1)->update(['active_layout_id' => $id]);
        View::shouldReceive('exists')->once()->with('frontend.homepages.simple-magazine')->andReturn(true);

        $this->assertSame(HomepageLayoutKey::SimpleMagazine, app(HomepageLayoutResolver::class)->resolve()->key);
    }

    public function test_missing_settings_does_not_create_records(): void
    {
        DB::table('homepage_settings')->where('id', 1)->delete();
        $this->assertClassic();
        $this->assertSame(0, DB::table('homepage_settings')->count());
    }
}
