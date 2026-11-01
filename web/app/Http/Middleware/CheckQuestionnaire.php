<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckQuestionnaire
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Admin tidak perlu kuesioner profil
            if ($user->role === 'admin') {
                return $next($request);
            }

            // Jika siswa belum melengkapi data asal sekolah / kota asal pada kuesioner, arahkan ke kuesioner
            if (empty($user->asal_pendidikan) || empty($user->kota_asal)) {
                return redirect('/kuisioner')->with('warning', 'Harap lengkapi data kuisioner profil Anda terlebih dahulu.');
            }
        }

        return $next($request);
    }
}
