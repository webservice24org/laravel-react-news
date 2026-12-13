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
            throw new RuntimeException('Classic homepage layout is missing.');
        }

        Schema::create('homepage_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->foreignId('active_layout_id')->constrained('homepage_layouts')->restrictOnDelete();
            $table->unsignedBigInteger('version')->default(1);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE homepage_settings ADD CONSTRAINT homepage_settings_singleton CHECK (id = 1)');

        DB::table('homepage_settings')->insert([
            'id' => 1,
            'active_layout_id' => $classicId,
            'version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_settings');
    }
};
