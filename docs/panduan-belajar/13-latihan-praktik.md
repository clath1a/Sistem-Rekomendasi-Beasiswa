# Bab 13 — Latihan Praktik Bertingkat (Hands-On)

Latihan berikut dirancang langsung di atas source code **Bertsi**. Cobalah kerjakan sendiri terlebih dahulu sebelum membuka bagian **Pembahasan & Kunci Jawaban** di bawah!

---

## Level 1 — Dasar (Membaca & Menelusuri Kode)

### Latihan 1.1: Menemukan Batas Skor & Jumlah Maksimal Rekomendasi
- **File yang dibuka**: `web/app/Services/RecommendationService.php`
- **Tugas**: Temukan 3 konstanta di bagian atas class (`MIN_SCORE_THRESHOLD`, `MAX_RECOMMENDATIONS`, `MAX_SAME_SCORE`). Jelaskan apa efeknya jika `MAX_RECOMMENDATIONS` diubah dari `20` menjadi `10`.
- **Cara Verifikasi**: Buka file tersebut pada baris 16–18 dan cari pemakaiannya di baris 201, 226, 230, dan 872.

### Latihan 1.2: Menelusuri Route & Controller
- **File yang dibuka**: `web/routes/web.php`
- **Tugas**: Jika siswa mengklik tombol **"Rekomendasi Ulang"** di halaman `/rekomendasi`, URL apa yang dituju, metode HTTP apa yang dipakai, middleware apa saja yang dilewati, dan method controller mana yang dieksekusi?

---

## Level 2 — Menengah (Mengubah Nilai / Logika Sederhana)

### Latihan 2.1: Menambah 1 Kampus Baru ke Kamus Alias & Dropdown Kuesioner
- **File yang dibuka**:
  1. `web/app/Services/RecommendationService.php` (baris 23–49, `CAMPUS_ALIASES`)
  2. `web/app/Http/Controllers/QuestionnaireController.php` (baris 21–47, `$baseUniversities`)
- **Tugas**: Tambahkan **"Universitas Sebelas Maret (UNS)"** dengan alias `['uns', 'universitas sebelas maret', 'sebelas maret', 'uns.ac.id']` agar dikenali baik di dropdown kuesioner maupun saat *boosting* `+25.0` di `matchCampus()`.
- **Cara Verifikasi**: Jalankan `php -l` pada kedua file, buka `/kuisioner` langkah 3, dan pastikan "Universitas Sebelas Maret (UNS)" muncul di dropdown.

### Latihan 2.2: Menambahkan 1 FAQ Baru di Halaman Panduan
- **File yang dibuka**: `web/app/Http/Controllers/GuideController.php` (baris 42–67)
- **Tugas**: Tambahkan satu item pertanyaan baru di array `$faqs`: *"Apakah beasiswa S2 juga muncul di Bertsi?"* beserta jawabannya.
- **Cara Verifikasi**: Buka `/panduan` di browser dan pastikan FAQ ke-7 muncul tanpa mengubah file Blade sama sekali!

---

## Level 3 — Lanjut (Mengubah Alur Fitur)

### Latihan 3.1: Memperbaiki Kalimat Narasi `text_profile_combined` untuk Siswa Mampu Tanpa Prestasi
- **File yang dibuka**: `web/app/Http/Controllers/QuestionnaireController.php` (baris 158–162)
- **Tugas**: Saat ini, jika siswa **mampu** (`kekurangan_ekonomi === 'tidak'`) dan mengosongkan `prestasi_diraih`, kode baris 161 tetap menulis `"Tidak memiliki sertifikat prestasi khusus, mengutamakan beasiswa bantuan ekonomi."`. Ubah percabangan tersebut agar frasa `"mengutamakan beasiswa bantuan ekonomi"` **hanya** ditambahkan jika `$request->kekurangan_ekonomi === 'ya'`, sedangkan jika `'tidak'`, tulis `"Belum mencantumkan sertifikat prestasi khusus, terbuka untuk beasiswa umum dan pengembangan diri."`.
- **Cara Verifikasi**: Simpan kuesioner dengan kondisi mampu + prestasi kosong, lalu cek isi kolom `text_profile_combined` di tabel `users` (phpMyAdmin).

