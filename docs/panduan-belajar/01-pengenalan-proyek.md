# Bab 01 — Pengenalan Proyek Bertsi

## 1. Tujuan Pembelajaran

Setelah mempelajari bab ini, Anda diharapkan mampu:
- Menjelaskan tujuan utama aplikasi **Bertsi (Sistem Rekomendasi Beasiswa S1 Terpersonalisasi)**.
- Membedakan peran pengguna (**Siswa** vs **Admin**) serta batasan akses masing-masing.
- Menjelaskan secara ringkas bagaimana **Laravel** dan **Python/FastAPI (IndoBERT)** bekerja sama.
- Menyebutkan daftar fitur aktual yang benar-benar ada di source code proyek.

## 2. Prasyarat

Tidak ada prasyarat pemrograman khusus. Bab ini adalah titik awal bagi pemula. Jika belum melihat urutan belajar, lihat [Bab 00 — Peta Pembelajaran](./00-peta-pembelajaran.md).

---

## 3. Pengenalan Konsep

### Analogi Kehidupan Sehari-hari
Bayangkan Anda adalah seorang siswa kelas 12 SMA/SMK yang ingin kuliah S1 memakai beasiswa. Di internet ada ratusan informasi beasiswa dari kampus, pemerintah daerah, yayasan, hingga kementerian—semuanya tersebar di berbagai website dengan syarat yang berbeda-beda.

Jika Anda mencari sendiri secara manual, Anda harus membaca satu per satu brosur beasiswa untuk tahu apakah cocok dengan kota asal, kampus tujuan, jurusan, kondisi ekonomi, dan prestasi Anda.

**Bertsi** bertindak seperti seorang **konselor beasiswa pribadi yang cerdas**:
1. Pertama, konselor mewawancarai Anda lewat **6 langkah kuesioner** singkat.
2. Kedua, konselor langsung **menyisihkan beasiswa yang jelas tidak cocok** (misalnya beasiswa khusus S2, beasiswa Pemda kota lain, atau beasiswa internal kampus yang bukan tujuan Anda).
3. Ketiga, konselor menggunakan **otak AI (model IndoBERT)** untuk membaca narasi profil Anda dan membandingkan kemiripan maknanya dengan teks persyaratan setiap kandidat beasiswa.
4. Keempat, konselor memberi **peringkat (Top-20)** lengkap dengan **skor kecocokan (%)** dan **alasan kecocokan** (*match reasons*) agar Anda tahu persis mengapa beasiswa tersebut disarankan.

### Penjelasan Teknis
Secara teknis, **Bertsi** adalah aplikasi web *hybrid recommender system* yang menggabungkan:
1. **Aplikasi Web Utama (`web/`)** berbasis **Laravel 12 (PHP 8.2)** dan database **MySQL** untuk menangani antarmuka pengguna, autentikasi, kuesioner 6 langkah, *rule-based pre-filtering*, *multi-factor scoring*, penyimpanan hasil, dan panel admin.
2. **Engine Rekomendasi AI (`recsys/`)** berbasis **Python 3.10 + FastAPI + PyTorch + HuggingFace Transformers** yang memuat satu model aktif hasil *fine-tuning*, yaitu `indobert_base_48_combination`, untuk mengekstrak vektor embedding token `[CLS]` berdimensi 768 dengan normalisasi L2 dan menghitung *Cosine Similarity*.

---

## 4. Peta Lokasi File Utama

| Path File | Fungsi |
| :--- | :--- |
| `PRD.md` | Dokumen spesifikasi kebutuhan produk (*Product Requirements Document*) |
| `AGENT.md` | Aturan arsitektur, alur bisnis inti, dan standar penulisan kode proyek |
| `DESIGN.md` | Panduan sistem desain UI, palet warna, dan class CSS reusable |
| `run_all.bat` | Script Windows untuk menyalakan FastAPI (port 8001) dan Laravel (port 8000) sekaligus |
| `run_recsys.bat` | Script Windows untuk menyalakan layanan AI FastAPI saja (port 8001) |

