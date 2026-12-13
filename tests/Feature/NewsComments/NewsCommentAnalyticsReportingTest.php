<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NewsCommentAnalyticsReportingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Admin', 'web');
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        return $user;
    }

    private function comment(
        NewsPost $news,
        string $body = 'Reporting test comment.'
    ): NewsComment {
        return NewsComment::query()->create([
            'news_post_id' => $news->id,
            'guest_name' => 'Test Reader',
            'guest_email' => 'reader@example.com',
            'body' => $body,
        ]);
    }

    public function test_custom_date_range_is_not_clamped_to_90_days(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.news-comments.analytics', [
                'period' => 'custom',
                'date_from' => '2026-01-01',
                'date_to' => '2026-04-30',
            ]))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->where('analytics.period.days', 120)
                    ->has('analytics.submission_trend', 120)
                    ->has('analytics.moderation_trend', 120)
            );
    }

    public function test_article_filter_scopes_submission_counts(): void
    {
        $admin = $this->admin();

        $firstNews = NewsPost::factory()->published()->create();
        $secondNews = NewsPost::factory()->published()->create();

        $this->comment($firstNews);
        $this->comment($firstNews);
        $this->comment($secondNews);

        $this->actingAs($admin)
            ->get(route('admin.news-comments.analytics', [
                'news_post_id' => $firstNews->id,
            ]))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->where('analytics.statistics.total', 2)
                    ->has('analytics.article_rankings', 1)
                    ->where(
                        'analytics.article_rankings.0.news_post_id',
                        $firstNews->id
                    )
            );
    }

    public function test_moderator_filter_scopes_audit_activity(): void
    {
        $firstAdmin = $this->admin();
        $secondAdmin = $this->admin();

        $news = NewsPost::factory()->published()->create();

        $first = $this->comment($news);
        $second = $this->comment($news);

        $service = app(NewsCommentService::class);

        $service->moderate(
            $first,
            NewsComment::APPROVED,
            $firstAdmin
        );

        $service->moderate(
            $second,
            NewsComment::REJECTED,
            $secondAdmin
        );

        $this->actingAs($firstAdmin)
            ->get(route('admin.news-comments.analytics', [
                'moderator_id' => $firstAdmin->id,
            ]))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->has('analytics.moderator_activity', 1)
                    ->where(
                        'analytics.moderator_activity.0.moderator_id',
                        $firstAdmin->id
                    )
            );
    }

    public function test_comparison_uses_previous_equal_length_period(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.news-comments.analytics', [
                'period' => 'custom',
                'date_from' => '2026-10-01',
                'date_to' => '2026-10-10',
                'compare' => 1,
            ]))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->where(
                        'analytics.comparison.period.from',
                        '2026-09-21'
                    )
                    ->where(
                        'analytics.comparison.period.to',
                        '2026-09-30'
                    )
            );
    }
}
