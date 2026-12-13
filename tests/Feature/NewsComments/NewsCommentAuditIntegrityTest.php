<?php

namespace Tests\Feature\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsCommentModerationAudit;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NewsCommentAuditIntegrityTest extends TestCase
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
            'body' => 'Audit integrity test comment.',
        ]);
    }

    public function test_individual_approval_creates_one_audit(): void
    {
        $comment = $this->comment();
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->patch(route('admin.news-comments.update', $comment), [
                'status' => NewsComment::APPROVED,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('news_comment_moderation_audits', [
            'news_comment_id' => $comment->id,
            'previous_status' => NewsComment::PENDING,
            'new_status' => NewsComment::APPROVED,
        ]);

        $this->assertSame(
            1,
            NewsCommentModerationAudit::query()
                ->where('news_comment_id', $comment->id)
                ->count()
        );
    }

    public function test_repeated_status_does_not_duplicate_audit(): void
    {
        $comment = $this->comment();
        $moderator = $this->moderator();

        $service = app(NewsCommentService::class);

        $service->moderate(
            $comment,
            NewsComment::APPROVED,
            $moderator
        );

        $service->moderate(
            $comment,
            NewsComment::APPROVED,
            $moderator
        );

        $this->assertSame(
            1,
            NewsCommentModerationAudit::query()
                ->where('news_comment_id', $comment->id)
                ->count()
        );
    }

    public function test_bulk_approval_creates_audit_for_each_comment(): void
    {
        $first = $this->comment();
        $second = $this->comment();

        $this->actingAs($this->moderator())
            ->patch(route('admin.news-comments.bulk-update'), [
                'comment_ids' => [$first->id, $second->id],
                'status' => NewsComment::APPROVED,
            ])
            ->assertRedirect();

        foreach ([$first, $second] as $comment) {
            $this->assertSame(
                1,
                NewsCommentModerationAudit::query()
                    ->where('news_comment_id', $comment->id)
                    ->where('new_status', NewsComment::APPROVED)
                    ->count()
            );
        }
    }

    public function test_invalid_bulk_approval_rolls_back_audits(): void
    {
        $news = NewsPost::factory()->published()->create();

        $valid = $this->comment($news);
        $parent = $this->comment($news);
        $reply = $this->comment($news, $parent->id);

        $this->actingAs($this->moderator())
            ->patch(route('admin.news-comments.bulk-update'), [
                'comment_ids' => [$valid->id, $reply->id],
                'status' => NewsComment::APPROVED,
            ])
            ->assertSessionHasErrors();

        $this->assertSame(
            NewsComment::PENDING,
            $valid->fresh()->status
        );

        $this->assertSame(
            NewsComment::PENDING,
            $reply->fresh()->status
        );

        $this->assertSame(
            0,
            NewsCommentModerationAudit::query()
                ->whereIn('news_comment_id', [
                    $valid->id,
                    $reply->id,
                ])
                ->count()
        );
    }

    public function test_hiding_parent_audits_approved_reply(): void
    {
        $news = NewsPost::factory()->published()->create();

        $parent = $this->comment($news);
        $reply = $this->comment($news, $parent->id);
        $moderator = $this->moderator();

        $service = app(NewsCommentService::class);

        $service->moderate($parent, NewsComment::APPROVED, $moderator);
        $service->moderate($reply, NewsComment::APPROVED, $moderator);

        $service->moderate($parent, NewsComment::HIDDEN, $moderator);

        $this->assertSame(
            NewsComment::HIDDEN,
            $reply->fresh()->status
        );

        $this->assertDatabaseHas('news_comment_moderation_audits', [
            'news_comment_id' => $reply->id,
            'previous_status' => NewsComment::APPROVED,
            'new_status' => NewsComment::HIDDEN,
        ]);
    }

    public function test_rejecting_parent_audits_approved_reply(): void
    {
        $news = NewsPost::factory()->published()->create();

        $parent = $this->comment($news);
        $reply = $this->comment($news, $parent->id);
        $moderator = $this->moderator();

        $service = app(NewsCommentService::class);

        $service->moderate($parent, NewsComment::APPROVED, $moderator);
        $service->moderate($reply, NewsComment::APPROVED, $moderator);

        $service->moderate($parent, NewsComment::REJECTED, $moderator);

        $this->assertSame(
            NewsComment::REJECTED,
            $reply->fresh()->status
        );

        $this->assertDatabaseHas('news_comment_moderation_audits', [
            'news_comment_id' => $reply->id,
            'previous_status' => NewsComment::APPROVED,
            'new_status' => NewsComment::REJECTED,
        ]);
    }
}
