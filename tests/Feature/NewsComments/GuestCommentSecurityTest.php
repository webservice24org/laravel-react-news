<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentService;
use App\Services\NewsComments\PublicNewsCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GuestCommentSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'guest_name' => 'বাংলা পাঠক',
            'guest_email' => 'private-reader@example.com',
            'body' => 'এটি একটি পরীক্ষামূলক মন্তব্য।',
        ], $overrides);
    }

    private function submit(
        NewsPost $news,
        array $overrides = []
    ): NewsComment {
        return app(NewsCommentService::class)->submit(
            $news,
            $this->payload($overrides)
        );
    }

    private function approve(NewsComment $comment): NewsComment
    {
        return app(NewsCommentService::class)->moderate(
            $comment,
            NewsComment::APPROVED,
            User::factory()->create()
        );
    }

    public function test_guest_submission_never_auto_approves(): void
    {
        $news = NewsPost::factory()->published()->create();

        $this->postJson(
            route('news.comments.store', $news->slug),
            $this->payload()
        )->assertCreated();

        $this->assertDatabaseHas('news_comments', [
            'news_post_id' => $news->id,
            'status' => NewsComment::PENDING,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);
    }

    public function test_guest_cannot_override_moderation_fields(): void
    {
        $news = NewsPost::factory()->published()->create();

        $this->postJson(
            route('news.comments.store', $news->slug),
            $this->payload([
                'status' => NewsComment::APPROVED,
                'reviewed_by' => 1,
                'reviewed_at' => now()->toDateTimeString(),
            ])
        )->assertCreated();

        $this->assertDatabaseHas('news_comments', [
            'news_post_id' => $news->id,
            'status' => NewsComment::PENDING,
            'reviewed_by' => null,
        ]);
    }

    public function test_draft_article_is_rejected_by_domain_service(): void
    {
        $news = NewsPost::factory()->draft()->create();

        $this->expectException(ValidationException::class);

        $this->submit($news);
    }

    public function test_future_article_is_rejected_by_domain_service(): void
    {
        $news = NewsPost::factory()->published()->create([
            'scheduled_at' => now()->addDay(),
        ]);

        $this->expectException(ValidationException::class);

        $this->submit($news);
    }

    public function test_nested_replies_are_rejected(): void
    {
        $news = NewsPost::factory()->published()->create();

        $parent = $this->approve($this->submit($news));

        $reply = $this->submit($news, [
            'parent_id' => $parent->id,
        ]);

        $this->approve($reply);

        $this->expectException(ValidationException::class);

        $this->submit($news, [
            'parent_id' => $reply->id,
        ]);
    }

    public function test_cross_article_replies_are_rejected(): void
    {
        $first = NewsPost::factory()->published()->create();
        $second = NewsPost::factory()->published()->create();

        $parent = $this->approve($this->submit($first));

        $this->expectException(ValidationException::class);

        $this->submit($second, [
            'parent_id' => $parent->id,
        ]);
    }

    public function test_hidden_parent_hides_approved_reply(): void
    {
        $news = NewsPost::factory()->published()->create();

        $parent = $this->approve($this->submit($news));

        $reply = $this->submit($news, [
            'parent_id' => $parent->id,
        ]);

        $this->approve($reply);

        app(NewsCommentService::class)->moderate(
            $parent,
            NewsComment::HIDDEN,
            User::factory()->create()
        );

        $comments = app(PublicNewsCommentService::class)
            ->paginate($news);

        $this->assertSame(0, $comments->total());

        $this->assertSame(
            0,
            NewsComment::publiclyVisible()->count()
        );
    }

    public function test_public_comment_query_excludes_guest_email(): void
    {
        $news = NewsPost::factory()->published()->create();

        $this->approve($this->submit($news));

        $comments = app(PublicNewsCommentService::class)
            ->paginate($news);

        $this->assertCount(1, $comments->items());

        $this->assertArrayNotHasKey(
            'guest_email',
            $comments->items()[0]->getAttributes()
        );
    }

    public function test_public_comment_page_does_not_expose_email(): void
    {
        $news = NewsPost::factory()->published()->create();

        $this->approve($this->submit($news));

        $this->get(
            route('news.comments.index', $news->slug)
        )
            ->assertOk()
            ->assertDontSee('private-reader@example.com');
    }

    public function test_guest_comment_html_is_escaped(): void
    {
        $news = NewsPost::factory()->published()->create();

        $comment = $this->submit($news, [
            'guest_name' => '<script>alert(1)</script>',
            'body' => '<img src=x onerror=alert(1)>',
        ]);

        $this->approve($comment);

        $this->get(
            route('news.comments.index', $news->slug)
        )
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_soft_deleted_comments_are_not_public(): void
    {
        $news = NewsPost::factory()->published()->create();

        $comment = $this->approve($this->submit($news));

        $comment->delete();

        $comments = app(PublicNewsCommentService::class)
            ->paginate($news);

        $this->assertSame(0, $comments->total());
    }
}
