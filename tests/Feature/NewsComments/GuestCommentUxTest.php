<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestCommentUxTest extends TestCase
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

    public function test_json_submission_returns_created(): void
    {
        $news = NewsPost::factory()->published()->create();

        $this->postJson(
            route('news.comments.store', $news->slug),
            $this->payload()
        )
            ->assertCreated()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('news_comments', [
            'news_post_id' => $news->id,
            'status' => NewsComment::PENDING,
        ]);
    }

    public function test_html_submission_redirects_to_article_comments(): void
    {
        $news = NewsPost::factory()->published()->create();

        $response = $this->post(
            route('news.comments.store', $news->slug),
            $this->payload()
        );

        $response->assertRedirect(
            route('news.show', $news->slug).'#news-comments'
        );

        $response->assertSessionHas('comment_success');

        $this->assertDatabaseCount('news_comments', 1);
    }

    public function test_invalid_html_submission_preserves_input(): void
    {
        $news = NewsPost::factory()->published()->create();

        $this->from(route('news.show', $news->slug))
            ->post(
                route('news.comments.store', $news->slug),
                $this->payload(['body' => ''])
            )
            ->assertSessionHasErrors(['body'])
            ->assertSessionHasInput('guest_name', 'বাংলা পাঠক');

        $this->assertDatabaseCount('news_comments', 0);
    }

    public function test_invalid_json_submission_returns_field_errors(): void
    {
        $news = NewsPost::factory()->published()->create();

        $this->postJson(
            route('news.comments.store', $news->slug),
            $this->payload([
                'guest_email' => 'invalid-email',
            ])
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['guest_email']);

        $this->assertDatabaseCount('news_comments', 0);
    }
}
