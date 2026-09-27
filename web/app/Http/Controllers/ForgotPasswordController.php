<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ForgotPasswordController extends Controller
{
    /**
     * Tampilkan formulir reset / ganti password langsung
     */
    public function showForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Langsung ganti password di baris tabel database (User / Admin)
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal harus 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $email = trim($request->email);
        $user = User::where('email', $email)->first();
        $admin = Admin::where('email', $email)->first();

        if (!$user && !$admin) {
            return back()->withErrors([
                'email' => 'Alamat email tidak terdaftar dalam sistem kami.',
            ])->withInput();
        }

        $newHashedPassword = Hash::make($request->password);

        // Update di tabel users jika akun siswa / user
        if ($user) {
            $user->update([
                'password' => $newHashedPassword,
            ]);
        }

        // Update di tabel admins jika akun admin
        if ($admin) {
            $admin->update([
                'password' => $newHashedPassword,
            ]);
        }

        return redirect()->route('login')->with('success', 'Password akun ' . e($email) . ' berhasil diperbarui! Silakan masuk dengan password baru.');
    }
}
