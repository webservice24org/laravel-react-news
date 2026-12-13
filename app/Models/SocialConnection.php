<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialConnection extends Model
{
    protected $fillable = [

        /*
        |--------------------------------------------------------------------------
        | Social Links
        |--------------------------------------------------------------------------
        */

        'facebook_url',
        'twitter_url',
        'pinterest_url',
        'tiktok_url',
        'instagram_url',
        'youtube_url',
        'whatsapp_url',

        /*
        |--------------------------------------------------------------------------
        | Facebook Widget
        |--------------------------------------------------------------------------
        */

        'facebook_page_url',
        'facebook_page_id',

        /*
        |--------------------------------------------------------------------------
        | YouTube Subscribe Widget
        |--------------------------------------------------------------------------
        */

        'youtube_channel_id',
        'youtube_subscribe_layout',
        'youtube_subscribe_theme',
        'youtube_subscribe_count',

    ];
}
