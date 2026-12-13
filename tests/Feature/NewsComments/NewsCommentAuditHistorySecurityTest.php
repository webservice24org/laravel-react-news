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

class NewsCommentAuditHistorySecurityTest extends TestCase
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

    private function comment(): NewsComment
    {
        $news = NewsPost::factory()
            ->published()
            ->create();

        return NewsComment::query()->create([
            'news_post_id' => $news->id,
            'guest_name' => 'Test Reader',
            'guest_email' => 'reader@example.com',
            'body' => 'Audit history security test.',
        ]);
    }

    private function approve(
        NewsComment $comment,
        User $admin
    ): void {
        app(NewsCommentService::class)->moderate(
            $comment,
            NewsComment::APPROVED,
            $admin
        );
    }

    public function test_guest_cannot_view_audit_history(): void
    {
        $comment = $this->comment();

        $this->get(
            route('admin.news-comments.show', $comment)
        )->assertRedirect();
    }

    public function test_non_admin_cannot_view_audit_history(): void
    {
        $comment = $this->comment();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.news-comments.show', $comment))
            ->assertForbidden();
    }

    public function test_admin_can_view_comment_audit_history(): void
    {
        $comment = $this->comment();
        $admin = $this->admin();

        $this->approve($comment, $admin);

        $this->actingAs($admin)
            ->get(route('admin.news-comments.show', $comment))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->component('Admin/NewsComments/Show')
                    ->where('comment.id', $comment->id)
                    ->has('auditHistory.data', 1)
                    ->where(
                        'auditHistory.data.0.new_status',
                        NewsComment::APPROVED
                    )
                    ->where(
                        'auditHistory.data.0.moderator.id',
                        $admin->id
                    )
            );
    }

    public function test_audit_history_is_scoped_to_requested_comment(): void
    {
        $first = $this->comment();
        $second = $this->comment();
        $admin = $this->admin();

        $this->approve($first, $admin);
        $this->approve($second, $admin);

        $firstAudit = NewsCommentModerationAudit::query()
            ->where('news_comment_id', $first->id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.news-comments.show', $first))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->has('auditHistory.data', 1)
                    ->where(
                        'auditHistory.data.0.id',
                        $firstAudit->id
                    )
            );
    }

    public function test_audit_history_is_paginated(): void
    {
        $comment = $this->comment();
        $admin = $this->admin();
        $service = app(NewsCommentService::class);

        /*
         * Create 18 real status transitions.
         */
        for ($i = 0; $i < 9; $i++) {
            $service->moderate(
                $comment,
                NewsComment::APPROVED,
                $admin
            );

            $service->moderate(
                $comment,
                NewsComment::HIDDEN,
                $admin
            );
        }

        $this->assertSame(
            18,
            NewsCommentModerationAudit::query()
                ->where('news_comment_id', $comment->id)
                ->count()
        );

        $this->actingAs($admin)
            ->get(route('admin.news-comments.show', [
                'newsComment' => $comment->id,
                'audit_page' => 1,
            ]))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->has('auditHistory.data', 15)
                    ->where('auditHistory.total', 18)
                    ->where('auditHistory.current_page', 1)
                    ->where('auditHistory.last_page', 2)
            );

        $this->actingAs($admin)
            ->get(route('admin.news-comments.show', [
                'newsComment' => $comment->id,
                'audit_page' => 2,
            ]))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->has('auditHistory.data', 3)
                    ->where('auditHistory.current_page', 2)
            );
    }

    public function test_viewing_history_does_not_modify_audits(): void
    {
        $comment = $this->comment();
        $admin = $this->admin();

        $this->approve($comment, $admin);

        $before = NewsCommentModerationAudit::query()
            ->where('news_comment_id', $comment->id)
            ->count();

        $this->actingAs($admin)
            ->get(route('admin.news-comments.show', $comment))
            ->assertOk();

        $after = NewsCommentModerationAudit::query()
            ->where('news_comment_id', $comment->id)
            ->count();

        $this->assertSame($before, $after);
        $this->assertSame(
            NewsComment::APPROVED,
            $comment->fresh()->status
        );
    }

    public function test_invalid_audit_page_does_not_expose_other_comments(): void
    {
        $first = $this->comment();
        $second = $this->comment();
        $admin = $this->admin();

        $this->approve($first, $admin);
        $this->approve($second, $admin);

        $this->actingAs($admin)
            ->get(route('admin.news-comments.show', [
                'newsComment' => $first->id,
                'audit_page' => 9999,
            ]))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->where('comment.id', $first->id)
                    ->has('auditHistory.data', 0)
            );
    }
}
