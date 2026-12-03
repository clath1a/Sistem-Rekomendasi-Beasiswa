# Bab 11 — Testing, Logging, & Panduan Debugging

## 1. Tujuan Pembelajaran
Setelah mempelajari bab ini, Anda diharapkan mampu:
- Menemukan sumber error secara mandiri menggunakan **Log Laravel**, **Log Retrain Python**, **Terminal Uvicorn**, dan **Browser DevTools**.
- Menjalankan pemeriksaan sintaks PHP, sintaks Python, daftar route, dan pengujian otomatis.
- Memecahkan 6 masalah paling umum pada aplikasi Bertsi.

---

## 2. Alat Debugging & Lokasi Log di Proyek Bertsi

| Sumber Masalah | Tempat Mengecek | Apa yang Dicari |
| :--- | :--- | :--- |
| Error PHP / Laravel / MySQL | `web/storage/logs/laravel.log` | Baris `[YYYY-MM-DD ...] local.ERROR:` beserta *stack trace* file & nomor baris |
| Peringatan koneksi ke FastAPI | `web/storage/logs/laravel.log` | Cari kata kunci `FastAPI tidak dapat dijangkau` atau `fallback semantic scoring` |
| Error FastAPI `/recommend` atau `/crawl` | Jendela terminal **"RecSys AI Engine (8001)"** | Log `INFO` / `ERROR` dari logger `recsys-indobert` |
| Error Retraining IndoBERT | `recsys/retrain_debug.log` & `recsys/retrain_status.json` | Exit code subprocess, `=== STDERR ===`, dan pesan `error` terakhir |
| Error JavaScript / Live Selector Test / Polling | Chrome/Edge DevTools (`F12`) -> tab **Console** & **Network** | Status HTTP `422`/`500` dan respon JSON dari `/admin/crawler/test-domain` atau `/admin/scholarships/retrain-status` |
| Cek API FastAPI langsung | Buka `http://127.0.0.1:8001/` atau `http://127.0.0.1:8001/docs` | Pastikan `"is_model_loaded": true` dan `"active_model": "indobert_base_48_combination"` |

---

## 3. Perintah Verifikasi & Testing

### A. Cek Sintaks PHP & Python (Wajib Setelah Edit Kode)
```powershell
# Cek sintaks 1 file PHP
php -l web\app\Services\RecommendationService.php

# Cek sintaks Python FastAPI & Pipeline
python -m py_compile recsys\main.py recsys\pipeline_manager.py recsys\scriptBeasiswa\domainBeasiswa.py
```

### B. Cek Route & Cache Laravel
```powershell
cd web
php artisan route:list --except-vendor
php artisan view:clear
php artisan config:clear
```

### C. Menjalankan Automated Test (PHPUnit)
```powershell
cd web
php artisan test
```
> [!NOTE]
> Saat audit dilakukan, folder `web/tests/` baru berisi 2 test bawaan Laravel (`tests/Unit/ExampleTest.php` dan `tests/Feature/ExampleTest.php`), belum ada test khusus untuk `RecommendationService` atau `QuestionnaireController`. Anda sangat disarankan menambahkan Feature Test jika ingin memperkuat pengujian skripsi.

---

## 4. Panduan Pemecahan 6 Masalah Paling Umum

1. **Gejala: Skor rekomendasi tampak berubah-ubah acak saat "Rekomendasi Ulang" diklik.**
   - **Penyebab**: Server FastAPI (`port 8001`) sedang mati, sehingga `RecommendationService` masuk ke `calculateFallbackBaseScores()` (baris 913) yang memakai `rand(40, 60)`.
   - **Solusi**: Jalankan `run_recsys.bat`, pastikan `http://127.0.0.1:8001/` menampilkan `"is_model_loaded": true`, lalu klik **Rekomendasi Ulang** lagi.
2. **Gejala: Crawler / Retrain gagal di komputer lain dengan error Python tidak ditemukan.**
   - **Penyebab**: `CrawlingPipelineService.php` (baris 28) dan `RetrainService.php` (baris 28) mengecek path lokal `C:\Users\ALETHIA CLARITA\...\python.exe` dulu sebelum fallback ke `'python'`. Jika `python` belum masuk PATH Windows di komputer baru, subprocess gagal.
   - **Solusi**: Pastikan Python 3.10+ sudah ditambahkan ke Environment Variable `PATH` Windows.
3. **Gejala: Halaman `/rekomendasi` atau `/beasiswa/1` selalu mental kembali ke `/kuisioner`.**
   - **Penyebab**: Kolom `asal_pendidikan` atau `kota_asal` pada user yang login masih kosong (`CheckQuestionnaire.php` baris 28).
   - **Solusi**: Lengkapi & simpan form `/kuisioner`.
4. **Gejala: Status Retrain macet di "Sedang Melatih Model..." setelah komputer restart.**
   - **Penyebab**: File `recsys/retrain_status.json` tertinggal berstatus `"running"`.
   - **Solusi**: Nyalakan ulang `run_recsys.bat` — `recsys/main.py` baris 316–327 otomatis mereset status `"running"` yang tertinggal menjadi `"idle"`.
5. **Gejala: Tampilan CSS tidak berubah setelah mengedit `web/resources/css/app.css`.**
   - **Solusi**: Jalankan `cd web && npm run build`, lalu `php artisan view:clear`, lalu refresh browser (`Ctrl+Shift+R`).
6. **Gejala: `SQLSTATE[HY000] [2002]` saat membuka web.**
   - **Penyebab**: Layanan MySQL di XAMPP belum dinyalakan.
   - **Solusi**: Buka **XAMPP Control Panel** -> klik **Start** pada **MySQL**.

---
*Lanjut ke [Bab 12 — Deployment & Server](./12-deployment-dan-server.md).*
