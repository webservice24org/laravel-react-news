<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class GuestCommentRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_excessive_guest_submissions_are_rate_limited(): void
    {
        $news = NewsPost::factory()->published()->create();

        $payload = [
            'guest_name' => 'বাংলা পাঠক',
            'guest_email' => 'reader@example.com',
            'body' => 'এটি একটি পরীক্ষামূলক মন্তব্য।',
        ];

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->postJson(
                route('news.comments.store', $news->slug),
                $payload
            )->assertCreated();
        }

        $this->postJson(
            route('news.comments.store', $news->slug),
            $payload
        )->assertStatus(429);
    }

    protected function tearDown(): void
    {
        RateLimiter::clear('minute:127.0.0.1');
        RateLimiter::clear('hour:127.0.0.1');

        parent::tearDown();
    }
}
