<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsCommentModerationAudit;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use App\Services\NewsComments\NewsCommentAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsCommentAdvancedAnalyticsAccuracyTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function filters(array $data = []): NewsCommentAnalyticsFilters
    {
        return NewsCommentAnalyticsFilters::fromValidated([
            'period' => 'custom',
            'date_from' => '2026-10-01',
            'date_to' => '2026-10-10',
            ...$data,
        ]);
    }

    private function report(array $data = []): array
    {
        return app(NewsCommentAnalyticsService::class)
            ->dashboard($this->filters($data));
    }

    private function comment(
        NewsPost $post,
        string $createdAt,
        string $status = NewsComment::PENDING
    ): NewsComment {
        $comment = NewsComment::query()->create([
            'news_post_id' => $post->id,
            'guest_name' => 'Reader',
            'guest_email' => 'reader@example.com',
            'body' => 'Reporting accuracy test comment.',
            'status' => $status,
        ]);

        $comment->timestamps = false;
        $comment->created_at = $createdAt;
        $comment->updated_at = $createdAt;
        $comment->save();

        return $comment;
    }

    private function audit(
        NewsComment $comment,
        User $moderator,
        string $createdAt
    ): void {
        NewsCommentModerationAudit::query()->insert([
            'news_comment_id' => $comment->id,
            'previous_status' => NewsComment::PENDING,
            'new_status' => NewsComment::APPROVED,
            'source' => 'individual',
            'moderator_id' => $moderator->id,
            'created_at' => $createdAt,
        ]);
    }

    public function test_custom_date_boundaries_are_inclusive(): void
    {
        $post = NewsPost::factory()->published()->create();

        $this->comment($post, '2026-09-30 23:59:59');
        $this->comment($post, '2026-10-01 00:00:00');
        $this->comment($post, '2026-10-10 23:59:59');
        $this->comment($post, '2026-10-11 00:00:00');

        $report = $this->report();

        $this->assertSame(
            2,
            array_sum(array_column(
                $report['submission_trend'],
                'count'
            ))
        );

        $this->assertCount(10, $report['submission_trend']);

        $this->assertSame(
            1,
            $report['submission_trend'][0]['count']
        );

        $this->assertSame(
            1,
            $report['submission_trend'][9]['count']
        );
    }

    public function test_article_filter_isolates_comments_and_audits(): void
    {
        $firstPost = NewsPost::factory()->published()->create();
        $secondPost = NewsPost::factory()->published()->create();
        $moderator = User::factory()->create();

        $firstComment = $this->comment(
            $firstPost,
            '2026-10-05 12:00:00'
        );

        $secondComment = $this->comment(
            $secondPost,
            '2026-10-05 12:00:00'
        );

        $this->audit(
            $firstComment,
            $moderator,
            '2026-10-06 12:00:00'
        );

        $this->audit(
            $secondComment,
            $moderator,
            '2026-10-06 12:00:00'
        );

        $report = $this->report([
            'news_post_id' => $firstPost->id,
        ]);

        $this->assertSame(1, $report['statistics']['total']);

        $this->assertSame(
            1,
            array_sum(array_column(
                $report['submission_trend'],
                'count'
            ))
        );

        $this->assertSame(
            1,
            array_sum(array_column(
                $report['moderation_trend'],
                'count'
            ))
        );

        $this->assertCount(1, $report['article_rankings']);

        $this->assertSame(
            $firstPost->id,
            $report['article_rankings'][0]['news_post_id']
        );
    }

    public function test_moderator_filter_does_not_change_submission_totals(): void
    {
        $post = NewsPost::factory()->published()->create();

        $firstModerator = User::factory()->create();
        $secondModerator = User::factory()->create();

        $firstComment = $this->comment(
            $post,
            '2026-10-05 10:00:00'
        );

        $secondComment = $this->comment(
            $post,
            '2026-10-05 11:00:00'
        );

        $this->audit(
            $firstComment,
            $firstModerator,
            '2026-10-06 10:00:00'
        );

        $this->audit(
            $secondComment,
            $secondModerator,
            '2026-10-06 11:00:00'
        );

        $report = $this->report([
            'moderator_id' => $firstModerator->id,
        ]);

        $this->assertSame(2, $report['statistics']['total']);

        $this->assertSame(
            2,
            array_sum(array_column(
                $report['submission_trend'],
                'count'
            ))
        );

        $this->assertSame(
            1,
            array_sum(array_column(
                $report['moderation_trend'],
                'count'
            ))
        );

        $this->assertCount(1, $report['moderator_activity']);

        $this->assertSame(
            $firstModerator->id,
            $report['moderator_activity'][0]['moderator_id']
        );
    }

    public function test_comparison_uses_equal_length_previous_period(): void
    {
        $post = NewsPost::factory()->published()->create();

        $this->comment($post, '2026-09-25 12:00:00');

        $this->comment($post, '2026-10-05 12:00:00');
        $this->comment($post, '2026-10-06 12:00:00');

        $report = $this->report([
            'compare' => true,
        ]);

        $this->assertSame(
            '2026-09-21',
            $report['comparison']['period']['from']
        );

        $this->assertSame(
            '2026-09-30',
            $report['comparison']['period']['to']
        );

        $this->assertSame(
            2,
            $report['comparison']['submissions']['current']
        );

        $this->assertSame(
            1,
            $report['comparison']['submissions']['previous']
        );

        $this->assertSame(
            1,
            $report['comparison']['submissions']['change']
        );

        $this->assertEquals(
            100,
            $report['comparison']['submissions']['change_percent']
        );
    }

    public function test_zero_previous_period_has_null_percentage(): void
    {
        $post = NewsPost::factory()->published()->create();

        $this->comment($post, '2026-10-05 12:00:00');

        $report = $this->report([
            'compare' => true,
        ]);

        $this->assertSame(
            0,
            $report['comparison']['submissions']['previous']
        );

        $this->assertNull(
            $report['comparison']['submissions']['change_percent']
        );
    }

    public function test_pending_queue_is_not_limited_by_reporting_dates(): void
    {
        CarbonImmutable::setTestNow('2026-10-30 12:00:00');

        $post = NewsPost::factory()->published()->create();

        $this->comment(
            $post,
            '2026-09-01 12:00:00',
            NewsComment::PENDING
        );

        $report = $this->report();

        $this->assertSame(
            1,
            $report['pending_queue']['older_than_24_hours']
        );

        $this->assertSame(
            1,
            $report['statistics']['pending']
        );
    }
}
