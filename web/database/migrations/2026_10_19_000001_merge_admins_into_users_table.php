<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom role ke tabel users jika belum ada
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['admin', 'siswa'])->default('siswa')->after('password');
            });
        }

        // 2. Migrasi data dari tabel admins ke tabel users
        if (Schema::hasTable('admins')) {
            $admins = DB::table('admins')->get();
            foreach ($admins as $admin) {
                $existingUser = DB::table('users')->where('email', $admin->email)->first();
                if ($existingUser) {
                    DB::table('users')->where('idusers', $existingUser->idusers)->update([
                        'role' => 'admin',
                        'nama_lengkap' => $admin->nama ?? $existingUser->nama_lengkap,
                        'password' => $admin->password ?? $existingUser->password,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('users')->insert([
                        'nama_lengkap' => $admin->nama ?? 'Administrator',
                        'email' => $admin->email,
                        'password' => $admin->password,
                        'role' => 'admin',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // 3. Drop tabel admins setelah data berhasil disatukan
            Schema::dropIfExists('admins');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table) {
                $table->id('idadmins');
                $table->string('nama', 45);
                $table->string('email', 45)->unique();
                $table->string('password');
            });

            $admins = DB::table('users')->where('role', 'admin')->get();
            foreach ($admins as $admin) {
                DB::table('admins')->insert([
                    'nama' => substr($admin->nama_lengkap, 0, 45),
                    'email' => substr($admin->email, 0, 45),
                    'password' => $admin->password,
                ]);
            }
        }

        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }
};
