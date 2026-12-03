# Bab 14 — Persiapan Sidang & Pengujian Source Code oleh Dosen Penguji

Modul ini disusun berdasarkan **implementasi aktual source code Bertsi**. Gunakan bagian **Latihan Mandiri** terlebih dahulu untuk berlatih menjawab lisan, lalu cocokkan dengan **Kunci Jawaban & Pembahasan Jujur** di bawahnya.

---

## Bagian A — Pertanyaan Pemahaman Dasar & Arsitektur

1. **Mengapa sistem ini menggunakan dua backend (Laravel PHP dan FastAPI Python)? Mengapa tidak semuanya ditulis di PHP atau semuanya di Python?**
2. **Jelaskan perbedaan peran Model, View, Controller, dan Service pada aplikasi Bertsi Anda!**
3. **Bagaimana cara Laravel berkomunikasi dengan layanan AI Python? Format data apa yang dikirim dan diterima?**
4. **Apa fungsi Migration di Laravel? Mengapa di folder `migrations` ada `create_admins_table` tetapi di database akhir tabel `admins` tidak ada?**
5. **Bagaimana sistem mencegah siswa yang belum mengisi kuesioner langsung membuka `/rekomendasi`, dan mencegah siswa mengakses `/admin`?**

---

## Bagian B — Pertanyaan Implementasi Fitur & Algoritma AI

6. **Bagaimana jawaban kuesioner siswa diubah menjadi input yang bisa dipahami oleh model IndoBERT?**
7. **Di mana proses Hard Pre-Filtering dilakukan, dan sebutkan 6 hal yang disaring sebelum teks dikirim ke IndoBERT!**
8. **Bagaimana `recsys/main.py` mengekstrak vektor dari IndoBERT dan menghitung kemiripannya? Jelaskan dimensi vektor dan normalisasinya!**
9. **Pada `RecommendationService.php`, ada `base_score` dan `final_score`. Mana yang dipakai untuk menyaring threshold `>= 60%`, dan mana yang disimpan ke `rekomendasi.similarity_score`?**
10. **Bagaimana proses Retraining model IndoBERT bekerja di panel Admin agar halaman web tidak *hang/timeout*?**
11. **Bagaimana cara kerja fitur *Live Selector Test* di halaman Crawling Beasiswa?**

---

## Bagian C — Pertanyaan Analisis Potongan Kode

12. **Buka `web/app/Models/Rekomendasi.php` baris 14 (`public $timestamps = false;`). Apa yang terjadi jika baris ini dihapus?**
13. **Buka `web/routes/web.php` baris 54–56. Mengapa `scholarships/retrain-status` diletakkan di atas `Route::resource('scholarships', ...)`?**
14. **Buka `web/app/Services/RecommendationService.php` baris 241 (`Rekomendasi::where('users_id', $user->idusers)->delete();`). Mengapa baris ini diperlukan sebelum menyimpan hasil baru?**
15. **Buka `recsys/main.py` baris 442 (`if not _retrain_lock.acquire(blocking=False):`). Apa fungsi baris ini?**
16. **Buka `recsys/pipeline_manager.py` baris 205–249. Mengapa perintah `domains` dan `test_selector` ditangani sebelum baris `import torch`?**

---

## Bagian D — Simulasi Pengujian Coding Langsung (Live Coding Sidang)

### Soal Live Coding 1: Mengubah Ambang Minimum Skor Rekomendasi
- **Pertanyaan Dosen**: *"Coba ubah agar beasiswa yang lolos rekomendasi minimal memiliki `final_score` 70% dan maksimal yang tampil hanya 10 beasiswa."*
- **File**: `web/app/Services/RecommendationService.php` (baris 16–17)
- **Konsep**: Class constants (`private const`).

### Soal Live Coding 2: Menambah Kata Kunci Bantuan Biaya Hidup
- **Pertanyaan Dosen**: *"Tambahkan kata kunci `'subsidi kos'` agar siswa yang merantau tanpa keluarga juga mendapat boost `+6.0` dan badge tunjangan biaya hidup."*
- **File**: `web/app/Services/RecommendationService.php` (`evaluateScholarshipCriteria`, baris 393–398)
- **Konsep**: String matching (`str_contains`) dalam conditional.

### Soal Live Coding 3: Mencegah User Mengakses Detail Beasiswa Nonaktif
- **Pertanyaan Dosen**: *"Saat ini di `ScholarshipController@show($id)`, jika siswa mengetik ID beasiswa yang `status_aktif = 0`, halamannya masih bisa terbuka. Tambahkan pengecekan agar siswa mendapat error 404 jika beasiswa tidak aktif (kecuali jika yang login Admin)."*
- **File**: `web/app/Http/Controllers/ScholarshipController.php` (`show`, baris 20–24)
- **Konsep**: Authorization guard & `abort(404)`.

