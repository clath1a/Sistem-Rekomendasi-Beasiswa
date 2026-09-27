<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = Admin::updateOrCreate(
            ['email' => 'admin@beasiswa.id'],
            [
                'nama' => 'Administrator',
                'password' => Hash::make('admin123'),
            ]
        );

        $this->command->info("Seeder Admin berhasil dibuat/diperbarui: admin@beasiswa.id (Password: admin123)");
    }
}
