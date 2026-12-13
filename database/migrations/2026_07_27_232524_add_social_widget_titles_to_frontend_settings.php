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
        Schema::table('frontend_settings', function (Blueprint $table) {
            $table->string('fb_widget_title')->nullable()->default('Our Facebook Page')->after('date_language');
            $table->string('yt_widget_title')->nullable()->default('Our youtube chanel')->after('fb_widget_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('frontend_settings', function (Blueprint $table) {
            $table->dropColumn('fb_widget_title');
            $table->dropColumn('yt_widget_title');
        });
    }
};
