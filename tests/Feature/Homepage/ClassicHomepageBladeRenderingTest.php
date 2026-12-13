<?php

namespace Tests\Feature\Homepage;

use App\Services\Frontend\LeadDesignResolver;
use ArrayObject;
use Illuminate\Support\Facades\File;
use Mockery;
use Tests\TestCase;

class ClassicHomepageBladeRenderingTest extends TestCase
{
    private function article(string $title): object
    {
        return (object) [
            'slug' => 'fixture-news',
            'news_title' => $title,
            'news_description' => 'Fixture article description.',
            'news_thumbnail' => null,
            'categories' => collect(),
        ];
    }

    private function ad(string $marker): object
    {
        return (object) ['ad_code' => '<span>'.$marker.'</span>', 'ad_image' => null];
    }

    private function section(string $type, string $marker = 'SECTION-AD'): ArrayObject
    {
        return new ArrayObject([
            'type' => $type,
            'category' => (object) ['slug' => 'fixture-category', 'name' => 'CATEGORY-TITLE'],
            'title' => 'CATEGORY-TITLE',
            'news' => collect(array_fill(0, 9, $this->article('CATEGORY-ARTICLE'))),
            'advertisement' => $this->ad($marker),
        ], ArrayObject::ARRAY_AS_PROPS);
    }

    public function test_category_templates_preserve_content_and_toggle_advertisements(): void
    {
        foreach (['category-five-split', 'category-four-premium', 'category-grid', 'category-nine-split', 'category-section', 'two-column-featured'] as $name) {
            $data = ['section' => $this->section($name)];
            $default = view('frontend.components.homepage.'.$name, $data)->render();
            $enabled = view('frontend.components.homepage.'.$name, $data + ['homepageSettings' => ['show_advertisements' => true]])->render();
            $disabled = view('frontend.components.homepage.'.$name, $data + ['homepageSettings' => ['show_advertisements' => false]])->render();
            $this->assertSame($default, $enabled);
            $this->assertStringContainsString('SECTION-AD', $enabled);
            $this->assertStringNotContainsString('SECTION-AD', $disabled);
            $this->assertStringContainsString('CATEGORY-ARTICLE', $disabled);
        }
    }

    public function test_grouped_categories_keep_last_ad_and_handle_empty_group(): void
    {
        $view = 'frontend.components.homepage.four-category-block';
        $data = ['categories' => collect([$this->section('four-category-block', 'FIRST-AD'), $this->section('four-category-block', 'LAST-AD')])];
        $enabled = view($view, $data)->render();
        $this->assertStringContainsString('LAST-AD', $enabled);
        $this->assertStringNotContainsString('FIRST-AD', $enabled);
        $disabled = view($view, $data + ['homepageSettings' => ['show_advertisements' => false]])->render();
        $this->assertStringContainsString('CATEGORY-ARTICLE', $disabled);
        $this->assertStringNotContainsString('LAST-AD', $disabled);
        $this->assertStringNotContainsString('LAST-AD', view($view, ['categories' => collect()])->render());
    }

    public function test_lead_sidebar_is_preserved_and_sidebar_ad_is_optional(): void
    {
        $data = [
            'leadNews' => collect([$this->article('LEAD-ARTICLE')]),
            'subLeadNews' => collect([$this->article('SELECTED-ARTICLE')]),
            'ads' => ['sidebar_top' => $this->ad('SIDEBAR-AD')],
        ];
        $view = 'frontend.components.lead.designs.design-1';
        $enabled = view($view, $data)->render();
        $disabled = view($view, $data + ['homepageSettings' => ['show_advertisements' => false]])->render();
        $this->assertStringContainsString('SIDEBAR-AD', $enabled);
        $this->assertStringNotContainsString('SIDEBAR-AD', $disabled);
        $this->assertStringContainsString('SELECTED-ARTICLE', $disabled);
        $this->assertStringContainsString('LEAD-ARTICLE', $disabled);
        $this->assertStringContainsString('LEAD-ARTICLE', view('frontend.components.lead.designs.design-2', $data)->render());
        $this->assertStringContainsString('SELECTED-ARTICLE', view($view, array_replace($data, ['ads' => []]))->render());
    }

