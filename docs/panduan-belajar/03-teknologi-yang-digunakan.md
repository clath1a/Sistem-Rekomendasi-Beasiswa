# Bab 03 — Teknologi yang Digunakan (Inventaris Aktual)

## 1. Tujuan Pembelajaran

Setelah mempelajari bab ini, Anda diharapkan mampu:
- Menyebutkan seluruh bahasa pemrograman, framework, database, dan library aktual beserta versinya yang dipakai di Bertsi.
- Membedakan mana teknologi untuk **Web (`web/`)** dan mana untuk **AI Engine (`recsys/`)**.
- Memahami alasan mengapa setiap teknologi dipilih dalam proyek ini.

## 2. Prasyarat

- Sudah membaca [Bab 01](./01-pengenalan-proyek.md) dan [Bab 02](./02-fondasi-pemrograman.md).

---

## 3. Daftar Teknologi Aktual (Terverifikasi dari Lingkungan & Manifest)

Seluruh versi di bawah ini diverifikasi langsung dari `web/composer.json`, `web/package.json`, `recsys/requirements.txt`, serta pemeriksaan CLI (`php -v`, `php artisan --version`, `python --version`).

### A. Stack Web Application (`web/`)

| Komponen | Teknologi | Versi Aktual / Constraint | Sumber Bukti | Fungsi di Bertsi |
| :--- | :--- | :--- | :--- | :--- |
| Bahasa Backend | **PHP** | `8.2.12` (requirement `^8.2`) | `php -v`, `web/composer.json` | Bahasa utama backend Laravel |
| Framework Web | **Laravel** | `12.66.0` (requirement `^12.0`) | `php artisan --version` | Routing, Auth, ORM Eloquent, Blade, HTTP Client |
| Template Engine | **Blade** | Bawaan Laravel 12 | `web/resources/views/**/*.blade.php` | Menyusun halaman HTML & komponen `<x-...>` |
| Styling CSS | **Tailwind CSS** | `^4.0.0` (`@tailwindcss/vite`) | `web/package.json`, `web/resources/css/app.css` | Utility CSS + custom reusable classes (`@apply`) |
| Frontend Bundler | **Vite** | `^7.0.7` (`laravel-vite-plugin ^2.0.0`) | `web/package.json`, `web/vite.config.js` | Mengompilasi CSS & JS ke `web/public/build/` |
| JavaScript | **Vanilla JS (ES6)** | Native Browser JS (tanpa jQuery/Alpine) | Blade views & `web/resources/js/app.js` | Wizard kuesioner, modal pop-up, live test crawler, polling retrain |
| HTTP Client JS | **Axios** | `^1.11.0` | `web/package.json`, `web/resources/js/bootstrap.js` | Terpasang di `bootstrap.js` (interaksi utama memakai `fetch()` native) |
| Database | **MySQL** (via XAMPP) | MariaDB/MySQL lokal | `PRD.md`, `web/config/database.php`, migrations | Menyimpan tabel `users`, `beasiswa`, `rekomendasi`, `sessions` |
| Testing | **PHPUnit** | `11.5.56` (requirement `^11.5.50`) | `web/composer.json`, `web/phpunit.xml` | Framework pengujian unit & fitur Laravel |

### B. Stack AI & Recommendation Engine (`recsys/`)

| Komponen | Teknologi | Versi Aktual / Constraint | Sumber Bukti | Fungsi di Bertsi |
| :--- | :--- | :--- | :--- | :--- |
| Bahasa AI | **Python** | `3.10.7` | `python --version` | Bahasa utama engine NLP, crawling, & retraining |
| Web API Framework | **FastAPI** | `>=0.100.0` | `recsys/requirements.txt`, `recsys/main.py` | Menyediakan REST API `/`, `/recommend`, `/domains`, `/crawl`, `/retrain` |
| ASGI Server | **Uvicorn** | `>=0.23.0` | `recsys/requirements.txt`, `recsys/main.py` | Menjalankan server FastAPI pada `127.0.0.1:8001` |
| Validasi Skema | **Pydantic** | `>=2.0.0` | `recsys/requirements.txt`, `recsys/main.py` | Memvalidasi struktur JSON request & response API |
| Deep Learning | **PyTorch (`torch`)** | `>=2.0.0` | `recsys/requirements.txt`, `recsys/main.py` | Menjalankan inferensi & fine-tuning model IndoBERT (CPU/CUDA) |
| NLP / Transformer | **HuggingFace `transformers`** | `>=4.30.0` | `recsys/requirements.txt`, `recsys/main.py` | Memuat tokenizer & model `indobert_base_48_combination` |
| Similarity & Metrik | **scikit-learn** | `>=1.2.0` | `recsys/requirements.txt` | Menghitung `cosine_similarity`, `train_test_split`, `accuracy_score`, `f1_score` |
| Komputasi Numerik | **NumPy & Pandas** | `numpy>=1.24.0`, `pandas>=2.0.0` | `recsys/requirements.txt` | Operasi matriks vektor `.npy` dan manipulasi dataset `.csv` |
| Web Scraping | **BeautifulSoup4 & `requests`** | `beautifulsoup4>=4.12.0` | `recsys/pipeline_manager.py` | Mengambil & mem-parsing HTML website beasiswa di crawler live |
| Scraping Offline | **Selenium & `webdriver-manager`** | `selenium>=4.10.0` | `recsys/scriptBeasiswa/input_beasiswa_*.py` | Hanya dipakai di script eksperimen offline (bukan live crawler) |
| Visualisasi Offline | **Matplotlib & Seaborn** | `>=3.7.0`, `>=0.12.0` | `recsys/cosineSimilarity.py`, `recsys/ranking.py` | Hanya untuk plot Confusion Matrix saat eksperimen offline |