### Soal Live Coding 4: Membatasi Maksimal Panjang Preview di Live Selector Test
- **Pertanyaan Dosen**: *"Di `test_selector_fast()`, ubah panjang maksimal `sample_preview` dari 400 karakter menjadi 600 karakter."*
- **File**: `recsys/pipeline_manager.py` (baris 190–191)
- **Konsep**: String slicing di Python.

---

## Bagian E — Pertanyaan Kritis & Kelemahan Sistem (Jawab Jujur Sesuai Kode!)

17. **Apa yang terjadi jika layanan FastAPI (port 8001) tiba-tiba mati saat siswa meminta rekomendasi?**
18. **Apa kelemahan keamanan terbesar pada fitur Autentikasi / Lupa Password saat ini?**
19. **Apa keterbatasan sistem saat ini terkait *automated testing* dan portabilitas path Python?**
20. **Bagaimana aplikasi ini dapat dikembangkan lebih lanjut setelah skripsi selesai?**

---

# Kunci Jawaban & Pembahasan Lengkap

<details>
<summary>Klik untuk membuka Kunci Jawaban Bagian A, B, C, D, dan E</summary>

### Kunci Bagian A
1. **Laravel (PHP)** unggul untuk sistem web CRUD, autentikasi, Blade UI, dan manajemen MySQL; sedangkan **Python (FastAPI)** memiliki ekosistem Deep Learning (`PyTorch`, `HuggingFace Transformers`, `scikit-learn`) yang tidak tersedia secara native di PHP. Pemisahan ini juga memungkinkan model IndoBERT dimuat sekali di RAM (FastAPI) dan melayani banyak request cepat.
2. **Model** (`User`, `Beasiswa`, `Rekomendasi`) memetakan tabel MySQL; **View** (`*.blade.php`) merender HTML; **Controller** menerima request, validasi, dan mengembalikan response; **Service** (`RecommendationService`, `CrawlingPipelineService`, `RetrainService`) menampung logika bisnis kompleks (Hybrid Filtering, scraping, retraining) agar Controller tetap ramping.
3. Melalui HTTP REST API berformat **JSON** menggunakan `Illuminate\Support\Facades\Http` ke `http://127.0.0.1:8001` (`config/services.php`). Contoh: `POST /recommend` mengirim `user_id`, `profile_text`, `scholarships[]` dan menerima list `{scholarship_id, score, rank}`.
4. Migration mencatat versi skema database secara terstruktur. Tabel `admins` awalnya dibuat di `0001_01_01_000003_create_admins_table.php`, lalu pada `2026_10_19_000001_merge_admins_into_users_table.php` seluruh data admin dipindahkan ke `users` dengan kolom baru `role = enum('admin', 'siswa')` dan tabel `admins` dihapus agar autentikasi tunggal lebih bersih.
5. Melalui 2 Middleware di `web/app/Http/Middleware/`: `CheckQuestionnaire` (`has_filled_questionnaire`) mengecek apakah `asal_pendidikan` dan `kota_asal` sudah terisi; `AdminMiddleware` (`admin`) mengecek `Auth::user()->role === 'admin'`.

### Kunci Bagian B
6. `QuestionnaireController@store()` (baris 140–168) merangkai seluruh jawaban 6 langkah menjadi satu paragraf narasi bahasa Indonesia lalu menyimpannya di kolom `users.text_profile_combined`.
7. Di `RecommendationService::filterCandidateScholarships()` (baris 260–346). 6 aturan yang disaring: (1) Beasiswa khusus S2/S3, (2) Pemda daerah lain, (3) Syarat domisili/KTP daerah lain, (4) Beasiswa internal kampus lain jika `kampus_tujuan` diisi, (5) Jurusan eksklusif yang bertentangan (ulama/kedokteran), (6) Ketidaksesuaian kondisi ekonomi & prestasi.
8. Di `recsys/main.py`: teks dibersihkan oleh `clean_text()` (hapus URL, simbol, lowercase), ditokenisasi max 512 token, dilewatkan ke encoder `indobert_base_48_combination` dalam `torch.no_grad()`, diambil vektor token `[CLS]` (`last_hidden_state[:, 0, :]`) berdimensi **768**, lalu dinormalisasi L2 (`cls_repr / np.linalg.norm(cls_repr)`), kemudian dihitung `cosine_similarity(user_vector, scholarship_vectors)` dan diubah ke skala `0.0–100.0%`.
9. `final_score` (`base_score + boost - penalty`, rentang `45.0–99.5`) dipakai untuk menyaring ambang kelayakan `>= 60.0%` (baris 201). Kandidat yang lolos kemudian diurutkan berdasarkan **`base_score`** (Cosine Similarity murni IndoBERT) tertinggi dan nilai `base_score` itulah yang disimpan ke `rekomendasi.similarity_score` (baris 248).
10. `POST /retrain` di `recsys/main.py` langsung mengembalikan `"background_started"` dan menjalankan `pipeline_manager.py retrain` di *background thread* + `subprocess.Popen`. Progres per epoch/batch ditulis ke `recsys/retrain_status.json`, sementara browser Admin melakukan polling setiap 3 detik ke `/admin/scholarships/retrain-status`. Setelah selesai, FastAPI otomatis memanggil `model_manager.load_model()` (*hot-reload*).
11. Modal di `admin/crawler/index.blade.php` mengirim `fetch POST /admin/crawler/test-domain` -> `AdminCrawlerController@testDomain` -> `CrawlingPipelineService@testDomainSelector` -> `pipeline_manager.py test_selector` (`test_selector_fast`) memakai `requests` + `BeautifulSoup` untuk menguji tag/class judul & konten serta menyarankan class container jika belum cocok.

