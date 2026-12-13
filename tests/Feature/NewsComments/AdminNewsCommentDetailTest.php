<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminNewsCommentDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Admin', 'web');
    }

    private function comment(): NewsComment
    {
        $news = NewsPost::factory()->published()->create();

        return NewsComment::query()->create([
            'news_post_id' => $news->id,
            'guest_name' => 'বাংলা পাঠক',
            'guest_email' => 'reader@example.com',
            'body' => 'এটি একটি পরীক্ষামূলক মন্তব্য।',
        ]);
    }

    public function test_guest_cannot_view_comment_details(): void
    {
        $comment = $this->comment();

        $this->get(
            route('admin.news-comments.show', $comment)
        )->assertRedirect();
    }

    public function test_unauthorized_user_cannot_view_details(): void
    {
        $comment = $this->comment();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.news-comments.show', $comment))
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_comment_details(): void
    {
        $comment = $this->comment();

        $user = User::factory()->create();
        $user->assignRole('Admin');

        $this->actingAs($user)
            ->get(route('admin.news-comments.show', $comment))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->component('Admin/NewsComments/Show')
                    ->where('comment.id', $comment->id)
                    ->where('comment.guest_name', 'বাংলা পাঠক')
                    ->where(
                        'comment.guest_email',
                        'reader@example.com'
                    )
                    ->where(
                        'comment.news.id',
                        $comment->news_post_id
                    )
                    ->has('comment.replies', 0)
            );
    }

    public function test_parent_and_replies_are_included(): void
    {
        $parent = $this->comment();

        $reply = NewsComment::query()->create([
            'news_post_id' => $parent->news_post_id,
            'parent_id' => $parent->id,
            'guest_name' => 'Reply Reader',
            'guest_email' => 'reply@example.com',
            'body' => 'Reply body.',
        ]);

        $user = User::factory()->create();
        $user->assignRole('Admin');

        $this->actingAs($user)
            ->get(route('admin.news-comments.show', $parent))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->has('comment.replies', 1)
                    ->where('comment.replies.0.id', $reply->id)
            );

        $this->actingAs($user)
            ->get(route('admin.news-comments.show', $reply))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->where('comment.parent.id', $parent->id)
            );
    }
}
