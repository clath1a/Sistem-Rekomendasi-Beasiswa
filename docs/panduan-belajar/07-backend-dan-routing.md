# Bab 07 — Bedah Backend & Routing Laravel

## 1. Tujuan Pembelajaran

Setelah mempelajari bab ini, Anda diharapkan mampu:
- Membaca seluruh peta route di `web/routes/web.php` (38 route aktif) beserta pengelompokan middleware-nya.
- Memahami cara kerja `AdminMiddleware` dan `CheckQuestionnaire` baris demi baris.
- Memahami pola **Dependency Injection** di Controller Laravel (contoh: `QuestionnaireController`, `RecommendationController`).
- Memahami fungsi seluruh 11 Controller dan 3 Service di folder `web/app/`.

## 2. Prasyarat

- Sudah membaca [Bab 02](./02-fondasi-pemrograman.md), [Bab 05](./05-database-dan-relasi.md), dan [Bab 06](./06-alur-kerja-aplikasi.md).

---

## 3. Peta Lokasi File Backend

| Path File | Peran |
| :--- | :--- |
| `web/routes/web.php` | Definisi seluruh 38 route web (publik, guest, auth, siswa, admin) |
| `web/app/Http/Middleware/AdminMiddleware.php` | Menjaga semua route `/admin/*` agar hanya bisa diakses `role = admin` |
| `web/app/Http/Middleware/CheckQuestionnaire.php` | Memaksa siswa melengkapi kuesioner sebelum akses `/rekomendasi` & `/beasiswa/{id}` |
| `web/app/Http/Controllers/HomeController.php` | Halaman Beranda (`/`) — 5 beasiswa aktif terbaru |
| `web/app/Http/Controllers/AuthController.php` | Login, Register, Logout |
| `web/app/Http/Controllers/ForgotPasswordController.php` | Reset password langsung via email |
| `web/app/Http/Controllers/QuestionnaireController.php` | Form kuesioner 6 langkah & penggabungan `text_profile_combined` |
| `web/app/Http/Controllers/RecommendationController.php` | Daftar rekomendasi (`/rekomendasi`) & hitung ulang (`/rekomendasi/ulang`) |
| `web/app/Http/Controllers/ScholarshipController.php` | Detail beasiswa (`/beasiswa/{id}`) & alasan kecocokan |
| `web/app/Http/Controllers/GuideController.php` | Halaman panduan penggunaan (`/panduan`) |
| `web/app/Http/Controllers/Admin/AdminDashboardController.php` | Statistik & ringkasan dashboard admin (`/admin`) |
| `web/app/Http/Controllers/Admin/AdminScholarshipController.php` | CRUD beasiswa, filter, & pemicu/polling Retrain AI |
| `web/app/Http/Controllers/Admin/AdminCrawlerController.php` | Crawler domain/manual, Live Selector Test, & manajemen custom domain |
| `web/app/Http/Controllers/Admin/AdminUserController.php` | CRUD akun Siswa & Admin |
| `web/app/Services/RecommendationService.php` | Mesin Hybrid Filtering, panggilan FastAPI `/recommend`, Boost/Penalty, & penyimpanan MySQL |
| `web/app/Services/CrawlingPipelineService.php` | Jembatan Laravel -> FastAPI/Python untuk scraping, Live Test, & penyimpanan domain |
| `web/app/Services/RetrainService.php` | Sinkronisasi MySQL -> CSV & pemicu retraining IndoBERT |

---

## 4. Bedah Kode `web/routes/web.php` Line-by-Line

**File:** `web/routes/web.php` | **Lokasi:** Baris 17–69

Routing di Bertsi dibagi menjadi **4 lapisan akses**:

### Lapisan 1: Publik & Guest (Baris 17–30)
```php
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'resetPassword'])->name('password.update');
});
```
- `Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');`:
  - `Route::get(...)` = menangkap HTTP GET ke `/login`.
  - `[AuthController::class, 'showLoginForm']` = panggil method `showLoginForm()` di class `AuthController`.
  - `->name('login')` = memberi nama rute agar di Blade/Controller cukup tulis `route('login')`, bukan hardcode `'/login'`.
- `middleware('guest')` = hanya untuk pengunjung yang **belum login** (jika sudah login, Laravel otomatis mengalihkan mereka keluar dari halaman login/register).

