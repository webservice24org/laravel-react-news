<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsCommentModerationAudit;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\BulkNewsCommentModerationService;
use App\Services\NewsComments\NewsCommentAnalyticsCache;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use App\Services\NewsComments\NewsCommentService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class NewsCommentAnalyticsModerationIntegrationTest extends TestCase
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

    private function createComment(): NewsComment
    {
        $post = NewsPost::factory()->create([
            'status' => 'published',
            'scheduled_at' => null,
        ]);

        return app(NewsCommentService::class)->submit($post, [
            'guest_name' => 'Integration Guest',
            'guest_email' => 'integration@example.com',
            'body' => 'Analytics moderation integration test.',
        ]);
    }

    private function cachedExecutions(
        NewsCommentAnalyticsCache $cache,
        NewsCommentAnalyticsFilters $filters,
        int &$executions
    ): array {
        return $cache->remember(
            $filters,
            static function () use (&$executions): array {
                return ['execution' => ++$executions];
            }
        );
    }

    public function test_approved_hidden_and_reapproved_transitions_invalidate_cache(): void
    {
        $comment = $this->createComment();
        $moderator = User::factory()->create();

        $service = app(NewsCommentService::class);
        $cache = app(NewsCommentAnalyticsCache::class);

        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $executions = 0;

        $this->cachedExecutions($cache, $filters, $executions);

        foreach ([
            NewsComment::APPROVED,
            NewsComment::HIDDEN,
            NewsComment::APPROVED,
        ] as $status) {
            $service->moderate($comment, $status, $moderator);

            $result = $this->cachedExecutions(
                $cache,
                $filters,
                $executions
            );

            $this->assertSame($executions, $result['execution']);
            $this->assertSame($status, $comment->fresh()->status);
        }

        $this->assertSame(4, $executions);

        $this->assertSame(
            3,
            NewsCommentModerationAudit::query()
                ->where('news_comment_id', $comment->getKey())
                ->count()
        );
    }

    public function test_no_op_moderation_preserves_cache(): void
    {
        $comment = $this->createComment();
        $moderator = User::factory()->create();

        $service = app(NewsCommentService::class);

        $service->moderate(
            $comment,
            NewsComment::APPROVED,
            $moderator
        );

        $cache = app(NewsCommentAnalyticsCache::class);

        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $executions = 0;

        $this->cachedExecutions($cache, $filters, $executions);

        $service->moderate(
            $comment,
            NewsComment::APPROVED,
            $moderator
        );

        $this->cachedExecutions($cache, $filters, $executions);

        $this->assertSame(1, $executions);

        $this->assertSame(
            1,
            NewsCommentModerationAudit::query()
                ->where('news_comment_id', $comment->getKey())
                ->count()
        );
    }

    public function test_bulk_moderation_invalidates_cache(): void
    {
        $first = $this->createComment();
        $second = $this->createComment();

        $moderator = User::factory()->create();

        $cache = app(NewsCommentAnalyticsCache::class);

        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $executions = 0;

        $this->cachedExecutions($cache, $filters, $executions);

        $count = app(BulkNewsCommentModerationService::class)->moderate(
            [
                $first->getKey(),
                $second->getKey(),
            ],
            NewsComment::APPROVED,
            $moderator
        );

        $this->cachedExecutions($cache, $filters, $executions);

        $this->assertSame(2, $count);
        $this->assertSame(2, $executions);

        $this->assertSame(
            NewsComment::APPROVED,
            $first->fresh()->status
        );

        $this->assertSame(
            NewsComment::APPROVED,
            $second->fresh()->status
        );
    }

    public function test_rolled_back_moderation_preserves_cache(): void
    {
        $comment = $this->createComment();
        $moderator = User::factory()->create();

        $cache = app(NewsCommentAnalyticsCache::class);

        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'days' => 7,
        ]);

        $executions = 0;

        $this->cachedExecutions($cache, $filters, $executions);

        try {
            DB::transaction(function () use ($comment, $moderator): void {
                app(NewsCommentService::class)->moderate(
                    $comment,
                    NewsComment::APPROVED,
                    $moderator
                );

                throw new RuntimeException('Rollback moderation');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Rollback moderation',
                $exception->getMessage()
            );
        }

        $this->cachedExecutions($cache, $filters, $executions);

        $this->assertSame(1, $executions);

        $this->assertSame(
            NewsComment::PENDING,
            $comment->fresh()->status
        );

        $this->assertSame(
            0,
            NewsCommentModerationAudit::query()
                ->where('news_comment_id', $comment->getKey())
                ->count()
        );
    }
}
