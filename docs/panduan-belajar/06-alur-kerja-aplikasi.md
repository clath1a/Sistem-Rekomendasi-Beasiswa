# Bab 06 — Alur Kerja & Siklus Eksekusi Aplikasi

## 1. Tujuan Pembelajaran

Setelah mempelajari bab ini, Anda diharapkan mampu:
- Menelusuri perjalanan lengkap (*end-to-end*) sebuah request pengguna dari browser hingga kembali menjadi tampilan HTML.
- Memahami urutan pasti eksekusi saat siswa mengisi kuesioner hingga melihat halaman rekomendasi.
- Memahami urutan pasti eksekusi saat admin menjalankan Crawling maupun Retrain Model AI.

## 2. Prasyarat

- Sudah membaca [Bab 04](./04-arsitektur-dan-struktur-proyek.md) dan [Bab 05](./05-database-dan-relasi.md).

---

## 3. Sequence Diagram: Alur Utama Siswa (Kuesioner -> Rekomendasi AI)

Ini adalah **jantung utama** aplikasi Bertsi. Saat siswa menekan tombol **"Selesai"** di Langkah 6 Kuesioner (`/kuisioner`), inilah urutan kejadian yang berlangsung dalam hitungan detik:

```mermaid
sequenceDiagram
    actor Siswa as Browser (Siswa)
    participant Route as routes/web.php
    participant MW as Middleware (auth)
    participant QC as QuestionnaireController
    participant RS as RecommendationService
    participant DB as MySQL Database
    participant AI as FastAPI (:8001/recommend)
    participant RC as RecommendationController

    Siswa->>Route: POST /kuisioner (data 6 langkah + @csrf)
    Route->>MW: Cek sesi login
    MW->>QC: Lolos -> panggil store(Request)
    QC->>QC: Validasi input (tanggal lahir >= 12 thn, dll.)
    QC->>QC: Bangun paragraf text_profile_combined
    QC->>DB: UPDATE users SET ..., text_profile_combined = ...
    QC->>RS: generateRecommendationsForUser($user)
    RS->>DB: SELECT * FROM beasiswa WHERE status_aktif = 1
    RS->>RS: Tahap Pre-Filtering (buang S2, Pemda/Kampus/Jurusan/Ekonomi tak cocok)
    RS->>AI: POST /recommend (JSON: profile_text + kandidat beasiswa)
    AI->>AI: clean_text -> Tokenizer -> IndoBERT [CLS] 768-D (L2-norm) -> Cosine Similarity
    AI-->>RS: JSON [{scholarship_id, score, rank}, ...]
    RS->>RS: Multi-Factor Boost/Penalty & Alasan (evaluateScholarshipCriteria)
    RS->>RS: Post-Filtering (final_score >= 60%, max 2 skor identik, max 20)
    RS->>DB: DELETE FROM rekomendasi WHERE users_id = ?
    RS->>DB: INSERT INTO rekomendasi (max 20 baris baru)
    RS-->>QC: Selesai
    QC-->>Siswa: Redirect 302 -> GET /rekomendasi + flash message
    Siswa->>Route: GET /rekomendasi
    Route->>RC: Middleware auth + has_filled_questionnaire -> index()
    RC->>RS: getUserRecommendations($user)
    RS->>DB: SELECT rekomendasi JOIN beasiswa ORDER BY ranking ASC
    RC-->>Siswa: Render Blade recommendations/index.blade.php
```

---

## 4. Simulasi Eksekusi Langkah demi Langkah

Mari kita lacak dengan contoh konkret:

1. **Input berasal dari mana?**
   Siswa bernama **Dina** mengisi form di `web/resources/views/questionnaire/index.blade.php` (6 langkah).
2. **Event frontend apa yang dipicu?**
   Di langkah 1–5, tombol "Selanjutnya" memanggil `nextStep()` -> `validateCurrentStep()` di JavaScript. Di langkah 6, tombol "Selesai" melakukan `POST` ke `{{ route('questionnaire.store') }}` (`/kuisioner`).
3. **Route & Middleware mana yang dilalui?**
   `web/routes/web.php` baris 38 (`Route::post('/kuisioner', [QuestionnaireController::class, 'store'])`) berada di dalam grup `Route::middleware('auth')`.
4. **Controller apa yang menerima data?**
   `QuestionnaireController@store()` (`web/app/Http/Controllers/QuestionnaireController.php` baris 109–190).
   - Memvalidasi `tanggal_lahir` (antara `1950-01-01` dan hari ini minus 12 tahun), `kota_asal`, `asal_pendidikan`, `kota_tujuan_studi`, `peminatan`, dll.
   - Menggabungkan jawaban menjadi kalimat narasi bahasa Indonesia `$combinedText` dan menyimpannya ke `users.text_profile_combined`.
5. **Service apa yang dipanggil?**
   Baris 187 memanggil `$this->recommendationService->generateRecommendationsForUser($user)`.
