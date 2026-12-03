# Laporan Audit Source Code — Bertsi (Sistem Rekomendasi Beasiswa)

Tanggal Audit: 3 Desember 2026 | Branch Git: `main` (seluruh modifikasi lokal pengguna yang belum di-commit dipertahankan sepenuhnya).

---

## 1. Ringkasan Inventarisasi Proyek

- **Total Direktori Utama**: 2 layanan utama (`web/` Laravel 12 + `recsys/` Python 3.10 FastAPI).
- **Komponen Web (`web/`)**: 38 route aktif, 11 Controller, 2 Middleware, 3 Model Eloquent, 3 Service, 8 Migration, 4 Seeder, 1 stylesheet utama (`app.css`), 1 layout induk, 18 komponen Blade reusable, dan 15 halaman Blade.
- **Komponen AI (`recsys/`)**: 2 file runtime utama (`main.py`, `pipeline_manager.py`), 1 file konfigurasi domain (`scriptBeasiswa/domainBeasiswa.py`), 1 model aktif (`indobert_base_48_combination`), serta 9 script eksperimen/evaluasi offline (`cosineSimilarity.py`, `ranking.py`, `scriptBeasiswa/*.py`, `scriptSiswa/*.py`).

---

## 2. Daftar Temuan Audit (Memerlukan Persetujuan Pengguna Sebelum Diubah)

Sesuai kebijakan modifikasi terkontrol, temuan yang menyentuh arsitektur, autentikasi, kontrak API, perilaku bisnis, atau file yang sedang dimodifikasi pengguna **tidak diubah otomatis**, melainkan dilaporkan secara rinci di bawah ini:

### Temuan 1 — [KRITIS / KEAMANAN] Reset Password Tanpa Verifikasi Email/Token
- **Lokasi**: `web/app/Http/Controllers/ForgotPasswordController.php` (baris 22–49)
- **Penyebab**: `resetPassword()` langsung memperbarui password berdasarkan input `email` dari formulir publik tanpa mengirim token reset ke email pemilik akun.
- **Dampak**: Siapa saja yang mengetahui alamat email admin atau siswa dapat mengambil alih akun tersebut.
- **Solusi Disarankan**: Ganti dengan alur *Laravel Password Reset Broker* (kirim tautan bertoken ke email) atau batasi fitur reset password agar dilakukan lewat Admin jika server belum memiliki SMTP.
- **Risiko Perubahan**: Mengubah alur autentikasi/bisnis (memerlukan konfigurasi mail/SMTP).
- **Test yang Diperlukan**: Feature test memastikan guest tidak dapat mengubah password akun lain tanpa token valid.

### Temuan 2 — [SEDANG / RELIABILITAS] Nilai Metrik Hardcoded pada Jalur Fallback `RetrainService`
- **Lokasi**: `web/app/Services/RetrainService.php` (baris 380–387)
- **Penyebab**: Jika proses fallback CLI `pipeline_manager.py` gagal/timeout pada mode sinkron, method `retrainAll()` tetap mengembalikan `'val_accuracy' => 98.0, 'val_f1' => 97.5`.
- **Dampak**: Admin dapat mengira pelatihan berhasil dengan akurasi 98% padahal proses pelatihan sebenarnya tidak selesai.
- **Solusi Disarankan**: Kembalikan `null` untuk `val_accuracy` & `val_f1` dan status `'failed'` atau `'synced_without_retrain'` agar status jujur.

### Temuan 3 — [SEDANG / PERFORMA] Timeout HTTP `/crawl` Terlalu Pendek (3 Detik)
- **Lokasi**: `web/app/Services/CrawlingPipelineService.php` (baris 324)
- **Penyebab**: `Http::timeout(3)->post("{$this->apiUrl}/crawl", $payload)` memberi batas 3 detik untuk operasi yang mencakup HTTP GET ke situs kampus + pemuatan IndoBERT + ekstraksi embedding + klasifikasi.
- **Dampak**: Panggilan ke FastAPI hampir selalu timeout dan memicu fallback CLI Python yang memuat ulang PyTorch dari awal (lebih lambat).
- **Solusi Disarankan**: Naikkan timeout HTTP `/crawl` ke `60–90` detik (serta gunakan `model_manager` yang sudah dimuat di `recsys/main.py` bila memungkinkan).

### Temuan 4 — [SEDANG / ROUTE] Rute `show` Tak Ber-method pada `Route::resource`
- **Lokasi**: `web/routes/web.php` (baris 56 & 66)
- **Penyebab**: `Route::resource('scholarships', ...)` dan `Route::resource('users', ...)->except(['update'])` otomatis mendaftarkan `GET admin/scholarships/{scholarship}` dan `GET admin/users/{user}`, padahal method `show()` tidak ada di kedua controller.
- **Dampak**: Mengakses URL tersebut langsung akan memicu `BadMethodCallException`.
- **Solusi Disarankan**: Tambahkan `->except(['show'])` (dan `->except(['show', 'update'])` untuk `users`).

### Temuan 5 — [SEDANG / PORTABILITAS] Hardcode Path Python Lokal Windows & Batas Panjang Argumen CLI
- **Lokasi**: `web/app/Services/CrawlingPipelineService.php` (baris 28, 45) & `web/app/Services/RetrainService.php` (baris 28, 45, 332–341)
- **Penyebab**: Path `C:\Users\ALETHIA CLARITA\...` ditulis langsung di kode, dan fallback `RetrainService` mengirim seluruh dataset sebagai `--json <base64>` di argumen CLI (rawan terkena batas 32 KB command line Windows jika dataset membesar).
- **Solusi Disarankan**: Baca `PYTHON_BIN` dari `config/services.php` / `.env`, dan gunakan file sementara `--file` seperti yang sudah dilakukan `recsys/main.py` baris 333–347.

### Temuan 6 — [RENDAH / LOGIKA NARASI] Narasi `text_profile_combined` Siswa Mampu Tanpa Prestasi
- **Lokasi**: `web/app/Http/Controllers/QuestionnaireController.php` (baris 158–162)
- **Penyebab**: Blok `else` pada pengecekan prestasi menambahkan `"mengutamakan beasiswa bantuan ekonomi"` tanpa mengecek `$request->kekurangan_ekonomi === 'ya'`.
- **Solusi Disarankan**: Pisahkan cabang `elseif ($request->kekurangan_ekonomi === 'ya')`.

### Temuan 7 — [RENDAH / SCRIPT OFFLINE & DEPENDENCY]
- `recsys/cosineSimilarity.py` & `recsys/ranking.py` (script eksperimen offline): menggunakan `cosine_similarity`, `confusion_matrix`, `classification_report`, `accuracy_score` tanpa baris `from sklearn.metrics...` (akan `NameError` jika dijalankan ulang di lokal).
- `recsys/requirements.txt`: belum mencantumkan `requests` secara eksplisit meski di-import di `recsys/pipeline_manager.py`.
- `web/tests/`: belum memiliki automated unit/feature test khusus untuk domain Bertsi.
