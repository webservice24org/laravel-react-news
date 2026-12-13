<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsCommentModerationAudit;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NewsCommentModerationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function article(): NewsPost
    {
        return NewsPost::factory()->create([
            'status' => 'published',
            'scheduled_at' => null,
        ]);
    }

    private function comment(
        NewsPost $article,
        ?NewsComment $parent = null,
        string $status = NewsComment::PENDING
    ): NewsComment {
        $comment = new NewsComment([
            'guest_name' => 'Test Reader',
            'guest_email' => 'reader@example.test',
            'body' => 'Test comment body',
            'parent_id' => $parent?->getKey(),
        ]);

        $comment->newsPost()->associate($article);
        $comment->status = $status;
        $comment->save();

        return $comment;
    }

    public function test_moderation_creates_an_audit_record(): void
    {
        $article = $this->article();
        $comment = $this->comment($article);
        $moderator = User::factory()->create();

        app(NewsCommentService::class)->moderate(
            $comment,
            NewsComment::APPROVED,
            $moderator
        );

        $this->assertDatabaseHas(
            'news_comment_moderation_audits',
            [
                'news_comment_id' => $comment->id,
                'moderator_id' => $moderator->id,
                'previous_status' => NewsComment::PENDING,
                'new_status' => NewsComment::APPROVED,
                'source' => 'individual',
            ]
        );
    }

    public function test_repeated_status_does_not_duplicate_audit(): void
    {
        $article = $this->article();
        $comment = $this->comment($article);
        $moderator = User::factory()->create();
        $service = app(NewsCommentService::class);

        $service->moderate(
            $comment,
            NewsComment::APPROVED,
            $moderator
        );

        $service->moderate(
            $comment,
            NewsComment::APPROVED,
            $moderator
        );

        $this->assertSame(
            1,
            NewsCommentModerationAudit::query()
                ->where('news_comment_id', $comment->id)
                ->count()
        );
    }

    public function test_reply_cannot_be_approved_before_parent(): void
    {
        $article = $this->article();
        $parent = $this->comment($article);
        $reply = $this->comment($article, $parent);
        $moderator = User::factory()->create();

        try {
            app(NewsCommentService::class)->moderate(
                $reply,
                NewsComment::APPROVED,
                $moderator
            );

            $this->fail('Expected validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'status',
                $exception->errors()
            );
        }

        $this->assertSame(
            NewsComment::PENDING,
            $reply->fresh()->status
        );

        $this->assertDatabaseMissing(
            'news_comment_moderation_audits',
            [
                'news_comment_id' => $reply->getKey(),
            ]
        );
    }

    public function test_hiding_parent_cascades_to_approved_replies(): void
    {
        $article = $this->article();

        $parent = $this->comment(
            $article,
            null,
            NewsComment::APPROVED
        );

        $reply = $this->comment(
            $article,
            $parent,
            NewsComment::APPROVED
        );

        $moderator = User::factory()->create();

        app(NewsCommentService::class)->moderate(
            $parent,
            NewsComment::HIDDEN,
            $moderator
        );

        $this->assertSame(
            NewsComment::HIDDEN,
            $parent->fresh()->status
        );

        $this->assertSame(
            NewsComment::HIDDEN,
            $reply->fresh()->status
        );

        $this->assertDatabaseHas(
            'news_comment_moderation_audits',
            [
                'news_comment_id' => $reply->id,
                'previous_status' => NewsComment::APPROVED,
                'new_status' => NewsComment::HIDDEN,
                'source' => 'cascade',
            ]
        );
    }

    public function test_invalid_status_does_not_modify_comment(): void
    {
        $article = $this->article();
        $comment = $this->comment($article);
        $moderator = User::factory()->create();

        $this->expectException(ValidationException::class);

        try {
            app(NewsCommentService::class)->moderate(
                $comment,
                'deleted',
                $moderator
            );

        } finally {
            $this->assertSame(
                NewsComment::PENDING,
                $comment->fresh()->status
            );

            $this->assertDatabaseMissing(
                'news_comment_moderation_audits',
                [
                    'news_comment_id' => $comment->getKey(),
                ]
            );
        }

    }
}
