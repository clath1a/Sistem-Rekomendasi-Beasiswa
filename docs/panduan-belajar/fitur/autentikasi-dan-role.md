# Fitur 01 — Autentikasi & Manajemen Role (End-to-End)

## 1. Tujuan Fitur
Mengatur akses pengguna ke aplikasi Bertsi: mendaftar sebagai siswa baru, masuk ke sistem dengan pemisahan otomatis tujuan halaman (`admin` -> `/admin`, `siswa` -> `/rekomendasi`), keluar dengan aman, dan mengganti password.

## 2. Alur End-to-End

| Lapisan | Implementasi Aktual |
| :--- | :--- |
| **Interaksi Pengguna** | Mengisi form Login (`/login`), Register (`/register`), Lupa Password (`/forgot-password`), atau klik tombol **Keluar** di Navbar |
| **Frontend View** | `web/resources/views/auth/login.blade.php`, `register.blade.php`, `forgot-password.blade.php`, `components/navbar.blade.php` |
| **Route** | `web/routes/web.php` baris 21–30 (`middleware('guest')`) dan baris 34 (`POST /logout` di `middleware('auth')`) |
| **Controller** | `AuthController.php` (baris 12–72) & `ForgotPasswordController.php` (baris 14–49) |
| **Model & Database** | `App\Models\User` -> tabel `users` (kolom `email`, `password`, `role`) & tabel `sessions` |

## 3. Bedah Kode Penting

### A. Login & Regenerasi Sesi (`AuthController.php`, Baris 17–37)
```php
public function login(Request $request)
{
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();

        if (Auth::user()->isAdmin()) {
            return redirect()->intended('/admin')->with('success', 'Selamat datang kembali, Administrator!');
        }

        return redirect()->intended('/rekomendasi');
    }

    return back()->withErrors([
        'email' => 'Kombinasi email dan password yang Anda masukkan tidak sesuai.',
    ])->onlyInput('email');
}
```
- `Auth::attempt($credentials)`: Mencari user berdasarkan `email` lalu memverifikasi password menggunakan `Hash::check()` (bcrypt).
- `$request->session()->regenerate()`: Praktik keamanan penting untuk mencegah serangan *Session Fixation*.
- `->onlyInput('email')`: Jika login gagal, email tetap terisi di form agar user tidak mengetik ulang, tetapi password **sengaja tidak** dikembalikan.

### B. Register Siswa (`AuthController.php`, Baris 44–62)
- Memvalidasi `email` dengan aturan `unique:users` dan `password` minimal 8 karakter + `confirmed` (harus sama dengan field `password_confirmation`).
- Role selalu dikunci `'role' => 'siswa'` (pengguna publik tidak bisa mendaftar sendiri sebagai admin).
- Setelah `User::create(...)`, langsung menjalankan `Auth::login($user)` dan mengarahkan siswa ke `/kuisioner`.

### C. Reset Password Langsung (`ForgotPasswordController.php`, Baris 22–49)
- Menerima `email`, `password`, dan `password_confirmation`, mencari `User::where('email', $email)->first()`, lalu langsung menimpa kolom `password` dengan `Hash::make($request->password)`.

> [!CAUTION]
> **Temuan Keamanan Penting (Audit)**: `ForgotPasswordController::resetPassword()` saat ini melakukan reset password **langsung tanpa verifikasi email/token/OTP**. Artinya, siapa saja yang mengetahui alamat email akun siswa atau admin (misalnya `admin@beasiswa.id`) dapat mengganti password akun tersebut. Hal ini dicatat sebagai temuan prioritas tinggi di [`../laporan/audit-source-code.md`](../laporan/audit-source-code.md) dan [`../14-persiapan-sidang.md`](../14-persiapan-sidang.md).

## 4. Pengujian & Verifikasi Manual
1. Daftar akun siswa baru di `/register` -> pastikan otomatis masuk dan diarahkan ke `/kuisioner`.
2. Coba akses `/admin` memakai akun siswa -> pastikan ditolak `AdminMiddleware` dan diarahkan ke `/login`.
3. Login sebagai admin -> pastikan diarahkan ke `/admin` dan menu Navbar berubah menjadi 4 menu Admin.

---
*Kembali ke [Daftar Fitur](./index.md) | Lanjut ke [Fitur 02 — Kuesioner Profil Siswa](./kuesioner-profil-siswa.md).*
