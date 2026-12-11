# Laporan Hasil Pengujian & Verifikasi Teknis

Tanggal Pengujian Terakhir: **11 Desember 2026** | Lingkungan: Windows, PHP `8.2.12`, Laravel `12.66.0`, Python `3.10.7`, PHPUnit `11.5.56`.

---

## 1. Ringkasan Hasil Verifikasi Teknis (11 Desember 2026)

| Jenis Pengujian | Perintah / Sumber | Hasil | Catatan |
| :--- | :--- | :--- | :--- |
| **Lint Sintaks PHP (File Diubah/Terkini)** | `php -l` pada `DocsController.php`, `AdminSeeder.php`, `web.php`, `QuestionnaireController.php`, dan 3 migrasi awal (`users`, `beasiswa`, `rekomendasi`) | **LULUS (0 error)** | Seluruh file backend, seeder, dan migrasi yang diperbarui valid secara sintaks |
| **Kompilasi Sintaks Python** | `python -m py_compile recsys\main.py recsys\pipeline_manager.py recsys\scriptBeasiswa\domainBeasiswa.py recsys\scriptBeasiswa\fineTuneBeasiswa.py` | **LULUS (Exit code 0)** | Termasuk `fineTuneBeasiswa.py` pasca commit `eaa5f2d` |
| **Verifikasi Routing Laravel** | `cd web && php artisan route:list --except-vendor` | **LULUS (40 routes termuat)** | 38 route aplikasi + 2 route `/docs/panduan-belajar` (`docs.index`, `docs.show`). Masih terdapat 2 route `show` tak terpakai pada `Route::resource` admin |
| **Verifikasi Dataset & Domain Konfigurasi** | Pemeriksaan CSV & `domainBeasiswa.py` | **TERVERIFIKASI** | `data_beasiswa_clean(original).csv`: **324** baris; `data_beasiswa_clean.csv`: **561** baris; `hasil_scraping_beasiswa.csv`: **47** baris; `data_siswa_clean.csv`: **100** baris; `KAMPUS_CONFIG`: **26** bawaan + **2** custom = **28** domain |
| **Verifikasi Tautan Dokumentasi** | Pemeriksaan link relatif `.md` di `docs/panduan-belajar/` | **LULUS (28 `.md` + 1 `.html`)** | Seluruh tautan internal valid (`ALL_LINKS_VALID`) |
| **PHPUnit (`php artisan test`)** | `cd web && php artisan test` | **BELUM TERVERIFIKASI** | Terkendala akses `web/vendor/autoload.php` pada lingkungan sandbox Windows (`Test-Path web\vendor\autoload.php` = `True`, namun proses PHPUnit di sandbox gagal membuka path bootstrap). Jalankan langsung di terminal Windows lokal Anda |
| **Pengujian Runtime Live (`run_all.bat` / Docker)** | — | **BELUM TERVERIFIKASI** | Server lokal MySQL XAMPP, Laravel, FastAPI, dan `docker compose` tidak dinyalakan di sesi sandbox ini |

---

## 2. Catatan Hasil Pengujian Eksperimen & Retraining (Tercatat di Laporan TA & Repo)

Bagian ini merangkum metrik pengujian yang **tercatat langsung** di Laporan TA (Google Docs) dan log status repo (bukan hasil eksekusi ulang di sandbox):

1. **Hasil Eksperimen Offline IndoBERT & Cosine Similarity (Laporan TA Bab 6.2.2 — Dataset Awal 324 Beasiswa & 100 Siswa)**:
   - **Fine-Tuning IndoBERT (GridSearchCV)**: Best params `learning_rate=5e-5`, `max_length=512`, `dropout_rate=0.3`, `weight_decay=0.001`; berhenti pada Epoch 9 (best Epoch 4, Train Loss `0,2597`, Val Loss `0,3199`); **Val Accuracy = 92,31%**, **Macro F1-Score = 91,81%**, **Weighted F1-Score = 92,15%**.
   - **Cosine Similarity (100 profil siswa uji)**: **Top-1 Accuracy = 91,00%**, **Macro F1-Score = 90,93%**, **Hit Rate @ Top-3 = 94,00%** (94/100 relevan), waktu komputasi **0,0124 detik** (vs baseline TF-IDF `71,00%`).
2. **Hasil Retraining Model di Aplikasi Web (`recsys/retrain_status.json`)**:
   - Status: `completed` (mulai `23:12:34`, selesai `01:16:32`), `total_dataset: 561`, `val_accuracy: 100.0%`, `val_f1: 100.0%`, `error: null`.

---

## 3. Rekomendasi Pengujian Lanjutan di Mesin Lokal Anda
1. Jalankan `cd web; php artisan test` di terminal PowerShell lokal untuk memverifikasi PHPUnit berjalan normal.
2. Jalankan `run_all.bat` lalu uji endpoint `http://127.0.0.1:8001/` (`is_model_loaded: true`) serta `http://127.0.0.1:8000/docs/panduan-belajar/`.
3. Uji alur kuesioner dengan field **`kampus_tujuan` wajib diisi** (sesuai perubahan terbaru di `QuestionnaireController.php`).
4. Jika menggunakan Docker (`docker compose up`), perbaiki terlebih dahulu `RECSYS_URL` -> `RECSYS_API_URL` di `docker-compose.yml` lalu uji `/rekomendasi`.
5. Lengkapi data **Validasi Pengguna (Subbab 6.2.3)** dan ganti placeholder `[XX]` / `[Ruang Kosong Gambar]` pada dokumen Laporan TA sebelum finalisasi cetak/sidang.
