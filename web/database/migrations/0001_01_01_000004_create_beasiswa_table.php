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
            $table->integer('idbeasiswa', true);
            $table->string('nama_beasiswa', 255);
            $table->string('penyelenggara_beasiswa', 255)->nullable();
            $table->string('kategori')->nullable(); // Using string since ENUM values are not fully visible in ERD
            $table->longText('deskripsi_beasiswa')->nullable();
            $table->longText('kriteria_persyaratan')->nullable();
            $table->longText('text_kriteria_combined')->nullable();
            $table->date('deadline_pendaftaran')->nullable();
            $table->text('link_pendaftaran')->nullable();
            $table->text('poster_url')->nullable();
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
