<?php

namespace App\Http\Controllers;

use App\Models\Beasiswa;
use App\Models\Rekomendasi;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ScholarshipController extends Controller
{
    protected $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }

    public function show($id)
    {
        $beasiswa = Beasiswa::findOrFail($id);

        if (Auth::check() && Auth::user()->role === 'siswa') {
            $user = Auth::user();
            $rec = Rekomendasi::where('users_id', $user->idusers)
                ->where('beasiswa_id', $beasiswa->idbeasiswa)
                ->first();

            if ($rec) {
                $beasiswa->similarity_score = $rec->similarity_score;
                $beasiswa->ranking = $rec->ranking;
                $beasiswa->match_reasons = is_array($rec->match_reasons)
                    ? $rec->match_reasons
                    : (json_decode($rec->match_reasons ?? '[]', true) ?: []);
            } else {
                $eval = $this->recommendationService->evaluateScholarshipCriteria($user, $beasiswa, 65.0);
                $beasiswa->match_reasons = $eval['reasons'] ?? [];
            }
        }

        return view('scholarships.show', compact('beasiswa'));
    }
}
