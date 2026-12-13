<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('header_settings', 'is_enabled')) {
            Schema::table('header_settings', function (Blueprint $table): void {
                $table->boolean('is_enabled')->default(true);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('header_settings', 'is_enabled')) {
            Schema::table('header_settings', function (Blueprint $table): void {
                $table->dropColumn('is_enabled');
            });
        }
    }
};