---

## 5. Diagram Gambaran Besar Peran Pengguna

```mermaid
flowchart TD
    Guest["Pengunjung (Belum Login)"] --> Home["Beranda (/)"]
    Guest --> Auth["Login / Register / Lupa Password"]

    Auth -->|role = siswa| Kuisioner["Kuesioner 6 Langkah (/kuisioner)"]
    Kuisioner --> Rekomendasi["Daftar Rekomendasi (/rekomendasi)"]
    Rekomendasi --> Detail["Detail Beasiswa (/beasiswa/{id})"]
    Rekomendasi --> Panduan["Panduan Penggunaan (/panduan)"]

    Auth -->|role = admin| AdminDash["Dashboard Admin (/admin)"]
    AdminDash --> KelolaBeasiswa["Kelola Beasiswa & Retrain AI (/admin/scholarships)"]
    AdminDash --> Crawler["Crawling Beasiswa & Domain (/admin/crawler)"]
    AdminDash --> KelolaAkun["Kelola Akun Siswa & Admin (/admin/users)"]
```

---

## 6. Daftar Fitur Aktual di Source Code

Berdasarkan audit kode sumber aktual, berikut fitur yang benar-benar terimplementasi:

### Untuk Pengunjung & Siswa (`role = siswa`)
1. **Beranda (`/`)**: Menampilkan pengantar Bertsi dan 5 program beasiswa aktif terbaru (`HomeController@index`).
2. **Autentikasi**: Register (otomatis `role = siswa`), Login, Logout (`AuthController`), dan Reset Password langsung (`ForgotPasswordController`).
3. **Kuesioner Profil 6 Langkah (`/kuisioner`)**: Mengumpulkan tanggal lahir, kota asal, asal sekolah SMA/SMK, kota & kampus tujuan, keberadaan keluarga di tujuan, peminatan jurusan, kondisi & penyebab ekonomi, serta prestasi & organisasi (`QuestionnaireController`).
4. **Rekomendasi Beasiswa (`/rekomendasi`)**: Menampilkan kartu `#1 Rekomendasi Utama` (*spotlight*) dan daftar rekomendasi lainnya beserta tombol **Edit Profil Diri** dan **Rekomendasi Ulang** (`RecommendationController`).
5. **Detail Beasiswa (`/beasiswa/{id}`)**: Menampilkan poster, kategori, skor kecocokan, alasan kecocokan (*reason badges*), batas pendaftaran, deskripsi, kriteria persyaratan, dan tombol menuju situs resmi penyelenggara (`ScholarshipController`).
6. **Panduan Penggunaan (`/panduan`)**: Halaman panduan langkah penggunaan, arti label kecocokan, dan FAQ (`GuideController`) serta pop-up sambutan (*welcome guide*).

### Untuk Administrator (`role = admin`)
1. **Dashboard Admin (`/admin`)**: Statistik jumlah beasiswa total/aktif, jumlah siswa, jumlah admin, jumlah baris rekomendasi, serta 5 beasiswa dan 5 siswa terbaru (`AdminDashboardController`).
2. **Kelola Beasiswa & Retrain AI (`/admin/scholarships`)**: Pencarian, filter kategori/penyelenggara/deadline, edit, hapus, sinkronisasi otomatis ke CSV, dan tombol **Retrain Model AI (Semua Dataset)** dengan pemantauan progres *real-time* di latar belakang (`AdminScholarshipController`).
3. **Crawling Beasiswa (`/admin/crawler`)**: Menambah beasiswa melalui 2 mode—**Crawling Instansi/Domain** (BeautifulSoup berdasarkan selector CSS per kampus) atau **Input Manual**—plus fitur **Live Selector Test**, pendaftaran **Custom Domain**, dan penghapusan custom domain (`AdminCrawlerController`).
4. **Kelola Akun (`/admin/users`)**: Melihat, mencari, menambah, mengedit, dan menghapus akun Siswa maupun Admin (`AdminUserController`).

