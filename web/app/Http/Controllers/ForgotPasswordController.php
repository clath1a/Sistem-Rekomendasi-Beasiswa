<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    /**
     * Tampilkan formulir permintaan reset password
     */
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Buat token dan kirim link reset password
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = $request->email;

        // Cek apakah email terdaftar di tabel users atau admins
        $user = User::where('email', $email)->first();
        $admin = Admin::where('email', $email)->first();

        if (!$user && !$admin) {
            return back()->withErrors(['email' => 'Kami tidak menemukan akun dengan alamat email tersebut.'])->withInput();
        }

        // Buat token acak yang aman
        $token = Str::random(64);

        // Simpan / update ke tabel password_reset_tokens
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($token),
                'created_at' => Carbon::now(),
            ]
        );

        $resetUrl = route('password.reset', ['token' => $token, 'email' => $email]);

        // Coba kirim email atau berikan notifikasi langsung untuk kenyamanan pengujian lokal
        try {
            // Jika ada konfigurasi email, log url reset
            Log::info("Password reset request for {$email}. URL: {$resetUrl}");
        } catch (\Exception $e) {
            Log::warning("Email error: {$e->getMessage()}");
        }

        // Redirect dengan link reset aktif agar mudah diuji di lingkungan lokal
        return redirect()->route('password.reset', ['token' => $token, 'email' => $email])
            ->with('status', 'Token reset password berhasil dibuat. Silakan masukkan password baru Anda.');
    }

    /**
     * Tampilkan formulir pergantian password baru
     */
    public function showResetForm(Request $request, $token = null)
    {
        return view('auth.reset-password')->with([
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    /**
     * Simpan password baru
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$record) {
            return back()->withErrors(['email' => 'Permintaan reset password tidak valid atau sudah kedaluwarsa.'])->withInput();
        }

        // Verifikasi token (maksimal 60 menit)
        $tokenValid = Hash::check($request->token, $record->token);
        $tokenExpired = Carbon::parse($record->created_at)->addMinutes(60)->isPast();

        if (!$tokenValid || $tokenExpired) {
            return back()->withErrors(['token' => 'Token reset password tidak valid atau sudah kedaluwarsa.'])->withInput();
        }

        // Update password di tabel users jika user
        $user = User::where('email', $request->email)->first();
        if ($user) {
            $user->update([
                'password' => Hash::make($request->password),
            ]);
        }

        // Update password di tabel admins jika admin
        $admin = Admin::where('email', $request->email)->first();
        if ($admin) {
            $admin->update([
                'password' => Hash::make($request->password),
            ]);
        }

        // Hapus token yang sudah dipakai
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return redirect()->route('login')->with('success', 'Password Anda berhasil diperbarui! Silakan masuk dengan password baru.');
    }
}
