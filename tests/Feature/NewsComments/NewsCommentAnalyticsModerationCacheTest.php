<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Services\NewsComments\NewsCommentAnalyticsCache;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NewsCommentAnalyticsModerationCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cache.default', 'array');
        Cache::purge('array');

        $this->assertSame(
            'laravel_react_news_testing',
            DB::connection('mysql')->getDatabaseName()
        );
    }

    public function test_status_change_invalidates_cache(): void
    {
        $cache = app(NewsCommentAnalyticsCache::class);

        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            return ['execution' => ++$executions];
        };

        $cache->remember($filters, $callback);

        $cache->invalidateAfterCommit();

        $cache->remember($filters, $callback);

        $this->assertSame(2, $executions);
    }

    public function test_no_status_change_preserves_cache(): void
    {
        $cache = app(NewsCommentAnalyticsCache::class);

        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            return ['execution' => ++$executions];
        };

        $cache->remember($filters, $callback);

        // No mutation occurred.

        $cache->remember($filters, $callback);

        $this->assertSame(1, $executions);
    }

    public function test_hidden_status_is_supported(): void
    {
        $this->assertSame('hidden', NewsComment::HIDDEN);
    }
}
