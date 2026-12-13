<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoSetting extends Model
{
    protected $fillable = [
        'site_name',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_title',
        'og_description',
        'og_image',
        'twitter_title',
        'twitter_description',
        'twitter_image',
        'index_site',
        'google_verification_code',
        'bing_verification_code',
        'copyright_credit',
        'robots_content',
        'google_analytics_id',
        'google_tag_manager_id',
        'facebook_app_id',
        'default_author',
        'publisher_name',
        'publisher_logo',
        'default_share_image',
    ];
}
