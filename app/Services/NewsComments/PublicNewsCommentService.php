<?php

namespace App\Services\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PublicNewsCommentService
{
    public function paginate(NewsPost $newsPost, int $perPage = 10): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 30));

        $publicColumns = [
            'id',
            'news_post_id',
            'parent_id',
            'guest_name',
            'body',
            'created_at',
        ];

        return $newsPost->newsComments()
            ->where('status', NewsComment::APPROVED)
            ->where(function ($query): void {
                $query->whereNull('parent_id')
                    ->orWhereHas('parent', function ($parentQuery): void {
                        $parentQuery
                            ->where('status', NewsComment::APPROVED)
                            ->whereNull('parent_id');
                    });
            })
            ->whereNull('parent_id')
            ->select($publicColumns)
            ->with([
                'approvedReplies' => function ($query) use ($publicColumns): void {
                    $query->select($publicColumns);
                },
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'comments_page');
    }
}
