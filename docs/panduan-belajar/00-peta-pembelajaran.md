# Bab 00 — Peta Pembelajaran (Kurikulum Bertsi)

## Tujuan Pembelajaran

Setelah membaca bab ini, Anda diharapkan mampu:
- Mengetahui urutan belajar yang paling efektif dari pemula hingga siap sidang.
- Memahami hubungan antar-bab sehingga tahu harus kembali ke bab mana jika menemui istilah baru.
- Memilih jalur belajar cepat (jika waktu mepet menjelang sidang) atau jalur belajar mendalam (untuk menguasai seluruh source code).

---

## Peta Alur Belajar (Fase A hingga Fase G)

```mermaid
flowchart LR
    A["Fase A: Fondasi\n(Bab 01 - 03)"] --> B["Fase B: Arsitektur & DB\n(Bab 04 - 05)"]
    B --> C["Fase C: Alur Eksekusi\n(Bab 06)"]
    C --> D["Fase D: Fitur End-to-End\n(Folder fitur/)"]
    D --> E["Fase E: Bedah Kode & AI\n(Bab 07 - 09)"]
    E --> F["Fase F: Library, Debug, Deploy\n(Bab 10 - 12)"]
    F --> G["Fase G: Latihan & Sidang\n(Bab 13 - 14)"]
```

---

## Daftar Lengkap Kurikulum

### Fase A — Fondasi (Wajib untuk Pemula)
1. **[Bab 01 — Pengenalan Proyek](./01-pengenalan-proyek.md)**: Mengenal apa itu Bertsi, masalah yang diselesaikan, siapa penggunanya (Siswa & Admin), dan gambaran besar fitur.
2. **[Bab 02 — Fondasi Pemrograman](./02-fondasi-pemrograman.md)**: Memahami cara kerja Web, HTTP Request/Response, arsitektur MVC di Laravel, ORM, JSON, REST API, serta konsep dasar NLP, Embedding, dan Cosine Similarity.
3. **[Bab 03 — Teknologi yang Digunakan](./03-teknologi-yang-digunakan.md)**: Daftar lengkap bahasa, framework, dan versi aktual di proyek (`PHP 8.2.12`, `Laravel 12.66.0`, `Tailwind CSS 4`, `Python 3.10.7`, `FastAPI`, `PyTorch`, `IndoBERT`).

### Fase B — Gambaran Besar Aplikasi & Database
4. **[Bab 04 — Arsitektur & Struktur Proyek](./04-arsitektur-dan-struktur-proyek.md)**: Memahami pemisahan dua layanan (`web/` di port 8000 dan `recsys/` di port 8001), fungsi setiap folder, serta file konfigurasi.
5. **[Bab 05 — Database & Relasi](./05-database-dan-relasi.md)**: Memahami ERD aktual (`users`, `beasiswa`, `rekomendasi`), semua kolom, migrasi, model Eloquent, dan seeder CSV.

### Fase C — Alur Eksekusi Sistem
6. **[Bab 06 — Alur Kerja Aplikasi](./06-alur-kerja-aplikasi.md)**: Menelusuri perjalanan 1 klik pengguna dari browser -> Route -> Middleware -> Controller -> Service -> FastAPI -> MySQL -> Blade View.

### Fase D — Pembahasan Fitur End-to-End (`fitur/`)
7. **[Indeks Fitur](./fitur/index.md)**:
   - [Autentikasi & Manajemen Role](./fitur/autentikasi-dan-role.md)
   - [Kuesioner Profil Siswa 6 Langkah](./fitur/kuesioner-profil-siswa.md)
   - [Rekomendasi Hybrid & Detail Beasiswa](./fitur/rekomendasi-dan-detail-beasiswa.md)
   - [Manajemen Beasiswa & Retraining IndoBERT](./fitur/manajemen-beasiswa-dan-retrain.md)
   - [Crawling Beasiswa & Manajemen Akun](./fitur/crawling-beasiswa-dan-manajemen-akun.md)

