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
     * dipadukan dengan multi-factor rules (Pemda Kota Asal, Wilayah Tujuan Studi, Kondisi Ekonomi vs Prestasi)
     * dan simpan catatan ranking, skor akhir, serta alasan kecocokan ke tabel rekomendasi di MySQL.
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
                $user->kota_asal ? "Asal kota: {$user->kota_asal}." : null,
                $user->kota_tujuan_studi ? "Tujuan studi: {$user->kota_tujuan_studi}." : null,
                $user->kampus_tujuan ? "Kampus tujuan: {$user->kampus_tujuan}." : null,
                $user->pendidikan_terakhir,
                $user->asal_pendidikan,
                $user->prestasi_diraih,
                $user->pengalaman_organisasi,
                $user->peminatan,
            ]));
        }

        $apiUrl = config('services.recsys.url', env('RECSYS_API_URL', 'http://127.0.0.1:8001'));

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

        // 3. Dapatkan skor dasar dari FastAPI (atau fallback)
        $baseScoresMap = [];
        try {
            $response = Http::timeout(12)->post("{$apiUrl}/recommend", $payload);

            if ($response->successful()) {
                $results = $response->json();
                foreach ($results as $item) {
                    $baseScoresMap[$item['scholarship_id']] = (float)$item['score'];
                }
                Log::info("Rekomendasi dasar IndoBERT berhasil diambil untuk user ID: {$user->idusers}");
            } else {
                Log::warning("FastAPI merespon ({$response->status()}). Menggunakan fallback semantic scoring.");
                $baseScoresMap = $this->calculateFallbackBaseScores($user, $scholarships);
            }
        } catch (\Exception $e) {
            Log::warning("FastAPI tidak dapat dijangkau: {$e->getMessage()}. Menggunakan fallback semantic scoring.");
            $baseScoresMap = $this->calculateFallbackBaseScores($user, $scholarships);
        }

        // 4. Proses Multi-Factor Scoring & Reasoning
        $evaluatedList = [];
        foreach ($scholarships as $b) {
            $baseScore = $baseScoresMap[$b->idbeasiswa] ?? 65.0;
            $matchResult = $this->evaluateScholarshipCriteria($user, $b, $baseScore);

            $evaluatedList[] = [
                'beasiswa_id' => $b->idbeasiswa,
                'final_score' => $matchResult['final_score'],
                'reasons' => $matchResult['reasons'],
                'is_pemda' => $matchResult['is_pemda'],
                'is_target' => $matchResult['is_target'],
            ];
        }

        // 5. Urutkan berdasarkan final_score tertinggi (Descending) dengan multi-tier tie-breakers:
        // Tier 1: Skor akhir (final_score)
        // Tier 2: Beasiswa Pemda Kota Asal (is_pemda)
        // Tier 3: Beasiswa Wilayah/Kampus Tujuan (is_target)
        // Tier 4: Jumlah faktor kecocokan terbanyak
        usort($evaluatedList, function ($a, $b) {
            if ($b['final_score'] != $a['final_score']) {
                return $b['final_score'] <=> $a['final_score'];
            }
            $aPemda = !empty($a['is_pemda']) ? 1 : 0;
            $bPemda = !empty($b['is_pemda']) ? 1 : 0;
            if ($bPemda !== $aPemda) {
                return $bPemda <=> $aPemda;
            }
            $aTarget = !empty($a['is_target']) ? 1 : 0;
            $bTarget = !empty($b['is_target']) ? 1 : 0;
            if ($bTarget !== $aTarget) {
                return $bTarget <=> $aTarget;
            }
            return count($b['reasons']) <=> count($a['reasons']);
        });

        // 6. Simpan hasil ranking, skor, dan alasan kecocokan ke tabel rekomendasi di database MySQL
        foreach ($evaluatedList as $idx => $item) {
            Rekomendasi::updateOrCreate(
                [
                    'users_id' => $user->idusers,
                    'beasiswa_id' => $item['beasiswa_id'],
                ],
                [
                    'similarity_score' => $item['final_score'],
                    'ranking' => $idx + 1,
                    'match_reasons' => $item['reasons'],
                ]
            );
        }

        return $this->getUserRecommendations($user);
    }

    /**
     * Evaluasi Multi-Factor Matching berdasarkan preferensi kuesioner user
     */
    public function evaluateScholarshipCriteria(User $user, Beasiswa $beasiswa, float $baseScore): array
    {
        $boost = 0.0;
        $penalty = 0.0;
        $reasons = [];

        $namaBeasiswa = strtolower($beasiswa->nama_beasiswa ?? '');
        $organizer = strtolower($beasiswa->penyelenggara_beasiswa ?? '');
        $deskripsi = strtolower($beasiswa->deskripsi_beasiswa ?? '');
        $kriteria = strtolower($beasiswa->kriteria_persyaratan ?? '');
        $link = strtolower($beasiswa->link_pendaftaran ?? '');
        $kategori = strtolower($beasiswa->kategori ?? '');
        $fullText = "{$namaBeasiswa} {$organizer} {$deskripsi} {$kriteria} {$link}";

        // --- ATURAN 1: Beasiswa Pemda Kota / Kabupaten Asal Kelahiran ---
        $isPemda = $this->matchPemda($beasiswa, $user->kota_asal);
        if ($isPemda) {
            $boost += 26.0;
            $reasons[] = '🏛️ Beasiswa Pemda ' . ucwords($user->kota_asal);
        }

        // --- ATURAN 2: Sesuai Kota / Wilayah / Kampus Tujuan Studi Lanjut ---
        $isTarget = $this->matchTargetStudy($fullText, $user->kota_tujuan_studi, $user->kampus_tujuan);
        if ($isTarget) {
            $boost += 18.0;
            $targetLabel = !empty($user->kampus_tujuan) 
                ? $user->kampus_tujuan 
                : ($user->kota_tujuan_studi ?: 'Daerah Tujuan');
            $reasons[] = '📍 Wilayah/Kampus Tujuan (' . ucwords($targetLabel) . ')';
        }

        // Bantuan Biaya Hidup jika merantau mandiri (tidak ada keluarga di lokasi tujuan)
        if ($user->ada_keluarga_di_tujuan === 'tidak') {
            if (str_contains($fullText, 'biaya hidup') || str_contains($fullText, 'akomodasi') || str_contains($fullText, 'uang saku') || str_contains($fullText, 'living allowance') || str_contains($fullText, 'asrama')) {
                $boost += 6.0;
                $reasons[] = '🏠 Tunjangan Biaya Hidup & Tempat Tinggal Rantau';
            }
        }

        // --- ATURAN 3: Kondisi Ekonomi vs Prestasi yang Diraih ---
        $isEconomicHardship = ($user->kekurangan_ekonomi === 'ya');
        $hasAchievements = !empty(trim($user->prestasi_diraih ?? ''));
        $isNeedBased = $this->isNeedBasedScholarship($beasiswa, $fullText);
        $isStrictMerit = $this->isStrictMeritScholarship($fullText);

        if ($isEconomicHardship) {
            if (!$hasAchievements) {
                // Kasus 3A: Kekurangan ekonomi & BELUM ada prestasi khusus
                // Prioritaskan beasiswa murni bantuan ekonomi tanpa syarat prestasi ketat
                if ($isNeedBased) {
                    $boost += 22.0;
                    $reasons[] = '🤝 Bantuan Biaya Ekonomi (Tanpa Syarat Prestasi)';
                }

                // Jika faktor penyebab adalah bencana alam
                if ($user->penyebab_ekonomi === 'bencana_alam') {
                    if (str_contains($fullText, 'bencana') || str_contains($fullText, 'afirmasi') || str_contains($fullText, 'keringanan') || str_contains($fullText, 'darurat')) {
                        $boost += 14.0;
                        $reasons[] = '🆘 Bantuan Musibah Bencana Alam';
                    }
                }

                // Berikan penalti pada beasiswa yang secara ketat mewajibkan sertifikat juara nasional / medali olimpiade
                if ($isStrictMerit && !$isNeedBased) {
                    $penalty += 12.0;
                }
            } else {
                // Kasus 3B: Kekurangan ekonomi & MEMILIKI prestasi yang diraih
                // Cocokkan dengan beasiswa berprestasi maupun bantuan ekonomi (bisa dua-duanya)
                if ($isNeedBased) {
                    $boost += 16.0;
                    $reasons[] = '🤝 Bantuan Finansial Ekonomi';
                }
                if ($isStrictMerit || str_contains($kategori, 'prestasi')) {
                    $boost += 18.0;
                    $reasons[] = '🏆 Sesuai Prestasi yang Anda Miliki';
                }
            }
        } else {
            // Kasus 3C: Tidak kekurangan ekonomi (Mampu / Mandiri)
            if (str_contains($kategori, 'prestasi') || $isStrictMerit) {
                $boost += 15.0;
                $reasons[] = '🏆 Beasiswa Prestasi & Pengembangan Diri';
            }
            // Kurangi prioritas beasiswa miskin ekstrim / SKTM murni
            if (str_contains($fullText, 'sktm') && !str_contains($kategori, 'prestasi')) {
                $penalty += 14.0;
            }
        }

        // --- Kecocokan Jenjang Pendidikan ---
        if (!empty($user->pendidikan_terakhir)) {
            $jenjang = strtolower($user->pendidikan_terakhir);
            if (str_contains($jenjang, 'sma') || str_contains($jenjang, 'smk')) {
                if (str_contains($fullText, 'sma') || str_contains($fullText, 'smk') || str_contains($fullText, 's1') || str_contains($fullText, 'mahasiswa baru')) {
                    $boost += 4.0;
                }
            } elseif (str_contains($fullText, $jenjang)) {
                $boost += 4.0;
            }
        }

        // Hitung skor akhir dengan pembatasan rentang 45.0% s/d 99.5%
        $finalScore = min(99.5, max(45.0, round($baseScore + $boost - $penalty, 1)));

        return [
            'final_score' => $finalScore,
            'reasons' => array_values(array_unique($reasons)),
            'is_pemda' => $isPemda,
            'is_target' => $isTarget,
        ];
    }

    /**
     * Cek apakah beasiswa berasal dari Pemerintah Daerah (Pemda / Pemkot / Pemkab / Dinas) kota asal user
     */
    public function matchPemda(Beasiswa $b, ?string $kotaAsal): bool
    {
        if (empty($kotaAsal)) return false;
        $kota = trim(strtolower(preg_replace('/^(kota|kabupaten|kab\.|kab)\s+/i', '', $kotaAsal)));
        if (strlen($kota) < 3) return false;

        $organizer = strtolower($b->penyelenggara_beasiswa ?? '');
        $nama = strtolower($b->nama_beasiswa ?? '');
        $link = strtolower($b->link_pendaftaran ?? '');
        $deskripsi = strtolower($b->deskripsi_beasiswa ?? '');
        $combined = "{$nama} {$organizer} {$deskripsi} {$link}";

        // 1. Cek Domain instansi: surabaya.go.id, kedirikota.go.id, jemberkab.go.id, bogorkab.go.id, dll.
        if (str_contains($organizer, "{$kota}.go.id") || str_contains($organizer, "{$kota}kab.go.id") || str_contains($organizer, "{$kota}kota.go.id")
            || str_contains($link, "{$kota}.go.id") || str_contains($link, "{$kota}kab.go.id") || str_contains($link, "{$kota}kota.go.id")) {
            return true;
        }

        // 2. Pemkot / Pemkab / Dinas Pola
        $pemdaPatterns = [
            "pemkot {$kota}", "pemkab {$kota}", "pemerintah kota {$kota}", "pemerintah kabupaten {$kota}",
            "dinas pendidikan kota {$kota}", "dinas pendidikan kabupaten {$kota}", "pemda {$kota}",
            "beasiswa pemkot {$kota}", "beasiswa pemkab {$kota}"
        ];
        foreach ($pemdaPatterns as $pattern) {
            if (str_contains($organizer, $pattern) || str_contains($nama, $pattern)) {
                return true;
            }
        }

        // 3. Persyaratan KTP / KK / Warga daerah setempat
        $citizenPatterns = [
            "ktp {$kota}", "kk {$kota}", "warga {$kota}", "penduduk {$kota}",
            "ktp & kk daerah salinan kartu tanda penduduk dan kartu keluarga kota {$kota}",
            "pemerintah kota {$kota}", "pemerintah kabupaten {$kota}"
        ];
        foreach ($citizenPatterns as $pattern) {
            if (str_contains($combined, $pattern) && (str_contains($combined, 'pemkot') || str_contains($combined, 'pemkab') || str_contains($combined, 'pemerintah') || str_contains($combined, '.go.id'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek kecocokan daerah tujuan studi atau kampus tujuan
     */
    public function matchTargetStudy(string $fullText, ?string $kotaTujuan, ?string $kampusTujuan): bool
    {
        if (!empty($kotaTujuan)) {
            $kota = trim(strtolower(preg_replace('/^(kota|kabupaten|kab\.|kab)\s+/i', '', $kotaTujuan)));
            if (strlen($kota) >= 3 && str_contains($fullText, $kota)) {
                return true;
            }
        }

        if (!empty($kampusTujuan)) {
            $kampus = trim(strtolower($kampusTujuan));
            $campusAliases = [
                'itb' => ['itb', 'institut teknologi bandung'],
                'ui' => ['ui', 'universitas indonesia'],
                'ugm' => ['ugm', 'universitas gadjah mada'],
                'unair' => ['unair', 'universitas airlangga'],
                'its' => ['its', 'institut teknologi sepuluh nopember', 'sepuluh nopember'],
                'ub' => ['ub', 'universitas brawijaya', 'brawijaya'],
                'undip' => ['undip', 'universitas diponegoro'],
                'unpad' => ['unpad', 'universitas padjadjaran'],
                'ipb' => ['ipb', 'institut pertanian bogor'],
                'unhas' => ['unhas', 'universitas hasanuddin'],
                'unesa' => ['unesa', 'universitas negeri surabaya'],
                'ubaya' => ['ubaya', 'universitas surabaya'],
                'petra' => ['petra', 'kristen petra'],
                'ciputra' => ['ciputra', 'uc'],
                'telkom' => ['telkom', 'telkom university'],
                'unika' => ['unika', 'soegijapranata'],
                'binus' => ['binus', 'bina nusantara'],
                'trisakti' => ['trisakti'],
            ];

            foreach ($campusAliases as $key => $aliases) {
                if ($kampus === $key || in_array($kampus, $aliases)) {
                    foreach ($aliases as $alias) {
                        if (str_contains($fullText, $alias)) {
                            return true;
                        }
                    }
                }
            }

            if (strlen($kampus) >= 4 && str_contains($fullText, $kampus)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek apakah beasiswa bertipe bantuan ekonomi / KIP / afirmasi / dhuafa
     */
    public function isNeedBasedScholarship(Beasiswa $beasiswa, string $fullText): bool
    {
        $kategori = strtolower($beasiswa->kategori ?? '');
        if (str_contains($kategori, 'ekonomi')) {
            return true;
        }

        $terms = ['kip', 'sktm', 'kurang mampu', 'prasejahtera', 'bantuan ukt', 'bantuan biaya', 'zakat', 'baznas', 'dhuafa', 'afirmasi', 'keringanan', 'beasiswa sosial ekonomi'];
        foreach ($terms as $t) {
            if (str_contains($fullText, $t)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek apakah beasiswa mensyaratkan prestasi ketat / kompetisi kejuaraan
     */
    public function isStrictMeritScholarship(string $fullText): bool
    {
        $terms = ['juara', 'olimpiade', 'lomba', 'medali', 'tingkat nasional', 'ipk minimal 3.5', 'ipk minimal 3.75', 'kompetisi nasional'];
        foreach ($terms as $t) {
            if (str_contains($fullText, $t)) {
                return true;
            }
        }
        return false;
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

        // Map ke objek Beasiswa dengan atribut similarity_score, ranking, match_reasons, dan flags
        return $recommendations->map(function ($rec) use ($user) {
            $beasiswa = $rec->beasiswa;
            if ($beasiswa) {
                $beasiswa->similarity_score = $rec->similarity_score;
                $beasiswa->ranking = $rec->ranking;
                $beasiswa->match_reasons = is_array($rec->match_reasons) 
                    ? $rec->match_reasons 
                    : (json_decode($rec->match_reasons ?? '[]', true) ?: []);

                $fullText = strtolower($beasiswa->nama_beasiswa . ' ' . $beasiswa->penyelenggara_beasiswa . ' ' . $beasiswa->deskripsi_beasiswa . ' ' . $beasiswa->link_pendaftaran);
                $beasiswa->is_pemda_asal = $this->matchPemda($beasiswa, $user->kota_asal);
                $beasiswa->is_target_daerah = $this->matchTargetStudy($fullText, $user->kota_tujuan_studi, $user->kampus_tujuan);
                $beasiswa->is_bantuan_ekonomi = $this->isNeedBasedScholarship($beasiswa, $fullText);
                $beasiswa->is_prestasi = str_contains(strtolower($beasiswa->kategori ?? ''), 'prestasi') || $this->isStrictMeritScholarship($fullText);
            }
            return $beasiswa;
        })->filter();
    }

    /**
     * Fallback perhitungan skor dasar semantik jika FastAPI sedang offline
     */
    private function calculateFallbackBaseScores(User $user, $scholarships): array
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
                ? min(88.0, max(55.0, ($matched / count($userKeywords)) * 70 + rand(40, 60))) 
                : rand(60, 75);

            $scores[$b->idbeasiswa] = round($score, 2);
        }

        return $scores;
    }
}

