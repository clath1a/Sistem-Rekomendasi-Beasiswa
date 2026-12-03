# Bab 09 — Bedah Mendalam Engine AI IndoBERT & Algoritma Rekomendasi Hybrid

## 1. Tujuan Pembelajaran

Setelah mempelajari bab ini, Anda diharapkan mampu:
- Menjelaskan **4 Tahap Hybrid Filtering** di `RecommendationService.php` (Hard Pre-Filtering -> IndoBERT Cosine Similarity -> Multi-Factor Boost/Penalty -> Post-Filtering Top-20).
- Membedah baris demi baris `recsys/main.py` (cara memuat `indobert_base_48_combination`, preprocessing `clean_text`, ekstraksi `[CLS]` 768-D, normalisasi L2, dan `cosine_similarity`).
- Menjelaskan seluruh bobot angka (*boost*, *penalty*, *threshold*) yang benar-benar ada di source code.
- Membedah alur **Retraining IndoBERT** di `recsys/pipeline_manager.py` (Split 80:20, AdamW, `lr=2e-5`, Dynamic Padding, Gradient Accumulation, Early Stopping).

## 2. Prasyarat

- Sudah membaca [Bab 02](./02-fondasi-pemrograman.md), [Bab 05](./05-database-dan-relasi.md), dan [Bab 06](./06-alur-kerja-aplikasi.md).

---

## 3. Gambaran Besar Algoritma Hybrid Bertsi

Mengapa Bertsi tidak hanya mengandalkan IndoBERT murni?
Karena model bahasa (NLP) seperti IndoBERT sangat pandai menangkap **kemiripan makna teks**, tetapi kadang masih bisa memberi skor lumayan tinggi pada beasiswa yang secara administratif **tidak memenuhi syarat** (misalnya: siswa SMA dari Surabaya diberi rekomendasi Beasiswa Pemkab Bogor atau Beasiswa S2).

Oleh karena itu, Bertsi menggabungkan **Rule-Based Filtering (di Laravel)** dan **Semantic Similarity IndoBERT (di Python FastAPI)** dalam 4 tahap:

```mermaid
flowchart TD
    S0["Semua Beasiswa Aktif\n(status_aktif = 1)"] --> S1["TAHAP 1: Hard Pre-Filtering\n(RecommendationService::filterCandidateScholarships)\nBuang S2/S3, Pemda Asing, Domisili Asing,\nKampus Asing, Jurusan Bertentangan, Ekonomi/Prestasi"]
    S1 --> S2["TAHAP 2: Inferensi IndoBERT + Cosine Similarity\n(POST http://127.0.0.1:8001/recommend)\nVektor [CLS] 768-D (L2-Norm) -> base_score (0-100%)"]
    S2 --> S3["TAHAP 3: Multi-Factor Scoring & Alasan\n(evaluateScholarshipCriteria)\nfinal_score = clamp(base_score + boost - penalty, 45.0, 99.5)"]
    S3 --> S4["TAHAP 4: Post-Filtering & Simpan MySQL\nThreshold final_score >= 60.0%\nUrutkan base_score tertinggi, max 2 skor identik, max 20"]
    S4 --> DB[("Hapus sesi lama user -> INSERT ke tabel rekomendasi")]
```

---

## 4. Bedah Tahap 1: Hard Pre-Filtering (`web/app/Services/RecommendationService.php`)

**Lokasi:** Baris 260–346 (`filterCandidateScholarships`)

Setiap beasiswa aktif diuji melawan 6 aturan eliminasi:
1. **Jenjang Pascasarjana (`isPostgraduateOnlyScholarship`, baris 464–486)**:
   Membuang beasiswa yang menyebut `khusus s2`, `khusus magister`, `beasiswa s2/s3`, `program doktoral`, **kecuali** juga menyebut `s1`, `sarjana`, `d3`, `d4`, `sma`, atau `smk`.
2. **Beasiswa Pemda Daerah Lain (`isForeignPemdaScholarship`, baris 491–546)**:
   Mengecualikan instansi pusat (`kemdikbud.go.id`, `kemenag.go.id`, `bi.go.id`, dll.), lalu jika beasiswa terdeteksi milik Pemkot/Pemkab/Pemprov daerah lain (pola `(kota|kab|prov).go.id` atau `pemkot/pemkab`) yang **bukan** `kota_asal` maupun `kota_tujuan_studi` siswa -> dieliminasi.
