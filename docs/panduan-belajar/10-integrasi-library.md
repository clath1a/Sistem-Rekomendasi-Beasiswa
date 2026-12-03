# Bab 10 — Integrasi Library & Package Eksternal

## 1. Tujuan Pembelajaran
Setelah mempelajari bab ini, Anda diharapkan mampu menjelaskan fungsi, lokasi integrasi, dan risiko jika tidak tersedia untuk setiap library utama di `web/composer.json`, `web/package.json`, dan `recsys/requirements.txt`.

## 2. Package PHP / Composer (`web/composer.json`)

| Package | Fungsi & Alasan Dipakai | Lokasi Integrasi di Proyek | Risiko Jika Tidak Ada |
| :--- | :--- | :--- | :--- |
| `laravel/framework` (`^12.0`) | Kerangka web utama (Routing, Eloquent ORM, Blade, Auth, `Http` client, `Symfony\Component\Process\Process`) | Seluruh `web/app/`, `web/routes/`, `web/resources/` | Aplikasi web tidak dapat berjalan sama sekali |
| `laravel/tinker` (`^2.10.1`) | REPL interaktif (`php artisan tinker`) untuk menguji query Model & Service dari terminal | CLI developer | Hanya mengurangi kemudahan debugging interaktif |
| `phpunit/phpunit` (`^11.5.50`, dev) | Menjalankan unit test & feature test otomatis | `web/tests/`, `web/phpunit.xml` | Tidak bisa menjalankan automated test |
| `laravel/pint`, `pail`, `sail` (dev) | Formatter kode PHP, log viewer real-time, Docker helper | CLI development | Tidak memengaruhi runtime aplikasi |

## 3. Package Frontend / NPM (`web/package.json`)

| Package | Fungsi & Alasan Dipakai | Lokasi Integrasi | Risiko Jika Tidak Ada |
| :--- | :--- | :--- | :--- |
| `tailwindcss` + `@tailwindcss/vite` (`^4.0.0`) | Utility CSS & kompilasi `@theme` + `@apply` di `app.css` | `web/resources/css/app.css`, `web/vite.config.js` | Seluruh tampilan UI kehilangan styling |
| `vite` + `laravel-vite-plugin` (`^7.0.7` / `^2.0.0`) | Bundler aset CSS/JS yang menghasilkan `web/public/build/` | `web/resources/views/layouts/app.blade.php` (`@vite(...)`) | Browser gagal memuat CSS/JS terbaru |
| `axios` (`^1.11.0`) | HTTP client JS bawaan template Laravel | `web/resources/js/bootstrap.js` | Minimal — fitur JS utama Bertsi memakai `fetch()` native |
| `concurrently` (`^9.0.1`) | Menjalankan beberapa perintah dev sekaligus via `composer run dev` | `web/composer.json` baris 45 | Hanya memengaruhi skrip `composer run dev` |

## 4. Package Python / `pip` (`recsys/requirements.txt`)

| Package | Fungsi & Alasan Dipakai | Lokasi Integrasi | Alternatif | Risiko Jika Tidak Ada |
| :--- | :--- | :--- | :--- | :--- |
| `fastapi` + `uvicorn` | Server REST API asinkron berkinerja tinggi + Swagger UI (`/docs`) | `recsys/main.py` | Flask, Django REST | Laravel tidak bisa memanggil `/recommend`, `/crawl`, `/retrain` via HTTP |
| `pydantic` (`>=2.0.0`) | Validasi otomatis struktur JSON request & response | `recsys/main.py` (`RecommendationRequest`, `CrawlRequest`, `RetrainRequest`) | Marshmallow | Input JSON tidak valid bisa memicu error tak terduga |
| `torch` (PyTorch) | Engine Deep Learning untuk inferensi & fine-tuning IndoBERT | `recsys/main.py`, `recsys/pipeline_manager.py` | TensorFlow, ONNX Runtime | Model IndoBERT tidak bisa dijalankan atau di-retrain |
| `transformers` | Memuat tokenizer & arsitektur BERT (`AutoTokenizer`, `AutoModelForSequenceClassification`) | `recsys/main.py`, `recsys/pipeline_manager.py` | `sentence-transformers` | Tidak bisa membaca folder `indobert_base_48_combination` |
| `scikit-learn` | Menghitung `cosine_similarity`, `train_test_split`, `accuracy_score`, `f1_score` | `recsys/main.py`, `recsys/pipeline_manager.py` | Implementasi manual NumPy | Skor kemiripan & metrik evaluasi gagal dihitung |
| `numpy` & `pandas` | Operasi vektor/matriks `.npy` dan pembacaan/penulisan dataset `.csv` | `recsys/main.py`, `recsys/pipeline_manager.py` | Python `csv` standar | Pipeline matriks embedding & sinkronisasi dataset gagal |
| `beautifulsoup4` (+ `requests`) | Parsing HTML & ekstraksi teks berdasarkan tag/class CSS | `recsys/pipeline_manager.py` (`test_selector_fast`, `crawl_webpage`) | `lxml`, `scrapy` | Crawler domain & Live Selector Test tidak berfungsi |
| `selenium` & `webdriver-manager` | Scraping halaman JS dinamis pada script offline eksperimen | `recsys/scriptBeasiswa/input_beasiswa_*.py` | Playwright | Tidak memengaruhi aplikasi live (hanya script offline) |
| `matplotlib` & `seaborn` | Membuat gambar Confusion Matrix pada evaluasi offline | `recsys/cosineSimilarity.py`, `recsys/ranking.py` | Plotly | Tidak memengaruhi aplikasi live (hanya script offline) |

> [!NOTE]
> Perhatikan bahwa library `requests` dipakai di `recsys/pipeline_manager.py` (baris 88 & 350) dan ikut terpasang secara transitif oleh `transformers`/`webdriver-manager`, namun **belum ditulis eksplisit** di `recsys/requirements.txt` (dicatat di laporan audit).

---
*Lanjut ke [Bab 11 — Testing & Debugging](./11-testing-dan-debugging.md).*
