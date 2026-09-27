<?php

namespace App\Http\Controllers;

use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RecommendationController extends Controller
{
    protected $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        // Cek apakah user sudah memiliki catatan rekomendasi di MySQL
        $recommendations = $this->recommendationService->getUserRecommendations($user);

        // Jika belum ada rekomendasi yang tercatat atau ada request refresh, hitung ulang via FastAPI
        if ($recommendations->isEmpty() || $request->has('refresh')) {
            $recommendations = $this->recommendationService->generateRecommendationsForUser($user);
        }

        return view('recommendations.index', compact('recommendations'));
    }
}
