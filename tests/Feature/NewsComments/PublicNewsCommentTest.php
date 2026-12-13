<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentService;
use App\Services\NewsComments\PublicNewsCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNewsCommentTest extends TestCase
{
    use RefreshDatabase;

    private function comment(
        NewsPost $post,
        string $name
    ): NewsComment {
        return app(NewsCommentService::class)->submit(
            $post,
            [
                'guest_name' => $name,
                'guest_email' => 'private@example.com',
                'body' => "Comment by {$name}",
            ]
        );
    }

    private function approve(NewsComment $comment): void
    {
        app(NewsCommentService::class)->moderate(
            $comment,
            NewsComment::APPROVED,
            User::factory()->create()
        );
    }

    public function test_only_approved_comments_are_returned(): void
    {
        $post = NewsPost::factory()->published()->create();

        $approved = $this->comment($post, 'Approved Reader');
        $this->approve($approved);

        $this->comment($post, 'Pending Reader');

        $result = app(PublicNewsCommentService::class)
            ->paginate($post);

        $this->assertSame(1, $result->total());
        $this->assertSame(
            'Approved Reader',
            $result->items()[0]->guest_name
        );
    }

    public function test_comments_are_scoped_to_news_article(): void
    {
        $first = NewsPost::factory()->published()->create();
        $second = NewsPost::factory()->published()->create();

        $comment = $this->comment($first, 'First Reader');
        $this->approve($comment);

        $result = app(PublicNewsCommentService::class)
            ->paginate($second);

        $this->assertSame(0, $result->total());
    }

    public function test_guest_email_is_not_selected(): void
    {
        $post = NewsPost::factory()->published()->create();

        $comment = $this->comment($post, 'Private Reader');
        $this->approve($comment);

        $result = app(PublicNewsCommentService::class)
            ->paginate($post);

        $this->assertArrayNotHasKey(
            'guest_email',
            $result->items()[0]->getAttributes()
        );
    }

    public function test_approved_replies_are_loaded(): void
    {
        $post = NewsPost::factory()->published()->create();

        $parent = $this->comment($post, 'Parent Reader');
        $this->approve($parent);

        $reply = app(NewsCommentService::class)->submit(
            $post,
            [
                'guest_name' => 'Reply Reader',
                'guest_email' => 'reply@example.com',
                'body' => 'A reply',
                'parent_id' => $parent->id,
            ]
        );

        $this->approve($reply);

        $result = app(PublicNewsCommentService::class)
            ->paginate($post);

        $this->assertCount(
            1,
            $result->items()[0]->approvedReplies
        );
    }

    public function test_pending_replies_are_not_displayed(): void
    {
        $post = NewsPost::factory()->published()->create();

        $parent = $this->comment($post, 'Parent Reader');
        $this->approve($parent);

        app(NewsCommentService::class)->submit(
            $post,
            [
                'guest_name' => 'Pending Reply',
                'guest_email' => 'reply@example.com',
                'body' => 'Not approved',
                'parent_id' => $parent->id,
            ]
        );

        $result = app(PublicNewsCommentService::class)
            ->paginate($post);

        $this->assertCount(
            0,
            $result->items()[0]->approvedReplies
        );
    }

    public function test_draft_news_comments_are_not_publicly_accessible(): void
    {
        $post = NewsPost::factory()->draft()->create();

        $this->get(
            route('news.comments.index', $post->slug)
        )->assertNotFound();
    }
}
