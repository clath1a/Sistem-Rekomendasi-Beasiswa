# Product Requirements Document (PRD)
# Sistem Rekomendasi Beasiswa

## 1. Ringkasan Produk
Sistem Rekomendasi Beasiswa adalah aplikasi web yang membantu siswa mendapatkan rekomendasi beasiswa yang paling sesuai berdasarkan profil akademik, kondisi ekonomi, lokasi, minat studi, prestasi, dan pengalaman organisasi. Sistem ini menggabungkan Laravel sebagai aplikasi web utama dan Python/FastAPI sebagai engine rekomendasi berbasis deep learning / NLP (`indobert_base_48_combination`).

Tujuan utama:
- Memudahkan siswa dalam menyelesaikan kuesioner profil
- Menyediakan rekomendasi beasiswa yang relevan secara personal
- Memberikan admin kemampuan untuk mengelola data beasiswa, pengguna, dan proses crawl data
- Menggunakan model IndoBERT (`indobert_base_48_combination`) untuk memberi skor kecocokan berbasis teks dan embedding

## 2. Latar Belakang
Project ini merupakan tugas akhir berbasis sistem informasi dan rekomendasi. Aplikasi memadukan:
- Web app Laravel (frontend + backend utama)
- Recommender service Python dengan FastAPI
- Model AI berbasis teks (`indobert_base_48_combination`)
- Basis data MySQL

## 3. Masalah yang Diselesaikan
- Siswa kesulitan memilih beasiswa yang sesuai dengan profil mereka
- Informasi beasiswa tersebar dan tidak dipersonalisasi
- Admin sulit memelihara data beasiswa secara efektif
- Proses rekomendasi belum otomatis berdasar profil dan kriteria beasiswa

## 4. Target Pengguna
### 4.1 Siswa
- Siswa SMA/SMK/Sederajat yang ingin melanjutkan studi S1
- Mempunyai profil, minat, kebutuhan ekonomi, dan tujuan studi
- Membutuhkan rekomendasi beasiswa yang sesuai

### 4.2 Admin
- Mengelola beasiswa
- Mengelola pengguna
- Mengelola proses crawl data beasiswa dan retraining dataset

## 5. Tujuan Bisnis
- Meningkatkan tingkat relevansi beasiswa yang direkomendasikan
- Menyederhanakan proses pencarian beasiswa
- Mengurangi kebutuhan pencarian manual
- Membuat sistem rekomendasi yang dapat diperbarui berdasarkan profil pengguna dan data beasiswa

## 6. Ruang Lingkup
### Dalam scope
- Registrasi dan login
- Kuesioner profil siswa
- Rekomendasi beasiswa otomatis
- Detail beasiswa beserta label alasan kecocokan
- Admin dashboard
- Manajemen beasiswa & retrain dataset
- Manajemen pengguna
- Crawl data beasiswa
- Integrasi Laravel ke service Python

### Di luar scope
- Sistem notifikasi email berjenjang
- Payment / transaksi
- Multi-tenant enterprise
- Aplikasi mobile native

## 7. User Journey
### Siswa
1. mendaftar / login
2. mengisi kuesioner profil
3. sistem membangun text_profile_combined
4. Laravel menyaring kandidat beasiswa yang relevan dan mengirim data profil + kandidat beasiswa ke FastAPI
5. model menghasilkan skor similarity
6. hasil ditampilkan di halaman rekomendasi
7. siswa membuka detail beasiswa

### Admin
1. login sebagai admin
2. melihat dashboard
3. mengelola data beasiswa & pengguna
4. menambah/mengubah data beasiswa
5. menjalankan crawl beasiswa atau retraining dataset

## 8. Fitur Utama

### F-01 Autentikasi Pengguna
- Login
- Register
- Forgot password
- Role: admin dan siswa

### F-02 Kuesioner Profil Siswa
- tanggal lahir
- kota asal
- asal sekolah (SMA/SMK/MA/Sederajat)
- kota tujuan studi
- kampus tujuan
- keluarga di tujuan
- kekurangan ekonomi
- penyebab ekonomi
- minat/peminatan
- prestasi
- pengalaman organisasi

### F-03 Generasi Profil Teks
Sistem membangun narasi profil berbasis teks yang kemudian diolah model embedding:
- text_profile_combined

