<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SiswaCsvSeeder extends Seeder
{
    private function sanitizeText(?string $text): string
    {
        if ($text === null) {
            return '';
        }
        $clean = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $text);
        return trim($clean ?? '');
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvPath = database_path('data/data_siswa_clean.csv');

        if (!File::exists($csvPath)) {
            $this->command->warn("File data_siswa_clean.csv tidak ditemukan.");
            return;
        }

        $this->command->info("Memproses file siswa: " . basename($csvPath));

        $file = fopen($csvPath, 'r');
        $header = fgetcsv($file);

        if (!$header) {
            fclose($file);
            return;
        }

        $header = array_map(function ($col) {
            return trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', strtolower($col)));
        }, $header);

        $insertedCount = 0;
        $updatedCount = 0;
        $errorCount = 0;

        while (($row = fgetcsv($file)) !== false) {
            if (empty(array_filter($row)) || count($header) !== count($row)) {
                continue;
            }

            try {
                $data = array_combine($header, $row);

                $nama = mb_substr($this->sanitizeText($data['nama_lengkap'] ?? null), 0, 250);
                if (!$nama) {
                    continue;
                }

                $idSiswa = $data['id_siswa'] ?? rand(1, 9999);
                // Email format: nama.siswa1@example.com
                $emailSlug = Str::slug($nama, '.') . $idSiswa . '@example.com';
                $asalSekolah = mb_substr($this->sanitizeText($data['asal_pendidikan'] ?? 'SMA/SMK'), 0, 250);
                $rawText = $this->sanitizeText($data['raw_text_siswa'] ?? '');
                $textClean = $this->sanitizeText($data['text_clean'] ?? $rawText);
                $peminatan = mb_substr($this->sanitizeText($data['target_ground_truth'] ?? 'Umum'), 0, 250);

                $user = User::updateOrCreate(
                    ['email' => $emailSlug],
                    [
                        'nama_lengkap' => $nama,
                        'password' => Hash::make('password123'),
                        'pendidikan_terakhir' => 'SMA/SMK Sederajat',
                        'asal_pendidikan' => $asalSekolah,
                        'prestasi_diraih' => $rawText,
                        'pengalaman_organisasi' => $rawText,
                        'peminatan' => $peminatan,
                        'text_profile_combined' => $textClean,
                    ]
                );

                if ($user->wasRecentlyCreated) {
                    $insertedCount++;
                } else {
                    $updatedCount++;
                }
            } catch (\Exception $e) {
                $errorCount++;
            }
        }

        fclose($file);

        $this->command->info("Impor data siswa selesai. Ditambahkan: {$insertedCount}, Diperbarui: {$updatedCount}, Error: {$errorCount} (Password default: password123).");
    }
}
