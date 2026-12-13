<?php

namespace App\Models;

use App\Services\NewsComments\NewsCommentAnalyticsCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NewsComment extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::created(function (self $comment): void {
            app(NewsCommentAnalyticsCache::class)
                ->invalidateAfterCommit();
        });

        static::updated(function (self $comment): void {
            if (
                $comment->wasChanged([
                    'status',
                    'reviewed_by',
                    'reviewed_at',
                    'news_post_id',
                    'parent_id',
                    'created_at',
                    'deleted_at',
                ])
            ) {
                app(NewsCommentAnalyticsCache::class)
                    ->invalidateAfterCommit();
            }
        });

        static::deleted(function (self $comment): void {
            app(NewsCommentAnalyticsCache::class)
                ->invalidateAfterCommit();
        });

        static::restored(function (self $comment): void {
            app(NewsCommentAnalyticsCache::class)
                ->invalidateAfterCommit();
        });

        static::forceDeleted(function (self $comment): void {
            app(NewsCommentAnalyticsCache::class)
                ->invalidateAfterCommit();
        });
    }

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const HIDDEN = 'hidden';

    protected $fillable = [
        'news_post_id',
        'parent_id',
        'guest_name',
        'guest_email',
        'body',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function newsPost(): BelongsTo
    {
        return $this->belongsTo(NewsPost::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function approvedReplies(): HasMany
    {
        return $this->replies()
            ->where('status', self::APPROVED)
            ->where(function ($query): void {
                $query->whereNull('parent_id')
                    ->orWhereHas('parent', function ($parentQuery): void {
                        $parentQuery
                            ->where('status', self::APPROVED)
                            ->whereNull('parent_id');
                    });
            })
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('status', self::APPROVED)
            ->where(function (Builder $query): void {
                $query->whereNull('parent_id')
                    ->orWhereHas('parent', function (Builder $parentQuery): void {
                        $parentQuery
                            ->where('status', self::APPROVED)
                            ->whereNull('parent_id');
                    });
            });
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::APPROVED);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::PENDING);
    }
}
