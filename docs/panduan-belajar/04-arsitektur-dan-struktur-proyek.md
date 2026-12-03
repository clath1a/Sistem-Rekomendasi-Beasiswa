# Bab 04 — Arsitektur & Struktur Proyek

## 1. Tujuan Pembelajaran

Setelah mempelajari bab ini, Anda diharapkan mampu:
- Menjelaskan arsitektur **Two-Service (Laravel + FastAPI)** beserta mekanisme *fallback* saat FastAPI sedang mati.
- Membaca pohon folder proyek (`web/` dan `recsys/`) dan langsung tahu di mana mencari file tertentu.
- Memahami fungsi file konfigurasi penting (`web/bootstrap/app.php`, `web/config/services.php`, `web/.env`, `web/vite.config.js`).

## 2. Prasyarat

- Sudah membaca [Bab 02](./02-fondasi-pemrograman.md) dan [Bab 03](./03-teknologi-yang-digunakan.md).

---

## 3. Arsitektur Keseluruhan Sistem

### Analogi Kantor Pusat & Laboratorium AI
Bayangkan Bertsi seperti sebuah perusahaan dengan dua gedung yang saling terhubung lewat telepon (HTTP API):
1. **Gedung Utama (`web/` — Laravel di Port 8000)**: Melayani semua tamu (Siswa & Admin), menyimpan arsip di brankas (**MySQL**), menyaring berkas awal, dan menyusun laporan akhir untuk ditampilkan.
2. **Laboratorium AI (`recsys/` — FastAPI di Port 8001)**: Menyimpan "otak" model **IndoBERT** di memori RAM/GPU agar siap menghitung kemiripan teks kapan saja tanpa harus memuat ulang model dari hard disk setiap kali ada permintaan.

Selain jalur HTTP (`http://127.0.0.1:8001`), Laravel juga punya **jalur cadangan (fallback)**:
- Untuk **Rekomendasi (`/recommend`)**: Jika FastAPI mati/timeout (12 detik), `RecommendationService` beralih ke `calculateFallbackBaseScores()` (pencocokan kata kunci sederhana di PHP).
- Untuk **Crawling & Retraining**: `CrawlingPipelineService` dan `RetrainService` mengecek port 8001 dulu memakai `fsockopen()` (100 ms). Jika FastAPI mati, Laravel mengeksekusi langsung script `recsys/pipeline_manager.py` via **Symfony Process** (CLI Python).

```mermaid
flowchart TB
    User["Browser Pengguna\n(Siswa / Admin)"] -->|HTTP :8000| Laravel["Laravel Web App (web/)\nPHP 8.2 + Blade + Tailwind"]

    subgraph LaravelLayer ["Komponen Utama web/"]
        Routes["routes/web.php"]
        MW["Middleware\n(auth, admin, has_filled_questionnaire)"]
        Ctrl["11 Controllers"]
        Svc["3 Services\n(Recommendation, CrawlingPipeline, Retrain)"]
        Models["3 Models\n(User, Beasiswa, Rekomendasi)"]
    end

    Laravel --> Routes --> MW --> Ctrl --> Svc
    Ctrl --> Models
    Svc --> Models
    Models <--> MySQL[("MySQL Database\nusers, beasiswa, rekomendasi")]

    Svc -->|"HTTP JSON :8001\n(/recommend, /crawl, /retrain, /domains)"| FastAPI["FastAPI AI Service (recsys/main.py)\nPython 3.10 + Uvicorn"]
    Svc -.->|"Fallback CLI (Symfony Process)\njika FastAPI offline"| Pipeline["recsys/pipeline_manager.py"]

    FastAPI --> ModelAI["Model IndoBERT Aktif\nindobert_base_48_combination"]
    FastAPI -->|"Subprocess Retrain"| Pipeline
    Pipeline <--> DataFiles[("web/database/data/\nCSV, .npy, custom_domains.json")]
    FastAPI <--> StatusFile[("recsys/retrain_status.json")]
    Ctrl -->|"Baca status retrain instan"| StatusFile
```

---

## 4. Peta Struktur Folder Proyek

