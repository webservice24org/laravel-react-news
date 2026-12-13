<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoCategory extends Model
{
    protected $fillable = [

        'name',
        'slug',
        'icon',
        'description',
        'sort_order',
        'status',
    ];

    protected $casts = [

        'status' => 'boolean',

    ];

    public function videos()
    {
        return $this->belongsToMany(
            VideoPost::class,
            'video_category_video_post'
        );
    }
}
