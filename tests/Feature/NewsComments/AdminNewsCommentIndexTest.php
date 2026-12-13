<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminNewsCommentIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Admin', 'web');
    }

    public function test_guest_cannot_access_admin_comments(): void
    {
        $this->get(route('admin.news-comments.index'))
            ->assertRedirect();
    }

    public function test_user_without_admin_role_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.news-comments.index'))
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_pending_comments(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        $news = NewsPost::factory()->published()->create();

        NewsComment::query()->create([
            'news_post_id' => $news->id,
            'guest_name' => 'Test Reader',
            'guest_email' => 'reader@example.com',
            'body' => 'Test comment body',
        ]);

        $this->actingAs($user)
            ->get(route('admin.news-comments.index'))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->component('Admin/NewsComments/Index')
                    ->has('comments.data', 1)
                    ->where('comments.data.0.guest_name', 'Test Reader')
            );
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        $this->actingAs($user)
            ->get(route('admin.news-comments.index', [
                'status' => 'invalid',
            ]))
            ->assertSessionHasErrors(['status']);
    }
}
