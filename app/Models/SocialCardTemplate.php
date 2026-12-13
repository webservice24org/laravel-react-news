<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialCardTemplate extends Model
{
    protected $fillable = [

        'name',
        'slug',
        'description',
        'width',
        'height',
        'background_type',
        'background_color',
        'background_image',
        'preview_image',
        'template_json',
        'status',
        'is_default',

    ];

    protected $casts = [
        'template_json' => 'array',
        'status' => 'boolean',
        'is_default' => 'boolean',
    ];
}
