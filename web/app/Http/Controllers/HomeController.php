<?php

namespace App\Http\Controllers;

use App\Models\Beasiswa;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        // Get 5 latest active scholarships
        $beasiswas = Beasiswa::where('status_aktif', 1)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('home', compact('beasiswas'));
    }
}
