<?php

namespace Tests\Feature\NewsComments;

use App\Services\NewsComments\NewsCommentAnalyticsCache;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NewsCommentAnalyticsCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Isolate cache state from development and production.
        config()->set('cache.default', 'array');
        Cache::purge('array');
    }

    public function test_repeated_requests_use_cached_result(): void
    {
        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $cache = app(NewsCommentAnalyticsCache::class);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            $executions++;

            return ['executions' => $executions];
        };

        $first = $cache->remember($filters, $callback);
        $second = $cache->remember($filters, $callback);

        $this->assertSame($first, $second);
        $this->assertSame(1, $executions);
    }

    public function test_invalidation_forces_recalculation(): void
    {
        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $cache = app(NewsCommentAnalyticsCache::class);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            $executions++;

            return ['executions' => $executions];
        };

        $cache->remember($filters, $callback);

        $cache->invalidate();

        $result = $cache->remember($filters, $callback);

        $this->assertSame(2, $executions);
        $this->assertSame(['executions' => 2], $result);
    }

    public function test_generation_change_during_calculation_retries(): void
    {
        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $cache = app(NewsCommentAnalyticsCache::class);

        $executions = 0;

        $callback = static function () use (&$executions, $cache): array {
            $executions++;

            if ($executions === 1) {
                $cache->invalidate();
            }

            return ['executions' => $executions];
        };

        $result = $cache->remember($filters, $callback);

        $this->assertSame(2, $executions);
        $this->assertSame(['executions' => 2], $result);
    }

    public function test_different_periods_have_separate_cache_entries(): void
    {
        $cache = app(NewsCommentAnalyticsCache::class);

        $sevenDays = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $thirtyDays = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 30,
        ]);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            return ['execution' => ++$executions];
        };

        $first = $cache->remember($sevenDays, $callback);
        $second = $cache->remember($thirtyDays, $callback);
        $third = $cache->remember($sevenDays, $callback);

        $this->assertSame(2, $executions);
        $this->assertSame($first, $third);
        $this->assertNotSame($first, $second);
    }

    public function test_article_filters_have_separate_cache_entries(): void
    {
        $cache = app(NewsCommentAnalyticsCache::class);

        $firstArticle = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
            'news_post_id' => 101,
        ]);

        $secondArticle = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
            'news_post_id' => 102,
        ]);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            return ['execution' => ++$executions];
        };

        $first = $cache->remember($firstArticle, $callback);
        $second = $cache->remember($secondArticle, $callback);

        $this->assertSame(2, $executions);
        $this->assertNotSame($first, $second);
    }

    public function test_moderator_filters_have_separate_cache_entries(): void
    {
        $cache = app(NewsCommentAnalyticsCache::class);

        $firstModerator = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
            'moderator_id' => 201,
        ]);

        $secondModerator = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
            'moderator_id' => 202,
        ]);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            return ['execution' => ++$executions];
        };

        $cache->remember($firstModerator, $callback);
        $cache->remember($secondModerator, $callback);

        $this->assertSame(2, $executions);
    }

    public function test_comparison_mode_has_separate_cache_entry(): void
    {
        $cache = app(NewsCommentAnalyticsCache::class);

        $withoutComparison = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
            'compare' => false,
        ]);

        $withComparison = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
            'compare' => true,
        ]);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            return ['execution' => ++$executions];
        };

        $cache->remember($withoutComparison, $callback);
        $cache->remember($withComparison, $callback);

        $this->assertSame(2, $executions);
    }

    public function test_cached_dashboard_expires_after_sixty_seconds(): void
    {
        $cache = app(NewsCommentAnalyticsCache::class);

        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            return ['execution' => ++$executions];
        };

        $first = $cache->remember($filters, $callback);

        $this->travel(59)->seconds();

        $cached = $cache->remember($filters, $callback);

        $this->assertSame($first, $cached);
        $this->assertSame(1, $executions);

        $this->travel(2)->seconds();

        $refreshed = $cache->remember($filters, $callback);

        $this->assertSame(2, $executions);
        $this->assertNotSame($first, $refreshed);

        $this->travelBack();
    }
}
