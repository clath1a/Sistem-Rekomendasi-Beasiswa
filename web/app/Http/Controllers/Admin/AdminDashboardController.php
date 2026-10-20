<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Beasiswa;
use App\Models\Rekomendasi;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_beasiswa' => Beasiswa::count(),
            'beasiswa_aktif' => Beasiswa::where('status_aktif', 1)->count(),
            'total_siswa' => User::where('role', 'siswa')->count(),
            'total_admin' => User::where('role', 'admin')->count(),
            'total_rekomendasi' => Rekomendasi::count(),
        ];

        $recentScholarships = Beasiswa::orderBy('created_at', 'desc')->limit(5)->get();
        $recentUsers = User::where('role', 'siswa')->orderBy('created_at', 'desc')->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'recentScholarships', 'recentUsers'));
    }
}
