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
        Schema::create('beasiswa', function (Blueprint $table) {
            $table->id('idbeasiswa');
            $table->string('nama_beasiswa', 45);
            $table->string('penyelenggara_beasiswa', 45)->nullable();
            $table->string('kategori')->nullable(); // Using string since ENUM values are not fully visible in ERD
            $table->text('deskripsi_beasiswa')->nullable();
            $table->text('kriteria_persyaratan')->nullable();
            $table->text('text_kriteria_combined')->nullable();
            $table->date('deadline_pendaftaran')->nullable();
            $table->string('link_pendaftaran', 255)->nullable();
            $table->string('poster_url', 255)->nullable();
            $table->tinyInteger('status_aktif')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beasiswa');
    }
};
