<?php

namespace Tests\Feature\NewsComments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NewsCommentAnalyticsFilterTest extends TestCase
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

    public function test_guest_cannot_access_analytics(): void
    {
        $this->get(
            route('admin.news-comments.analytics')
        )->assertRedirect();
    }

    public function test_non_admin_cannot_access_analytics(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.news-comments.analytics'))
            ->assertForbidden();
    }

    public function test_admin_can_access_default_period(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics'))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->component('Admin/NewsComments/Analytics')
                    ->where('filters.period', '30d')
                    ->where('filters.days', 30)
            );
    }

    public function test_legacy_days_filter_remains_supported(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'days' => 7,
            ]))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->where('filters.period', '7d')
                    ->where('filters.days', 7)
            );
    }

    public function test_custom_date_range_is_accepted(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'period' => 'custom',
                'date_from' => '2026-10-01',
                'date_to' => '2026-10-15',
                'compare' => 1,
            ]))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->where('filters.period', 'custom')
                    ->where('filters.days', 15)
                    ->where('filters.compare', true)
            );
    }

    public function test_invalid_period_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.news-comments.analytics', [
                'period' => '500d',
            ]))
            ->assertSessionHasErrors(['period']);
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

    public function test_custom_range_over_limit_is_rejected(): void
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
}
