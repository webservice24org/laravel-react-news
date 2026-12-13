<?php

namespace Tests\Feature\NewsComments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NewsCommentAnalyticsExportTest extends TestCase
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

    private function url(array $params = []): string
    {
        return route(
            'admin.news-comments.analytics.export',
            $params
        );
    }

    public function test_guest_cannot_download(): void
    {
        $this->get($this->url([
            'report' => 'summary',
        ]))->assertRedirect();
    }

    public function test_non_admin_cannot_download(): void
    {
        $this->actingAs(User::factory()->create())
            ->get($this->url([
                'report' => 'summary',
            ]))
            ->assertForbidden();
    }

    public function test_admin_can_download_summary_csv(): void
    {
        $response = $this->actingAs($this->admin())
            ->get($this->url([
                'report' => 'summary',
            ]));

        $response->assertOk();

        $this->assertStringContainsString(
            'text/csv',
            (string) $response->headers->get('Content-Type')
        );

        $this->assertStringContainsString(
            'attachment;',
            (string) $response->headers->get('Content-Disposition')
        );

        $content = $response->streamedContent();

        $this->assertStringStartsWith(
            "\xEF\xBB\xBF",
            $content
        );

        $this->assertStringContainsString(
            'মোট মন্তব্য',
            $content
        );
    }

    public function test_invalid_report_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get($this->url([
                'report' => 'private-comments',
            ]))
            ->assertSessionHasErrors(['report']);
    }

    public function test_missing_report_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get($this->url())
            ->assertSessionHasErrors(['report']);
    }

    public function test_missing_custom_dates_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get($this->url([
                'report' => 'summary',
                'period' => 'custom',
            ]))
            ->assertSessionHasErrors([
                'date_from',
                'date_to',
            ]);
    }

    public function test_invalid_article_filter_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get($this->url([
                'report' => 'articles',
                'news_post_id' => 999999,
            ]))
            ->assertSessionHasErrors(['news_post_id']);
    }

    public function test_invalid_moderator_filter_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get($this->url([
                'report' => 'moderators',
                'moderator_id' => 999999,
            ]))
            ->assertSessionHasErrors(['moderator_id']);
    }

    public function test_comparison_export_contains_expected_headers(): void
    {
        $response = $this->actingAs($this->admin())
            ->get($this->url([
                'report' => 'comparison',
                'period' => '7d',
                'compare' => 1,
            ]));

        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString(
            'পূর্ববর্তী',
            $content
        );

        $this->assertStringContainsString(
            'পরিবর্তন',
            $content
        );
    }
}
