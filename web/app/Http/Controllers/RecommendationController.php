<?php

namespace App\Http\Controllers;

use App\Models\Beasiswa;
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
        // 1. Jika login sebagai Admin, tampilkan katalog seluruh beasiswa
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->role === 'admin') {
            $recommendations = Beasiswa::where('status_aktif', 1)->orderBy('idbeasiswa', 'asc')->get();
            return view('recommendations.index', compact('recommendations'));
        }

        // Cek apakah user sudah memiliki catatan rekomendasi di MySQL
        $recommendations = $this->recommendationService->getUserRecommendations($user);

        // Jika belum ada rekomendasi yang tercatat atau ada request refresh, hitung ulang via FastAPI
        if ($recommendations->isEmpty() || $request->has('refresh')) {
            $recommendations = $this->recommendationService->generateRecommendationsForUser($user);
        }

        return view('recommendations.index', compact('recommendations', 'user'));
    }
}