```text
Sistem-Rekomendasi-Beasiswa/
├── PRD.md, AGENT.md, DESIGN.md      # Dokumen spesifikasi, aturan coding, sistem desain
├── run_all.bat, run_recsys.bat      # Launcher Windows (FastAPI :8001 + Laravel :8000)
├── docs/panduan-belajar/            # Buku panduan belajar & laporan audit ini
├── recsys/                          # Layanan AI & Pipeline Python
│   ├── main.py                      # Server FastAPI (port 8001) & IndoBERTModelManager
│   ├── pipeline_manager.py          # Mesin Crawling, Live Selector Test, & Retrain IndoBERT
│   ├── requirements.txt             # Daftar package Python
│   ├── retrain_status.json          # Status real-time proses retrain background
│   ├── retrain_debug.log            # Log stdout/stderr proses retrain terakhir
│   ├── cosineSimilarity.py          # Script evaluasi offline (eksperimen TA)
│   ├── ranking.py                   # Script evaluasi Top-N offline (eksperimen TA)
│   ├── models/
│   │   └── indobert_base_48_combination/  # MODEL AKTIF (config, safetensors, tokenizer)
│   ├── scriptBeasiswa/
│   │   ├── domainBeasiswa.py        # 26 konfigurasi selector kampus bawaan + helper custom_domains.json
│   │   └── *.py                     # Script eksperimen offline (fine-tuning, scraping, embedding)
│   └── scriptSiswa/                 # Script eksperimen offline data siswa
└── web/                             # Aplikasi Web Utama Laravel 12
    ├── app/
    │   ├── Http/Controllers/        # 7 Controller publik/siswa + 4 Controller Admin/
    │   ├── Http/Middleware/         # AdminMiddleware & CheckQuestionnaire
    │   ├── Models/                  # User, Beasiswa, Rekomendasi
    │   └── Services/                # RecommendationService, CrawlingPipelineService, RetrainService
    ├── bootstrap/app.php            # Pendaftaran route & alias middleware Laravel 12
    ├── config/services.php          # Konfigurasi URL FastAPI (RECSYS_API_URL)
    ├── database/
    │   ├── migrations/              # 8 file migrasi skema database
    │   ├── seeders/                 # DatabaseSeeder, AdminSeeder, BeasiswaCsvSeeder, SiswaCsvSeeder
    │   └── data/                    # Dataset CSV, matriks .npy, & custom_domains.json
    ├── resources/
    │   ├── css/app.css              # Tailwind v4 + katalog class CSS reusable
    │   ├── js/app.js & bootstrap.js # Entry point JS Vite
    │   └── views/                   # Halaman Blade + 18 komponen reusable di components/
    ├── routes/web.php               # Seluruh definisi 38 route aplikasi
    └── tests/                       # PHPUnit Unit & Feature tests
```

---

## 5. Bedah File Konfigurasi Penting

### A. `web/bootstrap/app.php` (Baris 7–21)
Di Laravel 12, pendaftaran route dan alias middleware tidak lagi di `Kernel.php`, melainkan langsung di `web/bootstrap/app.php`:
```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'has_filled_questionnaire' => \App\Http\Middleware\CheckQuestionnaire::class,
        ]);
    })
```
- **Baris 15**: Mendaftarkan nama singkat `'admin'` agar bisa dipakai di `routes/web.php` sebagai `Route::middleware(['auth', 'admin'])`.
- **Baris 16**: Mendaftarkan nama singkat `'has_filled_questionnaire'` untuk mengunci halaman `/rekomendasi` dan `/beasiswa/{id}` bagi siswa yang belum mengisi kuesioner.

### B. `web/config/services.php` (Baris 38–40)
```php
    'recsys' => [
        'url' => env('RECSYS_API_URL', 'http://127.0.0.1:8001'),
    ],
```
- Membaca variabel `RECSYS_API_URL` dari `.env`. Jika tidak diisi di `.env`, otomatis memakai default `http://127.0.0.1:8001`.

### C. Variabel Environment (`web/.env`) — Tanpa Nilai Rahasia
File `web/.env` menyimpan pengaturan rahasia dan spesifik mesin (tidak boleh di-commit ke Git). Variabel penting yang digunakan Bertsi:

| Nama Variabel | Fungsi |
| :--- | :--- |
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` | Identitas aplikasi, mode lokal/produksi, dan tampilan error |
| `APP_KEY` | Kunci enkripsi sesi & cookie Laravel (dibuat lewat `php artisan key:generate`) |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi ke database MySQL (XAMPP) |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Penyimpanan sesi, cache, dan antrean (default `database`) |
| `RECSYS_API_URL` | Alamat server FastAPI Python (default `http://127.0.0.1:8001`) |

> [!WARNING]
> **Keamanan**: Jangan pernah menyalin isi `APP_KEY`, `DB_PASSWORD`, atau kredensial asli dari file `.env` ke dokumentasi, laporan skripsi, maupun GitHub!

---

## 6. Kuis Pemahaman

1. Di file mana alias middleware `'admin'` dan `'has_filled_questionnaire'` didaftarkan pada Laravel 12?
2. Bagaimana cara Laravel mengetahui apakah FastAPI sedang aktif sebelum memanggil `/crawl` atau `/retrain`?
3. Di folder mana dataset CSV beasiswa dan file `custom_domains.json` disimpan bersama antara Laravel dan Python?

<details>
<summary>Klik untuk melihat Kunci Jawaban</summary>

1. Di `web/bootstrap/app.php` baris 14–17.
2. Menggunakan pengecekan soket cepat `@fsockopen($host, $port, $errno, $errstr, 0.1)` (timeout 100 ms) di `CrawlingPipelineService.php` dan `RetrainService.php`.
3. Di `web/database/data/`.

</details>

---

## 7. Rangkuman & Checklist

- **Inti Materi**: Bertsi memakai arsitektur 2-service (Laravel :8000 + FastAPI :8001) dengan mekanisme fallback yang membuat web tetap dapat berjalan meski FastAPI sedang offline.
- **Bab Berikutnya**: Di [Bab 05 — Database & Relasi](./05-database-dan-relasi.md), kita akan membedah seluruh tabel MySQL, migrasi, model Eloquent, dan ERD Mermaid aktual.

- [ ] Saya dapat menjelaskan hubungan antara `web/` dan `recsys/`.
- [ ] Saya tahu lokasi `bootstrap/app.php` dan `config/services.php`.
- [ ] Saya paham mengapa nilai `.env` tidak boleh disalin ke dokumentasi.
