<?php

namespace Tests\Feature\Homepage;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Helpers\HomepageBuilder;
use App\Http\Controllers\Frontend\HomeController;
use App\Models\User;
use App\Services\Frontend\HomepageLayoutConfiguration;
use App\Services\News\NewsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use InvalidArgumentException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClassicHomepagePublicSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        try {
            DB::rollBack();
        } finally {
            parent::tearDown();
        }
    }

    private function checkpoint(): array
    {
        $result = [];
        foreach (['homepage_settings', 'homepage_layouts', 'homepage_layout_activations', 'home_sections'] as $table) {
            $result[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }

        return $result;
    }

    private function layoutId(string $key): int
    {
        return (int) DB::table('homepage_layouts')->where('key', $key)->value('id');
    }

    private function selectMagazine(string $status, string $key = 'magazine-edition'): void
    {
        $id = $this->layoutId('magazine-edition');
        DB::table('homepage_layouts')->where('id', $id)->update(['status' => $status, 'key' => $key]);
        DB::table('homepage_settings')->where('id', 1)->update(['active_layout_id' => $id]);
    }

    private function assertClassic(): array
    {
        $before = $this->checkpoint();
        $view = app(HomeController::class)->index();
        $this->assertSame('frontend.home', $view->name());
        $this->assertSame($before, $this->checkpoint());

        return $view->getData();
    }

    public function test_missing_selection_falls_back_without_recreating_settings(): void
    {
        DB::table('homepage_settings')->where('id', 1)->delete();
        $data = $this->assertClassic();
        $this->assertArrayHasKey('sections', $data);
        $this->assertSame(0, DB::table('homepage_settings')->count());
    }

    public function test_unregistered_path_like_selection_and_unsupported_status_never_select_a_view(): void
    {
        $id = $this->layoutId('magazine-edition');
        DB::table('homepage_settings')->where('id', 1)->update(['active_layout_id' => $id]);
        foreach ([['../unsafe', 'ready'], ['frontend.homepages.secure-preview', 'ready'], ['magazine-edition', 'unavailable']] as [$key, $status]) {
            DB::table('homepage_layouts')->where('id', $id)->update(['key' => $key, 'status' => $status]);
            $this->assertClassic();
        }
        $this->assertSame('frontend.components.homepage.category-section', HomepageBuilder::component('../unsafe'));
    }

    public function test_ready_magazine_with_template_still_uses_only_classic_settings_and_keeps_cache(): void
    {
        $configuration = app(HomepageLayoutConfiguration::class);
        $classic = HomepageLayoutKey::ClassicNews;
        $magazine = HomepageLayoutKey::MagazineEdition;
        $configuration->replace($classic, ['show_ticker' => false, 'show_lead' => false, 'show_advertisements' => false]);
        DB::table('homepage_layouts')->where('key', $magazine->value)->update(['settings' => '{"show_ticker":"invalid"}']);
        $this->selectMagazine('ready');
        View::addLocation(base_path('tests/Fixtures/HomepageActivationEndpoint'));
        $this->assertTrue(View::exists('frontend.homepages.magazine-edition'));
        Cache::put($configuration->cacheKey($classic), 'classic-sentinel', 60);
        Cache::put($configuration->cacheKey($magazine), 'magazine-sentinel', 60);
        try {
            $data = $this->assertClassic();
            $this->assertSame(['show_ticker' => false, 'show_lead' => false, 'show_advertisements' => false], $data['homepageSettings']);
            foreach (['latestTickerNews', 'leadNews', 'subLeadNews'] as $key) {
                $this->assertTrue($data[$key]->isEmpty());
            }
            $this->assertSame('classic-sentinel', Cache::get($configuration->cacheKey($classic)));
            $this->assertSame('magazine-sentinel', Cache::get($configuration->cacheKey($magazine)));
        } finally {
            Cache::forget($configuration->cacheKey($classic));
            Cache::forget($configuration->cacheKey($magazine));
        }
    }

    public function test_invalid_stored_classic_configuration_suppresses_optional_content_without_repair(): void
    {
        $configuration = app(HomepageLayoutConfiguration::class);
        foreach (['{"show_ticker":"false"}', '{"view":"frontend.homepages.secure-preview"}', 'true', '"bad"', '[true]'] as $invalid) {
            DB::table('homepage_layouts')->where('key', 'classic-news')->update(['settings' => $invalid]);
            try {
                $configuration->resolve(HomepageLayoutKey::ClassicNews);
                $this->fail('Invalid stored configuration was accepted.');
            } catch (InvalidArgumentException) {
                $data = $this->assertClassic();
                $this->assertSame(['show_ticker' => false, 'show_lead' => false, 'show_advertisements' => false], $data['homepageSettings']);
                foreach (['latestTickerNews', 'leadNews', 'subLeadNews'] as $key) {
                    $this->assertTrue($data[$key]->isEmpty());
                }
                $this->assertArrayHasKey('sections', $data);
            }
        }
        DB::table('homepage_layouts')->where('key', 'classic-news')->update(['settings' => null]);
        $this->assertSame(['show_ticker' => true, 'show_lead' => true, 'show_advertisements' => true], $this->assertClassic()['homepageSettings']);
    }

    public function test_public_news_queries_exclude_draft_scheduled_inactive_and_future_articles(): void
    {
        $token = bin2hex(random_bytes(8));
        $user = User::factory()->create();
        $slug = 'security-category-'.$token;
        $category = DB::table('categories')->insertGetId(['name' => $slug, 'slug' => $slug]);
        $ids = [];
        foreach ([
            'past' => ['published', true, now()->subDay()],
            'legacy' => ['published', true, null],
            'draft' => ['draft', true, now()->subDay()],
            'scheduled' => ['scheduled', true, now()->subDay()],
            'inactive' => ['published', false, now()->subDay()],
            'future' => ['published', true, now()->addDay()],
        ] as $name => [$status, $active, $publishedAt]) {
            $id = DB::table('news_posts')->insertGetId([
                'news_title' => $name.'-'.$token,
                'slug' => $name.'-'.$token,
                'news_description' => 'Fixture article.',
                'news_thumbnail' => 'fixture.jpg',
                'user_id' => $user->id,
                'status' => $status,
                'is_active' => $active,
                'is_lead' => true,
                'is_sub_lead' => true,
                'published_at' => $publishedAt,
            ]);
            DB::table('category_news_post')->insert(['category_id' => $category, 'news_post_id' => $id]);
            $ids[$name] = $id;
        }
        $news = app(NewsService::class);
        $limit = DB::table('news_posts')->count() + 1;
        $before = $this->checkpoint();
        $results = [
            $news->getLatestTickerNews($limit),
            $news->getLeadNews($limit),
            $news->getSubLeadNews($limit),
            $news->getCategoryNews($slug, $limit),
            $news->latest($limit),
            $news->mostViewed($limit),
        ];
        foreach ($results as $index => $items) {
            $visible = $items->pluck('id')->all();
            $this->assertContains($ids['past'], $visible);
            foreach (['draft', 'scheduled', 'inactive', 'future'] as $name) {
                $this->assertNotContains($ids[$name], $visible);
            }
            if ($index === 0) {
                $this->assertNotContains($ids['legacy'], $visible);
            } else {
                $this->assertContains($ids['legacy'], $visible);
            }
        }
        $this->assertSame($before, $this->checkpoint());
    }

    private function section(int $layout, int $ad, bool $active, int $order): int
    {
        return (int) DB::table('home_sections')->insertGetId([
            'homepage_layout_id' => $layout,
            'advertisement_id' => $ad,
            'type' => 'advertisement',
            'content_type' => 'advertisement',
            'limit' => 1,
            'order' => $order,
            'status' => $active,
        ]);
    }

    private function advertisement(string $marker, bool $active): int
    {
        return (int) DB::table('advertisements')->insertGetId(['ad_name' => $marker, 'ad_code' => '<span>'.$marker.'</span>', 'status' => $active]);
    }

    public function test_public_sections_exclude_foreign_and_inactive_rows_and_inactive_attached_ads(): void
    {
        $classic = $this->layoutId('classic-news');
        $magazine = $this->layoutId('magazine-edition');
        $activeAd = $this->advertisement('SECURITY-ACTIVE-AD', true);
        $inactiveAd = $this->advertisement('SECURITY-INACTIVE-AD', false);
        $one = $this->section($classic, $activeAd, true, 1);
        $two = $this->section($classic, $inactiveAd, true, 2);
        $hidden = $this->section($classic, $activeAd, false, 3);
        $foreign = $this->section($magazine, $activeAd, true, 4);
        $this->selectMagazine('draft');
        $data = $this->assertClassic();
        $sections = $data['sections']->whereIn('id', [$one, $two, $hidden, $foreign])->values();
        $this->assertEquals([$one, $two], $sections->pluck('id')->all());
        $this->assertEquals($activeAd, $sections[0]->advertisement->id);
        $this->assertNull($sections[1]->advertisement);
        $template = 'frontend.components.homepage.advertisement';
        $this->assertStringContainsString('SECURITY-ACTIVE-AD', view($template, ['section' => $sections[0]])->render());
        $this->assertSame('', trim(view($template, ['section' => $sections[1]])->render()));
    }

    public function test_public_http_request_ignores_layout_and_visibility_parameters_and_preserves_canonical(): void
    {
        app(HomepageLayoutConfiguration::class)->replace(HomepageLayoutKey::ClassicNews, ['show_ticker' => false, 'show_lead' => false, 'show_advertisements' => false]);
        $this->selectMagazine('draft');
        $ad = $this->advertisement('SECURITY-QUERY-AD', true);
        $this->section($this->layoutId('classic-news'), $ad, true, 1);
        config(['app.url' => 'https://canonical.example.test']);
        $directory = sys_get_temp_dir().'/classic-security-'.bin2hex(random_bytes(8));
        File::makeDirectory($directory.'/layouts', 0700, true);
        File::put($directory.'/layouts/frontend.blade.php', "<head>@include('frontend.partials.seo')</head> @yield('content') @include('partials.footer')");
        $originalFinder = view()->getFinder();
        $finder = clone $originalFinder;
        $finder->prependLocation($directory);
        view()->setFinder($finder);
        $finder->flush();
        try {
            $before = $this->checkpoint();
            $response = $this->get('/?layout=magazine-edition&view=frontend.homepages.secure-preview&show_ticker=1&show_lead=1&show_advertisements=1');
            $response->assertOk()->assertViewIs('frontend.home')->assertViewHas('homepageSettings', ['show_ticker' => false, 'show_lead' => false, 'show_advertisements' => false]);
            $response->assertDontSee('SECURITY-QUERY-AD')->assertDontSee('Administrator preview');
            $response->assertSee('rel="canonical" href="https://canonical.example.test"', false);
            $this->assertSame($before, $this->checkpoint());
        } finally {
            view()->setFinder($originalFinder);
            $finder->flush();
            File::deleteDirectory($directory);
        }
    }

    public function test_preview_authorization_headers_and_unknown_layout_do_not_mutate_public_state(): void
    {
        $before = $this->checkpoint();
        $this->get('/admin/homepage-designs/classic-news/preview')->assertRedirect(route('login'));
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin/homepage-designs/classic-news/preview')->assertForbidden();
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Admin', 'web'));
        $response = $this->actingAs($admin)->get('/admin/homepage-designs/classic-news/preview');
        $response->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString("frame-ancestors 'none'", (string) $response->headers->get('Content-Security-Policy'));
        $this->get('/admin/homepage-designs/frontend.homepages.secure-preview/preview')->assertNotFound();
        $this->get('/admin/homepage-designs/magazine-edition/preview')->assertNotFound();
        $this->assertSame($before, $this->checkpoint());
        $this->assertClassic();
    }
}
