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
        Schema::table('social_card_templates', function (Blueprint $table) {

            $table->string('description')
                ->nullable()
                ->after('slug');

            $table->string('preview_image')
                ->nullable()
                ->after('background_image');

            $table->boolean('is_default')
                ->default(false)
                ->after('status');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('social_card_templates', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'preview_image',
                'is_default',
            ]);
        });
    }
};
