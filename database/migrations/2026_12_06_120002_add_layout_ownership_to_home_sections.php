<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $classicId = DB::table('homepage_layouts')->where('key', 'classic-news')->value('id');

        if ($classicId === null) {
            throw new RuntimeException('Classic homepage is missing.');
        }

        Schema::table('home_sections', function (Blueprint $table) use ($classicId): void {
            $table->foreignId('homepage_layout_id')->nullable()->default((int) $classicId);
            $table->foreign('homepage_layout_id', 'hs_layout_fk')->references('id')->on('homepage_layouts')->restrictOnDelete();
            $table->index(['homepage_layout_id', 'status', 'order'], 'hs_layout_status_order_idx');
        });

        DB::table('home_sections')->whereNull('homepage_layout_id')->update(['homepage_layout_id' => $classicId]);

        if (DB::table('home_sections')->whereNull('homepage_layout_id')->exists()) {
            throw new RuntimeException('Homepage section ownership backfill incomplete.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Ownership rollback requires a reviewed data-preserving recovery plan.');
    }
};
