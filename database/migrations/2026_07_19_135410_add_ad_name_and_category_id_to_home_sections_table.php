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
        Schema::table('home_sections', function (Blueprint $table) {
            $table->string('ad_name')->nullable()->after('type');

            $table->foreignId('category_id')
                ->nullable()
                ->after('category_slug')
                ->constrained('categories')
                ->nullOnDelete();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('home_sections', function (Blueprint $table) {
            $table->dropForeign(['category_id']);

            $table->dropColumn([
                'ad_name',
                'category_id',
            ]);
        });
    }
};