3. **Syarat Domisili/KTP Daerah Lain (`isForeignRegionalDomicileScholarship`, baris 552–581)**:
   Memakai Regex untuk mendeteksi frasa seperti *"warga/domisili/ber-KTP kota/kabupaten/provinsi X"*. Jika X bukan `kota_asal` siswa -> dieliminasi.
4. **Beasiswa Internal Kampus Lain (`isForeignCampusScholarship`, baris 586–616)**:
   Jika siswa mengisi `kampus_tujuan`, beasiswa yang berasal dari domain `.ac.id` lain atau menyebut nama kampus lain dari `CAMPUS_ALIASES` (25 kampus di baris 23–49) -> dieliminasi.
5. **Jurusan Eksklusif Bertentangan (`isConflictingExclusiveMajor`, baris 621–653)**:
   Membuang beasiswa eksklusif *Kader Ulama/Ilmu Hadis/Kitab Kuning* jika peminatan bukan bidang agama/Islam, dan membuang *khusus Fakultas Kedokteran/Dokter* jika peminatan bukan kesehatan/medis.
6. **Filter Kondisi Ekonomi & Prestasi (baris 304–343)**:
   - Jika siswa **mampu** (`kekurangan_ekonomi === 'tidak'`): beasiswa bantuan ekonomi/SKTM/dhuafa murni (bukan jalur prestasi) dieliminasi.
   - Jika siswa **kendala ekonomi & belum punya prestasi**: beasiswa prestasi ketat (`juara`, `olimpiade`, `medali`, `ipk minimal 3.5/3.75`) non-ekonomi dieliminasi.
   - Jika siswa **punya prestasi**: beasiswa berkategori `'umum'` tanpa unsur prestasi disaring keluar jika masih ada kandidat lain.

---

## 5. Bedah Tahap 2: Engine IndoBERT di `recsys/main.py` Line-by-Line

### A. Preprocessing Teks (`clean_text`, Baris 69–81)
```python
def clean_text(text: str) -> str:
    if not isinstance(text, str):
        return ""
    text = re.sub(r'http\S+|www\S+|https\S+', '', text, flags=re.MULTILINE)
    text = re.sub(r'[^a-zA-Z0-9\s]', ' ', text)
    text = re.sub(r'\s+', ' ', text).strip()
    text = text.lower()
    return text
```
- Menghapus URL, mengganti tanda baca/simbol dengan spasi, merapikan spasi ganda, lalu mengubah semua huruf ke huruf kecil (*case folding*).

### B. Memuat Model Aktif (`IndoBERTModelManager.load_model`, Baris 94–124)
- Memuat dari `recsys/models/indobert_base_48_combination` pada `cuda` (GPU) jika tersedia, atau `cpu`.
- Memuat `AutoModelForSequenceClassification` lalu mengambil encoder dasarnya (`clf_model.bert` atau `clf_model.base_model`) dan mengaturnya ke mode evaluasi (`self.base_model.eval()`), sehingga *dropout* dimatikan dan hasil inferensi konsisten.
- Jika folder lokal gagal dimuat, ada fallback ke model pretrained `indobenchmark/indobert-base-p1`.

### C. Ekstraksi Vektor `[CLS]` 768-D + Normalisasi L2 (`extract_cls_embedding`, Baris 126–149)
```python
inputs = self.tokenizer(
    cleaned,
    return_tensors="pt",
    truncation=True,
    max_length=512,
    padding=True
)
inputs = {k: v.to(self.device) for k, v in inputs.items()}

with torch.no_grad():
    outputs = self.base_model(**inputs)

cls_repr = outputs.last_hidden_state[:, 0, :].squeeze(0).cpu().numpy()
norm = np.linalg.norm(cls_repr)
if norm > 0:
    cls_repr = cls_repr / norm
```
| Baris | Penjelasan |
| :--- | :--- |
| 132–138 | Mengubah teks bersih menjadi tensor PyTorch (`return_tensors="pt"`), dipotong maksimal **512 token** (`truncation=True, max_length=512`). |
| 141 | `with torch.no_grad():` mematikan perhitungan gradien agar hemat RAM dan cepat saat inferensi. |
| 144 | `outputs.last_hidden_state[:, 0, :]` mengambil representasi **token posisi ke-0 (`[CLS]`)** berukuran `(1, 768)`, lalu `.squeeze(0)` mengubahnya menjadi vektor 1D `(768,)`. |
| 145–147 | Membagi vektor dengan panjang Euclidean-nya (`np.linalg.norm`) -> **Normalisasi L2**. |

