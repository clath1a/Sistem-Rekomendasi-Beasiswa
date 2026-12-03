# Fitur 03 — Rekomendasi Hybrid & Detail Beasiswa (End-to-End)

## 1. Tujuan Fitur
Menampilkan daftar beasiswa terbaik yang sudah disaring dan diberi peringkat khusus untuk profil siswa (`/rekomendasi`), menyediakan fitur hitung ulang instan (**Rekomendasi Ulang**), serta menampilkan halaman detail lengkap beserta **label alasan kecocokan** dan tombol pendaftaran resmi (`/beasiswa/{id}`).

## 2. Alur End-to-End

| Lapisan | Implementasi Aktual |
| :--- | :--- |
| **Route** | `GET /rekomendasi` (`recommendation.index`), `POST /rekomendasi/ulang` (`recommendation.refresh`), `GET /beasiswa/{id}` (`scholarship.show`) |
| **Middleware** | `auth` + `has_filled_questionnaire` (`web/routes/web.php` baris 44–48) |
| **Controller** | `RecommendationController.php` & `ScholarshipController.php` |
| **Service & AI** | `RecommendationService.php` <-> `POST http://127.0.0.1:8001/recommend` (`recsys/main.py`) |
| **Frontend View** | `recommendations/index.blade.php`, `scholarships/show.blade.php`, `components/scholarship-card.blade.php` |

## 3. Bedah Kode Penting

### A. Perilaku Berbeda untuk Siswa vs Admin (`RecommendationController.php`, Baris 19–41)
- Jika yang login adalah **Admin** (`$user->role === 'admin'`), halaman `/rekomendasi` menampilkan seluruh katalog beasiswa aktif tanpa skor personal.
- Jika yang login adalah **Siswa**, controller memanggil `$this->recommendationService->getUserRecommendations($user)`. Jika tabel `rekomendasi` untuk user tersebut masih kosong, ia otomatis memanggil `generateRecommendationsForUser($user)`.

### B. Tombol "Rekomendasi Ulang" (`RecommendationController.php`, Baris 46–59)
- Di `recommendations/index.blade.php` baris 169–187, klik tombol memunculkan modal konfirmasi (`window.showConfirmPopup`).
- Jika dikonfirmasi, tombol di-disable, ikon diputar (`animate-spin`), lalu form melakukan `POST /rekomendasi/ulang`.
- Controller menjalankan `generateRecommendationsForUser($user)` (menghapus baris lama user di `rekomendasi` dan menyimpan hasil perhitungan baru menggunakan data beasiswa terkini di MySQL).

### C. Halaman Detail & Alasan Kecocokan (`ScholarshipController.php`, Baris 20–43)
```php
public function show($id)
{
    $beasiswa = Beasiswa::findOrFail($id);

    if (Auth::check() && Auth::user()->role === 'siswa') {
        $user = Auth::user();
        $rec = Rekomendasi::where('users_id', $user->idusers)
            ->where('beasiswa_id', $beasiswa->idbeasiswa)
            ->first();

        if ($rec) {
            $beasiswa->similarity_score = $rec->similarity_score;
            $beasiswa->ranking = $rec->ranking;
            $beasiswa->match_reasons = is_array($rec->match_reasons)
                ? $rec->match_reasons
                : (json_decode($rec->match_reasons ?? '[]', true) ?: []);
        } else {
            $eval = $this->recommendationService->evaluateScholarshipCriteria($user, $beasiswa, 65.0);
            $beasiswa->match_reasons = $eval['reasons'] ?? [];
        }
    }

    return view('scholarships.show', compact('beasiswa'));
}
```
- Jika beasiswa termasuk dalam Top-20 rekomendasi siswa (`$rec` ditemukan), skor, ranking, dan `match_reasons` diambil langsung dari database.
- Jika siswa membuka beasiswa di luar Top-20 (misalnya dari halaman Beranda), sistem tetap menghitung alasan kecocokannya secara dinamis lewat `evaluateScholarshipCriteria()`.
- Di `scholarships/show.blade.php` baris 114–127, tombol **"Link Beasiswa"** membuka tab baru (`target="_blank" rel="noopener noreferrer"`) dengan pop-up konfirmasi (`data-confirm-link`) sebelum meninggalkan aplikasi Bertsi.

---
*Kembali ke [Daftar Fitur](./index.md) | Lanjut ke [Fitur 04 — Manajemen Beasiswa & Retraining](./manajemen-beasiswa-dan-retrain.md).*
