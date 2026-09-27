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
            'pendidikan_terakhir' => 'required|string|max:255',
            'asal_pendidikan' => 'required|string|max:255',
            'prestasi_diraih' => 'nullable|string',
            'pengalaman_organisasi' => 'nullable|string',
            'peminatan' => 'required|string',
        ]);

        $user = Auth::user();
        
        // Combine all text for Deep Learning recommendation
        $combinedText = implode(' ', array_filter([
            $request->pendidikan_terakhir,
            $request->asal_pendidikan,
            $request->prestasi_diraih,
            $request->pengalaman_organisasi,
            $request->peminatan,
        ]));

        $user->update([
            'tanggal_lahir' => $request->tanggal_lahir,
            'pendidikan_terakhir' => $request->pendidikan_terakhir,
            'asal_pendidikan' => $request->asal_pendidikan,
            'prestasi_diraih' => $request->prestasi_diraih,
            'pengalaman_organisasi' => $request->pengalaman_organisasi,
            'peminatan' => $request->peminatan,
            'text_profile_combined' => $combinedText,
        ]);

        // Generate and record deep learning recommendations immediately
        $this->recommendationService->generateRecommendationsForUser($user);

        return redirect()->route('recommendation.index')->with('success', 'Profil berhasil diperbarui. Rekomendasi beasiswa telah dihitung ulang.');
    }
}