### Fase E — Bedah Source Code Mendalam
8. **[Bab 07 — Backend & Routing Laravel](./07-backend-dan-routing.md)**: Bedah baris demi baris `routes/web.php`, Middleware, Controller, dan Service.
9. **[Bab 08 — Frontend, Blade, CSS, & Vanilla JS](./08-frontend-dan-interaksi.md)**: Bedah sistem desain `app.css`, komponen `<x-...>`, wizard JS kuesioner, modal global, dan polling retrain.
10. **[Bab 09 — Engine AI IndoBERT & Algoritma Rekomendasi](./09-engine-ai-indobert-dan-rekomendasi.md)**: Bedah `recsys/main.py`, `recsys/pipeline_manager.py`, dan `RecommendationService.php` (Hard Pre-Filtering, `[CLS]` 768-D, L2-Norm, Cosine Similarity, Boost/Penalty, Post-Filtering).

### Fase F — Integrasi, Debugging, & Deployment
11. **[Bab 10 — Integrasi Library & Package](./10-integrasi-library.md)**: Fungsi setiap dependency di `composer.json`, `package.json`, dan `requirements.txt`.
12. **[Bab 11 — Testing & Debugging](./11-testing-dan-debugging.md)**: Cara melacak error memakai Browser DevTools, `storage/logs/laravel.log`, `recsys/retrain_debug.log`, dan perintah cek sintaks.
13. **[Bab 12 — Deployment & Server](./12-deployment-dan-server.md)**: Menjalankan aplikasi dengan `run_all.bat` dan persiapan server produksi.

### Fase G — Praktik, Evaluasi, & Sidang
14. **[Bab 13 — Latihan Praktik](./13-latihan-praktik.md)**: Latihan coding nyata pada proyek Bertsi beserta kunci jawabannya.
15. **[Bab 14 — Persiapan Sidang & Pengujian Dosen](./14-persiapan-sidang.md)**: Bank soal sidang A–E (Pemahaman Dasar, Implementasi, Analisis Kode, Live Coding, dan Pertanyaan Kritis).
16. **[Bab 18 — Perhitungan Manual & Cara Kerja Library](./18-perhitungan-manual-dan-cara-kerja-library.md)**: Simulasi hitungan tangan lengkap sisi Beasiswa & sisi User (Scraping, Fine-Tuning, `[CLS]` 768-D, L2-Norm, Cosine Similarity, Boost/Penalty, & Evaluasi).

### Referensi Cepat & Laporan Audit
- **[Bab 15 — Glosarium](./15-glosarium.md)**
- **[Bab 16 — Indeks File & Function](./16-indeks-file-dan-function.md)**
- **[Bab 17 — Perbandingan Spesifikasi vs Implementasi](./17-perbandingan-spesifikasi.md)**
- **[Laporan Audit Source Code](./laporan/audit-source-code.md)** | **[Daftar Perbaikan](./laporan/daftar-perbaikan.md)** | **[Hasil Pengujian](./laporan/hasil-pengujian.md)**

---

## Dua Jalur Belajar yang Disarankan

### Jalur 1: Belajar Penuh (Disarankan — 7 Hari)
- **Hari 1**: Bab 01, 02, 03
- **Hari 2**: Bab 04, 05, 06
- **Hari 3**: Folder `fitur/` (semua 5 modul)
- **Hari 4**: Bab 07 & Bab 08
- **Hari 5**: Bab 09 (fokus mendalam pada AI & Hybrid Filtering)
- **Hari 6**: Bab 10, 11, 12 + Laporan Audit
- **Hari 7**: Bab 13 (Latihan) & Bab 14 (Simulasi Sidang)

### Jalur 2: Jalur Kilat Menjelang Sidang (1–2 Hari)
1. Baca **Bab 01** & **Bab 04** (pahami arsitektur 2-service).
2. Baca **Bab 05** (hafalkan 3 tabel utama & relasinya).
3. Baca **Bab 06** & **Bab 09** (pahami alur rekomendasi + IndoBERT + Cosine Similarity).
4. Baca **Bab 14** (latih menjawab semua pertanyaan dosen & simulasi live coding).
5. Simpan **Bab 16** (Indeks File & Function) sebagai contekan cepat lokasi kode.
