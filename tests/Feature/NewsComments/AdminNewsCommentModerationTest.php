<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminNewsCommentModerationTest extends TestCase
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

        return app(NewsCommentService::class)->submit($news, [
            'guest_name' => 'Test Reader',
            'guest_email' => 'reader@example.com',
            'body' => 'Test moderation comment.',
        ]);
    }

    private function moderator(): User
    {
        $user = User::factory()->create();

        $user->assignRole('Admin');

        return $user;
    }

    public function test_guest_cannot_moderate_comment(): void
    {
        $comment = $this->comment();

        $this->patch(
            route('admin.news-comments.update', $comment),
            ['status' => NewsComment::APPROVED]
        )->assertRedirect();

        $this->assertSame(
            NewsComment::PENDING,
            $comment->fresh()->status
        );
    }

    public function test_user_without_admin_role_cannot_moderate(): void
    {
        $comment = $this->comment();

        $this->actingAs(User::factory()->create())
            ->patch(
                route('admin.news-comments.update', $comment),
                ['status' => NewsComment::APPROVED]
            )
            ->assertForbidden();
    }

    public function test_moderator_can_approve_pending_comment(): void
    {
        $comment = $this->comment();
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->patch(
                route('admin.news-comments.update', $comment),
                ['status' => NewsComment::APPROVED]
            )
            ->assertRedirect();

        $this->assertDatabaseHas('news_comments', [
            'id' => $comment->id,
            'status' => NewsComment::APPROVED,
            'reviewed_by' => $moderator->id,
        ]);

        $this->assertNotNull(
            $comment->fresh()->reviewed_at
        );
    }

    public function test_moderator_can_reject_comment(): void
    {
        $comment = $this->comment();

        $this->actingAs($this->moderator())
            ->patch(
                route('admin.news-comments.update', $comment),
                ['status' => NewsComment::REJECTED]
            )
            ->assertRedirect();

        $this->assertSame(
            NewsComment::REJECTED,
            $comment->fresh()->status
        );
    }

    public function test_moderator_can_hide_approved_comment(): void
    {
        $comment = $this->comment();
        $moderator = $this->moderator();

        app(NewsCommentService::class)->moderate(
            $comment,
            NewsComment::APPROVED,
            $moderator
        );

        $this->actingAs($moderator)
            ->patch(
                route('admin.news-comments.update', $comment),
                ['status' => NewsComment::HIDDEN]
            )
            ->assertRedirect();

        $this->assertSame(
            NewsComment::HIDDEN,
            $comment->fresh()->status
        );
    }

    public function test_invalid_moderation_status_is_rejected(): void
    {
        $comment = $this->comment();

        $this->actingAs($this->moderator())
            ->patch(
                route('admin.news-comments.update', $comment),
                ['status' => 'pending']
            )
            ->assertSessionHasErrors(['status']);

        $this->assertSame(
            NewsComment::PENDING,
            $comment->fresh()->status
        );
    }

    public function test_reply_cannot_be_approved_before_parent(): void
    {
        $news = NewsPost::factory()->published()->create();

        $parent = app(NewsCommentService::class)->submit($news, [
            'guest_name' => 'Parent',
            'guest_email' => 'parent@example.com',
            'body' => 'Parent comment.',
        ]);

        $reply = NewsComment::query()->create([
            'news_post_id' => $news->id,
            'parent_id' => $parent->id,
            'guest_name' => 'Reply',
            'guest_email' => 'reply@example.com',
            'body' => 'Reply comment.',
        ]);

        $this->actingAs($this->moderator())
            ->patch(
                route('admin.news-comments.update', $reply),
                ['status' => NewsComment::APPROVED]
            )
            ->assertSessionHasErrors(['status']);

        $this->assertSame(
            NewsComment::PENDING,
            $reply->fresh()->status
        );
    }
}
