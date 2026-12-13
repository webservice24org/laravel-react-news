<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_card_templates', function (Blueprint $table) {

            $table->id();

            $table->string('name');

            $table->string('slug')->unique();

            $table->integer('width')->default(1200);

            $table->integer('height')->default(630);

            $table->enum('background_type', [
                'color',
                'gradient',
                'image',
            ])->default('color');

            $table->string('background_color')
                ->default('#111827');

            $table->string('background_image')
                ->nullable();

            $table->json('template_json');

            $table->boolean('status')
                ->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_card_templates');
    }
};
