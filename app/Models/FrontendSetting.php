<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FrontendSetting extends Model
{
    protected $fillable = [
        'sub_lead_title',
        'latest_news_title',
        'most_viewed_title',
        'related_news_title',
        'previous_news_text',
        'next_news_text',
        'date_language',
        'fb_widget_title',
        'yt_widget_title',
        'single_news_layout',
        'single_news_show_meta_below_header',
        'single_news_show_breadcrumb',
        'single_news_show_previous_next',
        'single_news_show_related_news',
        'single_news_show_author_card',
        'single_news_show_guest_comments',
    ];

    protected $casts = [
        'single_news_show_meta_below_header' => 'boolean',
        'single_news_show_breadcrumb' => 'boolean',
        'single_news_show_previous_next' => 'boolean',
        'single_news_show_related_news' => 'boolean',
        'single_news_show_author_card' => 'boolean',
        'single_news_show_guest_comments' => 'boolean',
    ];
}
