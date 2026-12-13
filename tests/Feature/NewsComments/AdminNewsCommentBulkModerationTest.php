<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminNewsCommentBulkModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Admin', 'web');
    }

    private function moderator(): User
    {
        $user = User::factory()->create();

        $user->assignRole('Admin');

        return $user;
    }

    private function comment(
        ?NewsPost $news = null,
        ?int $parentId = null
    ): NewsComment {
        $news ??= NewsPost::factory()->published()->create();

        return NewsComment::query()->create([
            'news_post_id' => $news->id,
            'parent_id' => $parentId,
            'guest_name' => 'Test Reader',
            'guest_email' => 'reader@example.com',
            'body' => 'Bulk moderation test comment.',
        ]);
    }

    public function test_guest_cannot_bulk_moderate(): void
    {
        $comment = $this->comment();

        $this->patch(
            route('admin.news-comments.bulk-update'),
            [
                'comment_ids' => [$comment->id],
                'status' => 'approved',
            ]
        )->assertRedirect();

        $this->assertSame(
            NewsComment::PENDING,
            $comment->fresh()->status
        );
    }

    public function test_unauthorized_user_is_forbidden(): void
    {
        $comment = $this->comment();

        $this->actingAs(User::factory()->create())
            ->patch(
                route('admin.news-comments.bulk-update'),
                [
                    'comment_ids' => [$comment->id],
                    'status' => 'approved',
                ]
            )
            ->assertForbidden();
    }

    public function test_moderator_can_bulk_approve_comments(): void
    {
        $first = $this->comment();
        $second = $this->comment();
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->patch(
                route('admin.news-comments.bulk-update'),
                [
                    'comment_ids' => [
                        $first->id,
                        $second->id,
                    ],
                    'status' => 'approved',
                ]
            )
            ->assertRedirect();

        foreach ([$first, $second] as $comment) {
            $this->assertDatabaseHas('news_comments', [
                'id' => $comment->id,
                'status' => NewsComment::APPROVED,
                'reviewed_by' => $moderator->id,
            ]);
        }
    }

    public function test_bulk_approval_rolls_back_on_invalid_reply(): void
    {
        $news = NewsPost::factory()->published()->create();

        $valid = $this->comment($news);
        $pendingParent = $this->comment($news);
        $reply = $this->comment($news, $pendingParent->id);

        $this->actingAs($this->moderator())
            ->patch(
                route('admin.news-comments.bulk-update'),
                [
                    'comment_ids' => [
                        $valid->id,
                        $reply->id,
                    ],
                    'status' => 'approved',
                ]
            )
            ->assertSessionHasErrors();

        $this->assertSame(
            NewsComment::PENDING,
            $valid->fresh()->status
        );

        $this->assertSame(
            NewsComment::PENDING,
            $reply->fresh()->status
        );
    }

    public function test_parent_and_reply_can_be_approved_together(): void
    {
        $news = NewsPost::factory()->published()->create();

        $parent = $this->comment($news);
        $reply = $this->comment($news, $parent->id);

        $this->actingAs($this->moderator())
            ->patch(
                route('admin.news-comments.bulk-update'),
                [
                    'comment_ids' => [
                        $reply->id,
                        $parent->id,
                    ],
                    'status' => 'approved',
                ]
            )
            ->assertRedirect();

        $this->assertSame(
            NewsComment::APPROVED,
            $parent->fresh()->status
        );

        $this->assertSame(
            NewsComment::APPROVED,
            $reply->fresh()->status
        );
    }

    public function test_duplicate_ids_are_rejected(): void
    {
        $comment = $this->comment();

        $this->actingAs($this->moderator())
            ->patch(
                route('admin.news-comments.bulk-update'),
                [
                    'comment_ids' => [
                        $comment->id,
                        $comment->id,
                    ],
                    'status' => 'approved',
                ]
            )
            ->assertSessionHasErrors();
    }

    public function test_pending_status_is_not_allowed(): void
    {
        $comment = $this->comment();

        $this->actingAs($this->moderator())
            ->patch(
                route('admin.news-comments.bulk-update'),
                [
                    'comment_ids' => [$comment->id],
                    'status' => 'pending',
                ]
            )
            ->assertSessionHasErrors(['status']);
    }
}
