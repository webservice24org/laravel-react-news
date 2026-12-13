<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news_comments', function (Blueprint $table) {
            $table->index(
                ['status', 'created_at'],
                'nc_status_created_idx'
            );

            $table->index(
                ['news_post_id', 'created_at'],
                'nc_news_created_idx'
            );

            $table->index(
                ['reviewed_by', 'created_at'],
                'nc_reviewer_created_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('news_comments', function (Blueprint $table) {
            $table->dropIndex('nc_status_created_idx');
            $table->dropIndex('nc_news_created_idx');
            $table->dropIndex('nc_reviewer_created_idx');
        });
    }
};
