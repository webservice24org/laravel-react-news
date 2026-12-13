<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_comments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('news_post_id')
                ->constrained('news_posts')
                ->cascadeOnDelete();

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('news_comments')
                ->cascadeOnDelete();

            $table->string('guest_name', 100);
            $table->string('guest_email', 254);

            $table->text('body');

            $table->string('status', 20)
                ->default('pending');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index([
                'news_post_id',
                'status',
                'created_at',
            ], 'news_comments_public_index');

            $table->index([
                'status',
                'created_at',
            ], 'news_comments_moderation_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_comments');
    }
};
