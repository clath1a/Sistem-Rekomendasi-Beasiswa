# Laporan Perbaikan Source Code Terkontrol

Seluruh perbaikan di bawah ini hanya menyentuh **bug jelas berisiko rendah** pada file yang **tidak sedang dimodifikasi oleh pengguna** (`git status` bersih pada file terkait), tanpa mengubah skema database, kontrak API, maupun perilaku bisnis utama.

---

## Ringkasan Perubahan

| File | Masalah (Sebelum) | Perubahan (Sesudah) | Hasil Verifikasi |
| :--- | :--- | :--- | :--- |
| `web/database/seeders/AdminSeeder.php` | Mengimpor `App\Models\Admin` dan memanggil `Admin::updateOrCreate(...)`, padahal class `Admin` dan tabel `admins` sudah dihapus & digabung ke `users` oleh migrasi `2026_10_19_000001_merge_admins_into_users_table.php`. Menjalankan seeder akan crash `Class "App\Models\Admin" not found`. | Diperbarui menggunakan `App\Models\User` dengan `User::updateOrCreate(['email' => 'admin@beasiswa.id'], ['nama_lengkap' => 'Administrator', 'password' => Hash::make('admin123'), 'role' => 'admin'])`. | `php -l web\database\seeders\AdminSeeder.php` -> **No syntax errors detected**. |
| `recsys/main.py` (Baris 286) | Memanggil `req.dict()` yang sudah *deprecated* pada Pydantic v2 (`pydantic>=2.0.0`), tidak konsisten dengan baris 450 yang sudah memakai `req.model_dump()`. | Diubah menjadi `req.model_dump()`. | `python -m py_compile recsys\main.py` -> **Exit code 0 (OK)**. |

---

## Status Perubahan Pengguna Sebelumnya
- Seluruh 19 file yang sebelumnya berstatus `M` (modified) dan 2 file untracked (`guide-and-mentoring-task.md`, `web/app/Http/Controllers/GuideController.php`) **dipertahankan 100% utuh** tanpa ditimpa atau di-reset.
- Masalah prioritas sedang/tinggi lainnya (termasuk `ForgotPasswordController.php`, `RetrainService.php`, `CrawlingPipelineService.php`, `routes/web.php`, dan `QuestionnaireController.php`) dicatat di [`audit-source-code.md`](./audit-source-code.md) untuk menunggu persetujuan pengguna.
