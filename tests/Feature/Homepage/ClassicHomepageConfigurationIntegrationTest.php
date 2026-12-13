<?php

namespace Tests\Feature\Homepage;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Http\Controllers\Frontend\HomeController;
use App\Services\Advertisement\AdvertisementService;
use App\Services\Frontend\ClassicHomepageDataProvider;
use App\Services\Frontend\HomepageLayoutConfiguration;
use App\Services\News\NewsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Mockery;
use Tests\TestCase;

class ClassicHomepageConfigurationIntegrationTest extends TestCase
{
    public function test_disabled_ticker_skips_only_ticker_query(): void
    {
        $news = Mockery::mock(NewsService::class);
        $lead = collect(['lead']);
        $subLead = collect(['sidebar']);
        $sections = collect(['category']);
        $news->shouldReceive('getLatestTickerNews')->never();
        $news->shouldReceive('getLeadNews')->once()->andReturn($lead);
        $news->shouldReceive('getSubLeadNews')->once()->andReturn($subLead);
        $news->shouldReceive('homepageSections')->once()->andReturn($sections);

        $data = (new ClassicHomepageDataProvider($news))->data(['show_ticker' => false]);
        $this->assertTrue($data['latestTickerNews']->isEmpty());
        $this->assertSame($lead, $data['leadNews']);
        $this->assertSame($subLead, $data['subLeadNews']);
        $this->assertSame($sections, $data['sections']);
    }

    public function test_disabled_lead_skips_lead_and_sub_lead_queries(): void
    {
        $news = Mockery::mock(NewsService::class);
        $ticker = collect(['ticker']);
        $sections = collect(['category']);
        $news->shouldReceive('getLatestTickerNews')->once()->with(10)->andReturn($ticker);
        $news->shouldReceive('getLeadNews')->never();
        $news->shouldReceive('getSubLeadNews')->never();
        $news->shouldReceive('homepageSections')->once()->andReturn($sections);

        $data = (new ClassicHomepageDataProvider($news))->data(['show_lead' => false]);
        $this->assertSame($ticker, $data['latestTickerNews']);
        $this->assertTrue($data['leadNews']->isEmpty());
        $this->assertTrue($data['subLeadNews']->isEmpty());
        $this->assertSame($sections, $data['sections']);
    }

    public function test_all_disabled_preserves_sections_and_collection_contract(): void
    {
        $news = Mockery::mock(NewsService::class);
        $sections = collect(['category', 'advertisement']);
        $news->shouldReceive('getLatestTickerNews')->never();
        $news->shouldReceive('getLeadNews')->never();
        $news->shouldReceive('getSubLeadNews')->never();
        $news->shouldReceive('homepageSections')->once()->andReturn($sections);

        $data = (new ClassicHomepageDataProvider($news))->data([
            'show_ticker' => false,
            'show_lead' => false,
            'show_advertisements' => false,
        ]);
        $this->assertSame(['latestTickerNews', 'leadNews', 'subLeadNews', 'sections'], array_keys($data));
        foreach (['latestTickerNews', 'leadNews', 'subLeadNews'] as $key) {
            $this->assertInstanceOf(Collection::class, $data[$key]);
            $this->assertTrue($data[$key]->isEmpty());
        }
        $this->assertSame($sections, $data['sections']);
    }

    public function test_invalid_setting_is_rejected_before_loading_content(): void
    {
        $news = Mockery::mock(NewsService::class);
        $news->shouldReceive('getLatestTickerNews', 'getLeadNews', 'getSubLeadNews', 'homepageSections')->never();
        $this->expectException(InvalidArgumentException::class);
        (new ClassicHomepageDataProvider($news))->data(['show_ticker' => 'false']);
    }

