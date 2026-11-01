# SKILL.md
# Panduan Operasional untuk Agent Pengembang

## 1. Tujuan
Dokumen ini berfungsi sebagai panduan kerja untuk AI agent atau developer yang bekerja pada repositori sistem rekomendasi beasiswa. Baca juga `AGENT.md` dan `DESIGN.md` untuk aturan penulisan kode dan standar desain CSS *reusable*.

## 2. Gambaran Umum Repositori
Repositori terdiri dari dua komponen utama:

- `web/` : aplikasi utama Laravel
- `recsys/` : service rekomendasi Python/FastAPI menggunakan model aktif tunggal `indobert_base_48_combination`

Selain itu terdapat:
- `run_all.bat` : menjalankan kedua layanan sekaligus

## 3. Stack Teknologi
- PHP 8 / Laravel
- MySQL
- Python / FastAPI / Uvicorn
- Fine-tuned IndoBERT (`indobert_base_48_combination`) & Cosine Similarity
- Tailwind CSS v4 (`web/resources/css/app.css`) / Blade / JavaScript

## 4. Struktur Repositori
### web/
- `app/Models` : `User`, `Beasiswa`, `Rekomendasi`
- `app/Services` : `RecommendationService`
- `app/Http/Controllers` : Auth, Questionnaire, Recommendation, Scholarship, Admin controllers
- `routes/web.php` : definisi route utama
- `database/migrations` : skema basis data (`users`, `beasiswa`, `rekomendasi`)
- `resources/css/app.css` : sistem class CSS *reusable*
- `resources/views` : template Blade frontend

### recsys/
- `main.py` : service utama FastAPI
- `pipeline_manager.py` : pipeline crawling & retraining model `indobert_base_48_combination`
- `models/indobert_base_48_combination/` : artefak model aktif

## 5. Alur Bisnis Utama
1. User login/register
2. User melengkapi kuesioner (6 langkah)
3. Profil teks dibuat dalam bentuk narasi bahasa Indonesia (`text_profile_combined`)
4. `RecommendationService` melakukan *hybrid filtering* (eliminasi kandidat tidak relevan & mengirim kandidat ke FastAPI)
5. Python menghitung *cosine similarity* menggunakan `indobert_base_48_combination`
6. `RecommendationService` menerapkan *priority boost* (kampus tujuan, peminatan jurusan, Pemda lokal) dan menyimpan hasil ke tabel `rekomendasi`
7. Halaman rekomendasi menampilkan daftar hasil dan halaman detail menampilkan alasan kecocokan (`match_reasons`)

## 6. Domain Model Kunci
### User
- `role`: `admin` / `siswa`
- profil siswa berisi preferensi studi, kebutuhan ekonomi, minat, prestasi
- `text_profile_combined` menjadi input ke embedding

### Beasiswa
- berisi data beasiswa, kriteria, deadline, poster, link
- `text_kriteria_combined` membantu matching semantik

### Rekomendasi
- menyimpan hasil ranking per user per beasiswa (`similarity_score`, `ranking`, `created_at`)

## 7. File Kunci yang Harus Dipahami
- `AGENT.md` & `DESIGN.md`
- `web/resources/css/app.css`
- `web/routes/web.php`
- `web/app/Services/RecommendationService.php`
- `web/app/Http/Controllers/QuestionnaireController.php`
- `web/app/Http/Controllers/RecommendationController.php`
- `web/app/Models/User.php`
- `web/app/Models/Beasiswa.php`
- `web/app/Models/Rekomendasi.php`
- `recsys/main.py`
- `recsys/pipeline_manager.py`
