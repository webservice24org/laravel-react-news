<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * @property Collection $news
 * @property Collection $videos
 * @property Collection $gallery
 * @property Collection $podcasts
 */
class HomeSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'content_type',
        'advertisement_id',
        'category_slug',
        'category_id',
        'video_category_id',
        'limit',
        'order',
        'status',
    ];

    /** @return BelongsTo<HomepageLayout, $this> */
    public function homepageLayout(): BelongsTo
    {
        return $this->belongsTo(HomepageLayout::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Advertisement, $this> */
    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(Advertisement::class);
    }

    /** @return BelongsTo<VideoCategory, $this> */
    public function videoCategory(): BelongsTo
    {
        return $this->belongsTo(VideoCategory::class);
    }
}
