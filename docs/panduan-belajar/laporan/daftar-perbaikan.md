# Laporan Perbaikan Source Code & Penambahan Fitur Panduan

Tanggal Pembaruan: **11 Desember 2026** | Branch Git: `main`.
Seluruh perbaikan dan penambahan di bawah ini dilakukan secara terkontrol tanpa mengubah skema database, kontrak API rekomendasi/crawler, maupun menimpa modifikasi pengguna.

---

## 1. Perbaikan Bug Terkontrol (Commit `626678b` / 3 Desember 2026)

| File | Masalah (Sebelum) | Perubahan (Sesudah) | Hasil Verifikasi |
| :--- | :--- | :--- | :--- |
| `web/database/seeders/AdminSeeder.php` | Mengimpor `App\Models\Admin` dan memanggil `Admin::updateOrCreate(...)`, padahal model `Admin` dan tabel `admins` sudah digabung ke `users` oleh migrasi `2026_10_19_000001_merge_admins_into_users_table.php`. | Diperbarui memakai `App\Models\User` dengan `User::updateOrCreate(['email' => 'admin@beasiswa.id'], ['nama_lengkap' => 'Administrator', 'password' => Hash::make('admin123'), 'role' => 'admin'])`. | `php -l web\database\seeders\AdminSeeder.php` -> **No syntax errors detected**. |
| `recsys/main.py` (Baris 286) | Memanggil `req.dict()` yang sudah *deprecated* di Pydantic v2 (`pydantic>=2.0.0`), tidak konsisten dengan `/retrain` baris 450. | Diubah menjadi `req.model_dump()`. | `python -m py_compile recsys\main.py` -> **Exit code 0 (OK)**. |

---

## 2. Penambahan Viewer Dokumentasi Web Lokal (Commit `626678b` / 3 Desember 2026)

Agar panduan belajar di `docs/panduan-belajar/` dapat diakses langsung melalui browser di `http://127.0.0.1:8000/docs/panduan-belajar/` tanpa server tambahan:

| File | Perubahan yang Dilakukan | Hasil Verifikasi |
| :--- | :--- | :--- |
| `web/app/Http/Controllers/DocsController.php` | Membuat controller read-only (`index()` menyajikan `index.html` dengan injeksi `<base href>`, `show($path)` merender file `.md` via `Str::markdown()` dengan proteksi *directory traversal* `realpath`). | `php -l` -> **No syntax errors detected**. |
| `web/resources/views/docs/show.blade.php` | Membuat tampilan pembaca Markdown rapi (tabel, blok kode, `<details>`, dan render diagram Mermaid otomatis). | Dirender via `DocsController@show` & cache view dibersihkan (`php artisan view:clear`). |
| `web/routes/web.php` (Baris 72–75) | Menambahkan route `docs.index` (`/docs/panduan-belajar`) dan `docs.show` (`/docs/panduan-belajar/{path}`). | `php artisan route:list --path=docs` -> **2 route terdaftar**. |

---

## 3. Pembaruan Dokumentasi Laporan & Sinkronisasi (11 Desember 2026)

| File | Perubahan yang Dilakukan |
| :--- | :--- |
| `docs/panduan-belajar/laporan/audit-source-code.md` | Diperbarui dengan inventarisasi terkini (40 route, Docker `docker-compose.yml` & `Dockerfile`, migrasi `INT`, dataset 561 baris), **Matriks Sinkronisasi Laporan TA (Google Docs) vs Source Code Aktual**, serta temuan baru `RECSYS_URL` vs `RECSYS_API_URL` pada Docker dan deviasi `48 vs 96 kombinasi` pada `fineTuneBeasiswa.py`. |
| `docs/panduan-belajar/laporan/daftar-perbaikan.md` | Disinkronkan agar mencatat perbaikan bug, penambahan `DocsController`, serta perubahan repo pengguna terbaru (`a195269`, `83b8abf`, `eaa5f2d`). |
| `docs/panduan-belajar/laporan/hasil-pengujian.md` | Diperbarui dengan hasil lint/kompilasi dan `route:list` per 11 Desember 2026, serta hasil retraining model terbaru di `recsys/retrain_status.json` (`561` dataset). |

---

## 4. Perubahan Terbaru oleh Pemilik Proyek yang Tercatat (Tidak Diubah Agent)
- **Commit `a195269` (7 Des 2026)**: Penyelarasan tipe PK/FK migrasi menjadi `integer(..., true)` (`INT`), `kampus_tujuan` pada `QuestionnaireController` diubah menjadi `required` dengan input autocomplete di `questionnaire/index.blade.php`.
- **Commit `83b8abf` (9 Des 2026)**: Penambahan konfigurasi Docker (`docker-compose.yml`, `web/Dockerfile`, `recsys/Dockerfile`), pembaruan dataset menjadi **561** baris (`data_beasiswa_clean.csv`, `data_beasiswa_indobert_embedded.csv`, `hasil_scraping_beasiswa.csv`), dan hasil retrain di `recsys/retrain_status.json`.
- **Commit `eaa5f2d` (11 Des 2026)**: Penambahan arsip dataset awal **324** baris (`data_beasiswa_clean(original).csv`) dan penyelarasan `recsys/scriptBeasiswa/fineTuneBeasiswa.py` dengan Buku TA Bab 4.

---

## 5. Masalah yang Menunggu Persetujuan
Temuan berisiko arsitektur/keamanan/konfigurasi (`ForgotPasswordController.php`, `docker-compose.yml` `RECSYS_URL` -> `RECSYS_API_URL`, `RetrainService.php`, `CrawlingPipelineService.php`, `Route::resource` `show`, `QuestionnaireController.php`) dicatat di [`audit-source-code.md`](./audit-source-code.md).