    public function test_standalone_advertisement_and_shared_partial_default_behavior(): void
    {
        $data = ['section' => $this->section('advertisement')];
        $view = 'frontend.components.homepage.advertisement';
        $this->assertStringContainsString('SECTION-AD', view($view, $data)->render());
        $this->assertSame('', trim(view($view, $data + ['homepageSettings' => ['show_advertisements' => false]])->render()));
        $shared = 'frontend.components.advertisement';
        $this->assertStringContainsString('SHARED-AD', view($shared, ['ad' => $this->ad('SHARED-AD')])->render());
        $this->assertSame('', trim(view($shared, ['ad' => $this->ad('SHARED-AD'), 'homepageSettings' => ['show_advertisements' => false]])->render()));
    }

    public function test_footer_ad_is_optional_without_removing_footer(): void
    {
        $data = [
            'ads' => ['footer' => $this->ad('FOOTER-AD')],
            'officeInfo' => null,
            'logos' => [],
            'pages' => collect(),
            'seo' => null,
            'socials' => null,
        ];
        $this->assertStringContainsString('FOOTER-AD', view('partials.footer', $data)->render());
        $disabled = view('partials.footer', $data + ['homepageSettings' => ['show_advertisements' => false]])->render();
        $this->assertStringNotContainsString('FOOTER-AD', $disabled);
        $this->assertStringContainsString('<footer', $disabled);
    }

    public function test_homepage_rendering_preserves_content_order_and_visibility(): void
    {
        $directory = sys_get_temp_dir().'/classic-blade-'.bin2hex(random_bytes(8));
        File::makeDirectory($directory.'/layouts', 0700, true);
        File::put($directory.'/layouts/frontend.blade.php', "<head>@include('frontend.partials.seo')</head> @yield('content') @include('partials.footer')");
        $originalFinder = view()->getFinder();
        $finder = clone $originalFinder;
        $finder->prependLocation($directory);
        view()->setFinder($finder);
        $finder->flush();
        try {
            $resolver = Mockery::mock(LeadDesignResolver::class);
            $resolver->shouldReceive('view')->andReturn('frontend.components.lead.designs.design-1');
            $this->app->instance(LeadDesignResolver::class, $resolver);
            $data = [
                'latestTickerNews' => collect([$this->article('TICKER-ARTICLE')]),
                'leadNews' => collect([$this->article('LEAD-ARTICLE')]),
                'subLeadNews' => collect([$this->article('SELECTED-ARTICLE')]),
                'sections' => collect([$this->section('category-grid'), $this->section('advertisement', 'STANDALONE-AD'), $this->section('four-category-block', 'GROUP-AD')]),
                'ads' => ['global_header_bottom' => $this->ad('HEADER-AD'), 'sidebar_top' => $this->ad('SIDEBAR-AD'), 'footer' => $this->ad('FOOTER-AD')],
                'seo' => null,
                'officeInfo' => null,
                'logos' => [],
                'pages' => collect(),
                'socials' => null,
            ];
            $enabled = view('frontend.home', $data)->render();
            foreach (['TICKER-ARTICLE', 'LEAD-ARTICLE', 'SELECTED-ARTICLE', 'CATEGORY-ARTICLE', 'HEADER-AD', 'SIDEBAR-AD', 'SECTION-AD', 'STANDALONE-AD', 'GROUP-AD', 'FOOTER-AD'] as $marker) {
                $this->assertStringContainsString($marker, $enabled);
            }
            $this->assertLessThan(strpos($enabled, 'LEAD-ARTICLE'), strpos($enabled, 'TICKER-ARTICLE'));
            $this->assertLessThan(strpos($enabled, 'GROUP-AD'), strpos($enabled, 'STANDALONE-AD'));
            $disabled = view('frontend.home', $data + ['homepageSettings' => ['show_ticker' => false, 'show_lead' => false, 'show_advertisements' => false]])->render();
            foreach (['TICKER-ARTICLE', 'LEAD-ARTICLE', 'SELECTED-ARTICLE', 'HEADER-AD', 'SIDEBAR-AD', 'SECTION-AD', 'STANDALONE-AD', 'GROUP-AD', 'FOOTER-AD'] as $marker) {
                $this->assertStringNotContainsString($marker, $disabled);
            }
            $this->assertStringContainsString('CATEGORY-ARTICLE', $disabled);
            $this->assertStringContainsString('rel="canonical"', $disabled);
        } finally {
            view()->setFinder($originalFinder);
            $finder->flush();
            File::deleteDirectory($directory);
        }
    }
}
