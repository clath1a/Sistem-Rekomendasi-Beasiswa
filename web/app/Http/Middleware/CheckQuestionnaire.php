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
            
            // If the user hasn't filled out their education background, force them to questionnaire
            if (empty($user->pendidikan_terakhir)) {
                return redirect('/kuisioner')->with('warning', 'Harap lengkapi profil kuisioner Anda terlebih dahulu.');
            }
        }

        return $next($request);
    }
}
