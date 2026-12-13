<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_layout_activations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('previous_layout_id')->constrained('homepage_layouts')->restrictOnDelete();
            $table->foreignId('new_layout_id')->constrained('homepage_layouts')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 16);
            $table->unsignedBigInteger('previous_version');
            $table->unsignedBigInteger('new_version')->unique();
            $table->foreignId('restored_from_id')->nullable()->constrained('homepage_layout_activations')->restrictOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Activation audit history must not be removed by rollback.');
    }
};
