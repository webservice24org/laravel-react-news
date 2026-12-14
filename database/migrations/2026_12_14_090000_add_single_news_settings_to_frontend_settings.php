<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('frontend_settings', function (Blueprint $table) {
            $table->string('single_news_layout', 20)->default('layout_2');
            $table->boolean('single_news_show_meta_below_header')->default(true);
            $table->boolean('single_news_show_breadcrumb')->default(false);
            $table->boolean('single_news_show_previous_next')->default(false);
            $table->boolean('single_news_show_related_news')->default(false);
            $table->boolean('single_news_show_author_card')->default(false);
            $table->boolean('single_news_show_guest_comments')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('frontend_settings', function (Blueprint $table) {
            $table->dropColumn([
                'single_news_layout',
                'single_news_show_meta_below_header',
                'single_news_show_breadcrumb',
                'single_news_show_previous_next',
                'single_news_show_related_news',
                'single_news_show_author_card',
                'single_news_show_guest_comments',
            ]);
        });
    }
};
