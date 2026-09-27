<?php

namespace Database\Seeders;

use App\Models\Beasiswa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class BeasiswaCsvSeeder extends Seeder
{
    /**
     * Bersihkan string dari emoji 4-byte / invalid UTF-8 agar kompatibel dengan semua tipe MySQL
     */
    private function sanitizeText(?string $text): string
    {
        if ($text === null) {
            return '';
        }
        // Hapus 4-byte UTF-8 (emojis, dsb) jika database/kolom belum utf8mb4
        $clean = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $text);
        return trim($clean ?? '');
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvPath = database_path('data/data_beasiswa_clean.csv');
        if (!File::exists($csvPath)) {
            $csvPath = database_path('data/beasiswa_dataset.csv');
        }

        if (!File::exists($csvPath)) {
            $this->command->warn("File CSV tidak ditemukan di folder database/data/");
            return;
        }

        $this->command->info("Memproses file beasiswa: " . basename($csvPath));

        $file = fopen($csvPath, 'r');
        $header = fgetcsv($file);

        if (!$header) {
            $this->command->error("File CSV kosong.");
            fclose($file);
            return;
        }

        // Clean headers (remove BOM and trim)
        $header = array_map(function ($col) {
            return trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', strtolower($col)));
        }, $header);

        $insertedCount = 0;
        $updatedCount = 0;
        $errorCount = 0;
        $rowNumber = 1;

        while (($row = fgetcsv($file)) !== false) {
            $rowNumber++;

            if (empty(array_filter($row))) {
                continue;
            }

            if (count($header) !== count($row)) {
                continue;
            }

            try {
                $data = array_combine($header, $row);

                $namaBeasiswaRaw = $data['judul'] ?? $data['nama_beasiswa'] ?? $data['title'] ?? $data['nama'] ?? null;
                if (!$namaBeasiswaRaw) {
                    continue;
                }

                $namaBeasiswa = mb_substr($this->sanitizeText($namaBeasiswaRaw), 0, 250);
                $penyelenggara = mb_substr($this->sanitizeText($data['domain'] ?? $data['penyelenggara_beasiswa'] ?? $data['penyelenggara'] ?? $data['organizer'] ?? 'Umum'), 0, 250);
                $kategori = mb_substr($this->sanitizeText($data['kategori'] ?? $data['category'] ?? 'Umum'), 0, 250);
                $detail = $this->sanitizeText($data['detail'] ?? '');
                $deskripsi = $this->sanitizeText($data['deskripsi_beasiswa'] ?? $data['deskripsi'] ?? $detail);
                $kriteria = $this->sanitizeText($data['kriteria_persyaratan'] ?? $data['kriteria'] ?? $detail);
                $textClean = $this->sanitizeText($data['text_clean'] ?? '');
                $deadlineRaw = $data['deadline_pendaftaran'] ?? $data['deadline'] ?? null;
                $deadline = !empty($deadlineRaw) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($deadlineRaw)) ? trim($deadlineRaw) : null;
                $link = $data['url'] ?? $data['link_pendaftaran'] ?? $data['link'] ?? null;
                $poster = $data['poster_url'] ?? $data['poster'] ?? $data['image'] ?? null;

                // Teks kriteria gabungan untuk model embedding IndoBERT
                $combinedText = $textClean ?: trim(implode(' ', array_filter([
                    $namaBeasiswa,
                    $penyelenggara,
                    $kategori,
                    $deskripsi,
                    $kriteria
                ])));

                $beasiswa = Beasiswa::updateOrCreate(
                    [
                        'nama_beasiswa' => $namaBeasiswa,
                        'text_kriteria_combined' => $combinedText,
                    ],
                    [
                        'penyelenggara_beasiswa' => $penyelenggara,
                        'kategori' => $kategori,
                        'deskripsi_beasiswa' => $deskripsi,
                        'kriteria_persyaratan' => $kriteria,
                        'deadline_pendaftaran' => $deadline,
                        'link_pendaftaran' => $link,
                        'poster_url' => $poster,
                        'status_aktif' => 1,
                    ]
                );

                if ($beasiswa->wasRecentlyCreated) {
                    $insertedCount++;
                } else {
                    $updatedCount++;
                }
            } catch (\Exception $e) {
                $errorCount++;
                // Lanjutkan ke baris berikutnya tanpa memutus seeder
            }
        }

        fclose($file);

        $this->command->info("Impor CSV Beasiswa selesai. Ditambahkan: {$insertedCount}, Diperbarui: {$updatedCount}, Dilewati/Error: {$errorCount}.");
    }
}
