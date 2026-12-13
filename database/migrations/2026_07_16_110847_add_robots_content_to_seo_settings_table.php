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
        Schema::table('seo_settings', function (Blueprint $table) {

            // Robots
            $table->longText('robots_content')
                ->nullable()
                ->after('bing_verification_code');

            // Google
            $table->string('google_analytics_id')
                ->nullable()
                ->after('robots_content');

            $table->string('google_tag_manager_id')
                ->nullable()
                ->after('google_analytics_id');

            // Facebook
            $table->string('facebook_app_id')
                ->nullable()
                ->after('google_tag_manager_id');

            // Publisher
            $table->string('default_author')
                ->nullable()
                ->after('facebook_app_id');

            $table->string('publisher_name')
                ->nullable()
                ->after('default_author');

            $table->string('publisher_logo')
                ->nullable()
                ->after('publisher_name');

            $table->string('default_share_image')
                ->nullable()
                ->after('publisher_logo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seo_settings', function (Blueprint $table) {

            $table->dropColumn([
                'robots_content',
                'google_analytics_id',
                'google_tag_manager_id',
                'facebook_app_id',
                'default_author',
                'publisher_name',
                'publisher_logo',
                'default_share_image',
            ]);

        });
    }
};
