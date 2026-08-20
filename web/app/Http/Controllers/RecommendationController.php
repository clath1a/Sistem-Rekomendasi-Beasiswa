<?php

namespace App\Http\Controllers;

use App\Models\Beasiswa;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function index()
    {
        // For now, we use dummy recommendations
        // We will fetch 6 random scholarships and assign a fake similarity score
        $recommendations = Beasiswa::where('status_aktif', 1)->inRandomOrder()->limit(6)->get()->map(function($beasiswa) {
            $beasiswa->similarity_score = rand(70, 98) + (rand(0, 99) / 100); // e.g. 85.45
            return $beasiswa;
        })->sortByDesc('similarity_score');

        return view('recommendations.index', compact('recommendations'));
    }
}
