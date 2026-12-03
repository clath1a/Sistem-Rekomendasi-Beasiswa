# Fitur 05 — Crawling Beasiswa & Manajemen Akun (End-to-End)

## 1. Tujuan Fitur
1. **Crawling Beasiswa (`/admin/crawler`)**: Memungkinkan Admin menambah beasiswa baru dari URL website resmi kampus/instansi secara otomatis (menggunakan konfigurasi CSS selector) atau input manual, lengkap dengan ekstraksi vektor IndoBERT 768-D, validasi klasifikasi kategori, uji coba selector langsung (*Live Test*), dan pendaftaran custom domain.
2. **Manajemen Akun (`/admin/users`)**: Memungkinkan Admin mengelola seluruh akun Siswa dan Administrator (tambah, cari, edit, hapus dengan proteksi agar admin terakhir tidak terhapus).

## 2. Alur End-to-End Crawling Beasiswa

| Lapisan | Implementasi Aktual |
| :--- | :--- |
| **Route** | `GET /admin/crawler`, `POST /admin/crawler`, `POST /admin/crawler/test-domain`, `POST /admin/crawler/store-domain`, `DELETE /admin/crawler/delete-domain/{domain}` |
| **Controller** | `web/app/Http/Controllers/Admin/AdminCrawlerController.php` |
| **Service** | `web/app/Services/CrawlingPipelineService.php` |
| **Python Engine** | `recsys/pipeline_manager.py` (`test_selector_fast`, `crawl_webpage`, `process_crawling`) & `recsys/scriptBeasiswa/domainBeasiswa.py` (26 domain bawaan + `custom_domains.json`) |
| **Database & File** | Tabel `beasiswa`, `web/database/data/custom_domains.json`, `hasil_scraping_beasiswa.csv`, `data_beasiswa_clean.csv`, `data_beasiswa_indobert_embedded.csv`, `matriks_vektor_beasiswa.npy` |

### Bedah 3 Fitur Pintar di Crawler:
1. **Fast-Path CLI Tanpa PyTorch (`pipeline_manager.py`, Baris 205–249)**:
   Saat Admin membuka halaman `/admin/crawler`, menekan **Uji Coba Sekarang (Live Selector Test)**, atau menyimpan/menghapus Custom Domain, `pipeline_manager.py` mengeksekusi fast-path **sebelum baris `import torch`**, sehingga respon selesai dalam `< 100ms` (untuk daftar domain) tanpa menunggu PyTorch dimuat!
2. **Live Selector Test (`test_selector_fast`, Baris 86–203)**:
   Mengambil HTML halaman target memakai `requests` + `BeautifulSoup`, menghapus tag `<script>`, `<style>`, `<nav>`, `<footer>`, `<header>`, lalu mencoba mengambil judul (`title_tag` + `title_class`) dan detail (`content_tag` + `content_class`) dengan *fallback* otomatis. Jika class tidak pas, ia bahkan menyarankan nama class container (`suggested_classes`) yang mengandung kata `content`, `post`, `entry`, `article`, `prose`, dll.
3. **Pipeline Crawling Lengkap (`process_crawling`, Baris 684–771)**:
   Ekstraksi HTML (mode `domain`) atau teks form (mode `manual`) -> klasifikasi keyword awal (`tentukan_kategori_otomatis`) -> simpan ke 2 CSV -> ekstraksi vektor `[CLS]` 768-D IndoBERT & append ke `.npy` -> validasi klasifikasi Softmax IndoBERT -> simpan ke MySQL via `Beasiswa::updateOrCreate(...)` (`CrawlingPipelineService.php` baris 392–405).

## 3. Alur End-to-End Manajemen Akun (`AdminUserController.php`)

| Aksi | Route & Method | Catatan Penting |
| :--- | :--- | :--- |
| Daftar Akun | `GET /admin/users?role=siswa\|admin` -> `index()` | Tab terpisah untuk Siswa & Admin + pencarian + paginasi 15 baris |
| Tambah Akun | `GET /admin/users/create` & `POST /admin/users` -> `store()` | Bisa membuat akun `siswa` (lengkap dengan profil) atau `admin` |
| Edit Akun | `PUT /admin/users/student/{id}` (`updateUser`) & `PUT /admin/users/admin/{id}` (`updateAdmin`) | Validasi email unik mengecualikan ID sendiri (`unique:users,email,{$id},idusers`); password opsional (hanya di-update jika diisi) |
| Hapus Akun | `DELETE /admin/users/{user}` -> `destroy()` | **Proteksi Admin Terakhir** (baris 252): menolak hapus jika `User::where('role', 'admin')->count() <= 1`. Untuk siswa, menghapus `Rekomendasi` terkait terlebih dahulu. |

---
*Kembali ke [Daftar Fitur](./index.md) | Lanjut ke [Bab 10 — Integrasi Library](../10-integrasi-library.md).*
