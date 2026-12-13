<?php

namespace App\Services\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsCommentModerationAudit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NewsCommentAuditHistoryService
{
    /**
     * Return moderation history for a comment.
     *
     * @return LengthAwarePaginator<int, NewsCommentModerationAudit>
     */
    public function paginate(
        NewsComment $comment,
        int $perPage = 15
    ): LengthAwarePaginator {
        return NewsCommentModerationAudit::query()
            ->where('news_comment_id', $comment->getKey())
            ->with('moderator:id,name')
            ->orderByDesc('id')
            ->paginate(
                perPage: min(max($perPage, 1), 100),
                pageName: 'audit_page'
            );
    }
}
