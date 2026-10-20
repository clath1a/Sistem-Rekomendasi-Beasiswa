<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     * Memastikan hanya pengguna dengan role 'admin' yang dapat mengakses rute panel admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('login')->withErrors([
                'email' => 'Akses ditolak. Halaman ini hanya dapat diakses oleh Administrator.',
            ]);
        }

        return $next($request);
    }
}