    public function test_controller_resolves_classic_defaults_and_preserves_shared_data(): void
    {
        DB::beginTransaction();
        try {
            app(HomepageLayoutConfiguration::class)->replace(HomepageLayoutKey::ClassicNews, []);
            $news = Mockery::mock(NewsService::class);
            $ticker = collect(['ticker']);
            $lead = collect(['lead']);
            $sidebar = collect(['sidebar']);
            $sections = collect(['category']);
            $latest = collect(['latest']);
            $popular = collect(['popular']);
            $ads = ['sidebar_top' => null, 'global_header_bottom' => null];
            $news->shouldReceive('getLatestTickerNews')->once()->with(10)->andReturn($ticker);
            $news->shouldReceive('getLeadNews')->once()->andReturn($lead);
            $news->shouldReceive('getSubLeadNews')->once()->andReturn($sidebar);
            $news->shouldReceive('homepageSections')->once()->andReturn($sections);
            $news->shouldReceive('latest')->once()->with(8)->andReturn($latest);
            $news->shouldReceive('mostViewed')->once()->with(8)->andReturn($popular);
            $advertisements = Mockery::mock(AdvertisementService::class);
            $advertisements->shouldReceive('shared')->once()->andReturn($ads);
            $this->app->instance(NewsService::class, $news);
            $this->app->instance(AdvertisementService::class, $advertisements);

            $view = app(HomeController::class)->index();
            $data = $view->getData();
            $this->assertSame('frontend.home', $view->name());
            $this->assertSame(['show_ticker' => true, 'show_lead' => true, 'show_advertisements' => true], $data['homepageSettings']);
            $this->assertSame($ticker, $data['latestTickerNews']);
            $this->assertSame($lead, $data['leadNews']);
            $this->assertSame($sidebar, $data['subLeadNews']);
            $this->assertSame($sections, $data['sections']);
            $this->assertSame($latest, $data['latestNews']);
            $this->assertSame($popular, $data['mostViewedNews']);
            $this->assertSame($ads, $data['ads']);
        } finally {
            DB::rollBack();
        }
    }

    public function test_fallback_uses_classic_configuration_not_magazine_and_does_not_write(): void
    {
        DB::beginTransaction();
        try {
            $configuration = app(HomepageLayoutConfiguration::class);
            $configuration->replace(HomepageLayoutKey::ClassicNews, ['show_ticker' => false, 'show_lead' => false, 'show_advertisements' => false]);
            $configuration->replace(HomepageLayoutKey::MagazineEdition, ['show_ticker' => true, 'show_advertisements' => true]);
            $magazine = DB::table('homepage_layouts')->where('key', 'magazine-edition')->value('id');
            DB::table('homepage_settings')->where('id', 1)->update(['active_layout_id' => $magazine]);
            $before = DB::table('homepage_settings')->get()->toJson();
            $layouts = DB::table('homepage_layouts')->orderBy('id')->get()->toJson();
            $audit = DB::table('homepage_layout_activations')->orderBy('id')->get()->toJson();
            $news = Mockery::mock(NewsService::class);
            $sections = collect(['category']);
            $news->shouldReceive('getLatestTickerNews', 'getLeadNews', 'getSubLeadNews')->never();
            $news->shouldReceive('homepageSections')->once()->andReturn($sections);
            $news->shouldReceive('latest')->once()->with(8)->andReturn(collect());
            $news->shouldReceive('mostViewed')->once()->with(8)->andReturn(collect());
            $ads = Mockery::mock(AdvertisementService::class);
            $ads->shouldReceive('shared')->once()->andReturn(['sidebar_top' => null]);
            $this->app->instance(NewsService::class, $news);
            $this->app->instance(AdvertisementService::class, $ads);

            $view = app(HomeController::class)->index();
            $data = $view->getData();
            $this->assertSame('frontend.home', $view->name());
            $this->assertSame(['show_ticker' => false, 'show_lead' => false, 'show_advertisements' => false], $data['homepageSettings']);
            $this->assertTrue($data['latestTickerNews']->isEmpty());
            $this->assertTrue($data['leadNews']->isEmpty());
            $this->assertTrue($data['subLeadNews']->isEmpty());
            $this->assertSame($sections, $data['sections']);
            $this->assertSame(['sidebar_top' => null], $data['ads']);
            $this->assertSame($before, DB::table('homepage_settings')->get()->toJson());
            $this->assertSame($layouts, DB::table('homepage_layouts')->orderBy('id')->get()->toJson());
            $this->assertSame($audit, DB::table('homepage_layout_activations')->orderBy('id')->get()->toJson());
        } finally {
            DB::rollBack();
        }
    }
}