---

## 4. Model IndoBERT yang Tersimpan di `recsys/models/`

Di folder `recsys/models/` terdapat 4 direktori model hasil eksperimen tugas akhir:
1. `indobert_base_48_combination` — **MODEL AKTIF SATU-SATUNYA** yang dimuat oleh `recsys/main.py` (`ACTIVE_MODEL_NAME = "indobert_base_48_combination"`) dan diperbarui saat admin menjalankan Retrain (`recsys/pipeline_manager.py` baris 50).
2. `base_indobert_awal` — Arsip model eksperimen awal (tidak dipakai runtime).
3. `best_indobert_scholarship` — Arsip model eksperimen (direferensikan oleh script offline `scriptBeasiswa/extractionEmbeddingBeasiswa.py`).
4. `indobert_large_max_512` — Arsip eksperimen varian Large (tidak dipakai runtime).

> [!IMPORTANT]
> Sesuai `AGENT.md` dan `DESIGN.md`, aplikasi web **sengaja tidak memiliki fitur ganti model** (*single active model*). Seluruh proses rekomendasi dan retraining berpusat pada `indobert_base_48_combination`.

---

## 5. Kuis Pemahaman

1. Di port berapa server **Laravel** dan server **FastAPI** berjalan saat aplikasi dinyalakan lewat `run_all.bat`?
2. Mengapa **Selenium** ada di `recsys/requirements.txt`, padahal crawler live di `recsys/pipeline_manager.py` tidak memakainya?
3. Library frontend apa yang dipakai Bertsi untuk styling? Apakah Bertsi memakai Bootstrap atau jQuery?

<details>
<summary>Klik untuk melihat Kunci Jawaban</summary>

1. **Laravel** berjalan di port `8000` (`http://127.0.0.1:8000`), sedangkan **FastAPI** berjalan di port `8001` (`http://127.0.0.1:8001`).
2. Karena Selenium dipakai pada script eksperimen offline (`recsys/scriptBeasiswa/input_beasiswa_auto.py` dan `input_beasiswa_manual.py`), sedangkan crawler live di aplikasi web memakai `requests` + `BeautifulSoup4` agar lebih cepat dan ringan tanpa membuka browser Chrome.
3. Bertsi memakai **Tailwind CSS v4** (dengan class reusable di `web/resources/css/app.css`) dan **Vanilla JavaScript**. Bertsi **tidak** memakai Bootstrap, jQuery, maupun Alpine.js.

</details>

---

## 6. Rangkuman & Checklist

- **Inti Materi**: Bertsi memadukan Laravel 12 (PHP 8.2, Blade, Tailwind v4, Vite 7, MySQL) dengan Python 3.10 FastAPI (PyTorch, Transformers, scikit-learn, BeautifulSoup4) menggunakan model aktif tunggal `indobert_base_48_combination`.
- **Bab Berikutnya**: Di [Bab 04 — Arsitektur & Struktur Proyek](./04-arsitektur-dan-struktur-proyek.md), kita akan memetakan seluruh folder dan file konfigurasi.

- [ ] Saya dapat menyebutkan versi PHP, Laravel, dan Python yang digunakan proyek.
- [ ] Saya tahu model IndoBERT mana yang aktif saat aplikasi berjalan.
- [ ] Saya memahami perbedaan library yang dipakai runtime vs eksperimen offline.
