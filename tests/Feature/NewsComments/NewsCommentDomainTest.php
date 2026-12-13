<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NewsCommentDomainTest extends TestCase
{
    use RefreshDatabase;

    private function submit(
        NewsPost $post,
        array $overrides = []
    ): NewsComment {
        return app(NewsCommentService::class)->submit(
            $post,
            array_merge([
                'guest_name' => 'Guest Reader',
                'guest_email' => 'reader@example.com',
                'body' => 'A test news comment.',
            ], $overrides)
        );
    }

    public function test_guest_comment_starts_pending(): void
    {
        $post = NewsPost::factory()->create();

        $comment = $this->submit($post);

        $this->assertSame(
            NewsComment::PENDING,
            $comment->status
        );

        $this->assertSame(
            $post->getKey(),
            $comment->news_post_id
        );

        $this->assertDatabaseHas('news_comments', [
            'id' => $comment->id,
            'guest_email' => 'reader@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_pending_comments_are_not_public(): void
    {
        $post = NewsPost::factory()->create();

        $this->submit($post);

        $this->assertSame(
            0,
            NewsComment::query()
                ->where('news_post_id', $post->getKey())
                ->publiclyVisible()
                ->count()
        );
    }

    public function test_moderator_can_approve_comment(): void
    {
        $post = NewsPost::factory()->create();
        $moderator = User::factory()->create();

        $comment = $this->submit($post);

        $approved = app(NewsCommentService::class)->moderate(
            $comment,
            NewsComment::APPROVED,
            $moderator
        );

        $this->assertSame(
            NewsComment::APPROVED,
            $approved->status
        );

        $this->assertNotNull($approved->reviewed_at);

        $this->assertSame(
            $moderator->getKey(),
            $approved->reviewed_by
        );

        $this->assertSame(
            1,
            NewsComment::query()
                ->where('news_post_id', $post->getKey())
                ->publiclyVisible()
                ->count()
        );
    }

    public function test_replies_require_approved_parent(): void
    {
        $post = NewsPost::factory()->create();
        $parent = $this->submit($post);

        $this->expectException(ValidationException::class);

        $this->submit($post, [
            'parent_id' => $parent->id,
        ]);
    }

    public function test_invalid_moderation_status_is_rejected(): void
    {
        $post = NewsPost::factory()->create();
        $moderator = User::factory()->create();
        $comment = $this->submit($post);

        $this->expectException(ValidationException::class);

        app(NewsCommentService::class)->moderate(
            $comment,
            'published',
            $moderator
        );
    }
}