### Kunci Bagian C
12. `Rekomendasi::create()` akan gagal dengan SQL error `Unknown column 'updated_at'`, karena tabel `rekomendasi` hanya memiliki kolom `created_at` dan tidak memiliki `updated_at`.
13. Karena `Route::resource('scholarships', ...)` mendaftarkan rute wildcard `scholarships/{scholarship}`. Jika `retrain-status` ditaruh di bawahnya, Laravel akan menangkap kata `"retrain-status"` sebagai ID beasiswa.
14. Untuk menerapkan **sesi rekomendasi tunggal per siswa**: mencegah hasil rekomendasi lama (termasuk beasiswa yang kini sudah ter-filter keluar) menumpuk dan tercampur dengan hasil rekomendasi terbaru.
15. Mekanisme *non-blocking mutex lock* agar tidak ada dua proses retraining IndoBERT berjalan bersamaan jika admin mengklik tombol Retrain dua kali, langsung mengembalikan status `already_running`.
16. Karena mengimpor `torch` dan `transformers` memakan waktu beberapa detik. Dengan meletakkan *fast-path* CLI sebelum `import torch`, permintaan ringan seperti memuat daftar domain atau *Live Selector Test* selesai jauh lebih cepat (`< 100ms` untuk daftar domain).

### Kunci Bagian D (Solusi Live Coding)
1. **Soal 1**: Di `web/app/Services/RecommendationService.php` baris 16–17 ubah `MIN_SCORE_THRESHOLD = 70.0;` dan `MAX_RECOMMENDATIONS = 10;`. Uji dengan klik **Rekomendasi Ulang** di `/rekomendasi`.
2. **Soal 2**: Di `web/app/Services/RecommendationService.php` baris 394 tambahkan `|| str_contains($fullText, 'subsidi kos')`. Uji dengan `php -l` dan jalankan ulang rekomendasi.
3. **Soal 3**: Di `web/app/Http/Controllers/ScholarshipController.php` setelah baris 22 (`$beasiswa = Beasiswa::findOrFail($id);`), tambahkan:
   ```php
   if (!$beasiswa->status_aktif && (!Auth::check() || Auth::user()->role !== 'admin')) {
       abort(404);
   }
   ```
   Uji dengan menonaktifkan 1 beasiswa di panel admin lalu akses `/beasiswa/{id}` sebagai siswa -> harus tampil 404.
4. **Soal 4**: Di `recsys/pipeline_manager.py` baris 190–191 ubah `if len(sample_preview) > 600:` dan `sample_preview = sample_preview[:600] + "..."`. Uji dengan `python -m py_compile recsys\pipeline_manager.py` dan klik **Uji Coba Sekarang** di `/admin/crawler`.

### Kunci Bagian E (Jawaban Jujur & Dewasa)
17. **FastAPI offline**: Sistem tidak crash. `RecommendationService` menangkap exception setelah timeout 12 detik lalu memakai fallback `calculateFallbackBaseScores()` (keyword overlap sederhana + komponen acak `rand(40, 60)`). Kelemahannya: skor fallback tidak mencerminkan akurasi semantik IndoBERT, sehingga di produksi perlu monitoring agar FastAPI selalu aktif.
18. **Kelemahan Keamanan Lupa Password**: `ForgotPasswordController::resetPassword()` saat ini langsung mengganti password berdasarkan email saja tanpa verifikasi token/OTP email. Untuk tahap produksi, wajib diganti dengan mekanisme *Laravel Password Reset Token* via SMTP/email.
19. **Testing & Portabilitas**: (a) Belum ada unit/feature test khusus di `web/tests/` (baru `ExampleTest`); (b) `CrawlingPipelineService.php` & `RetrainService.php` masih punya hardcode path Python lokal sebelum fallback `'python'`; (c) `RetrainService.php` baris 384–385 mengembalikan nilai hardcoded `val_accuracy: 98.0, val_f1: 97.5` pada jalur fallback jika CLI gagal.
20. **Pengembangan Lanjut**: Menambah verifikasi email/OTP untuk reset password, menyimpan *pre-computed embeddings* beasiswa di memori/vector DB agar inferensi ribuan beasiswa tetap sub-detik, menambah fitur bookmark/favorit beasiswa dan pengingat deadline, serta melengkapi automated test PHPUnit & Pytest.

</details>

---
*Lanjut ke [Bab 15 — Glosarium](./15-glosarium.md) atau [Bab 16 — Indeks File & Function](./16-indeks-file-dan-function.md).*
