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
        Schema::create('video_category_video_post', function (Blueprint $table) {

            $table->foreignId('video_category_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('video_post_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->primary([
                'video_category_id',
                'video_post_id',
            ]);

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('video_category_video_post');
    }
};
