<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentAnalyticsCache;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use App\Services\NewsComments\NewsCommentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NewsCommentAnalyticsMutationCacheTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cache.default', 'array');
        Cache::purge('array');
    }

    public function test_new_comment_submission_invalidates_analytics(): void
    {
        $newsPost = NewsPost::factory()->create([
            'status' => 'published',
            'scheduled_at' => null,
        ]);

        $cache = app(NewsCommentAnalyticsCache::class);

        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            return ['execution' => ++$executions];
        };

        $cache->remember($filters, $callback);

        app(NewsCommentService::class)->submit($newsPost, [
            'guest_name' => 'Cache Test Guest',
            'guest_email' => 'cache-test@example.com',
            'body' => 'Testing analytics cache invalidation.',
        ]);

        $cache->remember($filters, $callback);

        $this->assertSame(2, $executions);
    }

    public function test_individual_moderation_invalidates_analytics(): void
    {
        $newsPost = NewsPost::factory()->create([
            'status' => 'published',
            'scheduled_at' => null,
        ]);

        $moderator = User::factory()->create();

        $comment = app(NewsCommentService::class)->submit(
            $newsPost,
            [
                'guest_name' => 'Moderation Guest',
                'guest_email' => 'moderation@example.com',
                'body' => 'Testing moderation cache invalidation.',
            ]
        );

        $cache = app(NewsCommentAnalyticsCache::class);

        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $executions = 0;

        $callback = static function () use (&$executions): array {
            return ['execution' => ++$executions];
        };

        $cache->remember($filters, $callback);

        app(NewsCommentService::class)->moderate(
            $comment,
            NewsComment::APPROVED,
            $moderator
        );

        $cache->remember($filters, $callback);

        $this->assertSame(2, $executions);
    }
}
