<?php

namespace App\Services\NewsComments;

use App\Models\NewsComment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BulkNewsCommentModerationService
{
    public function __construct(
        private readonly NewsCommentService $commentService
    ) {}

    /**
     * @param  array<int, int>  $commentIds
     */
    public function moderate(
        array $commentIds,
        string $status,
        User $moderator
    ): int {
        return DB::transaction(function () use ($commentIds, $status, $moderator): int {
            $comments = NewsComment::query()
                ->whereIn('id', $commentIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($comments->count() !== count($commentIds)) {
                throw ValidationException::withMessages([
                    'comment_ids' => 'নির্বাচিত সব মন্তব্য পাওয়া যায়নি।',
                ]);
            }

            /*
             * Parent comments are processed before replies.
             * This allows a pending parent and its pending reply
             * to be approved together.
             */
            if ($status === NewsComment::APPROVED) {
                $comments = $comments
                    ->sortBy(
                        fn (NewsComment $comment): int => $comment->parent_id === null ? 0 : 1
                    );
            }

            foreach ($comments as $comment) {
                $this->commentService->moderate(
                    $comment,
                    $status,
                    $moderator
                );
            }

            return $comments->count();
        }, 3);
    }
}
