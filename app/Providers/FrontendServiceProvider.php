<?php

namespace App\Providers;

use App\Models\FrontendSetting;
use App\Models\Logo;
use App\Models\Menu;
use App\Models\OfficeInfo;
use App\Models\Page;
use App\Models\SeoSetting;
use App\Models\SocialConnection;
use App\Models\VideoCategory;
use App\Services\Frontend\HomepageLayoutConfiguration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class FrontendServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->scoped(HomepageLayoutConfiguration::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        View::composer(
            [
                'layouts.frontend',
                'frontend.*',
            ],
            function ($view) {

                $view->with([

                    /*
                    |--------------------------------------------------------------------------
                    | Menus
                    |--------------------------------------------------------------------------
                    */

                    'menus' => Cache::remember(
                        'frontend.menus',
                        now()->addHour(),
                        fn () => Menu::with('childrenRecursive')
                            ->whereNull('parent_id')
                            ->orderBy('order')
                            ->get()
                    ),

                    /*
                    |--------------------------------------------------------------------------
                    | Video Categories
                    |--------------------------------------------------------------------------
                    */

                    'videoCategories' => Cache::remember(
                        'frontend.video_categories',
                        now()->addHour(),
                        fn () => VideoCategory::query()
                            ->select(
                                'id',
                                'name',
                                'slug'
                            )
                            ->where('status', true)
                            ->orderBy('sort_order')
                            ->orderBy('name')
                            ->get()
                    ),

                    /*
                    |--------------------------------------------------------------------------
                    | Logos
                    |--------------------------------------------------------------------------
                    */

                    'logos' => Cache::remember(
                        'frontend.logos',
                        now()->addHour(),
                        fn () => Logo::select(
                            'type',
                            'path',
                            'alt'
                        )
                            ->get()
                            ->keyBy('type')
                    ),

                    /*
                    |--------------------------------------------------------------------------
                    | Office Information
                    |--------------------------------------------------------------------------
                    */

                    'officeInfo' => Cache::remember(
                        'frontend.office',
                        now()->addHour(),
                        fn () => OfficeInfo::select(
                            'office_address',
                            'mobile',
                            'phone',
                            'email',
                            'editor_title',
                            'editor_name'
                        )->first()
                    ),

                    /*
                    |--------------------------------------------------------------------------
                    | Social Connections
                    |--------------------------------------------------------------------------
                    */

                    'socials' => Cache::remember(
                        'frontend.socials',
                        now()->addHour(),
                        fn () => SocialConnection::select(
                            'facebook_url',
                            'twitter_url',
                            'instagram_url',
                            'youtube_url',
                            'tiktok_url',
                            'pinterest_url',
                            'whatsapp_url',
                            'facebook_page_url',
                            'youtube_channel_id',
                            'youtube_subscribe_layout',
                            'youtube_subscribe_theme',
                            'youtube_subscribe_count',

                        )->first()
                    ),

                    /*
                    |--------------------------------------------------------------------------
                    | Frontend Settings
                    |--------------------------------------------------------------------------
                    */

                    'frontendSettings' => Cache::remember(
                        'frontend.settings',
                        now()->addHour(),
                        fn () => FrontendSetting::select(
                            'sub_lead_title',
                            'latest_news_title',
                            'most_viewed_title',
                            'related_news_title',
                            'previous_news_text',
                            'next_news_text',
                            'yt_widget_title',
                            'fb_widget_title',
                            'single_news_layout',
                            'single_news_show_meta_below_header',
                            'single_news_show_breadcrumb',
                            'single_news_show_previous_next',
                            'single_news_show_related_news',
                            'single_news_show_author_card',
                            'single_news_show_guest_comments',
                        )->first()
                    ),

                    /*
                    |--------------------------------------------------------------------------
                    | SEO Settings
                    |--------------------------------------------------------------------------
                    */

                    'seo' => Cache::remember(
                        'frontend.seo',
                        now()->addHour(),
                        fn () => SeoSetting::select(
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
                            'google_verification_code',
                            'bing_verification_code',
                            'index_site',
                            'copyright_credit'
                        )->first()
                    ),

                    'pages' => Page::query()
                        ->where('status', true)
                        ->orderBy('title')
                        ->get(),

                ]);
            }
        );
    }
}
