<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_comment_moderation_audits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('news_comment_id')
                ->constrained('news_comments')
                ->restrictOnDelete();

            $table->foreignId('moderator_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('previous_status', 20);
            $table->string('new_status', 20);

            $table->string('source', 30)->default('individual');
            $table->timestamps();

            $table->index(['news_comment_id', 'created_at']);
            $table->index(['moderator_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_comment_moderation_audits');
    }
};