### D. Endpoint `POST /recommend` (Baris 213–251)
```python
user_vector = model_manager.extract_cls_embedding(data.profile_text).reshape(1, -1)
scholarship_vectors = model_manager.extract_batch_embeddings(scholarship_texts)
sim_scores = cosine_similarity(user_vector, scholarship_vectors).flatten()
```
- `extract_batch_embeddings()` memproses daftar beasiswa dalam **batch berukuran 16** (`batch_size=16`) agar efisien.
- `cosine_similarity(user_vector, scholarship_vectors)` menghasilkan skor untuk setiap kandidat beasiswa.
- Setiap skor dibatasi di `[0.0, 1.0]`, dikalikan `100` dengan 2 angka desimal (`round(clipped_sim * 100, 2)`), diurutkan menurun, lalu dikembalikan ke Laravel sebagai JSON.

---

## 6. Bedah Tahap 3 & 4: Multi-Factor Scoring & Post-Filtering (`RecommendationService.php`)

### Tabel Bobot Boost & Penalty Aktual (`evaluateScholarshipCriteria`, Baris 351–459)

| Kriteria Kecocokan | Perubahan Skor | Label Alasan (`match_reasons`) yang Dihasilkan |
| :--- | :--- | :--- |
| Cocok **Kampus Tujuan** (`matchCampus`) | `+25.0` | `Sesuai Kampus Tujuan ([KAMPUS])` |
| Cocok **Kota Tujuan Studi** (jika kampus tidak cocok) | `+15.0` | `Wilayah Studi Tujuan ([Kota])` |
| Cocok **Peminatan Jurusan** (`matchMajorInterest`, 8 rumpun di `MAJOR_SYNONYMS`) | `+18.0` | `Sesuai Peminatan ([Peminatan])` |
| Cocok **Pemda Kota Asal** (`matchPemda`) | `+24.0` | `Beasiswa Pemda [Kota Asal]` |
| Merantau mandiri (`ada_keluarga_di_tujuan === 'tidak'`) + ada biaya hidup/asrama | `+6.0` | `Tunjangan Biaya Hidup & Tempat Tinggal Rantau` |
| Kendala ekonomi + tanpa prestasi + beasiswa bantuan ekonomi | `+20.0` | `Bantuan Biaya Ekonomi (Tanpa Syarat Prestasi)` |
| Kendala ekonomi + penyebab `bencana_alam` + kata kunci bencana/afirmasi | `+14.0` | `Bantuan Musibah Bencana Alam` |
| Kendala ekonomi + tanpa prestasi + beasiswa prestasi ketat non-ekonomi | `-15.0` | *(Penalty)* |
| Kendala ekonomi + punya prestasi + bantuan ekonomi / prestasi | `+15.0` / `+16.0` | `Bantuan Finansial Ekonomi` / `Sesuai Prestasi yang Anda Miliki` |
| Keluarga mampu + kategori/syarat prestasi | `+15.0` | `Beasiswa Prestasi & Pengembangan Diri` |
| Keluarga mampu + bantuan ekonomi murni (non-prestasi) | `-18.0` | *(Penalty)* |
| Menyebut jenjang S1 / Sarjana / SMA / SMK / Mahasiswa Baru | `+4.0` | *(Tanpa badge khusus)* |

- **Rumus Akhir (Baris 449)**: `final_score = min(99.5, max(45.0, round($baseScore + $boost - $penalty, 1)))`.
- **Ambang Kelulusan (Post-Filtering, Baris 16 & 200–207)**: Hanya kandidat dengan `final_score >= 60.0` (`MIN_SCORE_THRESHOLD`) yang lolos (jika 0 lolos, ambil 5 teratas agar halaman tidak kosong).
- **Pengurutan Akhir & Penyimpanan (Baris 210–252)**:
  - **Penting untuk diperhatikan saat sidang!** Kandidat yang lolos threshold `final_score >= 60%` kemudian diurutkan berdasarkan **`base_score` (Cosine Similarity murni IndoBERT) tertinggi ke terendah** (baris 210–218), dibatasi maksimal `MAX_SAME_SCORE = 2` beasiswa dengan angka skor identik (baris 226), dan maksimal `MAX_RECOMMENDATIONS = 20` program.
  - Nilai yang disimpan ke kolom `rekomendasi.similarity_score` adalah **`base_score`** (baris 248), sehingga persentase yang dilihat siswa di layar adalah **skor kemiripan semantik IndoBERT asli**, sementara `final_score` berfungsi untuk menyaring kelayakan (`>= 60%`)!

