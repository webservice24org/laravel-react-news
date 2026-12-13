<?php

namespace App\Services\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class AdminNewsCommentDetailService
{
    /**
     * @return array<string, mixed>
     */
    public function detail(NewsComment $comment): array
    {
        $comment->load([
            'newsPost',
            'parent.reviewer:id,name',
            'reviewer:id,name',
            'replies' => function (HasMany $query): void {
                $query
                    ->with('reviewer:id,name')
                    ->orderBy('created_at')
                    ->orderBy('id');
            },
        ]);

        /** @var User|null $reviewer */
        $reviewer = $comment->reviewer;

        /** @var NewsPost|null $newsPost */
        $newsPost = $comment->newsPost;

        /** @var NewsComment|null $parent */
        $parent = $comment->parent;

        /** @var Collection<int, NewsComment> $replies */
        $replies = $comment->replies;

        return [
            'id' => $comment->id,
            'guest_name' => $comment->guest_name,
            'guest_email' => $comment->guest_email,
            'body' => $comment->body,
            'status' => $comment->status,
            'created_at' => $this->date($comment->created_at),
            'reviewed_at' => $this->date($comment->reviewed_at),
            'reviewer_name' => $reviewer?->name,

            'news' => $newsPost ? [
                'id' => $newsPost->id,
                'title' => $newsPost->news_title,
                'slug' => $newsPost->slug,
                'status' => $newsPost->status,
                'scheduled_at' => $this->date(
                    $newsPost->scheduled_at
                ),
            ] : null,

            'parent' => $parent ? [
                'id' => $parent->id,
                'guest_name' => $parent->guest_name,
                'body' => $parent->body,
                'status' => $parent->status,
                'created_at' => $this->date(
                    $parent->created_at
                ),
            ] : null,

            'replies' => $this->formatReplies($replies),
        ];
    }

    /**
     * @param  Collection<int, NewsComment>  $replies
     * @return array<int, array<string, mixed>>
     */
    private function formatReplies(
        Collection $replies
    ): array {
        $result = [];

        foreach ($replies as $reply) {
            /** @var User|null $reviewer */
            $reviewer = $reply->reviewer;

            $result[] = [
                'id' => $reply->id,
                'guest_name' => $reply->guest_name,
                'body' => $reply->body,
                'status' => $reply->status,
                'created_at' => $this->date($reply->created_at),
                'reviewed_at' => $this->date($reply->reviewed_at),
                'reviewer_name' => $reviewer?->name,
            ];
        }

        return $result;
    }

    private function date(
        Carbon|\DateTimeInterface|string|null $value
    ): ?string {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value)->toIso8601String();
    }
}
