<?php

namespace Tests\Feature\NewsComments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NewsCommentAdvancedAnalyticsSecurityTest extends TestCase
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

    public function test_guest_cannot_access_reporting(): void
    {
        $this->get(
            route('admin.news-comments.analytics')
        )->assertRedirect();
    }

    public function test_non_admin_cannot_access_reporting(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.news-comments.analytics'))
            ->assertForbidden();
    }

    public function test_admin_can_access_reporting(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics'))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->component('Admin/NewsComments/Analytics')
                    ->has('analytics')
                    ->has('filters')
                    ->has('filterOptions')
            );
    }

    public function test_invalid_period_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'period' => '999d',
            ]))
            ->assertSessionHasErrors(['period']);
    }

    public function test_missing_custom_dates_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'period' => 'custom',
            ]))
            ->assertSessionHasErrors([
                'date_from',
                'date_to',
            ]);
    }

    public function test_reversed_custom_dates_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'period' => 'custom',
                'date_from' => '2026-10-20',
                'date_to' => '2026-10-01',
            ]))
            ->assertSessionHasErrors(['date_to']);
    }

    public function test_excessive_date_range_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'period' => 'custom',
                'date_from' => '2025-01-01',
                'date_to' => '2026-10-01',
            ]))
            ->assertSessionHasErrors(['date_to']);
    }

    public function test_invalid_moderator_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'moderator_id' => 999999,
            ]))
            ->assertSessionHasErrors(['moderator_id']);
    }

    public function test_invalid_article_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'news_post_id' => 999999,
            ]))
            ->assertSessionHasErrors(['news_post_id']);
    }

    public function test_conflicting_period_and_days_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'period' => '7d',
                'days' => 90,
            ]))
            ->assertSessionHasErrors(['days']);
    }

    public function test_invalid_comparison_value_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'compare' => 'invalid',
            ]))
            ->assertSessionHasErrors(['compare']);
    }
}