### Lapisan 2: Terproteksi Login (`auth`) & Kuesioner (`has_filled_questionnaire`) (Baris 33–49)
```php
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/kuisioner', [QuestionnaireController::class, 'index'])->name('questionnaire.index');
    Route::post('/kuisioner', [QuestionnaireController::class, 'store'])->name('questionnaire.store');
    Route::get('/panduan', [GuideController::class, 'index'])->name('guide.index');

    Route::middleware('has_filled_questionnaire')->group(function () {
        Route::get('/rekomendasi', [RecommendationController::class, 'index'])->name('recommendation.index');
        Route::post('/rekomendasi/ulang', [RecommendationController::class, 'refresh'])->name('recommendation.refresh');
        Route::get('/beasiswa/{id}', [ScholarshipController::class, 'show'])->name('scholarship.show');
    });
});
```
- `{id}` pada `/beasiswa/{id}` adalah **Route Parameter**: jika user membuka `/beasiswa/15`, angka `15` otomatis dikirim sebagai argumen `$id` ke `ScholarshipController@show($id)`.

### Lapisan 3: Panel Admin (`['auth', 'admin']`) (Baris 52–69)
```php
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('scholarships/retrain-status', [AdminScholarshipController::class, 'retrainStatus'])->name('scholarships.retrain-status');
    Route::post('scholarships/retrain-status/dismiss', [AdminScholarshipController::class, 'dismissRetrainStatus'])->name('scholarships.retrain-dismiss');
    Route::resource('scholarships', AdminScholarshipController::class)->names('scholarships');
    Route::post('scholarships/retrain-all', [AdminScholarshipController::class, 'retrainAll'])->name('scholarships.retrain-all');
    ...
});
```
- `->prefix('admin')` otomatis menambahkan `/admin/` di depan semua URL di dalam grup.
- `->name('admin.')` otomatis menambahkan `admin.` di depan semua nama route (contoh: `admin.dashboard`, `admin.scholarships.index`).
- **Perhatikan urutan baris 54–56**: `scholarships/retrain-status` sengaja diletakkan **sebelum** `Route::resource('scholarships', ...)`. Mengapa? Karena `Route::resource` membuat rute `scholarships/{scholarship}`. Jika `retrain-status` diletakkan di bawahnya, Laravel akan mengira kata `"retrain-status"` adalah ID beasiswa!

> [!WARNING]
> **Temuan Audit Route**: `Route::resource('scholarships', ...)` dan `Route::resource('users', ...)->except(['update'])` secara otomatis mendaftarkan rute `show` (`GET /admin/scholarships/{scholarship}` dan `GET /admin/users/{user}`), padahal kedua controller tersebut tidak memiliki method `show()`. Sebaiknya di kemudian hari tambahkan `->except(['show'])` (lihat [`laporan/audit-source-code.md`](./laporan/audit-source-code.md)).

---

## 5. Bedah Kode Middleware Line-by-Line

### A. `web/app/Http/Middleware/AdminMiddleware.php` (Baris 16–25)
```php
public function handle(Request $request, Closure $next): Response
{
    if (!Auth::check() || Auth::user()->role !== 'admin') {
        return redirect()->route('login')->withErrors([
            'email' => 'Akses ditolak. Halaman ini hanya dapat diakses oleh Administrator.',
        ]);
    }

    return $next($request);
}
```
| Baris | Kode | Penjelasan |
| :--- | :--- | :--- |
| 16 | `handle(Request $request, Closure $next): Response` | Method wajib setiap Middleware. `$next` adalah fungsi lanjutan menuju Controller. |
| 18 | `if (!Auth::check() \|\| Auth::user()->role !== 'admin')` | Jika belum login (`!Auth::check()`) ATAU role-nya bukan `'admin'`, blokir akses! |
| 19–21 | `return redirect()->route('login')->withErrors(...)` | Lempar kembali ke halaman login disertai pesan error. |
| 24 | `return $next($request);` | Lolos pemeriksaan -> teruskan request ke Controller tujuan. |

