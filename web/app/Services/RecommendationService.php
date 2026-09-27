<?php

namespace App\Services;

use App\Models\Beasiswa;
use App\Models\Rekomendasi;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecommendationService
{
    /**
     * Jalankan proses inferensi rekomendasi deep learning via FastAPI
     * dan simpan catatan ranking serta similarity score ke tabel rekomendasi di MySQL.
     *
     * @param User $user
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function generateRecommendationsForUser(User $user)
    {
        // 1. Ambil seluruh beasiswa aktif dari MySQL
        $scholarships = Beasiswa::where('status_aktif', 1)->get();

        if ($scholarships->isEmpty()) {
            return collect();
        }

        // Teks profil gabungan user
        $userProfileText = $user->text_profile_combined;
        if (empty($userProfileText)) {
            $userProfileText = implode(' ', array_filter([
                $user->pendidikan_terakhir,
                $user->asal_pendidikan,
                $user->prestasi_diraih,
                $user->pengalaman_organisasi,
                $user->peminatan,
            ]));
        }

        $apiUrl = config('services.recsys.url', 'http://127.0.0.1:8000');

        // 2. Siapkan payload data beasiswa untuk dikirim ke FastAPI
        $scholarshipsPayload = $scholarships->map(function ($b) {
            $combined = $b->text_kriteria_combined;
            if (empty($combined)) {
                $combined = implode(' ', array_filter([
                    $b->nama_beasiswa,
                    $b->penyelenggara_beasiswa,
                    $b->kategori,
                    $b->deskripsi_beasiswa,
                    $b->kriteria_persyaratan,
                ]));
            }

            return [
                'id' => (int)$b->idbeasiswa,
                'title' => (string)$b->nama_beasiswa,
                'text_kriteria' => (string)$combined,
            ];
        })->values()->toArray();

        $payload = [
            'user_id' => (int)$user->idusers,
            'profile_text' => (string)$userProfileText,
            'scholarships' => $scholarshipsPayload,
        ];

        try {
            // 3. Panggil endpoint POST /recommend di FastAPI
            $response = Http::timeout(12)->post("{$apiUrl}/recommend", $payload);

            if ($response->successful()) {
                $results = $response->json();

                // 4. Catat hasil ranking & similarity score ke tabel rekomendasi di database MySQL
                foreach ($results as $item) {
                    Rekomendasi::updateOrCreate(
                        [
                            'users_id' => $user->idusers,
                            'beasiswa_id' => $item['scholarship_id'],
                        ],
                        [
                            'similarity_score' => $item['score'],
                            'ranking' => $item['rank'],
                        ]
                    );
                }

                Log::info("Rekomendasi berhasil digenerate via FastAPI untuk user ID: {$user->idusers}");
            } else {
                Log::warning("FastAPI merespon error ({$response->status()}): " . $response->body());
                $this->fallbackScoreCalculation($user, $scholarships);
            }
        } catch (\Exception $e) {
            Log::warning("FastAPI tidak dapat dijangkau: {$e->getMessage()}. Menggunakan fallback scoring.");
            $this->fallbackScoreCalculation($user, $scholarships);
        }

        // 5. Kembalikan data beasiswa yang sudah digabungkan dengan ranking dan skor terbaru dari tabel rekomendasi
        return $this->getUserRecommendations($user);
    }

    /**
     * Ambil daftar rekomendasi yang tersimpan di MySQL untuk user tertentu
     *
     * @param User $user
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserRecommendations(User $user)
    {
        $recommendations = Rekomendasi::with('beasiswa')
            ->where('users_id', $user->idusers)
            ->whereHas('beasiswa', function ($query) {
                $query->where('status_aktif', 1);
            })
            ->orderBy('ranking', 'asc')
            ->get();

        // Map ke objek Beasiswa dengan atribut similarity_score & ranking
        return $recommendations->map(function ($rec) {
            $beasiswa = $rec->beasiswa;
            if ($beasiswa) {
                $beasiswa->similarity_score = $rec->similarity_score;
                $beasiswa->ranking = $rec->ranking;
            }
            return $beasiswa;
        })->filter();
    }

    /**
     * Fallback perhitungan sederhana jika service FastAPI sedang offline
     */
    private function fallbackScoreCalculation(User $user, $scholarships)
    {
        $userKeywords = array_filter(explode(' ', strtolower(preg_replace('/[^a-zA-Z0-9 ]/', '', $user->text_profile_combined ?? ''))));

        $scores = [];
        foreach ($scholarships as $b) {
            $text = strtolower($b->text_kriteria_combined ?? ($b->nama_beasiswa . ' ' . $b->deskripsi_beasiswa));
            $matched = 0;
            foreach ($userKeywords as $kw) {
                if (strlen($kw) > 2 && str_contains($text, $kw)) {
                    $matched++;
                }
            }

            $score = count($userKeywords) > 0 
                ? min(98.0, max(60.0, ($matched / count($userKeywords)) * 100 + rand(50, 75))) 
                : rand(65, 85);

            $scores[] = [
                'beasiswa_id' => $b->idbeasiswa,
                'score' => round($score, 2),
            ];
        }

        // Sort descending by score
        usort($scores, fn($a, $b) => $b['score'] <=> $a['score']);

        foreach ($scores as $idx => $item) {
            Rekomendasi::updateOrCreate(
                [
                    'users_id' => $user->idusers,
                    'beasiswa_id' => $item['beasiswa_id'],
                ],
                [
                    'similarity_score' => $item['score'],
                    'ranking' => $idx + 1,
                ]
            );
        }
    }
}
