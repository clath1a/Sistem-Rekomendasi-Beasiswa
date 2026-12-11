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
     * Batas skor minimum dan jumlah maksimum rekomendasi yang ditampilkan
     */
    private const MIN_SCORE_THRESHOLD = 60.0;
    private const MAX_RECOMMENDATIONS = 20;
    private const MAX_SAME_SCORE = 2;

    /**
     * Kamus alias kampus dan domain resminya untuk deteksi & filtering kampus
     */
    private const CAMPUS_ALIASES = [
        'itb' => ['itb', 'institut teknologi bandung', 'itb.ac.id'],
        'ui' => ['ui', 'universitas indonesia', 'ui.ac.id'],
        'ugm' => ['ugm', 'universitas gadjah mada', 'ugm.ac.id'],
        'unair' => ['unair', 'universitas airlangga', 'unair.ac.id'],
        'its' => ['its', 'institut teknologi sepuluh nopember', 'sepuluh nopember', 'its.ac.id'],
        'ub' => ['ub', 'universitas brawijaya', 'brawijaya', 'ub.ac.id'],
        'undip' => ['undip', 'universitas diponegoro', 'undip.ac.id'],
        'unpad' => ['unpad', 'universitas padjadjaran', 'unpad.ac.id'],
        'ipb' => ['ipb', 'institut pertanian bogor', 'ipb.ac.id'],
        'unhas' => ['unhas', 'universitas hasanuddin', 'unhas.ac.id'],
        'unesa' => ['unesa', 'universitas negeri surabaya', 'unesa.ac.id'],
        'ubaya' => ['ubaya', 'universitas surabaya', 'ubaya.ac.id'],
        'petra' => ['petra', 'kristen petra', 'petra.ac.id'],
        'ciputra' => ['ciputra', 'universitas ciputra', 'uc.ac.id'],
        'telkom' => ['telkom', 'telkom university', 'telkomuniversity.ac.id'],
        'unika' => ['unika', 'soegijapranata', 'unika.ac.id'],
        'binus' => ['binus', 'bina nusantara', 'binus.ac.id'],
        'trisakti' => ['trisakti', 'trisakti.ac.id'],
        'uinsa' => ['uinsa', 'uin sunan ampel', 'uinsby.ac.id'],
        'upn' => ['upn veteran', 'upnjatim.ac.id', 'upnyk.ac.id', 'upnvj.ac.id'],
        'pens' => ['pens', 'politeknik elektronika negeri surabaya', 'pens.ac.id'],
        'dinamika' => ['dinamika', 'stikom surabaya', 'dinamika.ac.id'],
        'umm' => ['umm', 'universitas muhammadiyah malang', 'umm.ac.id'],
        'um' => ['universitas negeri malang', 'um.ac.id'],
        'unej' => ['unej', 'universitas jember', 'unej.ac.id'],
        'uny' => ['uny', 'universitas negeri yogyakarta', 'uny.ac.id'],
        'umy' => ['umy', 'universitas muhammadiyah yogyakarta', 'umy.ac.id'],
        'uii' => ['uii', 'universitas islam indonesia', 'uii.ac.id'],
        'uad' => ['uad', 'universitas ahmad dahlan', 'ahmad dahlan', 'uad.ac.id'],
        'uajy' => ['uajy', 'universitas atma jaya yogyakarta', 'universitas katolik atma jaya yogyakarta', 'uajy.ac.id'],
        'unisa' => ['unisa', 'universitas aisyiyah yogyakarta', 'universitas aisyiyah yogayakarta', 'unisayogya.ac.id'],
        'ukdw' => ['ukdw', 'universitas kristen duta wacana', 'duta wacana', 'ukdw.ac.id'],
        'usd' => ['usd', 'universitas sanata dharma', 'sanata dharma', 'usd.ac.id'],
        'stim ykpn' => ['stim ykpn', 'stie ykpn', 'sekolah tinggi ilmu ekonomi ykpn', 'stimykpn.ac.id'],
        'amikom' => ['amikom', 'universitas amikom yogyakarta', 'amikom.ac.id'],
        'alma ata' => ['alma ata', 'universitas alma ata', 'almaata.ac.id'],
    ];

    /**
     * Kamus rumpun bidang studi / peminatan jurusan beserta kata kunci sinonimnya
     */
    private const MAJOR_SYNONYMS = [
        'informatika' => ['informatika', 'ilmu komputer', 'computer science', 'teknologi informasi', 'sistem informasi', 'rekayasa perangkat lunak', 'software', 'coding', 'pemrograman', 'komputer', 'it ', 'teknik', 'sains dan teknologi', 'stem', 'elektro'],
        'data science' => ['data science', 'sains data', 'artificial intelligence', 'kecerdasan buatan', 'statistika', 'matematika', 'informatika', 'ilmu komputer', 'teknologi informasi', 'sistem informasi', 'stem'],
        'manajemen' => ['manajemen', 'bisnis', 'ekonomi', 'akuntansi', 'keuangan', 'perbankan', 'administrasi bisnis', 'kewirausahaan', 'wirausaha', 'feb', 'sosial humaniora', 'soshum'],
        'kedokteran' => ['kedokteran', 'kesehatan', 'keperawatan', 'farmasi', 'kebidanan', 'gizi', 'kesehatan masyarakat', 'dokter', 'medis', 'klinis', 'fakultas kedokteran'],
        'komunikasi' => ['ilmu komunikasi', 'komunikasi', 'jurnalistik', 'media', 'hubungan internasional', 'public relations', 'penyiaran', 'sosial', 'fisip', 'soshum'],
        'desain' => ['desain', 'seni', 'dkv', 'desain komunikasi visual', 'arsitektur', 'multimedia', 'animasi', 'kreatif', 'seni rupa'],
        'sains' => ['sains', 'teknologi', 'mipa', 'matematika', 'fisika', 'kimia', 'biologi', 'teknik', 'rekayasa', 'engineering', 'stem', 'pertanian'],
        'hukum' => ['hukum', 'ilmu hukum', 'syariah', 'kenotariatan', 'peradilan', 'fakultas hukum', 'sosial humaniora'],
    ];

    /**
     * Jalankan proses Hybrid Filtering (Hard Pre-Filtering + Inferensi IndoBERT + Multi-Factor Boost + Top-N Post-Filtering)
     * dan simpan catatan ranking, skor akhir, serta alasan kecocokan ke tabel rekomendasi di MySQL.
     *
     * @param User $user
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function generateRecommendationsForUser(User $user)
    {
        // 1. Ambil seluruh beasiswa aktif dari MySQL
        $allScholarships = Beasiswa::where('status_aktif', 1)->get();

        if ($allScholarships->isEmpty()) {
            return collect();
        }

        // 2. TAHAP PRE-FILTERING: Saring kandidat beasiswa berdasarkan jawaban kuesioner siswa
        $filteredScholarships = $this->filterCandidateScholarships($user, $allScholarships);

        // Fallback aman hanya jika filter benar-benar menghasilkan 0 kandidat
        if ($filteredScholarships->isEmpty()) {
            $filteredScholarships = $allScholarships;
        }

        // Teks profil gabungan user untuk IndoBERT
        $userProfileText = $user->text_profile_combined;
        if (empty($userProfileText)) {
            $userProfileText = implode(' ', array_filter([
                $user->kota_asal ? "Asal kota: {$user->kota_asal}." : null,
                "Pendidikan: SMA/SMK asal {$user->asal_pendidikan} (calon mahasiswa S1).",
                $user->kota_tujuan_studi ? "Tujuan studi: {$user->kota_tujuan_studi}." : null,
                $user->kampus_tujuan ? "Kampus tujuan: {$user->kampus_tujuan}." : null,
                $user->peminatan ? "Peminatan jurusan: {$user->peminatan}." : null,
                $user->prestasi_diraih,
                $user->pengalaman_organisasi,
            ]));
        }

        $apiUrl = config('services.recsys.url', 'http://127.0.0.1:8001');

        // 3. Siapkan payload data kandidat beasiswa yang lolos filter untuk dikirim ke FastAPI
        $scholarshipsPayload = [];
        foreach ($filteredScholarships as $b) {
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

            $scholarshipsPayload[] = [
                'id' => (int) $b->idbeasiswa,
                'title' => (string) $b->nama_beasiswa,
                'text_kriteria' => (string) $combined,
            ];
        }

        $payload = [
            'user_id' => (int) $user->idusers,
            'profile_text' => (string) $userProfileText,
            'scholarships' => $scholarshipsPayload,
        ];

        // 4. Dapatkan skor dasar dari FastAPI (atau fallback)
        $baseScoresMap = [];
        try {
            $response = Http::timeout(12)->post("{$apiUrl}/recommend", $payload);

            if ($response->successful()) {
                $results = $response->json();
                foreach ($results as $item) {
                    $baseScoresMap[$item['scholarship_id']] = (float) $item['score'];
                }
                Log::info("Rekomendasi dasar IndoBERT berhasil diambil untuk user ID: {$user->idusers} ({$filteredScholarships->count()} kandidat lolos filter)");
            } else {
                Log::warning("FastAPI merespon ({$response->status()}). Menggunakan fallback semantic scoring.");
                $baseScoresMap = $this->calculateFallbackBaseScores($user, $filteredScholarships);
            }
        } catch (\Exception $e) {
            Log::warning("FastAPI tidak dapat dijangkau: {$e->getMessage()}. Menggunakan fallback semantic scoring.");
            $baseScoresMap = $this->calculateFallbackBaseScores($user, $filteredScholarships);
        }

        // 5. Proses Multi-Factor Scoring & Reasoning (Mengutamakan Kampus Tujuan & Peminatan Jurusan)
        $evaluatedList = [];
        foreach ($filteredScholarships as $b) {
            $baseScore = $baseScoresMap[$b->idbeasiswa] ?? 65.0;
            $matchResult = $this->evaluateScholarshipCriteria($user, $b, $baseScore);

            $evaluatedList[] = [
                'beasiswa_id' => $b->idbeasiswa,
                'base_score' => round((float) $baseScore, 1),
                'final_score' => $matchResult['final_score'],
                'reasons' => $matchResult['reasons'],
                'is_kampus' => $matchResult['is_kampus'],
                'is_major' => $matchResult['is_major'],
                'is_pemda' => $matchResult['is_pemda'],
                'is_target' => $matchResult['is_target'],
            ];
        }

        // 6. Urutkan berdasarkan Multi-Tier Priority:
        // Prioritas utama diberikan pada kecocokan Kampus Tujuan, Peminatan Jurusan, Pemda Asal, dan Skor Akhir tertinggi
        usort($evaluatedList, function ($a, $b) {
            if ($b['final_score'] != $a['final_score']) {
                return $b['final_score'] <=> $a['final_score'];
            }
            $aKampus = !empty($a['is_kampus']) ? 1 : 0;
            $bKampus = !empty($b['is_kampus']) ? 1 : 0;
            if ($bKampus !== $aKampus) {
                return $bKampus <=> $aKampus;
            }
            $aMajor = !empty($a['is_major']) ? 1 : 0;
            $bMajor = !empty($b['is_major']) ? 1 : 0;
            if ($bMajor !== $aMajor) {
                return $bMajor <=> $aMajor;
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

        // 7. TAHAP POST-FILTERING: Terapkan ambang skor minimum (Threshold >= 60%)
        $qualifiedList = array_values(array_filter($evaluatedList, function ($item) {
            return $item['final_score'] >= self::MIN_SCORE_THRESHOLD;
        }));

        // Jika tidak ada yang memenuhi threshold, ambil 5 teratas agar halaman tidak kosong
        if (empty($qualifiedList)) {
            $qualifiedList = array_slice($evaluatedList, 0, min(5, count($evaluatedList)));
        }

        // Urutkan kandidat lolos dari skor kecocokan (cosine similarity) tertinggi ke terendah
        usort($qualifiedList, function ($a, $b) {
            if ($b['base_score'] != $a['base_score']) {
                return $b['base_score'] <=> $a['base_score'];
            }
            if ($b['final_score'] != $a['final_score']) {
                return $b['final_score'] <=> $a['final_score'];
            }
            return count($b['reasons']) <=> count($a['reasons']);
        });

        // Batasi maksimal MAX_SAME_SCORE (2) beasiswa dengan angka skor akurasi yang persis sama, serta maksimal MAX_RECOMMENDATIONS
        $finalRecommendations = [];
        $scoreCounts = [];
        foreach ($qualifiedList as $item) {
            $scoreKey = number_format((float) $item['base_score'], 1, '.', '');
            $scoreCounts[$scoreKey] = ($scoreCounts[$scoreKey] ?? 0) + 1;
            if ($scoreCounts[$scoreKey] > self::MAX_SAME_SCORE) {
                continue;
            }
            $finalRecommendations[] = $item;
            if (count($finalRecommendations) >= self::MAX_RECOMMENDATIONS) {
                break;
            }
        }

        // Fallback jika pembatasan skor sama menghasilkan < 3 hasil
        if (count($finalRecommendations) < 3) {
            $finalRecommendations = array_slice($qualifiedList, 0, self::MAX_RECOMMENDATIONS);
        }

        // 8. Hapus record rekomendasi lama milik user agar beasiswa yang ter-filter tidak ikut tampil lagi
        Rekomendasi::where('users_id', $user->idusers)->delete();

        // Simpan daftar rekomendasi baru yang telah ter-filter ke database MySQL
        foreach ($finalRecommendations as $idx => $item) {
            Rekomendasi::create([
                'users_id' => $user->idusers,
                'beasiswa_id' => $item['beasiswa_id'],
                'similarity_score' => $item['base_score'],
                'ranking' => $idx + 1,
                'match_reasons' => $item['reasons'],
            ]);
        }

        return $this->getUserRecommendations($user);
    }

    /**
     * Saring kandidat beasiswa berdasarkan jawaban kuesioner siswa (Hard Filtering)
     */
    public function filterCandidateScholarships(User $user, $scholarships)
    {
        $isEconomicHardship = ($user->kekurangan_ekonomi === 'ya');
        $hasAchievements = !empty(trim($user->prestasi_diraih ?? ''));

        $baseFiltered = $scholarships->filter(function (Beasiswa $b) use ($user, $isEconomicHardship, $hasAchievements) {
            $nama = strtolower($b->nama_beasiswa ?? '');
            $organizer = strtolower($b->penyelenggara_beasiswa ?? '');
            $deskripsi = strtolower($b->deskripsi_beasiswa ?? '');
            $kriteria = strtolower($b->kriteria_persyaratan ?? '');
            $link = strtolower($b->link_pendaftaran ?? '');
            $kategori = strtolower($b->kategori ?? '');
            $fullText = "{$nama} {$organizer} {$deskripsi} {$kriteria} {$link}";

            // 1. Eliminasi beasiswa yang eksklusif hanya untuk jenjang S2 / S3 (karena siswa SMA -> S1)
            if ($this->isPostgraduateOnlyScholarship($fullText)) {
                return false;
            }

            // 2. Eliminasi Beasiswa Pemda Daerah Lain (yang bukan kota asal dan bukan kota tujuan studi siswa)
            if ($this->isForeignPemdaScholarship($b, $user->kota_asal, $user->kota_tujuan_studi)) {
                return false;
            }

            // 2b. Eliminasi beasiswa perusahaan/swasta/daerah yang mensyaratkan domisili/KTP/asal daerah tertentu di luar kota asal siswa
            if ($this->isForeignRegionalDomicileScholarship($fullText, $user->kota_asal)) {
                return false;
            }

            // 3. Eliminasi Beasiswa Internal Kampus Lain jika siswa telah mengisi kampus tujuan
            if (!empty(trim($user->kampus_tujuan ?? ''))) {
                if ($this->isForeignCampusScholarship($b, $fullText, $user->kampus_tujuan)) {
                    return false;
                }
            }

            // 4. Eliminasi Beasiswa Khusus Bidang Studi / Jurusan yang Bertentangan dengan Peminatan Siswa
            if (!empty(trim($user->peminatan ?? ''))) {
                if ($this->isConflictingExclusiveMajor($fullText, $user->peminatan)) {
                    return false;
                }
            }

            // 5. Filter Kondisi Ekonomi & Prestasi
            $isNeedBased = $this->isNeedBasedScholarship($b, $fullText);
            $isStrictMerit = $this->isStrictMeritScholarship($fullText);

            if (!$isEconomicHardship) {
                // Siswa dari keluarga mampu: eliminasi beasiswa khusus ekonomi lemah / SKTM murni
                $isPurePrestasi = str_contains($kategori, 'prestasi') || $isStrictMerit;
                if ($isNeedBased && !$isPurePrestasi) {
                    return false;
                }
                if (str_contains($fullText, 'sktm') || str_contains($fullText, 'surat keterangan tidak mampu') || str_contains($fullText, 'keluarga miskin') || str_contains($fullText, 'dhuafa')) {
                    if (!str_contains($kategori, 'prestasi')) {
                        return false;
                    }
                }
            } else {
                // Siswa mengalami kendala ekonomi & belum memiliki prestasi khusus:
                // Eliminasi beasiswa yang mewajibkan syarat juara/prestasi ketat yang bukan bantuan ekonomi
                if (!$hasAchievements && $isStrictMerit && !$isNeedBased) {
                    return false;
                }
            }

            return true;
        })->values();

        // Jika siswa sudah menginputkan prestasi, utamakan beasiswa jalur prestasi/ekonomi dan kecualikan kategori "umum"
        if ($hasAchievements) {
            $withoutGenericUmum = $baseFiltered->filter(function (Beasiswa $b) {
                $kategori = strtolower(trim($b->kategori ?? ''));
                if ($kategori !== 'umum') {
                    return true;
                }
                $fullText = strtolower(($b->nama_beasiswa ?? '') . ' ' . ($b->deskripsi_beasiswa ?? '') . ' ' . ($b->kriteria_persyaratan ?? ''));
                return $this->isStrictMeritScholarship($fullText);
            })->values();

            if ($withoutGenericUmum->isNotEmpty()) {
                return $withoutGenericUmum;
            }
        }

        return $baseFiltered;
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

        // --- ATURAN 1: Prioritas Utama Kampus Tujuan & Wilayah Studi ---
        $isKampusMatch = $this->matchCampus($fullText, $user->kampus_tujuan);
        $isKotaTujuanMatch = $this->matchCity($fullText, $user->kota_tujuan_studi);
        $isTarget = $isKampusMatch || $isKotaTujuanMatch;

        if ($isKampusMatch) {
            $boost += 25.0;
            $reasons[] = 'Sesuai Kampus Tujuan (' . strtoupper(trim($user->kampus_tujuan)) . ')';
        } elseif ($isKotaTujuanMatch) {
            $boost += 15.0;
            $reasons[] = 'Wilayah Studi Tujuan (' . ucwords(trim($user->kota_tujuan_studi)) . ')';
        }

        // --- ATURAN 2: Prioritas Utama Peminatan Jurusan / Program Studi ---
        $isMajorMatch = $this->matchMajorInterest($fullText, $user->peminatan);
        if ($isMajorMatch) {
            $boost += 18.0;
            $reasons[] = 'Sesuai Peminatan (' . ucwords(trim($user->peminatan)) . ')';
        }

        // --- ATURAN 3: Beasiswa Pemda Kota / Kabupaten Asal Kelahiran ---
        $isPemda = $this->matchPemda($beasiswa, $user->kota_asal);
        if ($isPemda) {
            $boost += 24.0;
            $reasons[] = 'Beasiswa Pemda ' . ucwords($user->kota_asal);
        }

        // Bantuan Biaya Hidup jika merantau mandiri (tidak ada keluarga di lokasi tujuan)
        if ($user->ada_keluarga_di_tujuan === 'tidak') {
            if (str_contains($fullText, 'biaya hidup') || str_contains($fullText, 'akomodasi') || str_contains($fullText, 'uang saku') || str_contains($fullText, 'living allowance') || str_contains($fullText, 'asrama') || str_contains($fullText, 'living cost')) {
                $boost += 6.0;
                $reasons[] = 'Tunjangan Biaya Hidup & Tempat Tinggal Rantau';
            }
        }

        // --- ATURAN 4: Kondisi Ekonomi vs Prestasi yang Diraih ---
        $isEconomicHardship = ($user->kekurangan_ekonomi === 'ya');
        $hasAchievements = !empty(trim($user->prestasi_diraih ?? ''));
        $isNeedBased = $this->isNeedBasedScholarship($beasiswa, $fullText);
        $isStrictMerit = $this->isStrictMeritScholarship($fullText);

        if ($isEconomicHardship) {
            if (!$hasAchievements) {
                if ($isNeedBased) {
                    $boost += 20.0;
                    $reasons[] = 'Bantuan Biaya Ekonomi (Tanpa Syarat Prestasi)';
                }

                if ($user->penyebab_ekonomi === 'bencana_alam') {
                    if (str_contains($fullText, 'bencana') || str_contains($fullText, 'afirmasi') || str_contains($fullText, 'keringanan') || str_contains($fullText, 'darurat')) {
                        $boost += 14.0;
                        $reasons[] = 'Bantuan Musibah Bencana Alam';
                    }
                }

                if ($isStrictMerit && !$isNeedBased) {
                    $penalty += 15.0;
                }
            } else {
                if ($isNeedBased) {
                    $boost += 15.0;
                    $reasons[] = 'Bantuan Finansial Ekonomi';
                }
                if ($isStrictMerit || str_contains($kategori, 'prestasi')) {
                    $boost += 16.0;
                    $reasons[] = 'Sesuai Prestasi yang Anda Miliki';
                }
            }
        } else {
            if (str_contains($kategori, 'prestasi') || $isStrictMerit) {
                $boost += 15.0;
                $reasons[] = 'Beasiswa Prestasi & Pengembangan Diri';
            }
            if ($isNeedBased && !str_contains($kategori, 'prestasi')) {
                $penalty += 18.0;
            }
        }

        // --- Kecocokan Jenjang S1 / Calon Mahasiswa Baru ---
        if (str_contains($fullText, 's1') || str_contains($fullText, 'sarjana') || str_contains($fullText, 'sma') || str_contains($fullText, 'smk') || str_contains($fullText, 'mahasiswa baru')) {
            $boost += 4.0;
        }

        // Hitung skor akhir dengan pembatasan rentang 45.0% s/d 99.5%
        $finalScore = min(99.5, max(45.0, round($baseScore + $boost - $penalty, 1)));

        return [
            'final_score' => $finalScore,
            'reasons' => array_values(array_unique($reasons)),
            'is_kampus' => $isKampusMatch,
            'is_major' => $isMajorMatch,
            'is_pemda' => $isPemda,
            'is_target' => $isTarget,
        ];
    }

    /**
     * Cek apakah beasiswa hanya untuk jenjang Pascasarjana (S2/S3) dan tidak mencakup S1/SMA
     */
    public function isPostgraduateOnlyScholarship(string $fullText): bool
    {
        $hasPostgrad = str_contains($fullText, 'khusus s2')
            || str_contains($fullText, 'khusus magister')
            || str_contains($fullText, 'khusus pascasarjana')
            || str_contains($fullText, 'beasiswa s2')
            || str_contains($fullText, 'beasiswa s3')
            || str_contains($fullText, 'program magister')
            || str_contains($fullText, 'program doktoral');

        if (!$hasPostgrad) {
            return false;
        }

        $hasUndergrad = str_contains($fullText, 's1')
            || str_contains($fullText, 'sarjana')
            || str_contains($fullText, 'd3')
            || str_contains($fullText, 'd4')
            || str_contains($fullText, 'sma')
            || str_contains($fullText, 'smk');

        return !$hasUndergrad;
    }

    /**
     * Cek apakah beasiswa merupakan beasiswa khusus Pemda daerah lain yang tidak sesuai dengan kota asal/tujuan siswa
     */
    public function isForeignPemdaScholarship(Beasiswa $b, ?string $kotaAsal, ?string $kotaTujuan): bool
    {
        $organizer = strtolower($b->penyelenggara_beasiswa ?? '');
        $nama = strtolower($b->nama_beasiswa ?? '');
        $link = strtolower($b->link_pendaftaran ?? '');
        $deskripsi = strtolower($b->deskripsi_beasiswa ?? '');
        $combined = "{$nama} {$organizer} {$deskripsi} {$link}";

        // Daftar domain instansi pusat/nasional yang BUKAN Pemda daerah
        $nationalGovDomains = [
            'kemdikbud.go.id',
            'kemendikdasmen.go.id',
            'kemdiktisaintek.go.id',
            'kemenag.go.id',
            'kominfo.go.id',
            'komdigi.go.id',
            'kemenkeu.go.id',
            'perpusnas.go.id',
            'bpjsketenagakerjaan.go.id',
            'brin.go.id',
            'bps.go.id',
            'bi.go.id',
            'ojk.go.id',
            'kemenpora.go.id',
            'kemensos.go.id',
            'bumn.go.id',
            'Indonesia.go.id',
            'ri.go.id'
        ];
        foreach ($nationalGovDomains as $natDomain) {
            if (str_contains($organizer, strtolower($natDomain)) || str_contains($link, strtolower($natDomain))) {
                return false;
            }
        }

        // Deteksi apakah beasiswa ini adalah beasiswa Pemda / Pemkot / Pemkab daerah tertentu
        $isRegionalGov = false;
        if (preg_match('/([a-z0-9-]+)(kota|kab|prov)\.go\.id/i', $combined)) {
            $isRegionalGov = true;
        } elseif (str_contains($organizer, '.go.id') && (str_contains($combined, 'pemkot') || str_contains($combined, 'pemkab') || str_contains($combined, 'pemprov') || str_contains($combined, 'pemerintah kota') || str_contains($combined, 'pemerintah kabupaten') || str_contains($combined, 'dinas pendidikan'))) {
            $isRegionalGov = true;
        } elseif (preg_match('/\b(pemkot|pemkab|pemerintah kota|pemerintah kabupaten|beasiswa pemda)\s+[a-z]{3,}/i', $nama . ' ' . $organizer)) {
            $isRegionalGov = true;
        }

        if (!$isRegionalGov) {
            return false;
        }

        // Jika beasiswa Pemda daerah, hanya loloskan apabila cocok dengan kota_asal atau kota_tujuan_studi siswa
        if ($this->matchPemda($b, $kotaAsal) || $this->matchPemda($b, $kotaTujuan)) {
            return false;
        }

        return true;
    }

    /**
     * Cek apakah beasiswa perusahaan/swasta/yayasan mensyaratkan asal/KTP/domisili kota/kabupaten/provinsi tertentu
     * yang bukan merupakan kota asal siswa.
     */
    public function isForeignRegionalDomicileScholarship(string $fullText, ?string $kotaAsal): bool
    {
        if (empty(trim($kotaAsal ?? ''))) {
            return false;
        }

        // Jika siswa berasal dari daerah yang memang disebut di teks beasiswa, jangan disaring
        if ($this->matchCity($fullText, $kotaAsal)) {
            return false;
        }

        $pattern = '/\b(?:asal|berasal dari|warga|penduduk|domisili|berdomisili di|ber-?ktp|ktp|kartu keluarga|putra(?:\s*\/\s*putri)?(?:\s+daerah)?)\s+(?:kota|kabupaten|kab\.?|provinsi)\s+([a-z]{3,}(?:\s+[a-z]{3,})?)/i';
        if (!preg_match_all($pattern, $fullText, $matches)) {
            return false;
        }

        $ignoredWords = [
            'indonesia', 'setempat', 'sekitar', 'tertentu', 'masing',
            'tersebut', 'wilayah', 'negara', 'di', 'atau', 'dan', 'yang', 'mana', 'asal'
        ];

        foreach ($matches[1] as $candidate) {
            $firstWord = explode(' ', trim(strtolower($candidate)))[0] ?? '';
            if ($firstWord !== '' && !in_array($firstWord, $ignoredWords, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek apakah beasiswa adalah beasiswa internal kampus spesifik yang BUKAN kampus tujuan siswa
     */
    public function isForeignCampusScholarship(Beasiswa $b, string $fullText, ?string $kampusTujuan): bool
    {
        if (empty($kampusTujuan)) {
            return false;
        }

        // Jika beasiswa ini cocok dengan kampus tujuan siswa, jangan di-filter!
        if ($this->matchCampus($fullText, $kampusTujuan)) {
            return false;
        }

        $organizer = strtolower($b->penyelenggara_beasiswa ?? '');
        $link = strtolower($b->link_pendaftaran ?? '');
        $nama = strtolower($b->nama_beasiswa ?? '');

        // Jika penyelenggara berasal dari domain kampus (.ac.id) lain
        if (str_contains($organizer, '.ac.id') || str_contains($link, '.ac.id')) {
            return true;
        }

        // Cek apakah nama beasiswa / penyelenggara secara spesifik menyebut kampus lain di daftar alias
        foreach (self::CAMPUS_ALIASES as $key => $aliases) {
            foreach ($aliases as $alias) {
                if (strlen($alias) >= 4 && (str_contains($organizer, $alias) || str_contains($nama, $alias))) {
                    return true;
                }
            }
        }

        // Deteksi penyelenggara atau judul yang menyebut institusi perguruan tinggi spesifik
        // (tetap menyaring beasiswa internal kampus lain walau link pendaftarannya Instagram/non-.ac.id)
        $cleanNama = preg_replace('/https?:\/\/\S+/i', '', $nama);
        $institutionPattern = '/\b(?:universitas|universiras|university|institut|politeknik|sekolah\s+tinggi|stie|stikom|stim|amikom|akademi|uin|iain)\b/i';

        if (preg_match($institutionPattern, $organizer) || preg_match($institutionPattern, $cleanNama)) {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah beasiswa dikhususkan secara eksklusif untuk jurusan tertentu yang bertentangan dengan peminatan siswa
     */
    public function isConflictingExclusiveMajor(string $fullText, ?string $peminatan): bool
    {
        if (empty($peminatan)) {
            return false;
        }

        $peminatanLower = strtolower($peminatan);

        // 1. Beasiswa khusus Kader Ulama / Ilmu Hadis / Tafsir / Pesantren ketat
        $isExclusiveIslamicUlama = str_contains($fullText, 'kader ulama')
            || str_contains($fullText, 'ilmu hadis')
            || str_contains($fullText, 'ilmu haids')
            || str_contains($fullText, 'ilmu falak')
            || str_contains($fullText, 'kitab kuning');

        if ($isExclusiveIslamicUlama) {
            if (!str_contains($peminatanLower, 'agama') && !str_contains($peminatanLower, 'islam') && !str_contains($peminatanLower, 'syariah') && !str_contains($peminatanLower, 'ulama')) {
                return true;
            }
        }

        // 2. Beasiswa khusus Kedokteran / Dokter Spesialis / Keperawatan murni
        $isExclusiveMedical = (str_contains($fullText, 'khusus mahasiswa kedokteran') || str_contains($fullText, 'khusus fakultas kedokteran') || str_contains($fullText, 'beasiswa dokter'))
            && !str_contains($fullText, 'teknik') && !str_contains($fullText, 'ekonomi') && !str_contains($fullText, 'semua jurusan');

        if ($isExclusiveMedical) {
            if (!str_contains($peminatanLower, 'dokter') && !str_contains($peminatanLower, 'kesehatan') && !str_contains($peminatanLower, 'medis') && !str_contains($peminatanLower, 'farmasi') && !str_contains($peminatanLower, 'keperawatan')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek kecocokan Peminatan Jurusan siswa dengan teks kriteria beasiswa
     */
    public function matchMajorInterest(string $fullText, ?string $peminatan): bool
    {
        if (empty($peminatan)) {
            return false;
        }

        $peminatanClean = strtolower(trim($peminatan));

        // 1. Cek potongan kata langsung dari input peminatan user (misal "Teknik Informatika", "Manajemen")
        $parts = preg_split('/[,\/&]+/', $peminatanClean);
        foreach ($parts as $part) {
            $part = trim($part);
            if (strlen($part) >= 4 && str_contains($fullText, $part)) {
                return true;
            }
        }

        // 2. Cek menggunakan kamus sinonim rumpun bidang studi
        foreach (self::MAJOR_SYNONYMS as $groupKey => $keywords) {
            $userMatchesGroup = str_contains($peminatanClean, $groupKey);
            if (!$userMatchesGroup) {
                foreach ($keywords as $kw) {
                    if (strlen(trim($kw)) >= 4 && str_contains($peminatanClean, trim($kw))) {
                        $userMatchesGroup = true;
                        break;
                    }
                }
            }

            if ($userMatchesGroup) {
                foreach ($keywords as $kw) {
                    if (str_contains($fullText, $kw)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Cek apakah beasiswa berasal dari Pemerintah Daerah (Pemda / Pemkot / Pemkab / Dinas) kota asal user
     */
    public function matchPemda(Beasiswa $b, ?string $kotaAsal): bool
    {
        if (empty($kotaAsal)) {
            return false;
        }
        $kota = trim(strtolower(preg_replace('/^(kota|kabupaten|kab\.|kab)\s+/i', '', $kotaAsal)));
        if (strlen($kota) < 3) {
            return false;
        }

        $organizer = strtolower($b->penyelenggara_beasiswa ?? '');
        $nama = strtolower($b->nama_beasiswa ?? '');
        $link = strtolower($b->link_pendaftaran ?? '');
        $deskripsi = strtolower($b->deskripsi_beasiswa ?? '');
        $combined = "{$nama} {$organizer} {$deskripsi} {$link}";

        // 1. Cek Domain instansi: surabaya.go.id, kedirikota.go.id, jemberkab.go.id, bogorkab.go.id, dll.
        if (
            str_contains($organizer, "{$kota}.go.id") || str_contains($organizer, "{$kota}kab.go.id") || str_contains($organizer, "{$kota}kota.go.id")
            || str_contains($link, "{$kota}.go.id") || str_contains($link, "{$kota}kab.go.id") || str_contains($link, "{$kota}kota.go.id")
        ) {
            return true;
        }

        // 2. Pemkot / Pemkab / Dinas Pola
        $pemdaPatterns = [
            "pemkot {$kota}",
            "pemkab {$kota}",
            "pemerintah kota {$kota}",
            "pemerintah kabupaten {$kota}",
            "dinas pendidikan kota {$kota}",
            "dinas pendidikan kabupaten {$kota}",
            "pemda {$kota}",
            "beasiswa pemkot {$kota}",
            "beasiswa pemkab {$kota}"
        ];
        foreach ($pemdaPatterns as $pattern) {
            if (str_contains($organizer, $pattern) || str_contains($nama, $pattern)) {
                return true;
            }
        }

        // 3. Persyaratan KTP / KK / Warga daerah setempat
        $citizenPatterns = [
            "ktp {$kota}",
            "kk {$kota}",
            "warga {$kota}",
            "penduduk {$kota}",
            "ktp & kk daerah salinan kartu tanda penduduk dan kartu keluarga kota {$kota}",
            "pemerintah kota {$kota}",
            "pemerintah kabupaten {$kota}"
        ];
        foreach ($citizenPatterns as $pattern) {
            if (str_contains($combined, $pattern) && (str_contains($combined, 'pemkot') || str_contains($combined, 'pemkab') || str_contains($combined, 'pemerintah') || str_contains($combined, '.go.id'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek kecocokan spesifik dengan Kampus Tujuan
     */
    public function matchCampus(string $fullText, ?string $kampusTujuan): bool
    {
        if (empty($kampusTujuan)) {
            return false;
        }

        $kampus = trim(strtolower($kampusTujuan));
        if ($kampus === '') {
            return false;
        }

        foreach (self::CAMPUS_ALIASES as $key => $aliases) {
            if ($kampus === $key || in_array($kampus, $aliases) || str_contains($kampus, $key)) {
                foreach ($aliases as $alias) {
                    // Gunakan batas kata untuk singkatan pendek (<= 3 huruf seperti ui, ub, um)
                    if (strlen($alias) <= 3) {
                        if (preg_match('/\b' . preg_quote($alias, '/') . '\b/i', $fullText)) {
                            return true;
                        }
                    } elseif (str_contains($fullText, $alias)) {
                        return true;
                    }
                }
            }
        }

        if (strlen($kampus) >= 4 && str_contains($fullText, $kampus)) {
            return true;
        }

        return false;
    }

    /**
     * Cek kecocokan spesifik dengan Kota Tujuan Studi
     */
    public function matchCity(string $fullText, ?string $kotaTujuan): bool
    {
        if (empty($kotaTujuan)) {
            return false;
        }

        $kota = trim(strtolower(preg_replace('/^(kota|kabupaten|kab\.|kab)\s+/i', '', $kotaTujuan)));
        if (strlen($kota) >= 3 && str_contains($fullText, $kota)) {
            return true;
        }

        return false;
    }

    /**
     * Cek kecocokan daerah tujuan studi atau kampus tujuan
     */
    public function matchTargetStudy(string $fullText, ?string $kotaTujuan, ?string $kampusTujuan): bool
    {
        return $this->matchCampus($fullText, $kampusTujuan) || $this->matchCity($fullText, $kotaTujuan);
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
            ->limit(self::MAX_RECOMMENDATIONS)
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