### B. `web/app/Http/Middleware/CheckQuestionnaire.php` (Baris 17–34)
```php
public function handle(Request $request, Closure $next): Response
{
    if (Auth::check()) {
        $user = Auth::user();

        if ($user->role === 'admin') {
            return $next($request);
        }

        if (empty($user->asal_pendidikan) || empty($user->kota_asal)) {
            return redirect('/kuisioner')->with('warning', 'Harap lengkapi data kuisioner profil Anda terlebih dahulu.');
        }
    }

    return $next($request);
}
```
- **Baris 23–25**: Admin dikecualikan agar admin tetap bisa meninjau `/rekomendasi` dan `/beasiswa/{id}` tanpa dipaksa mengisi kuesioner siswa.
- **Baris 28–30**: Penanda apakah siswa sudah mengisi kuesioner dicek dari 2 kolom wajib: `asal_pendidikan` dan `kota_asal`. Jika salah satunya kosong, siswa otomatis diarahkan ke `/kuisioner`.

---

## 6. Bedah Pola Dependency Injection di Controller

Lihat `web/app/Http/Controllers/RecommendationController.php` baris 10–17:
```php
class RecommendationController extends Controller
{
    protected $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }
```
- **Apa itu `__construct(...)`?** Constructor adalah method khusus yang otomatis dijalankan saat Laravel membuat objek `RecommendationController`.
- **Apa itu Dependency Injection?** Kita cukup menuliskan tipe parameter `RecommendationService $recommendationService` di constructor. **Service Container Laravel** akan otomatis membuatkan objek `RecommendationService` dan "menyuntikkannya" ke controller, sehingga kita tidak perlu menulis `new RecommendationService()` berulang kali.

---

## 7. Error Umum & Debugging Backend

| Gejala | Penyebab | Lokasi Pemeriksaan |
| :--- | :--- | :--- |
| `419 Page Expired` saat submit form | Token `@csrf` hilang atau sesi sudah habis | Pastikan ada `@csrf` di dalam `<form method="POST">` |
| `Target class [admin] does not exist` | Alias middleware belum terdaftar | Cek `web/bootstrap/app.php` baris 14–17 |
| Siswa selalu dilempar ke `/kuisioner` saat buka `/rekomendasi` | Kolom `asal_pendidikan` atau `kota_asal` di tabel `users` masih `NULL` | Cek `CheckQuestionnaire.php` baris 28 dan data di tabel `users` |
| `MethodNotAllowedHttpException` | Mengakses route `POST` lewat URL browser (`GET`) | Cek metode HTTP di `web/routes/web.php` |

---

## 8. Kuis Pemahaman

1. Mengapa di `web/routes/web.php`, route `scholarships/retrain-status` diletakkan di atas `Route::resource('scholarships', ...)`?
2. Kolom apa di tabel `users` yang diperiksa oleh `CheckQuestionnaire` untuk menentukan apakah siswa sudah mengisi kuesioner?
3. Apa yang terjadi jika seorang siswa yang sudah login mencoba mengetik langsung URL `/admin` di browser?

<details>
<summary>Klik untuk melihat Kunci Jawaban</summary>

1. Agar Laravel tidak menangkap segmen URL `retrain-status` sebagai parameter `{scholarship}` milik `Route::resource`.
2. `asal_pendidikan` dan `kota_asal` (`web/app/Http/Middleware/CheckQuestionnaire.php` baris 28).
3. `AdminMiddleware` mendeteksi `Auth::user()->role !== 'admin'`, lalu me-redirect siswa ke halaman login dengan pesan error `"Akses ditolak. Halaman ini hanya dapat diakses oleh Administrator."`.

</details>

---

## 9. Rangkuman & Checklist

- **Inti Materi**: `routes/web.php` mengatur 38 endpoint dalam 4 lapis keamanan. Dua middleware custom (`AdminMiddleware` dan `CheckQuestionnaire`) menjaga batas akses, sementara Controller mendelegasikan logika berat ke 3 Service.
- **Bab Berikutnya**: Di [Bab 08 — Frontend, Blade, CSS, & Interaksi JS](./08-frontend-dan-interaksi.md), kita akan membedah bagaimana tampilan Bertsi dibangun dengan rapi tanpa framework JS tambahan.

- [ ] Saya dapat membaca pengelompokan route di `web/routes/web.php`.
- [ ] Saya memahami cara kerja `AdminMiddleware` dan `CheckQuestionnaire`.
- [ ] Saya memahami konsep Dependency Injection di constructor Controller.
