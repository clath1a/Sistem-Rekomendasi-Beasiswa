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
        // Admin tidak perlu kuesioner profil
        if (Auth::guard('admin')->check()) {
            return $next($request);
        }

        // Cek user siswa
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            
            // Jika siswa belum melengkapi jenjang pendidikan, arahkan ke kuesioner
            if (empty($user->pendidikan_terakhir)) {
                return redirect('/kuisioner')->with('warning', 'Harap lengkapi data kuisioner profil Anda terlebih dahulu.');
            }
        }

        return $next($request);
    }
}
