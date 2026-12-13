<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_layouts', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('status', 16);
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        DB::table('homepage_layouts')->insert([
            ['key' => 'classic-news', 'status' => 'ready', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'magazine-edition', 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_layouts');
    }
};
