# Bab 12 — Menjalankan Aplikasi (Development) & Persiapan Deployment

## 1. Tujuan Pembelajaran
Setelah mempelajari bab ini, Anda diharapkan mampu:
- Menjalankan seluruh layanan Bertsi di lingkungan lokal Windows (XAMPP + FastAPI + Laravel).
- Memahami isi script `run_all.bat` dan `run_recsys.bat`.
- Mengetahui langkah aman menyiapkan database awal dan hal-hal kritis sebelum memindahkan aplikasi ke server produksi.

---

## 2. Menjalankan Aplikasi di Lingkungan Lokal (Development)

### Prasyarat Lingkungan
1. **XAMPP** (PHP 8.2+ & MySQL/MariaDB aktif).
2. **Composer** & **Node.js / npm** (untuk dependensi & build CSS/JS Laravel).
3. **Python 3.10+** dengan package dari `recsys/requirements.txt` terpasang.
4. Folder model `recsys/models/indobert_base_48_combination/` berisi `config.json`, `model.safetensors`, `tokenizer.json`, dan `tokenizer_config.json`.

### Cara Tercepat Menjalankan Aplikasi (`run_all.bat`)
Proyek sudah menyediakan launcher `run_all.bat` di root repository:
1. Buka **XAMPP Control Panel** -> nyalakan **MySQL**.
2. Klik dua kali **`run_all.bat`**. Script ini membuka 2 jendela terminal sekaligus:
   - Terminal 1: `cd recsys && python main.py` -> menyalakan **FastAPI di `http://127.0.0.1:8001`** (tunggu hingga muncul pesan `Model [indobert_base_48_combination] BERHASIL dimuat`).
   - Terminal 2: `cd web && php -d upload_max_filesize=1024M -d post_max_size=1024M -d memory_limit=1024M -d max_execution_time=600 artisan serve` -> menyalakan **Laravel di `http://127.0.0.1:8000`**.
3. Buka browser dan kunjungi **`http://127.0.0.1:8000`**.

### Setup Awal di Komputer Baru (Fresh Install)
```powershell
# 1. Setup Laravel
cd web
composer install
copy .env.example .env
php artisan key:generate
# -> Edit .env: atur DB_CONNECTION=mysql, DB_DATABASE, DB_USERNAME, DB_PASSWORD, RECSYS_API_URL=http://127.0.0.1:8001
php artisan migrate
php artisan db:seed
npm install
npm run build

# 2. Setup Python AI Engine
cd ..\recsys
pip install -r requirements.txt
pip install requests
```

> [!WARNING]
> **Jangan pernah** menjalankan `php artisan migrate:fresh` atau `php artisan db:seed --class=BeasiswaCsvSeeder` di database yang sudah berisi data pengguna/beasiswa penting, karena keduanya **menghapus seluruh isi tabel**!

---

## 3. Daftar Periksa Sebelum Deployment ke Server Produksi

Jika suatu saat Bertsi akan di-hosting ke VPS/Cloud (misalnya Ubuntu + Nginx + MySQL + Systemd), perhatikan 7 hal wajib berikut:
1. **Keamanan `.env`**: Ubah `APP_ENV=production` dan `APP_DEBUG=false` agar pesan error internal tidak bocor ke publik.
2. **Keamanan Reset Password**: Perbaiki `ForgotPasswordController.php` agar menggunakan token reset password via email (`Password::sendResetLink`), bukan reset langsung tanpa verifikasi!
3. **CORS FastAPI**: Di `recsys/main.py` baris 59, `allow_origins=["*"]` sebaiknya dipersempit hanya ke domain aplikasi Laravel, dan port `8001` cukup dibuka pada `127.0.0.1` (internal server), tidak diekspos ke internet publik.
4. **Path Python Dinamis**: Pindahkan path Python dari hardcode di `CrawlingPipelineService.php` & `RetrainService.php` ke variabel `.env` (misalnya `PYTHON_BIN`).
5. **Optimasi Laravel**: Jalankan `php artisan config:cache`, `php artisan route:cache`, dan `php artisan view:cache`.
6. **Process Manager**: Jalankan Uvicorn memakai `systemd` / `supervisor` agar otomatis menyala kembali jika server reboot.
7. **Sumber Daya RAM**: Model IndoBERT membutuhkan minimal **2–4 GB RAM** (lebih besar lagi jika fitur Retraining dijalankan di CPU).

---
*Lanjut ke [Bab 13 — Latihan Praktik](./13-latihan-praktik.md).*