### F-04 Rekomendasi Beasiswa
- Mengambil profil siswa
- Mengambil daftar beasiswa aktif dan melakukan pre-filtering kandidat
- Mengirim ke FastAPI service
- Menghasilkan ranking dan similarity score
- Menyimpan hasil ke tabel rekomendasi

### F-05 Detail Beasiswa
- Menampilkan informasi beasiswa dan alasan kecocokan profil
- Link pendaftaran
- Poster
- Deskripsi
- Kriteria

### F-06 Manajemen Beasiswa
- CRUD data beasiswa
- Aktivasi / status aktif
- Retrain atau reindex seluruh dataset

### F-07 Crawl Data Beasiswa
- Crawler domain instansi & input manual
- Test domain
- Simpan domain
- Hapus domain

### F-08 Manajemen Pengguna
- View / editing user
- Update admin/student role
- Role control

## 9. Functional Requirements
### FR-01: Register and login
User dapat mendaftar dan login sesuai role.

### FR-02: Questionnaire submission
Siswa wajib mengisi kuesioner sebelum mendapatkan rekomendasi.

### FR-03: Recommendation generation
Sistem secara otomatis menghitung rekomendasi setelah profil siswa tersimpan.

### FR-04: Recommendation ranking
Setiap hasil rekomendasi memuat:
- beasiswa_id
- users_id
- similarity_score
- ranking
- created_at

### FR-05: Scholarship management
Admin dapat menambah, memperbarui, dan menghapus beasiswa.

### FR-06: Crawler configuration
Admin dapat menambah domain sumber beasiswa dan menjalankan crawl.

### FR-07: Recommendation persistence
Hasil rekomendasi disimpan di database untuk kebutuhan histori dan tampilan.

## 10. Non-Functional Requirements
- Performance: response rekomendasi diharapkan cepat
- Security: password di-hash, role-based access control
- Maintainability: struktur Laravel dan Python dipisahkan, CSS menggunakan sistem reusable (`app.css`)
- Reliability: service AI terpisah dan dapat diperbarui tanpa memaksa restart aplikasi web
- Scalability: dataset dapat diperluas

## 11. API / Service Integration
### Laravel to Python
Laravel:
- Mengambil user profile
- Mengambil beasiswa aktif yang lolos pre-filtering
- Mengirim payload ke FastAPI service endpoint `/recommend`
- Menyimpan hasil ke tabel rekomendasi

### Python service responsibilities
- Menerima profil + data beasiswa
- Mengekstrak embedding menggunakan `indobert_base_48_combination`
- Menghitung cosine similarity
- Mengembalikan ranking dan score

## 12. Data Model
### Users
- idusers
- role
- nama_lengkap
- email
- password
- tanggal_lahir
- pendidikan_terakhir
- asal_pendidikan
- kota_asal
- kota_tujuan_studi
- kampus_tujuan
- ada_keluarga_di_tujuan
- kekurangan_ekonomi
- penyebab_ekonomi
- prestasi_diraih
- pengalaman_organisasi
- peminatan
- text_profile_combined

### Beasiswa
- idbeasiswa
- nama_beasiswa
- penyelenggara_beasiswa
- kategori
- deskripsi_beasiswa
- kriteria_persyaratan
- text_kriteria_combined
- deadline_pendaftaran
- link_pendaftaran
- poster_url
- status_aktif

### Rekomendasi
- idrekomendasi
- beasiswa_id
- users_id
- similarity_score
- ranking
- created_at

## 13. Acceptance Criteria
### Siswa
- Setelah login dan mengisi kuesioner, siswa dapat melihat halaman rekomendasi
- Rekomendasi ditampilkan dalam ranking
- Nilai score dan detail beasiswa tersedia
- Siswa dapat membuka halaman detail beasiswa beserta alasan kecocokannya

### Admin
- Admin dapat menambah dan mengatur beasiswa
- Admin dapat mengelola pengguna
- Admin dapat menjalankan crawler data beasiswa dan retraining dataset

## 14. Kesimpulan
Sistem Rekomendasi Beasiswa adalah solusi yang menggabungkan data beasiswa, profil siswa, dan model IndoBERT (`indobert_base_48_combination`) untuk menghasilkan rekomendasi yang lebih tepat sasaran.
