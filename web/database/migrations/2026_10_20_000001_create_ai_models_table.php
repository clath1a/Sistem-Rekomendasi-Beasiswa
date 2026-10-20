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
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('folder_name')->unique();
            $table->text('description')->nullable();
            $table->string('version')->nullable()->default('1.0');
            $table->integer('hidden_size')->default(768);
            $table->decimal('size_mb', 8, 2)->nullable();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_valid')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_models');
    }
};
