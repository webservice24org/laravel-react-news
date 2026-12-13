<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RyanChandler\Comments\Concerns\HasComments;

class NewsPost extends Model
{
    use HasComments;
    use HasFactory;

    protected $fillable = [
        'top_title',
        'news_title',
        'hanger_title',
        'slug',
        'news_description',
        'user_id',
        'news_thumbnail',
        'thumbnail_caption',
        'meta_title',
        'meta_description',
        'is_lead',
        'is_sub_lead',
        'view_count',
        'status',
        'is_active',
        'scheduled_at',
        'published_at',
    ];

    protected $casts = [
        'is_lead' => 'boolean',
        'is_sub_lead' => 'boolean',
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected static function booted()
    {
        static::creating(function ($post) {
            if (empty($post->slug)) {
                $post->slug = Str::slug($post->news_title);
            }
        });

        static::deleting(function ($post) {
            if ($post->news_thumbnail && Storage::disk('public')->exists($post->news_thumbnail)) {
                Storage::disk('public')->delete($post->news_thumbnail);
            }
        });

    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_news_post', 'news_post_id', 'category_id');
    }

    /** @return BelongsToMany<SubCategory, $this> */
    public function subCategories(): BelongsToMany
    {
        // pivot column is sub_category_id ✅ matches your migration
        return $this->belongsToMany(SubCategory::class, 'subcategory_news_post', 'news_post_id', 'sub_category_id');
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'tag_news_post', 'news_post_id', 'tag_id');
    }

    // ✅ Location pivots (explicit keys)
    public function divisions()
    {
        return $this->belongsToMany(Division::class, 'division_news_post', 'news_post_id', 'division_id');
    }

    public function districts()
    {
        return $this->belongsToMany(District::class, 'district_news_post', 'news_post_id', 'district_id');
    }

    public function upazilas()
    {
        return $this->belongsToMany(Upazila::class, 'upazila_news_post', 'news_post_id', 'upazila_id');
    }

    public function unions()
    {
        return $this->belongsToMany(Union::class, 'union_news_post', 'news_post_id', 'union_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope published news.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function socialCardTemplate()
    {
        return $this->belongsTo(
            SocialCardTemplate::class,
            'social_card_template_id'
        );
    }

    public function newsComments(): HasMany
    {
        return $this->hasMany(NewsComment::class);
    }
}
