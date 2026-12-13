<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('homepage_layouts')->insertOrIgnore([
            'key' => 'simple-magazine',
            'status' => 'ready',
            'settings' => json_encode([
                'show_category_navigation' => true,
                'show_advertisements' => true,
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Preserve the layout row and any activation history if this migration is rolled back.
    }
};