---

## Level 4 — Tantangan (Lintas File: Backend + Route + Frontend)

### Latihan 4.1: Menambahkan Filter "Hanya Beasiswa Aktif / Nonaktif" di Tabel Admin Beasiswa
- **File yang terlibat**:
  1. `web/app/Http/Controllers/Admin/AdminScholarshipController.php` (`index()`, baris 24–91)
  2. `web/resources/views/admin/scholarships/index.blade.php` (form filter)
- **Tugas**: Tambahkan query parameter opsional `status` (`'1'` untuk Aktif, `'0'` untuk Nonaktif) pada `AdminScholarshipController@index()`, teruskan variabel `$status` ke view, dan tampilkan pill filter `.filter-pill` / `.filter-pill-active` di halaman admin.
- **Cara Verifikasi**: Klik pill "Nonaktif" -> URL berubah menjadi `?status=0` dan tabel hanya menampilkan beasiswa dengan `status_aktif = 0`.

---

## Pembahasan & Kunci Jawaban

<details>
<summary>Klik untuk membuka Kunci Jawaban seluruh latihan</summary>

### Kunci 1.1
- `MIN_SCORE_THRESHOLD = 60.0`, `MAX_RECOMMENDATIONS = 20`, `MAX_SAME_SCORE = 2`.
- Jika `MAX_RECOMMENDATIONS` diubah ke `10`, maka maksimal hanya 10 beasiswa yang disimpan ke tabel `rekomendasi` dan diambil oleh `getUserRecommendations()` (baris 872).

### Kunci 1.2
- URL: `/rekomendasi/ulang`, Metode: `POST`, Middleware: `auth` dan `has_filled_questionnaire`, Controller: `RecommendationController@refresh` (`web/routes/web.php` baris 46).

### Kunci 2.1
- Di `RecommendationService.php` (`CAMPUS_ALIASES`): tambahkan `'uns' => ['uns', 'universitas sebelas maret', 'sebelas maret', 'uns.ac.id'],`.
- Di `QuestionnaireController.php` (`$baseUniversities`): tambahkan `'Universitas Sebelas Maret (UNS)',`. (Otomatis diurutkan abjad oleh `natcasesort($universities)` di baris 74).

### Kunci 2.2
- Cukup tambahkan 1 array `['q' => '...', 'a' => '...']` ke `$faqs` di `GuideController.php`. Karena `guide/index.blade.php` me-loop `$faqs` dengan `@foreach`, tampilan otomatis bertambah tanpa menyentuh Blade.

### Kunci 3.1
```php
if (!empty(trim($request->prestasi_diraih ?? ''))) {
    $narrative[] = "Prestasi yang pernah diraih: " . $request->prestasi_diraih . ".";
} elseif ($request->kekurangan_ekonomi === 'ya') {
    $narrative[] = "Tidak memiliki sertifikat prestasi khusus, mengutamakan beasiswa bantuan ekonomi.";
} else {
    $narrative[] = "Belum mencantumkan sertifikat prestasi khusus, terbuka untuk beasiswa umum dan pengembangan diri.";
}
```

### Kunci 4.1
- Di `AdminScholarshipController@index()`:
  ```php
  $status = $request->input('status');
  if ($status === '1' || $status === '0') {
      $query->where('status_aktif', (int) $status);
  }
  ```
- Kirim `'status'` ke `compact(...)`, lalu di `admin/scholarships/index.blade.php` tambahkan `<input type="hidden" name="status" id="inputStatus" value="{{ $status }}">` dan tombol pill yang memanggil `setStatus('1')` / `setStatus('0')`.

</details>

---
*Lanjut ke [Bab 14 — Persiapan Sidang & Pengujian Dosen](./14-persiapan-sidang.md).*
