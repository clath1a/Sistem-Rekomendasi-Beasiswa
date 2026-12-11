# Laporan Audit Source Code & Sinkronisasi Laporan TA — Bertsi

Tanggal Pembaruan Audit: **11 Desember 2026** | Branch Git: `main` (Commit terakhir: `eaa5f2d`, termasuk pembaruan `DocsController` & `web/routes/web.php`).
Acuan Laporan TA (Google Docs): [Laporan Tugas Akhir Bertsi — Alethia Clarita (NRP 160423070)](https://docs.google.com/document/d/1sSq11QrWhc7ywIPA7PyV_CtTkWV-Arj5/edit).

---

## 1. Ringkasan Inventarisasi Proyek Terkini

- **Total Direktori Utama**: 2 layanan aplikasi (`web/` Laravel 12 + `recsys/` Python FastAPI) + orkestrasi kontainer (`docker-compose.yml`, `web/Dockerfile`, `recsys/Dockerfile`).
- **Komponen Web (`web/`)**:
  - **40 route aktif** (`38` route aplikasi + `2` route dokumentasi `/docs/panduan-belajar` & `/docs/panduan-belajar/{path}`).
  - **12 Controller** (11 Controller aplikasi + `DocsController`), **2 Middleware** (`AdminMiddleware`, `CheckQuestionnaire`), **3 Model Eloquent** (`User`, `Beasiswa`, `Rekomendasi`), **3 Service** (`RecommendationService`, `CrawlingPipelineService`, `RetrainService`).
  - **8 Migration** (skema PK/FK telah diselaraskan menjadi `INT` auto-increment sesuai ERD Tabel 4.2–4.4 Laporan TA), **4 Seeder**, **1 stylesheet utama (`app.css`)**, **1 layout induk**, **18 komponen Blade reusable**, **16 halaman Blade** (termasuk `docs/show.blade.php`).
- **Komponen AI & Dataset (`recsys/` & `web/database/data/`)**:
  - **Runtime**: `recsys/main.py` (FastAPI port `8001`), `recsys/pipeline_manager.py`, `recsys/scriptBeasiswa/domainBeasiswa.py` (**26** domain bawaan `KAMPUS_CONFIG` + **2** custom domain di `custom_domains.json` = **28** domain aktif).
  - **Model Aktif**: `recsys/models/indobert_base_48_combination`.
  - **Dataset Aktual**: `data_beasiswa_clean(original).csv` (**324** baris — baseline Laporan TA), `data_beasiswa_clean.csv` (**561** baris — hasil penambahan/sinkronisasi terbaru), `hasil_scraping_beasiswa.csv` (**47** baris), `data_siswa_clean.csv` (**100** baris), `matriks_vektor_beasiswa.npy`.
  - **Status Retrain Terakhir (`recsys/retrain_status.json`)**: `completed`, `total_dataset: 561`, `val_accuracy: 100.0%`, `val_f1: 100.0%`.
  - **Script Eksperimen/Evaluasi Offline**: `cosineSimilarity.py`, `ranking.py`, `scriptBeasiswa/*.py` (termasuk `fineTuneBeasiswa.py`), `scriptSiswa/*.py`.

---

## 2. Matriks Sinkronisasi Laporan TA (Google Docs) vs Source Code Aktual

| Aspek / Bab di Laporan TA | Tertulis di Laporan TA (Google Docs) | Kondisi di Source Code Aktual | Status Sinkronisasi |
| :--- | :--- | :--- | :--- |
| **Stack & Versi (Bab 5.1.2)** | Laravel `12.66.0`, PHP `8.2.12`, MySQL, Python `3.10.7` | Sesuai persis di lingkungan lokal (`php -v`, `artisan --version`, `python --version`). Catatan: `recsys/Dockerfile` memakai base image `python:3.11-slim`. | **SELARAS (Minor Docker note)** |
| **Skema Database & Tipe Data (Bab 4.1.2 Tabel 4.2–4.4)** | 3 tabel (`users`, `beasiswa`, `rekomendasi`), PK/FK bertipe `INT` auto-increment, tidak ada tabel `admins` terpisah | Commit `a195269` mengubah `id()`/`unsignedBigInteger()` menjadi `integer(..., true)` & `integer(...)` pada 3 migrasi awal; tabel `admins` dihapus di migrasi `2026_10_19`. | **TERSINKRONKAN** |
| **Dataset Awal & Tambahan (Bab 4.1.1 & 6.2.1)** | 335 raw -> **324** data bersih (`188` Ekonomi / 58,02%, `136` Prestasi / 41,98%), split 80:20 (`259` train, `65` val) | 324 baris asli tersimpan di `data_beasiswa_clean(original).csv`. Dataset aktif `data_beasiswa_clean.csv` kini berisi **561** baris dan `retrain_status.json` mencatat retrain terakhir `561` data (`100.0%`). | **BERKEMBANG (Data bertambah)** |
| **Evaluasi Offline IndoBERT & Cosine Similarity (Abstrak & Bab 6.2.2)** | GridSearchCV pada 324 data: best `LR=5e-5, max_len=512, dropout=0.3, wd=0.001`, Val Acc `92,31%`, Macro F1 `91,81%`, Weighted F1 `92,15%` (best epoch 4, stop epoch 9). Cosine Similarity (100 siswa): Top-1 Acc `91,00%`, Macro F1 `90,93%`, Hit Rate @ Top-3 `94,00%`, `0,0124s`. | Hasil berasal dari skrip eksperimen Colab `fineTuneBeasiswa.py`, `cosineSimilarity.py`, `ranking.py` atas dataset awal 324 beasiswa & 100 siswa (`data_siswa_clean.csv`). | **SESUAI BASELINE EKSPERIMEN** |
| **Jumlah Kombinasi GridSearch (`fineTuneBeasiswa.py` vs Bab 6.2.2)** | Laporan TA & `fineTuneBeasiswa.py` menyebut **"96 kombinasi"** (`tabel_grid_search_96_kombinasi_bab4.csv`) | `param_grid` di `fineTuneBeasiswa.py` baris 214–219 berisi `4 (lr) × 1 (max_length) × 3 (dropout) × 4 (weight_decay) = 48 kombinasi` (selaras dengan nama model aktif `indobert_base_48_combination`). | **DEVIASI PENAMAAN (48 vs 96)** |
| **Hyperparameter Retrain Live vs Training Awal (Bab 5.2.5 vs Bab 6.2.2)** | Bab 5.2.5 mencatat retrain live memakai `lr=2e-5`, `weight_decay=0.01`, `micro-batch 4 × grad_accum 2` (efektif 8), `max_len=512`, `patience=5` | Sesuai persis dengan `recsys/pipeline_manager.py` baris 870–891. Berbeda dengan kombinasi #1 eksperimen awal (`lr=5e-5, dropout=0.3, wd=0.001`), karena retrain melanjutkan bobot checkpoint (*warm start*). | **SESUAI (Beda fase warm-start)** |
| **Alur Kuesioner & Field `kampus_tujuan` (Bab 4.2.1 & 6.1.3)** | Input kuesioner 6 langkah termasuk universitas tujuan | Per commit `a195269`, `QuestionnaireController.php` baris 120 mengubah `kampus_tujuan` dari `nullable` menjadi **`required`** dan tampilan memakai autocomplete dropdown (`questionnaire/index.blade.php`). | **PERLU UPDATE TEKS BAB 6** |
| **Hybrid Filtering & Post-Filtering (Bab 4.2.4.2 & 6.1.4)** | 4 tahap: Hard Pre-Filtering, IndoBERT + Cosine Similarity, Multi-Factor Boost & `match_reasons`, Post-Filtering `>= 60%`, max 20, fallback 5 teratas | Sesuai persis dengan `RecommendationService.php` (baris 16–18, 72–459). | **TERSINKRONKAN** |
| **Deployment Docker (`docker-compose.yml`)** | Laporan TA membahas arsitektur Laravel + FastAPI + MySQL lokal (XAMPP) | Repo menambahkan `docker-compose.yml`, `web/Dockerfile`, `recsys/Dockerfile` untuk deployment container (`web:8080->80`, `db:3307->3306`, `recsys:8001`). | **FITUR BARU (Belum ada di Laporan TA)** |
| **Validasi Pengguna & Screenshot (Bab 6.2.3 & Bab 7.1)** | Masih memuat placeholder `[XX]`, `[XX%]`, dan `[Ruang Kosong Gambar]` (Gambar 6.1.8, 6.1.9, 6.32b, 6.35–6.39) | Menunggu hasil pengisian kuesioner pengguna dan pengambilan screenshot final. | **BELUM SELESAI DI LAPORAN TA** |

---

## 3. Daftar Temuan Audit Teknis (Memerlukan Persetujuan Pengguna Sebelum Diubah)

Sesuai kebijakan modifikasi terkontrol, temuan berikut **tidak diubah otomatis** dan dilaporkan untuk ditinjau:

### Temuan 1 — [KRITIS / KEAMANAN] Reset Password Tanpa Verifikasi Email/Token
- **Lokasi**: `web/app/Http/Controllers/ForgotPasswordController.php` (baris 22–49)
- **Penyebab**: `resetPassword()` langsung memperbarui password berdasarkan input `email` dari formulir publik tanpa token reset ke email pemilik akun.
- **Dampak**: Siapa saja yang mengetahui alamat email admin/siswa dapat mengganti password akun tersebut.
- **Solusi Disarankan**: Gunakan alur *Laravel Password Reset Broker* via email/OTP, atau batasi reset password hanya lewat Admin jika server tidak memiliki SMTP.

### Temuan 2 — [TINGGI / DOCKER CONFIG] Ketidakcocokan Nama Env Variable `RECSYS_URL` vs `RECSYS_API_URL`
- **Lokasi**: `docker-compose.yml` (baris 21) vs `web/config/services.php` (baris 39)
- **Penyebab**: `docker-compose.yml` mendefinisikan `RECSYS_URL: http://recsys:8001`, sedangkan `web/config/services.php` membaca `env('RECSYS_API_URL', 'http://127.0.0.1:8001')`.
- **Dampak**: Jika dijalankan memakai `docker compose up`, container `web` tetap mencoba menghubungi `http://127.0.0.1:8001` (localhost container `web` sendiri, bukan container `recsys`), sehingga rekomendasi jatuh ke fallback PHP dan crawler/retrain gagal karena image `web/Dockerfile` (`php:8.2-apache`) tidak memiliki Python!
- **Solusi Disarankan**: Ubah `RECSYS_URL` di `docker-compose.yml` menjadi `RECSYS_API_URL: http://recsys:8001` (dan pastikan `APP_KEY` disediakan lewat `.env` root atau entrypoint container).

### Temuan 3 — [SEDANG / RELIABILITAS] Nilai Metrik Hardcoded pada Jalur Fallback `RetrainService`
- **Lokasi**: `web/app/Services/RetrainService.php` (baris 380–387)
- **Penyebab**: Jika proses fallback CLI gagal/timeout pada mode sinkron, `retrainAll()` tetap mengembalikan `'val_accuracy' => 98.0, 'val_f1' => 97.5`.
- **Dampak**: Admin dapat mengira pelatihan berhasil dengan akurasi 98% padahal proses pelatihan sebenarnya gagal.
- **Solusi Disarankan**: Kembalikan `null` untuk metrik dan status yang mencerminkan kegagalan pelatihan.

### Temuan 4 — [SEDANG / PERFORMA] Timeout HTTP `/crawl` Terlalu Pendek (3 Detik)
- **Lokasi**: `web/app/Services/CrawlingPipelineService.php` (baris 324)
- **Penyebab**: `Http::timeout(3)->post("{$this->apiUrl}/crawl", $payload)` terlalu singkat untuk fetch HTML eksternal + inferensi IndoBERT, sehingga sering memicu fallback CLI Python yang memuat ulang PyTorch dari awal.
- **Solusi Disarankan**: Naikkan timeout HTTP `/crawl` menjadi `60–90` detik.

### Temuan 5 — [SEDANG / ROUTE] Rute `show` Tak Ber-method pada `Route::resource`
- **Lokasi**: `web/routes/web.php` (baris 56 & 66)
- **Penyebab**: `Route::resource('scholarships', ...)` dan `Route::resource('users', ...)->except(['update'])` mendaftarkan rute `show` padahal kedua controller tidak memiliki method `show()`.
- **Solusi Disarankan**: Tambahkan `->except(['show'])` (dan `->except(['show', 'update'])` pada `users`).

### Temuan 6 — [SEDANG / PORTABILITAS] Hardcode Path Python Windows & Argumen CLI Panjang
- **Lokasi**: `web/app/Services/CrawlingPipelineService.php` (baris 28, 45) & `web/app/Services/RetrainService.php` (baris 28, 45, 332–341)
- **Penyebab**: Path `C:\Users\ALETHIA CLARITA\...` ditulis langsung di kode, dan fallback `RetrainService` mengirim seluruh 561 data sebagai `--json <base64>` via argumen CLI (rawan menabrak batas panjang command line Windows).
- **Solusi Disarankan**: Baca `PYTHON_BIN` dari `config/services.php`/`.env` dan gunakan file JSON sementara `--file` seperti di `recsys/main.py` baris 333–347.

### Temuan 7 — [RENDAH / KONSISTENSI LAPORAN TA & SCRIPT OFFLINE]
- **Ketidakkonsistenan angka "96 vs 48 kombinasi"** di `recsys/scriptBeasiswa/fineTuneBeasiswa.py` dan Laporan TA Bab 6.2.2 (`4 × 1 × 3 × 4 = 48` kombinasi parameter).
- **Kalimat narasi siswa mampu tanpa prestasi** di `web/app/Http/Controllers/QuestionnaireController.php` (baris 158–162) yang masih menulis `"mengutamakan beasiswa bantuan ekonomi"`.
- **`recsys/cosineSimilarity.py` & `recsys/ranking.py`** masih memakai `cosine_similarity`, `confusion_matrix`, `classification_report`, `accuracy_score` tanpa import dari `sklearn.metrics`.
- **`recsys/requirements.txt`** belum mencantumkan `requests` secara eksplisit (dipakai di `pipeline_manager.py`).
- **`web/tests/`** baru berisi `ExampleTest.php` bawaan Laravel (belum ada automated test domain Bertsi).
