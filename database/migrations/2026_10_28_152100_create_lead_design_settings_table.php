<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_design_settings', function (Blueprint $table) {
            $table->id();

            $table->string('active_design', 30)
                ->default('design-1');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_design_settings');
    }
};
