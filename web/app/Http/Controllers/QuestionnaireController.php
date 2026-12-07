<?php

namespace App\Http\Controllers;

use App\Models\Beasiswa;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuestionnaireController extends Controller
{
    protected $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }

    public function index()
    {
        $baseUniversities = [
            'Institut Pertanian Bogor (IPB)',
            'Institut Teknologi Bandung (ITB)',
            'Institut Teknologi Sepuluh Nopember (ITS)',
            'Politeknik Elektronika Negeri Surabaya (PENS)',
            'Telkom University',
            'UIN Sunan Ampel Surabaya (UINSA)',
            'Universitas Airlangga (UNAIR)',
            'Universitas Bina Nusantara (BINUS)',
            'Universitas Brawijaya (UB)',
            'Universitas Ciputra (UC)',
            'Universitas Dinamika (STIKOM Surabaya)',
            'Universitas Diponegoro (UNDIP)',
            'Universitas Gadjah Mada (UGM)',
            'Universitas Hasanuddin (UNHAS)',
            'Universitas Indonesia (UI)',
            'Universitas Jember (UNEJ)',
            'Universitas Katolik Soegijapranata (UNIKA)',
            'Universitas Kristen Petra',
            'Universitas Muhammadiyah Malang (UMM)',
            'Universitas Negeri Malang (UM)',
            'Universitas Negeri Surabaya (UNESA)',
            'Universitas Padjadjaran (UNPAD)',
            'Universitas Surabaya (UBAYA)',
            'Universitas Trisakti',
            'UPN Veteran',
        ];

        $universities = $baseUniversities;
        try {
            $dbOrganizers = Beasiswa::where('status_aktif', 1)
                ->whereNotNull('penyelenggara_beasiswa')
                ->distinct()
                ->pluck('penyelenggara_beasiswa');

            $knownLower = implode(' | ', array_map('strtolower', $baseUniversities));
            foreach ($dbOrganizers as $org) {
                $orgTrim = trim((string) $org);
                if ($orgTrim === '') {
                    continue;
                }
                if (preg_match('/\b(universitas|institut|politeknik|sekolah tinggi|stikom|uin|iain|upn)\b/i', $orgTrim)) {
                    $orgClean = strtolower(preg_replace('/\s*\([^)]*\)/', '', $orgTrim));
                    if (!str_contains($knownLower, $orgClean)) {
                        $universities[] = $orgTrim;
                        $knownLower .= ' | ' . $orgClean;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Gunakan daftar universitas bawaan jika database belum siap
        }

        natcasesort($universities);
        $universities = array_values($universities);

        $user = Auth::user();
        $hasCompletedProfile = !empty($user?->kota_asal);
        $maxBirthDate = date('Y-m-d', strtotime('-12 years'));
        $minBirthDate = '1950-01-01';
        $currentKampus = old('kampus_tujuan', $user?->kampus_tujuan ?? '');
        if ($currentKampus !== '' && !in_array($currentKampus, $universities, true)) {
            array_unshift($universities, $currentKampus);
        }

        $keluargaDefault = old('ada_keluarga_di_tujuan', $user?->ada_keluarga_di_tujuan ?? 'tidak');
        $ekonomiDefault = old('kekurangan_ekonomi', $user?->kekurangan_ekonomi ?? 'tidak');
        $penyebabDefault = old('penyebab_ekonomi', $user?->penyebab_ekonomi ?? 'kurang_mampu');

        $penyebabList = [
            'kurang_mampu' => 'Keluarga Kurang Mampu / Prasejahtera',
            'bencana_alam' => 'Terdampak Bencana Alam',
            'tidak_ada'    => 'Keterbatasan Finansial Lainnya',
        ];

        return view('questionnaire.index', compact(
            'universities',
            'hasCompletedProfile',
            'maxBirthDate',
            'minBirthDate',
            'currentKampus',
            'keluargaDefault',
            'ekonomiDefault',
            'penyebabDefault',
            'penyebabList'
        ));
    }

    public function store(Request $request)
    {
        $minBirthDate = '1950-01-01';
        $maxBirthDate = date('Y-m-d', strtotime('-12 years'));

        $request->validate([
            'tanggal_lahir' => "required|date|after_or_equal:{$minBirthDate}|before_or_equal:{$maxBirthDate}",
            'kota_asal' => 'required|string|max:255',
            'pendidikan_terakhir' => 'nullable|string|max:255',
            'asal_pendidikan' => 'required|string|max:255',
            'kota_tujuan_studi' => 'required|string|max:255',
            'kampus_tujuan' => 'required|string|max:255',
            'ada_keluarga_di_tujuan' => 'required|in:ya,tidak',
            'kekurangan_ekonomi' => 'required|in:ya,tidak',
            'penyebab_ekonomi' => 'nullable|string|max:50',
            'peminatan' => 'required|string',
            'prestasi_diraih' => 'nullable|string',
            'pengalaman_organisasi' => 'nullable|string',
        ], [
            'kampus_tujuan.required' => 'Kampus tujuan wajib diisi.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak valid (minimal berusia 12 tahun dan tidak boleh hari ini).',
            'tanggal_lahir.after_or_equal' => 'Tanggal lahir tidak valid.',
        ]);

        $user = Auth::user();
        $jenjangPendidikan = 'SMA/SMK';
        
        // Susun narasi profil terstruktur dalam bahasa Indonesia untuk pencocokan rekomendasi
        $penyebabEkonomi = $request->kekurangan_ekonomi === 'ya' 
            ? ($request->penyebab_ekonomi ?: 'kurang_mampu') 
            : 'tidak_ada';

        $narrative = [];
        $narrative[] = "Kota asal kelahiran atau domisili: " . $request->kota_asal . ".";
        $narrative[] = "Pendidikan saat ini: siswa SMA/SMK sederajat asal sekolah " . $request->asal_pendidikan . " (calon mahasiswa S1).";
        $narrative[] = "Rencana studi lanjut S1 menuju kota: " . $request->kota_tujuan_studi . ($request->kampus_tujuan ? ", perguruan tinggi tujuan: " . $request->kampus_tujuan : "") . ".";
        $narrative[] = "Keberadaan keluarga di wilayah tujuan: " . ($request->ada_keluarga_di_tujuan === 'ya' ? 'Ada keluarga di daerah tujuan' : 'Tidak ada keluarga di daerah tujuan (merantau mandiri)') . ".";
        $narrative[] = "Bidang minat dan program studi S1: " . $request->peminatan . ".";

        if ($request->kekurangan_ekonomi === 'ya') {
            $sebabText = match($penyebabEkonomi) {
                'bencana_alam' => 'terdampak bencana alam',
                'kurang_mampu' => 'keluarga kurang mampu atau prasejahtera',
                default => 'keterbatasan ekonomi keluarga'
            };
            $narrative[] = "Kondisi ekonomi: Mengalami kendala ekonomi karena {$sebabText}, membutuhkan beasiswa bantuan biaya kuliah, UKT, dan bantuan finansial.";
        } else {
            $narrative[] = "Kondisi ekonomi: Mampu / mandiri secara finansial.";
        }

        if (!empty(trim($request->prestasi_diraih ?? ''))) {
            $narrative[] = "Prestasi yang pernah diraih: " . $request->prestasi_diraih . ".";
        } else {
            $narrative[] = "Tidak memiliki sertifikat prestasi khusus, mengutamakan beasiswa bantuan ekonomi.";
        }

        if (!empty(trim($request->pengalaman_organisasi ?? ''))) {
            $narrative[] = "Pengalaman organisasi: " . $request->pengalaman_organisasi . ".";
        }

        $combinedText = implode(' ', $narrative);

        $user->update([
            'tanggal_lahir' => $request->tanggal_lahir,
            'kota_asal' => $request->kota_asal,
            'pendidikan_terakhir' => $jenjangPendidikan,
            'asal_pendidikan' => $request->asal_pendidikan,
            'kota_tujuan_studi' => $request->kota_tujuan_studi,
            'kampus_tujuan' => $request->kampus_tujuan,
            'ada_keluarga_di_tujuan' => $request->ada_keluarga_di_tujuan,
            'kekurangan_ekonomi' => $request->kekurangan_ekonomi,
            'penyebab_ekonomi' => $penyebabEkonomi,
            'peminatan' => $request->peminatan,
            'prestasi_diraih' => $request->prestasi_diraih,
            'pengalaman_organisasi' => $request->pengalaman_organisasi,
            'text_profile_combined' => $combinedText,
        ]);

        // Generate and record deep learning recommendations immediately
        $this->recommendationService->generateRecommendationsForUser($user);

        return redirect()->route('recommendation.index')->with('success', 'Profil kuesioner berhasil diperbarui. Rekomendasi beasiswa telah otomatis dihitung ulang sesuai preferensi Anda.');
    }
}
