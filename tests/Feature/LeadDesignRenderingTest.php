<?php

namespace Tests\Feature;

use App\Services\Frontend\LeadDesignResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LeadDesignRenderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(LeadDesignResolver::class)->clearCache();

        // Test article URLs without depending on the
        // application's production news controller.
        Route::get('/_test/news/{slug}', function (string $slug) {
            return $slug;
        })->name('news.show');
    }

    protected function tearDown(): void
    {
        app(LeadDesignResolver::class)->clearCache();

        parent::tearDown();
    }

    private function newsItems(int $count): Collection
    {
        return collect(range(1, $count))->map(
            fn (int $number): object => (object) [
                'slug' => "lead-test-{$number}",
                'news_title' => "Lead Test Article {$number}",
                'news_description' => '<p>Test news description for rendering.</p>',
                'news_thumbnail' => null,
                'top_title' => null,
            ]
        );
    }

    private function renderDesignTwo(Collection $items): string
    {
        return view(
            'frontend.components.lead.designs.design-2',
            [
                'leadNews' => $items,
                'subLeadNews' => collect(),
                'ads' => [],
            ]
        )->render();
    }

    public function test_empty_lead_news_does_not_render_section(): void
    {
        $html = $this->renderDesignTwo(collect());

        $this->assertStringNotContainsString(
            'aria-labelledby="lead-news-heading"',
            $html
        );
    }

    public function test_one_lead_article_renders(): void
    {
        $html = $this->renderDesignTwo(
            $this->newsItems(1)
        );

        $this->assertStringContainsString(
            'Lead Test Article 1',
            $html
        );

        $this->assertStringNotContainsString(
            'Lead Test Article 2',
            $html
        );
    }

    public function test_three_lead_articles_render(): void
    {
        $html = $this->renderDesignTwo(
            $this->newsItems(3)
        );

        foreach (range(1, 3) as $number) {
            $this->assertStringContainsString(
                "Lead Test Article {$number}",
                $html
            );
        }
    }

    public function test_five_lead_articles_render(): void
    {
        $html = $this->renderDesignTwo(
            $this->newsItems(5)
        );

        foreach (range(1, 5) as $number) {
            $this->assertStringContainsString(
                "Lead Test Article {$number}",
                $html
            );
        }
    }

    public function test_design_two_has_responsive_grid_classes(): void
    {
        $html = $this->renderDesignTwo(
            $this->newsItems(5)
        );

        $this->assertStringContainsString(
            'lg:grid-cols-12',
            $html
        );

        $this->assertStringContainsString(
            'lg:col-span-6',
            $html
        );

        $this->assertStringContainsString(
            'lg:hidden',
            $html
        );
    }

    public function test_design_two_does_not_render_sub_lead_or_ads(): void
    {
        $html = view(
            'frontend.components.lead.designs.design-2',
            [
                'leadNews' => $this->newsItems(5),
                'subLeadNews' => collect([
                    (object) [
                        'news_title' => 'SECRET_SUB_LEAD_MARKER',
                    ],
                ]),
                'ads' => [
                    'sidebar_top' => 'SECRET_AD_MARKER',
                ],
            ]
        )->render();

        $this->assertStringNotContainsString(
            'SECRET_SUB_LEAD_MARKER',
            $html
        );

        $this->assertStringNotContainsString(
            'SECRET_AD_MARKER',
            $html
        );
    }

    public function test_design_two_has_accessible_section_heading(): void
    {
        $html = $this->renderDesignTwo(
            $this->newsItems(1)
        );

        $this->assertStringContainsString(
            'aria-labelledby="lead-news-heading"',
            $html
        );

        $this->assertStringContainsString(
            'প্রধান সংবাদ',
            $html
        );
    }

    public function test_design_two_does_not_restore_removed_red_bar(): void
    {
        $html = $this->renderDesignTwo(
            $this->newsItems(5)
        );

        $this->assertStringNotContainsString(
            'সব খবর',
            $html
        );
    }
}
