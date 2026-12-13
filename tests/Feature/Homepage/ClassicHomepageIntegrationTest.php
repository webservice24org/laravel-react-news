<?php

namespace Tests\Feature\Homepage;

use App\Http\Controllers\Frontend\HomeController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class ClassicHomepageIntegrationTest extends TestCase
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

    private function assertClassicView(): void
    {
        $view = app(HomeController::class)->index();
        $this->assertSame('frontend.home', $view->name());
        foreach (['latestTickerNews', 'leadNews', 'subLeadNews', 'sections', 'latestNews', 'mostViewedNews', 'ads'] as $key) {
            $this->assertArrayHasKey($key, $view->getData());
        }
    }

    public function test_selected_classic_preserves_view_data(): void
    {
        $this->assertClassicView();
    }

    public function test_draft_magazine_falls_back_without_changing_selection(): void
    {
        $id = DB::table('homepage_layouts')->where('key', 'magazine-edition')->value('id');
        DB::table('homepage_settings')->where('id', 1)->update(['active_layout_id' => $id]);
        $before = DB::table('homepage_settings')->where('id', 1)->first();
        $this->assertClassicView();
        $this->assertEquals($before, DB::table('homepage_settings')->where('id', 1)->first());
    }

    public function test_ready_magazine_with_template_still_uses_classic(): void
    {
        $id = DB::table('homepage_layouts')->where('key', 'magazine-edition')->value('id');
        DB::table('homepage_layouts')->where('id', $id)->update(['status' => 'ready']);
        DB::table('homepage_settings')->where('id', 1)->update(['active_layout_id' => $id]);
        View::addLocation(base_path('tests/Fixtures/HomepageActivationEndpoint'));
        $this->assertTrue(View::exists('frontend.homepages.magazine-edition'));
        $this->assertClassicView();
    }
}
