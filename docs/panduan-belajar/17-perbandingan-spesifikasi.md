# Bab 17 — Perbandingan Dokumen Spesifikasi vs Source Code Aktual

Bab ini membandingkan secara jujur apa yang tertulis di dokumen spesifikasi proyek (`PRD.md`, `AGENT.md`, `DESIGN.md`, `web/AGENTS.md`, `recsys/README.md`) dengan **implementasi aktual** yang terverifikasi di source code.

## Matriks Perbandingan

| Fitur / Kebutuhan | Sumber Spesifikasi | Implementasi Aktual | Status | Temuan & Catatan |
| :--- | :--- | :--- | :--- | :--- |
| **F-01 Autentikasi (Login, Register, Logout, Role)** | `PRD.md` §8, `AGENT.md` | `AuthController.php`, `AdminMiddleware.php`, kolom `users.role` (`admin`/`siswa`) | **IMPLEMENTED** | Berjalan baik; catatan kecil: `AGENT.md` baris 7 & 110 menyebut `role = user`, sedangkan kode & migrasi aktual memakai `role = siswa`. |
| **F-01 Forgot Password** | `PRD.md` §8 | `ForgotPasswordController.php` (`POST /forgot-password`) | **DEVIATION / SECURITY GAP** | Diimplementasikan sebagai ganti password langsung hanya bermodal email tanpa token/email verifikasi. Risiko keamanan tinggi untuk produksi. |
| **F-02 Kuesioner Profil Siswa 6 Langkah** | `PRD.md` §8, `AGENT.md` | `QuestionnaireController.php`, `questionnaire/index.blade.php` | **IMPLEMENTED** | 6 langkah tervalidasi (frontend & backend) + pre-filled saat edit. |
| **F-03 Generasi `text_profile_combined`** | `PRD.md` §8 | `QuestionnaireController.php` baris 140–168 | **IMPLEMENTED** | Catatan minor: siswa mampu tanpa prestasi tetap mendapat frasa `"mengutamakan beasiswa bantuan ekonomi"` (baris 161). |
| **F-04 Rekomendasi Hybrid + IndoBERT** | `PRD.md` §8 & §11, `AGENT.md` | `RecommendationService.php` + `recsys/main.py` (`/recommend`) | **IMPLEMENTED** | Pre-filtering 6 aturan, IndoBERT `[CLS]` 768-D, boost/penalty, threshold `>= 60%`, max 20, hapus sesi lama sebelum insert. |
| **F-05 Detail Beasiswa & Alasan Kecocokan** | `PRD.md` §8 | `ScholarshipController.php`, `scholarships/show.blade.php` | **IMPLEMENTED** | Menampilkan skor, reason badges, deskripsi, kriteria, deadline, dan tombol Link Beasiswa berkonfirmasi. |
| **F-06 Manajemen Beasiswa & Retrain AI** | `PRD.md` §8 | `AdminScholarshipController.php`, `RetrainService.php`, `pipeline_manager.py` | **IMPLEMENTED** | CRUD lengkap, filter, sinkron CSV, background retrain + polling real-time + hot-reload model. |
| **F-07 Crawl Data Beasiswa + Live Test + Custom Domain** | `PRD.md` §8 | `AdminCrawlerController.php`, `CrawlingPipelineService.php`, `domainBeasiswa.py` | **IMPLEMENTED** | 2 mode (Domain & Manual), 26 kampus bawaan + custom domain JSON, Live Selector Test fast-path. |
| **F-08 Manajemen Pengguna (Siswa & Admin)** | `PRD.md` §8 | `AdminUserController.php`, `admin/users/*.blade.php` | **IMPLEMENTED** | Tab Siswa/Admin, CRUD lengkap, proteksi hapus admin terakhir. |
| **Model Tunggal (`indobert_base_48_combination`)** | `AGENT.md`, `DESIGN.md` vs `web/AGENTS.md` | `recsys/main.py` (`ACTIVE_MODEL_NAME`), tidak ada `AiModel.php` | **DEVIATION (Doc Lama)** | `web/AGENTS.md` baris 17 & 71 masih menyebut `app/Models/AiModel.php` yang sudah dihapus sesuai keputusan arsitektur model tunggal di `AGENT.md`. |
| **Port FastAPI & Nama File CSV** | `recsys/README.md` vs `run_recsys.bat` | Port `8001` (`recsys/main.py:477`, `services.php:39`), `data_beasiswa_clean.csv` | **DEVIATION (Doc Lama)** | `recsys/README.md` masih menulis port `8000` dan `beasiswa_dataset.csv`, padahal kode aktual memakai port `8001` dan `data_beasiswa_clean.csv`. |
| **Automated Test (`php artisan test`)** | `web/AGENTS.md` | Hanya `ExampleTest.php` (Unit & Feature bawaan) | **PARTIALLY IMPLEMENTED** | Belum ada test custom untuk logika bisnis Bertsi. |
| **Database Seeder (`AdminSeeder`)** | `web/database/seeders/` | Sebelumnya memanggil `App\Models\Admin` yang sudah dihapus | **BUG -> FIXED** | Telah diperbaiki agar menggunakan `App\Models\User` dengan `role = 'admin'` (lihat [`laporan/daftar-perbaikan.md`](./laporan/daftar-perbaikan.md)). |
