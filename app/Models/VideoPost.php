<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VideoPost extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'video_type',
        'video_url',
        'thumbnail',
        'description',
        'user_id',
        'is_featured',
        'view_count',
        'status',
        'published_at',

    ];

    protected $casts = [

        'status' => 'boolean',

        'is_featured' => 'boolean',

        'published_at' => 'datetime',

    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePublished($query)
    {
        return $query
            ->where('status', true)
            ->where(function ($query) {
                $query
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function categories()
    {
        return $this->belongsToMany(
            VideoCategory::class,
            'video_category_video_post'
        );
    }
}
