<?php

namespace App\Services\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsCommentModerationAudit;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NewsCommentService
{
    /**
     * The HTTP Form Request validates guest input before calling this service.
     * Other callers must supply validated guest_name, guest_email and body.
     *
     * @param  array{guest_name: string, guest_email: string, body: string, parent_id?: int|string|null}  $data
     */
    public function submit(NewsPost $newsPost, array $data): NewsComment
    {
        return DB::transaction(function () use ($newsPost, $data): NewsComment {
            if (
                $newsPost->status !== 'published' ||
                ($newsPost->scheduled_at !== null && Carbon::parse($newsPost->scheduled_at)->isFuture())
            ) {
                throw ValidationException::withMessages([
                    'news' => 'এই সংবাদে মন্তব্য করা যাচ্ছে না।',
                ]);
            }

            $parentId = $data['parent_id'] ?? null;
            if ($parentId === '') {
                $parentId = null;
            }

            if ($parentId !== null) {
                $parent = NewsComment::query()->lockForUpdate()->find($parentId);

                if (
                    $parent === null ||
                    $parent->news_post_id !== $newsPost->getKey() ||
                    $parent->parent_id !== null ||
                    $parent->status !== NewsComment::APPROVED
                ) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'এই মন্তব্যের উত্তর দেওয়া যাচ্ছে না।',
                    ]);
                }
            }

            $comment = new NewsComment([
                'guest_name' => trim($data['guest_name']),
                'guest_email' => mb_strtolower(trim($data['guest_email'])),
                'body' => trim($data['body']),
                'parent_id' => $parentId,
            ]);

            $comment->newsPost()->associate($newsPost);
            $comment->status = NewsComment::PENDING;
            $comment->save();

            return $comment;
        });
    }

    /**
     * Authorization must be enforced by the calling admin controller/policy.
     */
    public function moderate(
        NewsComment $comment,
        string $status,
        User $moderator,
        string $source = 'individual'
    ): NewsComment {
        if (
            ! in_array($status, [
                NewsComment::APPROVED,
                NewsComment::REJECTED,
                NewsComment::HIDDEN,
            ], true)
        ) {
            throw ValidationException::withMessages([
                'status' => 'Invalid moderation status.',
            ]);
        }

        if (
            ! in_array($source, [
                'individual',
                'bulk',
            ], true)
        ) {
            throw ValidationException::withMessages([
                'source' => 'Invalid moderation source.',
            ]);
        }

        return DB::transaction(function () use ($comment, $status, $moderator, $source): NewsComment {
            $article = NewsPost::query()
                ->whereKey($comment->news_post_id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked = NewsComment::query()
                ->where('news_post_id', $article->getKey())
                ->lockForUpdate()
                ->findOrFail($comment->getKey());

            if (
                $status === NewsComment::APPROVED &&
                $locked->parent_id !== null
            ) {
                $parent = NewsComment::query()
                    ->whereKey($locked->parent_id)
                    ->lockForUpdate()
                    ->first();

                if (
                    $parent === null ||
                    $parent->status !== NewsComment::APPROVED
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'Approve the parent comment first.',
                    ]);
                }
            }

            $this->recordStatusChange(
                $locked,
                $status,
                $moderator,
                $source
            );

            if (
                $locked->parent_id === null &&
                in_array($status, [
                    NewsComment::REJECTED,
                    NewsComment::HIDDEN,
                ], true)
            ) {
                $replies = NewsComment::query()
                    ->where('parent_id', $locked->getKey())
                    ->where('status', NewsComment::APPROVED)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($replies as $reply) {
                    $this->recordStatusChange(
                        $reply,
                        $status,
                        $moderator,
                        'cascade'
                    );
                }
            }

            return $locked->refresh();
        }, 3);
    }

    private function recordStatusChange(
        NewsComment $comment,
        string $status,
        User $moderator,
        string $source
    ): void {
        $previousStatus = $comment->status;

        // Avoid duplicate audit records for unchanged statuses.
        if ($previousStatus === $status) {
            return;
        }

        $comment->status = $status;
        $comment->reviewed_by = $moderator->getKey();
        $comment->reviewed_at = now();
        $comment->save();

        NewsCommentModerationAudit::query()->create([
            'news_comment_id' => $comment->getKey(),
            'moderator_id' => $moderator->getKey(),
            'previous_status' => $previousStatus,
            'new_status' => $status,
            'source' => $source,
        ]);
    }
}
