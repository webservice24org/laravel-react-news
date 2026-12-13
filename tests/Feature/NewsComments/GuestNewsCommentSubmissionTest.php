<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestNewsCommentSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'guest_name' => 'বাংলা পাঠক',
            'guest_email' => 'reader@example.com',
            'body' => 'এটি একটি পরীক্ষামূলক মন্তব্য।',
        ], $overrides);
    }

    public function test_guest_can_submit_comment_for_published_news(): void
    {
        $post = NewsPost::factory()->published()->create();

        $response = $this->postJson(
            route('news.comments.store', $post->slug),
            $this->payload()
        );

        $response->assertCreated()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('news_comments', [
            'news_post_id' => $post->id,
            'guest_name' => 'বাংলা পাঠক',
            'guest_email' => 'reader@example.com',
            'status' => NewsComment::PENDING,
        ]);
    }

    public function test_guest_cannot_submit_empty_comment(): void
    {
        $post = NewsPost::factory()->published()->create();

        $this->postJson(
            route('news.comments.store', $post->slug),
            $this->payload(['body' => ''])
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $this->assertDatabaseCount('news_comments', 0);
    }

    public function test_guest_cannot_comment_on_draft_news(): void
    {
        $post = NewsPost::factory()->draft()->create();

        $this->postJson(
            route('news.comments.store', $post->slug),
            $this->payload()
        )->assertUnprocessable();

        $this->assertDatabaseCount('news_comments', 0);
    }

    public function test_guest_cannot_comment_on_future_news(): void
    {
        $post = NewsPost::factory()->published()->create([
            'scheduled_at' => now()->addDay(),
        ]);

        $this->postJson(
            route('news.comments.store', $post->slug),
            $this->payload()
        )->assertUnprocessable();

        $this->assertDatabaseCount('news_comments', 0);
    }

    public function test_guest_can_reply_to_approved_comment(): void
    {
        $post = NewsPost::factory()->published()->create();
        $moderator = User::factory()->create();

        $service = app(NewsCommentService::class);

        $parent = $service->submit($post, $this->payload());

        $service->moderate(
            $parent,
            NewsComment::APPROVED,
            $moderator
        );

        $this->postJson(
            route('news.comments.store', $post->slug),
            $this->payload([
                'parent_id' => $parent->id,
                'body' => 'এটি একটি উত্তর।',
            ])
        )->assertCreated();

        $this->assertDatabaseHas('news_comments', [
            'news_post_id' => $post->id,
            'parent_id' => $parent->id,
            'status' => NewsComment::PENDING,
        ]);
    }

    public function test_guest_cannot_reply_to_pending_comment(): void
    {
        $post = NewsPost::factory()->published()->create();

        $parent = app(NewsCommentService::class)
            ->submit($post, $this->payload());

        $this->postJson(
            route('news.comments.store', $post->slug),
            $this->payload([
                'parent_id' => $parent->id,
            ])
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['parent_id']);
    }

    public function test_guest_cannot_reply_to_another_news_comment(): void
    {
        $firstPost = NewsPost::factory()->published()->create();
        $secondPost = NewsPost::factory()->published()->create();

        $moderator = User::factory()->create();
        $service = app(NewsCommentService::class);

        $parent = $service->submit(
            $firstPost,
            $this->payload()
        );

        $service->moderate(
            $parent,
            NewsComment::APPROVED,
            $moderator
        );

        $this->postJson(
            route('news.comments.store', $secondPost->slug),
            $this->payload([
                'parent_id' => $parent->id,
            ])
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['parent_id']);
    }

    public function test_unknown_news_returns_not_found(): void
    {
        $this->postJson(
            route('news.comments.store', 'missing-news-post'),
            $this->payload()
        )->assertNotFound();
    }
}
