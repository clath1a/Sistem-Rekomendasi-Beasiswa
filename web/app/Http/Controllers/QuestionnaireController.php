<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuestionnaireController extends Controller
{
    public function index()
    {
        return view('questionnaire.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal_lahir' => 'required|date',
            'pendidikan_terakhir' => 'required|string|max:255',
            'asal_pendidikan' => 'required|string|max:255',
            'prestasi_diraih' => 'nullable|string',
            'pengalaman_organisasi' => 'nullable|string',
            'peminatan' => 'required|string',
        ]);

        $user = Auth::user();
        
        // Combine all text for ML recommendation
        $combinedText = implode(' ', [
            $request->pendidikan_terakhir,
            $request->asal_pendidikan,
            $request->prestasi_diraih,
            $request->pengalaman_organisasi,
            $request->peminatan,
        ]);

        $user->update([
            'tanggal_lahir' => $request->tanggal_lahir,
            'pendidikan_terakhir' => $request->pendidikan_terakhir,
            'asal_pendidikan' => $request->asal_pendidikan,
            'prestasi_diraih' => $request->prestasi_diraih,
            'pengalaman_organisasi' => $request->pengalaman_organisasi,
            'peminatan' => $request->peminatan,
            'text_profile_combined' => $combinedText,
        ]);

        return redirect('/rekomendasi')->with('success', 'Profil berhasil diperbarui. Berikut rekomendasi untuk Anda.');
    }
}
