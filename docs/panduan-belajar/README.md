# Panduan Belajar & Bedah Source Code — Bertsi (Sistem Rekomendasi Beasiswa)

Selamat datang di **Buku Panduan Pembelajaran & Bedah Source Code** untuk proyek **Bertsi** (*Sistem Rekomendasi Beasiswa S1 Terpersonalisasi*).

Panduan ini disusun khusus untuk membantu pemilik aplikasi yang membangun sistem ini bersama AI agar dapat memahami **seluruh kode sumber secara mandiri dari nol hingga siap menghadapi sidang tugas akhir**.

---

## Cara Menggunakan Panduan Ini

1. **Buka Dashboard Interaktif**: Buka file [`index.html`](./index.html) langsung di browser (Chrome/Edge/Firefox) tanpa perlu menjalankan server tambahan. Anda bisa melihat peta belajar dan mencentang progres setiap bab (tersimpan otomatis di `localStorage` browser).
2. **Mulai dari Peta Pembelajaran**: Baca [`00-peta-pembelajaran.md`](./00-peta-pembelajaran.md) untuk memahami urutan belajar dari Fase A (Fondasi) sampai Fase G (Praktik & Sidang).
3. **Buka Source Code Asli Secara Berdampingan**: Setiap bab mencantumkan **path file asli** dan **nomor baris aktual** (misalnya `web/app/Services/RecommendationService.php` baris 72–255). Buka file tersebut di editor (VS Code) sambil membaca penjelasan baris demi baris.
4. **Kerjakan Latihan & Kuis**: Jangan lewatkan latihan praktik, kuis di tiap bab, dan simulasi pertanyaan dosen penguji di [`14-persiapan-sidang.md`](./14-persiapan-sidang.md).

---

## Struktur Modul Dokumentasi

| Bagian | File | Fokus Materi |
| :--- | :--- | :--- |
| **Dashboard** | [`index.html`](./index.html) | Halaman indeks interaktif (buka langsung di browser) |
| **Peta** | [`00-peta-pembelajaran.md`](./00-peta-pembelajaran.md) | Kurikulum Fase A–G & panduan urutan baca |
| **Fase A** | [`01-pengenalan-proyek.md`](./01-pengenalan-proyek.md) | Gambaran proyek Bertsi, masalah, dan aktor (Siswa & Admin) |
| **Fase A** | [`02-fondasi-pemrograman.md`](./02-fondasi-pemrograman.md) | Konsep Web, HTTP, MVC, ORM, REST API, NLP & Embedding |
| **Fase A** | [`03-teknologi-yang-digunakan.md`](./03-teknologi-yang-digunakan.md) | Inventaris teknologi & versi aktual (`web/` + `recsys/`) |
| **Fase B** | [`04-arsitektur-dan-struktur-proyek.md`](./04-arsitektur-dan-struktur-proyek.md) | Arsitektur 2-service, struktur folder, dan file konfigurasi |
| **Fase B** | [`05-database-dan-relasi.md`](./05-database-dan-relasi.md) | ERD Mermaid aktual, migrasi, model Eloquent, dan seeder |
| **Fase C** | [`06-alur-kerja-aplikasi.md`](./06-alur-kerja-aplikasi.md) | Alur eksekusi dari klik browser sampai hasil AI tersimpan |
| **Fase E** | [`07-backend-dan-routing.md`](./07-backend-dan-routing.md) | Bedah `routes/web.php`, Middleware, Controller, dan Service |
| **Fase E** | [`08-frontend-dan-interaksi.md`](./08-frontend-dan-interaksi.md) | Blade template, komponen `<x-...>`, `app.css`, dan Vanilla JS |
| **Fase E** | [`09-engine-ai-indobert-dan-rekomendasi.md`](./09-engine-ai-indobert-dan-rekomendasi.md) | Bedah Hybrid Filtering, IndoBERT `[CLS]` 768-D, dan Cosine Similarity |
| **Fase D** | [`fitur/index.md`](./fitur/index.md) | 5 Modul bedah fitur end-to-end (Auth, Kuesioner, Rekomendasi, Admin, Crawler) |
| **Fase F** | [`10-integrasi-library.md`](./10-integrasi-library.md) | Cara kerja library Composer, NPM, dan Python `pip` |
| **Fase F** | [`11-testing-dan-debugging.md`](./11-testing-dan-debugging.md) | Debugging log Laravel/Python, DevTools, dan pengujian |
| **Fase F** | [`12-deployment-dan-server.md`](./12-deployment-dan-server.md) | Menjalankan lokal (`run_all.bat`) hingga persiapan server produksi |
| **Fase G** | [`13-latihan-praktik.md`](./13-latihan-praktik.md) | Latihan bertingkat (Dasar–Tantangan) + kunci jawaban |
| **Fase G** | [`14-persiapan-sidang.md`](./14-persiapan-sidang.md) | Simulasi pertanyaan dosen penguji (Teori, Kode, Live Coding, Kritis) |
| **Fase G** | [`18-perhitungan-manual-dan-cara-kerja-library.md`](./18-perhitungan-manual-dan-cara-kerja-library.md) | Perhitungan manual & cara kerja library (Scraping, Fine-Tuning, Embedding, Cosine Similarity) |
| **Referensi** | [`15-glosarium.md`](./15-glosarium.md) | Kamus istilah teknis proyek |
| **Referensi** | [`16-indeks-file-dan-function.md`](./16-indeks-file-dan-function.md) | Indeks file, method/function aktual, dan peta relasi |
| **Audit** | [`17-perbandingan-spesifikasi.md`](./17-perbandingan-spesifikasi.md) | Matriks perbandingan dokumen spesifikasi vs source code aktual |
| **Laporan** | [`laporan/audit-source-code.md`](./laporan/audit-source-code.md) | Laporan audit menyeluruh & temuan keamanan/kode |
| **Laporan** | [`laporan/daftar-perbaikan.md`](./laporan/daftar-perbaikan.md) | Catatan perbaikan terkontrol yang dilakukan |
| **Laporan** | [`laporan/hasil-pengujian.md`](./laporan/hasil-pengujian.md) | Bukti verifikasi `php -l`, `py_compile`, `route:list`, dan PHPUnit |

---

> [!NOTE]
> Seluruh isi dokumentasi ini disusun berdasarkan **source code aktual** di repository `Sistem-Rekomendasi-Beasiswa` (bukan asumsi). Jika ada perbedaan antara dokumen lama (`PRD.md`, `web/AGENTS.md`, `recsys/README.md`) dan kode yang benar-benar berjalan, perbedaannya dicatat secara jujur di [`17-perbandingan-spesifikasi.md`](./17-perbandingan-spesifikasi.md).
