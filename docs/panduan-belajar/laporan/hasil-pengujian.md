# Laporan Hasil Pengujian & Verifikasi Teknis

Tanggal Pengujian: 3 Desember 2026 | Lingkungan: Windows, PHP `8.2.12`, Laravel `12.66.0`, Python `3.10.7`, PHPUnit `11.5.56`.

---

## Ringkasan Hasil Eksekusi

| Jenis Pengujian | Perintah yang Dijalankan | Hasil | Catatan |
| :--- | :--- | :--- | :--- |
| **Lint Sintaks PHP (Seluruh Backend & Seeder)** | `php -l` pada seluruh file `.php` di `web/app`, `web/routes`, `web/database/seeders` | **LULUS (0 error)** | Termasuk `web/database/seeders/AdminSeeder.php` pasca perbaikan |
| **Kompilasi Sintaks Python** | `python -m py_compile recsys\main.py recsys\pipeline_manager.py recsys\scriptBeasiswa\domainBeasiswa.py` | **LULUS (Exit code 0)** | Termasuk `recsys/main.py` pasca perbaikan `model_dump()` |
| **Verifikasi Routing Laravel** | `cd web && php artisan route:list --except-vendor` | **LULUS (38 routes termuat)** | Terdeteksi 2 rute `show` tak terpakai pada `Route::resource` (dicatat di audit) |
| **PHPUnit (`php artisan test`)** | `cd web && php artisan test` & `php vendor\phpunit\phpunit\phpunit --testsuite Unit` | **BELUM TERVERIFIKASI** | Di lingkungan sandbox Windows, PHPUnit 11.5.56 gagal membuka bootstrap `web\vendor/autoload.php` (*mixed path separator / sandbox path access*), padahal `php artisan` berjalan normal. Jalankan langsung dari terminal PowerShell lokal Anda (`cd web; php artisan test`) untuk verifikasi runtime. |
| **Pengujian Runtime Live FastAPI & MySQL** | — | **BELUM TERVERIFIKASI** | Server lokal XAMPP MySQL & FastAPI tidak dinyalakan di dalam sesi sandbox ini agar tidak mengubah data lokal/produksi pengguna. |

---

## Rekomendasi Pengujian Lanjutan di Mesin Lokal Anda
1. Jalankan `cd web && php artisan test` di terminal Windows lokal untuk memastikan `ExampleTest` lulus.
2. Jalankan `run_all.bat`, buka `http://127.0.0.1:8001/` dan pastikan respon JSON menampilkan `"is_model_loaded": true`.
3. Uji alur lengkap: Register -> Kuesioner 6 langkah -> Rekomendasi -> Detail Beasiswa -> Login Admin -> Live Selector Test Crawler.
