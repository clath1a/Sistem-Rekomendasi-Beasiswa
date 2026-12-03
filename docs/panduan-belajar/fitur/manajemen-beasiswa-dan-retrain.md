# Fitur 04 — Manajemen Beasiswa & Retraining Model AI (End-to-End)

## 1. Tujuan Fitur
Memberikan panel bagi Admin untuk memantau statistik sistem (`/admin`), mencari/memfilter/mengedit/menghapus data beasiswa (`/admin/scholarships`), menyinkronkan setiap perubahan ke dataset CSV, serta melatih ulang model IndoBERT (`indobert_base_48_combination`) di latar belakang dengan pemantauan progres *real-time*.

## 2. Alur End-to-End

| Lapisan | Implementasi Aktual |
| :--- | :--- |
| **Route** | `GET /admin`, `admin/scholarships/*`, `POST admin/scholarships/retrain-all`, `GET admin/scholarships/retrain-status`, `POST admin/scholarships/retrain-status/dismiss` |
| **Middleware** | `auth` + `admin` (`web/routes/web.php` baris 52) |
| **Controller** | `AdminDashboardController.php` & `AdminScholarshipController.php` |
| **Service & AI** | `RetrainService.php` <-> FastAPI `/retrain` (`recsys/main.py`) -> subprocess `recsys/pipeline_manager.py retrain` |
| **Data & Status** | Tabel `beasiswa`, `web/database/data/data_beasiswa_clean.csv`, `matriks_vektor_beasiswa.npy`, `recsys/retrain_status.json`, `recsys/retrain_debug.log` |

## 3. Bedah Alur Kerja Penting

### A. Filter & Pencarian Beasiswa (`AdminScholarshipController@index`, Baris 24–91)
Admin bisa memfilter tabel beasiswa berdasarkan 4 parameter sekaligus:
1. `search`: Mencari substring pada `nama_beasiswa`, `penyelenggara_beasiswa`, `deskripsi_beasiswa`, atau `kriteria_persyaratan`.
2. `kategori`: Filter eksak kategori (`beasiswa prestasi` / `beasiswa ekonomi`).
3. `penyelenggara`: Filter nama penyelenggara.
4. `deadline`: `'open'` (belum lewat / null), `'closed'` (sudah lewat), atau `'upcoming'` (terdekat diurutkan ascending).
- Paginasi menggunakan `->paginate(15)->withQueryString()` agar filter tidak hilang saat pindah halaman, dan URL terakhir disimpan di session `admin_scholarships_return_url` agar setelah Edit/Hapus admin kembali ke halaman & filter yang sama.

### B. Sinkronisasi Otomatis ke CSV Saat Tambah/Edit
- Saat `store()` atau `update()` dijalankan, Laravel menyusun ulang `text_kriteria_combined` lalu memanggil `$this->retrainService->syncBeasiswaToCsv($beasiswa)` (baris 132 & 180).
- Mengapa tidak langsung melatih ulang model setiap kali 1 beasiswa diedit? Karena fine-tuning IndoBERT memakan waktu beberapa menit. Jadi data disinkronkan ke CSV dulu, lalu admin menekan tombol **"Retrain Model AI (Semua Dataset)"** satu kali setelah selesai mengedit banyak data.

### C. Background Retraining & Lock Anti-Duplikasi (`recsys/main.py`, Baris 291–474)
- `recsys/main.py` memakai `_retrain_lock = threading.Lock()` dengan `_retrain_lock.acquire(blocking=False)` (baris 442). Jika admin menekan tombol Retrain saat proses sebelumnya masih berjalan, API langsung mengembalikan `{"status": "already_running"}` agar CPU tidak dibebani dua proses pelatihan sekaligus.
- Worker menjalankan `subprocess.Popen([sys.executable, "-X", "faulthandler", "pipeline_manager.py", "retrain", "--file", payload_path])` agar memori PyTorch bersih dan tidak mengganggu server FastAPI.
- Progres setiap epoch/batch ditulis secara *atomic* (`tmp` + `os.replace`) ke `recsys/retrain_status.json`, dibaca oleh `AdminScholarshipController@retrainStatus()` setiap 3 detik lewat polling JS di `admin/scholarships/index.blade.php`.
- Setelah selesai (exit code 0), `recsys/main.py` baris 379 memanggil `model_manager.load_model()` untuk langsung memuat bobot terbaru ke memori!

---
*Kembali ke [Daftar Fitur](./index.md) | Lanjut ke [Fitur 05 — Crawling Beasiswa & Manajemen Akun](./crawling-beasiswa-dan-manajemen-akun.md).*
