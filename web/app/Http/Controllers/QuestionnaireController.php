<?php

namespace App\Http\Controllers;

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
        return view('questionnaire.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal_lahir' => 'required|date',
            'kota_asal' => 'required|string|max:255',
            'pendidikan_terakhir' => 'nullable|string|max:255',
            'asal_pendidikan' => 'required|string|max:255',
            'kota_tujuan_studi' => 'required|string|max:255',
            'kampus_tujuan' => 'nullable|string|max:255',
            'ada_keluarga_di_tujuan' => 'required|in:ya,tidak',
            'kekurangan_ekonomi' => 'required|in:ya,tidak',
            'penyebab_ekonomi' => 'nullable|string|max:50',
            'peminatan' => 'required|string',
            'prestasi_diraih' => 'nullable|string',
            'pengalaman_organisasi' => 'nullable|string',
        ]);

        $user = Auth::user();
        $jenjangPendidikan = 'SMA/SMK';
        
        // Buat narasi profil terstruktur dalam bahasa Indonesia untuk embedding model Deep Learning IndoBERT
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
