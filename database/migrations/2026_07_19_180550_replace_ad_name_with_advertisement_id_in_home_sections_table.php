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

            $table->foreignId('advertisement_id')
                ->nullable()
                ->after('category_id')
                ->constrained('advertisements')
                ->nullOnDelete();

            $table->dropColumn('ad_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('home_sections', function (Blueprint $table) {

            $table->string('ad_name')->nullable()->after('type');

            $table->dropForeign(['advertisement_id']);

            $table->dropColumn('advertisement_id');
        });
    }
};
