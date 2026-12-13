<?php

namespace App\Models;

use App\Services\NewsComments\NewsCommentAnalyticsCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsCommentModerationAudit extends Model
{
    protected static function booted(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function (): void {
                app(NewsCommentAnalyticsCache::class)
                    ->invalidateAfterCommit();
            });
        }
    }

    protected $fillable = [
        'news_comment_id',
        'moderator_id',
        'previous_status',
        'new_status',
        'source',
    ];

    public function comment(): BelongsTo
    {
        return $this->belongsTo(
            NewsComment::class,
            'news_comment_id'
        );
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'moderator_id'
        );
    }
}
