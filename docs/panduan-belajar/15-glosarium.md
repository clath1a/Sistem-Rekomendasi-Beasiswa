# Bab 15 — Glosarium Istilah Teknis Bertsi

| Istilah | Penjelasan Sederhana | Muncul di Bab |
| :--- | :--- | :--- |
| **Blade** | Mesin template HTML bawaan Laravel (`.blade.php`) yang mendukung `@if`, `@foreach`, `{{ ... }}`, dan komponen `<x-...>` | [Bab 08](./08-frontend-dan-interaksi.md) |
| **Case Folding** | Mengubah seluruh huruf teks menjadi huruf kecil (*lowercase*) agar `"ITS"` dan `"its"` dianggap sama | [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| **Controller** | Kelas PHP yang menerima HTTP request, memvalidasi input, memanggil Service/Model, lalu mengembalikan View atau Redirect | [Bab 07](./07-backend-dan-routing.md) |
| **Cosine Similarity** | Rumus pengukur kemiripan arah dua vektor (skala 0 sampai 1; di Bertsi dikali 100 jadi persentase) | [Bab 02](./02-fondasi-pemrograman.md), [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| **CSRF (`@csrf`)** | Token keamanan pada form HTML untuk mencegah pengiriman form palsu dari situs luar | [Bab 07](./07-backend-dan-routing.md) |
| **Dependency Injection** | Mekanisme Laravel menyuntikkan objek Service secara otomatis ke constructor Controller | [Bab 07](./07-backend-dan-routing.md) |
| **Early Stopping** | Teknik menghentikan pelatihan model otomatis jika `val_loss` tidak membaik selama `patience` (5) epoch berturut-turut | [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| **Eloquent ORM** | Fitur Laravel untuk berinteraksi dengan tabel MySQL lewat objek PHP (`User`, `Beasiswa`, `Rekomendasi`) | [Bab 05](./05-database-dan-relasi.md) |
| **Embedding (`[CLS]` 768-D)** | Representasi numerik makna sebuah teks berupa 768 angka yang dihasilkan token `[CLS]` IndoBERT | [Bab 02](./02-fondasi-pemrograman.md), [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| **FastAPI** | Framework Python modern untuk membangun REST API AI di port `8001` lengkap dengan Swagger UI (`/docs`) | [Bab 03](./03-teknologi-yang-digunakan.md), [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| **Fine-Tuning** | Melatih lanjut model pre-trained IndoBERT menggunakan dataset spesifik beasiswa Indonesia | [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| **Foreign Key (CASCADE)** | Kolom penghubung antar tabel (`users_id`, `beasiswa_id`) yang otomatis menghapus baris anak jika induk dihapus | [Bab 05](./05-database-dan-relasi.md) |
| **Gradient Accumulation** | Mengumpulkan gradien beberapa micro-batch (4 × 2 = 8) sebelum update bobot agar hemat memori | [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| **Hard Pre-Filtering** | Penyaringan tegas berbasis aturan kelayakan sebelum teks dikirim ke IndoBERT | [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| **JSON** | Format pertukaran data teks (`{"key": "value"}`) antara Laravel, FastAPI, dan JavaScript | [Bab 02](./02-fondasi-pemrograman.md) |
| **L2 Normalization** | Membagi vektor dengan panjang Euclidean-nya sehingga panjang vektor tepat `1.0` | [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
| **Mass Assignment (`$fillable`)** | Daftar kolom di Model yang boleh diisi sekaligus melalui `create()` / `update()` | [Bab 05](./05-database-dan-relasi.md) |
| **Middleware** | Lapisan penyaring request sebelum masuk ke Controller (`auth`, `admin`, `has_filled_questionnaire`) | [Bab 07](./07-backend-dan-routing.md) |
| **Migration** | File PHP pencatat perubahan struktur tabel database secara terstruktur dan dapat di-rollback | [Bab 05](./05-database-dan-relasi.md) |
| **Polling** | Teknik JavaScript memanggil endpoint secara berkala (tiap 3 detik) untuk memantau status Retrain AI | [Bab 08](./08-frontend-dan-interaksi.md) |
| **Subprocess (`Popen` / Symfony Process)** | Menjalankan program lain (script Python `pipeline_manager.py`) sebagai proses terpisah di OS | [Bab 04](./04-arsitektur-dan-struktur-proyek.md) |
| **Tokenizer** | Komponen yang memecah kalimat menjadi token sub-kata dan angka ID sebelum masuk ke IndoBERT | [Bab 02](./02-fondasi-pemrograman.md), [Bab 09](./09-engine-ai-indobert-dan-rekomendasi.md) |