---

## 7. Bedah Pipeline Retraining IndoBERT (`recsys/pipeline_manager.py`, Baris 773–1002)

Saat admin menekan **"Retrain Model AI (Semua Dataset)"**, fungsi `retrain_and_evaluate()` menjalankan:
1. **Sinkronisasi CSV**: Menyelaraskan seluruh data beasiswa terbaru dari MySQL ke `web/database/data/data_beasiswa_clean.csv`.
2. **Labeling 2 Kelas Resmi**: `"Beasiswa Prestasi": 0` dan `"Beasiswa Ekonomi": 1`.
3. **Stratified Split 80:20**: `train_test_split(..., test_size=0.2, random_state=42, stratify=df['label'])`.
4. **Melanjutkan Bobot (Warm Start)**: Memuat bobot dari `recsys/models/indobert_base_48_combination`, bukan melatih dari nol.
5. **Dynamic Padding + Gradient Accumulation**: `micro-batch = 4` × `grad_accum_steps = 2` = **effective batch size 8**, `max_len = 512`, `AdamW(lr=2e-5, weight_decay=0.01)`.
6. **Early Stopping**: Maksimal `epochs = 100`, `patience = 5` (berhenti jika `val_loss` tidak membaik selama 5 epoch berturut-turut) dan mengembalikan bobot terbaik (`best_model_weights`).
7. **Evaluasi & Simpan**: Menghitung `val_accuracy` & `val_f1` (macro), menyimpan bobot ke `MODEL_DIR`, lalu meregenerasi ulang `matriks_vektor_beasiswa.npy` dan `data_beasiswa_indobert_embedded.csv`.
8. **Hot-Reload**: Setelah subprocess selesai (exit code `0`), `recsys/main.py` baris 379 memanggil `model_manager.load_model()` sehingga FastAPI langsung memakai model baru tanpa perlu restart server!

---

## 8. Kuis Pemahaman

1. Apa perbedaan peran `final_score` dan `base_score` di `RecommendationService::generateRecommendationsForUser()`?
2. Mengapa `recsys/main.py` menggunakan `with torch.no_grad():` saat mengekstrak embedding `[CLS]`?
3. Apa yang terjadi jika FastAPI sedang mati (offline) saat siswa menekan "Selesai" di kuesioner?

<details>
<summary>Klik untuk melihat Kunci Jawaban</summary>

1. `final_score` (gabungan `base_score + boost - penalty`) digunakan untuk menyaring kelayakan ambang `>= 60.0%` (`MIN_SCORE_THRESHOLD`), sedangkan kandidat yang lolos diurutkan dan disimpan ke kolom `rekomendasi.similarity_score` menggunakan `base_score` (skor Cosine Similarity murni IndoBERT).
2. Karena saat inferensi kita tidak melakukan pelatihan (*backpropagation*), sehingga mematikan pelacakan gradien menghemat memori RAM/VRAM secara drastis dan mempercepat waktu respon.
3. Blok `catch (\Exception $e)` di `RecommendationService.php` baris 147–150 menangkap kegagalan koneksi dan beralih ke `calculateFallbackBaseScores()` (pencocokan kata kunci sederhana di PHP), sehingga aplikasi tetap menampilkan rekomendasi tanpa error 500.

</details>

---

## 9. Rangkuman & Checklist

- **Inti Materi**: Bertsi menerapkan arsitektur *Hybrid Recommender System* 4 tahap: Hard Pre-Filtering -> IndoBERT `[CLS]` 768-D L2-Normalized Cosine Similarity -> Multi-Factor Boost/Penalty -> Post-Filtering Top-20.
- **Bab Berikutnya**: Lanjutkan ke folder [`fitur/index.md`](./fitur/index.md) untuk membedah setiap fitur secara *end-to-end* dari klik pengguna sampai database.

- [ ] Saya dapat menjelaskan 6 aturan Hard Pre-Filtering di `RecommendationService.php`.
- [ ] Saya dapat menjelaskan proses `clean_text` -> Tokenizer -> `[CLS]` 768-D -> L2-Norm -> Cosine Similarity.
- [ ] Saya tahu hyperparameter Retraining (`lr=2e-5`, split 80:20, patience=5, effective batch size=8).
