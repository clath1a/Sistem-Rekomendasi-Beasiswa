# Fitur 02 — Kuesioner Profil Siswa 6 Langkah (End-to-End)

## 1. Tujuan Fitur
Mengumpulkan profil lengkap siswa SMA/SMK calon mahasiswa S1 secara terstruktur (6 langkah bertahap), menyimpannya ke tabel `users`, menyusun paragraf narasi `text_profile_combined`, lalu langsung memicu perhitungan rekomendasi AI. Mendukung mode **Edit Profil Diri** dengan nilai lama yang sudah terisi (*pre-filled*).

## 2. Alur End-to-End

| Lapisan | Implementasi Aktual |
| :--- | :--- |
| **Route** | `GET /kuisioner` (`questionnaire.index`) & `POST /kuisioner` (`questionnaire.store`) di `web/routes/web.php` baris 37–38 |
| **Middleware** | `auth` (wajib login) |
| **Controller** | `web/app/Http/Controllers/QuestionnaireController.php` (`index()` baris 19–107, `store()` baris 109–190) |
| **Frontend View** | `web/resources/views/questionnaire/index.blade.php` (523 baris: HTML 6 step + Vanilla JS) |
| **Service & DB** | `User::update(...)` -> `RecommendationService::generateRecommendationsForUser($user)` |

## 3. Rincian 6 Langkah Kuesioner

| Langkah | Field yang Diisi | Validasi Frontend & Backend | Fitur Bantu UI |
| :--- | :--- | :--- | :--- |
| **1** | `tanggal_lahir`, `kota_asal` | Wajib; usia minimal 12 tahun (`1950-01-01` s/d `-12 years`) | Quick-chip 10 kota populer |
| **2** | `asal_pendidikan` (`pendidikan_terakhir` hidden = `SMA/SMK`) | Wajib (`required\|string\|max:255`) | Quick-chip 7 sekolah contoh |
| **3** | `kota_tujuan_studi`, `kampus_tujuan` (opsional), `ada_keluarga_di_tujuan` | Kota wajib; keluarga `ya\|tidak` | Pencarian real-time dropdown kampus (`filterKampusOptions`), gabungan 25 kampus bawaan + penyelenggara kampus aktif di DB |
| **4** | `peminatan` | Wajib (`required\|string`) | Quick-chip 8 rumpun jurusan (`+ Teknik Informatika`, dll.) |
| **5** | `kekurangan_ekonomi` (`ya\|tidak`), `penyebab_ekonomi` (tampil kondisional jika `ya`) | `ya\|tidak`; 3 opsi penyebab (`kurang_mampu`, `bencana_alam`, `tidak_ada`) | Kartu interaktif `.option-card` & sub-panel `#penyebabEkonomiBox` |
| **6** | `prestasi_diraih` (opsional), `pengalaman_organisasi` (opsional) | `nullable\|string` | Textarea bebas untuk deskripsi prestasi & organisasi |

## 4. Bedah Pembentukan `text_profile_combined` (`QuestionnaireController.php`, Baris 140–168)

Saat tombol **"Selesai"** diklik, `QuestionnaireController@store()` merangkai seluruh jawaban menjadi paragraf bahasa Indonesia agar model **IndoBERT** memahami konteks profil siswa secara utuh:
```php
$narrative = [];
$narrative[] = "Kota asal kelahiran atau domisili: " . $request->kota_asal . ".";
$narrative[] = "Pendidikan saat ini: siswa SMA/SMK sederajat asal sekolah " . $request->asal_pendidikan . " (calon mahasiswa S1).";
$narrative[] = "Rencana studi lanjut S1 menuju kota: " . $request->kota_tujuan_studi . ($request->kampus_tujuan ? ", perguruan tinggi tujuan: " . $request->kampus_tujuan : "") . ".";
$narrative[] = "Keberadaan keluarga di wilayah tujuan: " . ($request->ada_keluarga_di_tujuan === 'ya' ? 'Ada keluarga di daerah tujuan' : 'Tidak ada keluarga di daerah tujuan (merantau mandiri)') . ".";
$narrative[] = "Bidang minat dan program studi S1: " . $request->peminatan . ".";
```
- Setelah itu, narasi kondisi ekonomi, prestasi, dan organisasi ditambahkan, digabung dengan `implode(' ', $narrative)`, disimpan ke `users.text_profile_combined`, dan langsung memanggil `$this->recommendationService->generateRecommendationsForUser($user)` (baris 187).

> [!NOTE]
> **Catatan Audit Kecil (Baris 158–162)**: Jika siswa mengisi `kekurangan_ekonomi = 'tidak'` (mampu) tetapi mengosongkan `prestasi_diraih`, baris 161 tetap menambahkan kalimat `"Tidak memiliki sertifikat prestasi khusus, mengutamakan beasiswa bantuan ekonomi."` ke `text_profile_combined`. Meskipun Pre-Filtering tetap menyaring beasiswa SKTM murni, kalimat ini sedikit memengaruhi skor semantik IndoBERT dan patut disadari saat menjelaskan kode ke dosen penguji.

---
*Kembali ke [Daftar Fitur](./index.md) | Lanjut ke [Fitur 03 — Rekomendasi & Detail Beasiswa](./rekomendasi-dan-detail-beasiswa.md).*