---

## 7. Contoh Kasus Nyata

Misalkan **Rani** adalah siswa SMAN 5 Surabaya (`kota_asal = Surabaya`), ingin kuliah di **ITS** (`kota_tujuan_studi = Surabaya`, `kampus_tujuan = Institut Teknologi Sepuluh Nopember (ITS)`), berminat di **Teknik Informatika**, tidak mengalami kendala ekonomi, dan punya prestasi **Juara 1 Lomba Web Design Nasional**.

Saat Rani menekan tombol **Selesai** di Kuesioner:
1. Laravel menggabungkan seluruh jawabannya menjadi satu paragraf bahasa Indonesia di kolom `users.text_profile_combined`.
2. `RecommendationService` menyaring beasiswa: beasiswa khusus S2, beasiswa Pemda kota lain (misal Pemkab Jember), beasiswa internal kampus lain (misal khusus mahasiswa UI/ITB), dan beasiswa khusus keluarga kurang mampu/SKTM otomatis disisihkan.
3. Kandidat yang lolos dikirim ke FastAPI (`http://127.0.0.1:8001/recommend`) untuk dihitung kemiripan maknanya dengan IndoBERT.
4. Laravel menambahkan bobot prioritas (boost untuk kampus ITS, jurusan Informatika, Pemda Surabaya, dan kategori Prestasi), mengambil maksimal 20 beasiswa terbaik, menyimpannya ke tabel `rekomendasi`, lalu menampilkannya ke Rani.

---

## 8. Kuis Pemahaman

1. **Pilihan Ganda**: Mengapa proyek Bertsi dipisahkan menjadi dua folder utama (`web/` dan `recsys/`)?
   - A. Agar bisa dijalankan tanpa database MySQL.
   - B. Agar Laravel fokus pada web/UI/database dan Python/FastAPI fokus pada komputasi AI IndoBERT.
   - C. Karena Laravel tidak bisa menampilkan halaman HTML.
2. **Benar atau Salah**: Proses *web crawling* beasiswa otomatis berjalan setiap kali siswa mengisi kuesioner.
3. **Pertanyaan Singkat**: Apa nama model IndoBERT tunggal yang aktif digunakan oleh Bertsi?

<details>
<summary>Klik untuk melihat Kunci Jawaban</summary>

1. **B** — Sesuai aturan pemisahan tanggung jawab di `AGENT.md`, Laravel menangani interaksi web, validasi, pre-filtering, dan MySQL, sedangkan Python/FastAPI menangani NLP, IndoBERT embedding, Cosine Similarity, crawling, dan retraining.
2. **Salah** — Web crawling hanya boleh dijalankan oleh **Admin** melalui menu `/admin/crawler`, tidak pernah saat siswa mengisi kuesioner.
3. `indobert_base_48_combination` (tersimpan di `recsys/models/indobert_base_48_combination`).

</details>

---

## 9. Rangkuman & Checklist

- **Inti Materi**: Bertsi adalah sistem rekomendasi beasiswa S1 berbasis *hybrid filtering* (aturan kelayakan di Laravel + kecocokan semantik IndoBERT di Python FastAPI).
- **Peran**: Hanya ada 2 role di tabel `users`, yaitu `siswa` dan `admin`.
- **Bab Berikutnya**: Di [Bab 02 — Fondasi Pemrograman](./02-fondasi-pemrograman.md), kita akan belajar konsep dasar web, MVC, API, dan cara kerja AI berbasis teks agar Anda tidak bingung saat membaca kode.

- [ ] Saya memahami tujuan utama aplikasi Bertsi.
- [ ] Saya dapat membedakan fitur Siswa dan fitur Admin.
- [ ] Saya memahami pembagian tugas antara folder `web/` dan `recsys/`.
