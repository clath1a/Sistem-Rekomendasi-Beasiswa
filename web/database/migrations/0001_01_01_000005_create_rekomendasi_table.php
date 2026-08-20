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
        Schema::create('rekomendasi', function (Blueprint $table) {
            $table->id('idrekomendasi');
            $table->unsignedBigInteger('beasiswa_id');
            $table->unsignedBigInteger('users_id');
            $table->float('similarity_score')->nullable();
            $table->integer('ranking')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('beasiswa_id')->references('idbeasiswa')->on('beasiswa')->onDelete('cascade');
            $table->foreign('users_id')->references('idusers')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rekomendasi');
    }
};
