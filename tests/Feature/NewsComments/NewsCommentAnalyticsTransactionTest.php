<?php

namespace Tests\Feature\NewsComments;

use App\Services\NewsComments\NewsCommentAnalyticsCache;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class NewsCommentAnalyticsTransactionTest extends TestCase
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

    public function test_rollback_does_not_invalidate_cache(): void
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

        try {
            DB::transaction(function () use ($cache): void {
                $cache->invalidateAfterCommit();

                throw new RuntimeException('Simulated rollback');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated rollback',
                $exception->getMessage()
            );
        }

        $cache->remember($filters, $callback);

        $this->assertSame(1, $executions);
    }

    public function test_commit_invalidates_cache(): void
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

        DB::transaction(function () use ($cache): void {
            $cache->invalidateAfterCommit();
        });

        $cache->remember($filters, $callback);

        $this->assertSame(2, $executions);
    }

    public function test_nested_transaction_invalidates_only_after_outer_commit(): void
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

        DB::beginTransaction();

        try {
            DB::transaction(function () use ($cache): void {
                $cache->invalidateAfterCommit();
            });

            $this->assertSame(1, $executions);

            DB::commit();
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        }

        $cache->remember($filters, $callback);

        $this->assertSame(2, $executions);
    }

    public function test_nested_rollback_does_not_invalidate_cache(): void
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

        DB::beginTransaction();

        try {
            DB::transaction(function () use ($cache): void {
                $cache->invalidateAfterCommit();
            });

            DB::rollBack();
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        }

        $cache->remember($filters, $callback);

        $this->assertSame(1, $executions);
    }
}