6. **Bagaimana FastAPI memprosesnya?**
   `RecommendationService` mengirim `Http::timeout(12)->post("http://127.0.0.1:8001/recommend", $payload)`.
   Di `recsys/main.py` baris 213–251, fungsi `recommend()` mengekstrak vektor `[CLS]` 768-D untuk profil Dina (`extract_cls_embedding`) dan batch kandidat beasiswa (`extract_batch_embeddings`), menghitung `cosine_similarity`, mengubahnya ke skala `0.0–100.0`, lalu mengembalikannya sebagai JSON.
7. **Bagaimana skor akhir & ranking ditentukan?**
   `RecommendationService` memanggil `evaluateScholarshipCriteria()` untuk memberi *boost/penalty* + menyusun `match_reasons`, menyaring yang `final_score >= 60.0`, mengurutkan dari `base_score` (Cosine Similarity) tertinggi, membatasi maksimal 2 skor identik dan maksimal 20 beasiswa, menghapus sesi lama user di tabel `rekomendasi`, lalu menyimpan maksimal 20 baris baru.
8. **Apa yang dilihat pengguna?**
   Browser diarahkan ke `GET /rekomendasi`. `RecommendationController@index()` mengambil hasil dari MySQL dan merender `web/resources/views/recommendations/index.blade.php`: Ranking #1 tampil sebagai kartu besar **Spotlight**, sisanya tampil dalam grid kartu 3 kolom.

---

## 5. Alur Eksekusi Admin: Retrain Model AI di Latar Belakang

Berbeda dengan rekomendasi yang berlangsung sinkron (2–5 detik), **Retraining IndoBERT** memakan waktu beberapa menit di CPU. Karena itu, Bertsi menjalankan Retrain secara **asinkron di latar belakang**:

```mermaid
sequenceDiagram
    actor Admin as Browser Admin
    participant ASC as AdminScholarshipController
    participant RTS as RetrainService
    participant FastAPI as FastAPI (:8001/retrain)
    participant Worker as Subprocess pipeline_manager.py
    participant File as recsys/retrain_status.json

    Admin->>ASC: POST /admin/scholarships/retrain-all
    ASC->>RTS: retrainAll(async: true)
    RTS->>RTS: syncAllToCsv() -> tulis data_beasiswa_clean.csv
    RTS->>FastAPI: POST /retrain (payload semua beasiswa)
    FastAPI->>File: Tulis status = "running"
    FastAPI->>Worker: Spawn background thread -> subprocess.Popen(pipeline_manager.py retrain)
    FastAPI-->>RTS: Return segera: {"status": "background_started"}
    ASC-->>Admin: Redirect ke /admin/scholarships + banner progres

    loop Setiap 3 detik (Vanilla JS polling)
        Admin->>ASC: GET /admin/scholarships/retrain-status
        ASC->>File: Baca recsys/retrain_status.json langsung (instan!)
        ASC-->>Admin: JSON {status, message, val_accuracy, val_f1}
    end

    Worker->>Worker: Fine-tuning AdamW + Early Stopping + Save model + Regenerate .npy/.csv
    Worker-->>FastAPI: Exit code 0 + JSON metrik
    FastAPI->>FastAPI: model_manager.load_model() (Hot-reload bobot terbaru!)
    FastAPI->>File: Tulis status = "completed", val_accuracy, val_f1
```

---

## 6. Kuis Pemahaman

1. Mengapa saat siswa membuka `/rekomendasi` pertama kali setelah mengisi kuesioner, halaman langsung tampil cepat tanpa memanggil FastAPI lagi?
2. Mengapa `AdminScholarshipController@fetchRetrainStatus()` membaca file `recsys/retrain_status.json` terlebih dahulu sebelum mencoba memanggil HTTP `GET /retrain/status` ke FastAPI?

<details>
<summary>Klik untuk melihat Kunci Jawaban</summary>

1. Karena `QuestionnaireController@store()` sudah langsung memanggil `generateRecommendationsForUser()` dan menyimpan hasilnya ke tabel MySQL `rekomendasi`. Saat `/rekomendasi` dibuka, `RecommendationController@index()` cukup membaca hasil dari MySQL via `getUserRecommendations()`.
2. Agar pemantauan status tetap **instan dan tidak timeout** meskipun CPU server FastAPI sedang sibuk 100% melatih model PyTorch.

</details>

---

## 7. Rangkuman & Checklist

- **Inti Materi**: Siklus rekomendasi berjalan sinkron (Laravel Pre-Filter -> FastAPI IndoBERT -> Laravel Post-Filter & MySQL), sedangkan siklus Retraining berjalan asinkron di latar belakang dengan *polling* JS setiap 3 detik membaca `retrain_status.json`.
- **Bab Berikutnya**: Di [Bab 07 — Backend & Routing Laravel](./07-backend-dan-routing.md), kita akan membedah kode `routes/web.php`, Middleware, Controller, dan Service.

- [ ] Saya dapat menjelaskan 8 langkah dari tombol "Selesai" di kuesioner sampai daftar rekomendasi tampil.
- [ ] Saya paham mengapa Retraining dijalankan di background thread/subprocess, bukan ditunggu langsung di HTTP request.
