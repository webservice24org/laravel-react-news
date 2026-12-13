<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('social_connections', function (Blueprint $table) {

            /*
            |--------------------------------------------------------------------------
            | Facebook Widget
            |--------------------------------------------------------------------------
            */

            $table->string('facebook_page_url')->nullable()->after('facebook_url');

            $table->string('facebook_page_id')->nullable()->after('facebook_page_url');

            /*
            |--------------------------------------------------------------------------
            | YouTube Subscribe Widget
            |--------------------------------------------------------------------------
            */

            $table->string('youtube_channel_id')->nullable()->after('youtube_url');

            $table->enum(
                'youtube_subscribe_layout',
                ['default', 'full']
            )->default('default');

            $table->enum(
                'youtube_subscribe_theme',
                ['default', 'dark']
            )->default('default');

            $table->enum(
                'youtube_subscribe_count',
                ['default', 'hidden']
            )->default('default');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('social_connections', function (Blueprint $table) {

            $table->dropColumn([
                'facebook_page_url',
                'facebook_page_id',
                'youtube_channel_id',
                'youtube_subscribe_layout',
                'youtube_subscribe_theme',
                'youtube_subscribe_count',
            ]);

        });
    }
};
