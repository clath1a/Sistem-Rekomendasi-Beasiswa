# Bab 16 — Indeks File, Function/Method Aktual, & Peta Hubungan Kode

Gunakan bab ini sebagai **kamus cepat** saat sidang atau saat ingin mencari lokasi kode tertentu tanpa membuka semua bab.

---

## 16.1 Indeks File Utama Proyek

| Path File | Jenis | Fungsi Singkat | Bab Terkait |
| :--- | :--- | :--- | :--- |
| `web/routes/web.php` | Route | Definisi 38 rute web & pembagian middleware | [Bab 07](./07-backend-dan-routing.md) |
| `web/bootstrap/app.php` | Config | Registrasi route & alias middleware `admin`, `has_filled_questionnaire` | [Bab 04](./04-arsitektur-dan-struktur-proyek.md) |
| `web/config/services.php` | Config | Konfigurasi `RECSYS_API_URL` (default `http://127.0.0.1:8001`) | [Bab 04](./04-arsitektur-dan-struktur-proyek.md) |
| `web/app/Models/User.php` | Model | Tabel `users` (PK `idusers`), role `admin`/`siswa`, relasi `rekomendasi()` | [Bab 05](./05-database-dan-relasi.md) |
| `web/app/Models/Beasiswa.php` | Model | Tabel `beasiswa` (PK `idbeasiswa`), relasi `rekomendasi()` | [Bab 05](./05-database-dan-relasi.md) |
| `web/app/Models/Rekomendasi.php` | Model | Tabel `rekomendasi` (PK `idrekomendasi`), `$timestamps = false`, cast `match_reasons` | [Bab 05](./05-database-dan-relasi.md) |
| `web/app/Http/Middleware/AdminMiddleware.php` | Middleware | Proteksi rute panel admin (`role === 'admin'`) | [Bab 07](./07-backend-dan-routing.md) |
| `web/app/Http/Middleware/CheckQuestionnaire.php` | Middleware | Memaksa siswa mengisi `asal_pendidikan` & `kota_asal` sebelum rekomendasi | [Bab 07](./07-backend-dan-routing.md) |
| `web/app/Services/RecommendationService.php` | Service | Hybrid Filtering, panggilan FastAPI `/recommend`, Boost/Penalty, Post-Filtering | [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| `web/app/Services/CrawlingPipelineService.php` | Service | Jembatan Laravel -> FastAPI/CLI untuk domain, Live Test, & crawling | [Fitur 05](./fitur/crawling-beasiswa-dan-manajemen-akun.md) |
| `web/app/Services/RetrainService.php` | Service | Sinkronisasi MySQL -> CSV & pemicu retraining IndoBERT | [Fitur 04](./fitur/manajemen-beasiswa-dan-retrain.md) |
| `recsys/main.py` | FastAPI | Server AI port 8001: `/`, `/recommend`, `/domains`, `/crawl`, `/retrain`, `/retrain/status` | [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| `recsys/pipeline_manager.py` | Python CLI | Mesin `test_selector_fast`, `crawl_webpage`, `process_crawling`, `retrain_and_evaluate` | [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| `recsys/scriptBeasiswa/domainBeasiswa.py` | Python Config | 26 konfigurasi selector kampus bawaan + CRUD `custom_domains.json` | [Fitur 05](./fitur/crawling-beasiswa-dan-manajemen-akun.md) |
| `web/resources/css/app.css` | CSS | Tailwind v4 `@theme` & katalog class reusable | [Bab 08](./08-frontend-dan-interaksi.md) |

---

## 16.2 Indeks Function & Method Penting (Terverifikasi dari Source Code)

### A. Backend Laravel (`web/app/`)

| Nama Method | Lokasi | Parameter | Return | Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| `login()` | `AuthController.php:17` | `Request $request` | `RedirectResponse` | Validasi, `Auth::attempt`, regenerasi sesi, redirect per role |
| `register()` | `AuthController.php:44` | `Request $request` | `RedirectResponse` | Buat akun `role = siswa`, auto-login, redirect `/kuisioner` |
| `resetPassword()` | `ForgotPasswordController.php:22` | `Request $request` | `RedirectResponse` | Ganti password langsung berdasarkan email |
| `index()` / `store()` | `QuestionnaireController.php:19,109` | `Request $request` | `View` / `RedirectResponse` | Tampilkan wizard 6 langkah; simpan profil + `text_profile_combined` + hitung rekomendasi |
| `index()` / `refresh()` | `RecommendationController.php:19,46` | — | `View` / `RedirectResponse` | Tampilkan hasil rekomendasi MySQL / hitung ulang rekomendasi |
| `show()` | `ScholarshipController.php:20` | `$id` | `View` | Tampilkan detail beasiswa + skor & alasan kecocokan |
| `generateRecommendationsForUser()` | `RecommendationService.php:72` | `User $user` | `Collection` | Orkestrator 4 tahap Hybrid Filtering + hapus sesi lama + simpan Top-20 |
| `filterCandidateScholarships()` | `RecommendationService.php:260` | `User $user, $scholarships` | `Collection` | 6 aturan Hard Pre-Filtering kandidat beasiswa |
| `evaluateScholarshipCriteria()` | `RecommendationService.php:351` | `User $user, Beasiswa $beasiswa, float $baseScore` | `array` | Hitung `final_score` (boost/penalty) + array `reasons` |
| `getUserRecommendations()` | `RecommendationService.php:864` | `User $user` | `Collection` | Ambil Top-20 rekomendasi tersimpan dari MySQL + mapping atribut |
| `calculateFallbackBaseScores()` | `RecommendationService.php:898` | `User $user, $scholarships` | `array` | Fallback keyword scoring jika FastAPI offline |
| `retrainAll()` / `retrainStatus()` | `AdminScholarshipController.php:192,233` | `Request $request` / — | `RedirectResponse` / `JsonResponse` | Memicu background retrain & mengembalikan JSON status progres |
| `syncBeasiswaToCsv()` / `syncAllToCsv()` | `RetrainService.php:110,187` | `Beasiswa $beasiswa` / — | `bool` / `array` | Sinkronisasi 1 atau semua beasiswa MySQL ke `data_beasiswa_clean.csv` |
| `testDomainSelector()` / `crawlAndProcess()` | `CrawlingPipelineService.php:174,307` | `array $payload` | `array` | Uji selector BeautifulSoup / jalankan pipeline crawling lengkap + `updateOrCreate` MySQL |

### B. Engine AI Python (`recsys/`)

| Nama Function / Method | Lokasi | Parameter | Return | Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| `clean_text()` | `recsys/main.py:69` & `pipeline_manager.py:286` | `text: str` | `str` | Hapus URL & simbol, rapikan spasi, lowercase |
| `IndoBERTModelManager.load_model()` | `recsys/main.py:94` | `self` | `bool` | Muat model `indobert_base_48_combination` ke CPU/CUDA |
| `IndoBERTModelManager.extract_cls_embedding()` | `recsys/main.py:126` | `self, text: str` | `np.ndarray` `(768,)` | Ekstraksi vektor `[CLS]` 768-D + L2-Norm untuk 1 teks |
| `IndoBERTModelManager.extract_batch_embeddings()` | `recsys/main.py:151` | `self, texts: List[str], batch_size: int = 16` | `np.ndarray` `(N, 768)` | Ekstraksi vektor batch untuk daftar beasiswa |
| `recommend()` (`POST /recommend`) | `recsys/main.py:213` | `data: RecommendationRequest` | `List[RecommendationResult]` | Hitung Cosine Similarity + ranking persentase |
| `retrain()` (`POST /retrain`) | `recsys/main.py:440` | `req: RetrainRequest` | `dict` | Kunci lock & mulai `_run_retrain_worker` di background thread |
| `test_selector_fast()` | `recsys/pipeline_manager.py:86` | `payload: dict` | `dict` | Live Selector Test tanpa memuat PyTorch |
| `crawl_webpage()` | `recsys/pipeline_manager.py:345` | `url: str, selected_domain: str = None` | `dict` | Scraping HTML dengan `requests` + `BeautifulSoup` + fallback |
| `process_crawling()` | `recsys/pipeline_manager.py:684` | `payload: dict` | `dict` | Crawling/Manual -> CSV -> `[CLS]` 768-D -> Klasifikasi Softmax |
| `retrain_and_evaluate()` | `recsys/pipeline_manager.py:773` | `scholarship_data: dict, progress_callback` | `dict` | Split 80:20, fine-tuning AdamW + Early Stopping, simpan model & regenerasi `.npy`/`.csv` |

---

## 16.3 Peta Hubungan Antar-File

```mermaid
flowchart LR
    Routes["web/routes/web.php"] --> QC["QuestionnaireController"]
    Routes --> RC["RecommendationController"]
    Routes --> SC["ScholarshipController"]
    Routes --> ASC["AdminScholarshipController"]
    Routes --> ACC["AdminCrawlerController"]

    QC --> RS["RecommendationService"]
    RC --> RS
    SC --> RS
    RS --> Models["User / Beasiswa / Rekomendasi"]
    RS --> MainPy["recsys/main.py (/recommend)"]

    ASC --> RetS["RetrainService"]
    RetS --> MainPy
    RetS -.-> PipePy["recsys/pipeline_manager.py"]
    MainPy --> PipePy

    ACC --> CrawlS["CrawlingPipelineService"]
    CrawlS --> MainPy
    CrawlS -.-> PipePy
    PipePy --> DomPy["domainBeasiswa.py"]
```
