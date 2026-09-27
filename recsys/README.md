# Panduan Service Rekomendasi Beasiswa (FastAPI + Deep Learning / IndoBERT)

Direktori ini berisi service backend Python FastAPI untuk Sistem Rekomendasi Beasiswa berbasis Natural Language Processing (NLP) / Deep Learning.

---

## 1. Instalasi Dependencies

Buka terminal pada direktori `recsys/` atau jalankan:

```bash
cd recsys
pip install -r requirements.txt
```

> **Catatan**: Jika menggunakan PyTorch dengan GPU CUDA, Anda dapat menginstal PyTorch sesuai konfigurasi perangkat keras dari [pytorch.org](https://pytorch.org/).

---

## 2. Menjalankan Service FastAPI

Jalankan perintah berikut:

```bash
uvicorn main:app --reload --host 127.0.0.1 --port 8000
```

Service akan aktif di:
- **API Endpoint**: `http://127.0.0.1:8000`
- **Swagger UI (Interactive Docs)**: `http://127.0.0.1:8000/docs`

---

## 3. Menghubungkan Data CSV ke Database MySQL (Laravel)

1. Letakkan file CSV dataset beasiswa Anda di folder `web/database/data/beasiswa_dataset.csv`.
2. Format kolom CSV yang didukung:
   - `nama_beasiswa` (atau `title`)
   - `penyelenggara_beasiswa` (atau `organizer`)
   - `kategori` (atau `category`)
   - `deskripsi_beasiswa` (atau `description`)
   - `kriteria_persyaratan` (atau `requirements`)
   - `deadline_pendaftaran` (format `YYYY-MM-DD`)
   - `link_pendaftaran`
   - `poster_url`
3. Jalankan perintah seeder di folder `web/`:
   ```bash
   cd web
   php artisan db:seed --class=BeasiswaCsvSeeder
   ```

---

## 4. Alur Kerja Rekomendasi & Penyimpanan Data

1. **User Mengisi/Update Profil**:
   - Di halaman `/kuisioner`, data disimpan ke tabel `users` beserta gabungan teks `text_profile_combined`.
2. **Kirim Data ke FastAPI**:
   - Laravel secara otomatis mengirim data teks profil user dan daftar beasiswa aktif dari MySQL ke `POST /recommend`.
3. **Komputasi Deep Learning**:
   - FastAPI mengekstrak representasi vektor (embeddings) menggunakan Sentence Transformer / IndoBERT.
   - Menghitung Cosine Similarity antara profil user dan kriteria beasiswa.
   - Menghasilkan urutan Ranking (1, 2, 3, ...) dan persentase skor kecocokan (contoh: 94.25%).
4. **Pencatatan Hasil ke MySQL**:
   - Hasil disimpan ke tabel `rekomendasi` (`similarity_score`, `ranking`, `created_at`).
   - Halaman `/rekomendasi` langsung menampilkan hasil ranking dan persentase yang relevan untuk user.
