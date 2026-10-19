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
        Schema::table('users', function (Blueprint $table) {
            $table->string('kota_asal', 255)->nullable()->after('asal_pendidikan');
            $table->string('kota_tujuan_studi', 255)->nullable()->after('kota_asal');
            $table->string('kampus_tujuan', 255)->nullable()->after('kota_tujuan_studi');
            $table->string('ada_keluarga_di_tujuan', 10)->default('tidak')->after('kampus_tujuan');
            $table->string('kekurangan_ekonomi', 10)->default('tidak')->after('ada_keluarga_di_tujuan');
            $table->string('penyebab_ekonomi', 50)->default('tidak_ada')->after('kekurangan_ekonomi');
        });

        Schema::table('rekomendasi', function (Blueprint $table) {
            $table->text('match_reasons')->nullable()->after('ranking');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'kota_asal',
                'kota_tujuan_studi',
                'kampus_tujuan',
                'ada_keluarga_di_tujuan',
                'kekurangan_ekonomi',
                'penyebab_ekonomi',
            ]);
        });

        Schema::table('rekomendasi', function (Blueprint $table) {
            $table->dropColumn('match_reasons');
        });
    }
};
