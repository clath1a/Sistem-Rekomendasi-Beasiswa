# Bab 02 — Fondasi Pemrograman & Konsep Dasar

## 1. Tujuan Pembelajaran

Setelah mempelajari bab ini, Anda diharapkan mampu:
- Memahami cara kerja aplikasi web (Client, Server, HTTP Request & Response).
- Memahami pola **MVC** (*Model-View-Controller*) + **Service** yang dipakai Laravel.
- Memahami konsep **Database Relasional** dan **ORM (Eloquent)**.
- Memahami cara komunikasi antar-server menggunakan **REST API** dan format **JSON**.
- Memahami konsep dasar **NLP**, **Tokenisasi**, **Embedding Vektor `[CLS]`**, dan **Cosine Similarity** dengan bahasa sederhana.

## 2. Prasyarat

- Sudah membaca [Bab 01 — Pengenalan Proyek](./01-pengenalan-proyek.md).

---

## 3. Cara Kerja Aplikasi Web (Client, Server, dan HTTP)

### Analogi Restoran
Bayangkan aplikasi web seperti sebuah **restoran**:
- **Client (Browser seperti Chrome/Edge)** adalah **pelanggan** yang duduk di meja dan memesan makanan.
- **HTTP Request** adalah **kertas pesanan** yang dikirim pelanggan (berisi metode seperti `GET` untuk meminta halaman atau `POST` untuk mengirim data formulir).
- **Server (Laravel di `http://127.0.0.1:8000`)** adalah **restoran** yang memproses pesanan tersebut.
- **HTTP Response** adalah **makanan yang diantarkan kembali** ke meja pelanggan (berupa halaman HTML siap tampil atau data JSON).

### Metode HTTP yang Dipakai di Bertsi
| Metode | Arti Sederhana | Contoh di Bertsi |
| :--- | :--- | :--- |
| `GET` | Meminta / membaca halaman atau data | Membuka `/rekomendasi`, `/beasiswa/5`, `/admin/scholarships/retrain-status` |
| `POST` | Mengirim data baru atau memicu proses | Mengirim form `/kuisioner`, `/login`, `/rekomendasi/ulang`, `/admin/crawler` |
| `PUT` | Memperbarui data yang sudah ada | Mengubah data beasiswa atau akun siswa di panel admin |
| `DELETE` | Menghapus data | Menghapus beasiswa atau custom domain crawler |

---

## 4. Arsitektur MVC + Service di Laravel

### Analogi Restoran (Lanjutan)
Di dalam dapur restoran (Laravel), pekerjaan dibagi ke beberapa staf agar rapi:
- **Route (`web/routes/web.php`)** = **Resepsionis** yang melihat alamat URL pesanan, lalu mengarahkannya ke pelayan yang tepat.
- **Middleware (`web/app/Http/Middleware/`)** = **Satpam** yang memeriksa apakah tamu sudah login (`auth`), apakah dia Admin (`admin`), atau apakah siswa sudah mengisi kuesioner (`has_filled_questionnaire`).
- **Controller (`web/app/Http/Controllers/`)** = **Pelayan** yang menerima pesanan, memvalidasi isinya, meminta bantuan dapur/gudang, lalu mengantarkan hidangan ke pelanggan.
- **Service (`web/app/Services/`)** = **Koki Spesialis** untuk resep rumit (misalnya `RecommendationService` untuk menghitung rekomendasi hybrid, `CrawlingPipelineService` untuk scraping, `RetrainService` untuk melatih ulang AI).
- **Model (`web/app/Models/`)** = **Penjaga Gudang** yang mengambil/menyimpan bahan di database MySQL tanpa perlu menulis query SQL mentah secara manual (konsep ini disebut **ORM / Eloquent**).
- **View (`web/resources/views/*.blade.php`)** = **Penata Piring (Plating)** yang menyusun data menjadi tampilan HTML cantik untuk dikirim ke browser.

```mermaid
flowchart LR
    Browser["Browser (Client)"] -->|HTTP Request| Route["Route (web.php)"]
    Route --> MW["Middleware (Satpam)"]
    MW --> Ctrl["Controller (Pelayan)"]
    Ctrl --> Svc["Service (Logika Kompleks)"]
    Ctrl --> Model["Model Eloquent (Gudang)"]
    Svc --> Model
    Model <--> DB[("MySQL Database")]
    Ctrl --> View["Blade View (Tampilan)"]
    View -->|HTML Response| Browser
```

---

## 5. Komunikasi Frontend-Backend & Laravel-Python (REST API & JSON)

Aplikasi Bertsi punya **dua jenis komunikasi**:
1. **Browser <-> Laravel**: Sebagian besar halaman memakai form HTML biasa dan *redirect*, tetapi beberapa fitur interaktif (seperti *Live Selector Test* di Crawler dan *polling* status Retrain AI) memakai `fetch()` JavaScript di browser untuk mengirim/menerima **JSON** tanpa me-reload seluruh halaman.
2. **Laravel <-> Python FastAPI**: Laravel (port `8000`) bertindak sebagai *client* yang mengirim request HTTP `POST` berisi data **JSON** ke server Python FastAPI (port `8001`), misalnya ke endpoint `POST /recommend`.

### Apa itu JSON?
**JSON** (*JavaScript Object Notation*) adalah format teks standar untuk bertukar data antar bahasa pemrograman (PHP dan Python tidak bisa saling membaca variabel memori secara langsung, jadi mereka "berbicara" memakai teks JSON).

Contoh ilustrasi JSON yang dikirim Laravel ke FastAPI `/recommend`:
```json
{
  "user_id": 12,
  "profile_text": "Kota asal: Surabaya. Kampus tujuan: ITS. Peminatan: Teknik Informatika.",
  "scholarships": [
    {
      "id": 4,
      "title": "Beasiswa Unggulan ITS",
      "text_kriteria": "beasiswa prestasi mahasiswa baru s1 its teknik informatika"
    }
  ]
}
```

---

## 6. Konsep Dasar AI di Bertsi: NLP, IndoBERT, Embedding, dan Cosine Similarity

Anda **tidak perlu** menjadi ahli matematika untuk memahami inti AI di Bertsi. Pahami 4 langkah ini:

### 1. Preprocessing Teks (Cleaning & Case Folding)
Komputer mudah bingung dengan huruf besar/kecil, tanda baca, atau URL. Maka fungsi `clean_text()` di `recsys/main.py` menghapus URL (`http...`), menghapus simbol non-alfanumerik, merapikan spasi, dan mengubah semua huruf menjadi huruf kecil (*lowercase*).

### 2. Tokenisasi (Tokenizer IndoBERT)
Komputer tidak bisa membaca kata seperti manusia; komputer hanya paham angka. **Tokenizer** memecah kalimat menjadi potongan kata (*token*) dan mengubahnya menjadi urutan angka ID, dengan menambahkan token khusus `[CLS]` di paling depan kalimat dan `[SEP]` di akhir.

### 3. Ekstraksi Embedding `[CLS]` (768 Dimensi) + Normalisasi L2
Bayangkan **Embedding** seperti **koordinat GPS makna sebuah teks**. Jika lokasi di bumi punya 2 koordinat `(lintang, bujur)`, maka model **IndoBERT** mengubah satu kalimat profil siswa (atau satu syarat beasiswa) menjadi **768 angka** (vektor 768 dimensi) yang diambil dari token `[CLS]`.
- Dua teks yang maknanya mirip (misal *"kurang mampu, butuh bantuan UKT"* dan *"keluarga prasejahtera, KIP Kuliah"*) akan memiliki **arah vektor yang berdekatan**, meskipun kata-katanya tidak persis sama!
- **Normalisasi L2** membuat panjang setiap vektor tepat `1.0`, sehingga perbandingan hanya fokus pada **arah makna**, bukan panjang kalimat.

### 4. Cosine Similarity
Untuk mengukur seberapa dekat arah vektor profil siswa ($\vec{A}$) dan vektor kriteria beasiswa ($\vec{B}$), sistem menghitung **Cosine Similarity**:

$$\text{Cosine Similarity}(\vec{A}, \vec{B}) = \frac{\vec{A} \cdot \vec{B}}{\|\vec{A}\| \, \|\vec{B}\|}$$

- Nilai mendekati **1.0 (100%)** berarti sangat mirip secara makna.
- Nilai mendekati **0.0 (0%)** berarti tidak berhubungan.
- Di `recsys/main.py`, nilai ini dibatasi antara `0.0` sampai `1.0`, lalu dikalikan `100` menjadi persentase (misalnya `84.75%`).

---

## 7. Konsep Syntax Dasar PHP & Python yang Sering Muncul di Proyek

| Konsep | Di PHP (`web/`) | Di Python (`recsys/`) | Arti Sederhana |
| :--- | :--- | :--- | :--- |
| Variabel | `$user = Auth::user();` | `user_vector = ...` | Wadah penyimpan data (PHP selalu diawali `$`) |
| Array / List | `['a', 'b']` atau `['k' => 'v']` | `['a', 'b']` atau `{'k': 'v'}` | Kumpulan banyak data dalam satu wadah |
| Function / Method | `public function index()` | `def recommend(data):` | Blok kode yang menjalankan 1 tugas tertentu |
| Class | `class RecommendationService` | `class IndoBERTModelManager:` | Cetak biru (*blueprint*) yang membungkus data & method |
| Memanggil Method | `$this->matchCity(...)` | `self.load_model()` | Menjalankan fungsi milik objek itu sendiri |
| Static Call | `Beasiswa::where(...)->get()` | `AutoModel.from_pretrained(...)` | Memanggil method langsung dari nama Class tanpa membuat objek baru |
| Conditional | `if ($a) { ... } else { ... }` | `if a: ... else: ...` | Percabangan keputusan berdasarkan kondisi benar/salah |
| Looping | `foreach ($list as $item) { ... }` | `for item in list:` | Mengulang kode untuk setiap isi daftar |
| Exception | `try { ... } catch (\Exception $e)` | `try: ... except Exception as e:` | Menangkap error agar aplikasi tidak langsung crash |

---

## 8. Kuis Pemahaman

1. **Analogi**: Di Laravel, file mana yang berperan sebagai "Satpam" yang mengecek apakah user sudah mengisi kuesioner sebelum membuka `/rekomendasi`?
2. **Konsep AI**: Berapa dimensi vektor `[CLS]` yang dihasilkan oleh model IndoBERT di Bertsi?
3. **Syntax**: Di PHP, apa arti simbol `->` (contoh: `$user->kota_asal`) dibandingkan `::` (contoh: `Beasiswa::findOrFail($id)`)?

<details>
<summary>Klik untuk melihat Kunci Jawaban</summary>

1. **Middleware** — spesifiknya `web/app/Http/Middleware/CheckQuestionnaire.php` dengan alias `has_filled_questionnaire`.
2. **768 dimensi** (diambil dari `outputs.last_hidden_state[:, 0, :]`).
3. `->` digunakan untuk mengakses properti atau method milik sebuah **objek/instance** (contoh: satu baris data `$user`), sedangkan `::` digunakan untuk memanggil method **static** langsung pada **Class** (contoh: mencari data dari tabel lewat class `Beasiswa`).

</details>

---

## 9. Rangkuman & Checklist

- **Inti Materi**: Aplikasi web bekerja lewat siklus HTTP Request-Response. Laravel menggunakan pola Route -> Middleware -> Controller -> Service -> Model -> View. Komunikasi ke Python FastAPI memakai REST API berformat JSON. AI di Bertsi mengubah teks menjadi vektor 768 dimensi lalu menghitung Cosine Similarity.
- **Bab Berikutnya**: Di [Bab 03 — Teknologi yang Digunakan](./03-teknologi-yang-digunakan.md), kita akan melihat versi pasti setiap bahasa, framework, dan library yang terpasang di proyek ini.

- [ ] Saya memahami perbedaan HTTP `GET`, `POST`, `PUT`, dan `DELETE`.
- [ ] Saya dapat menjelaskan peran Route, Middleware, Controller, Service, Model, dan View.
- [ ] Saya memahami secara konseptual apa itu JSON, Embedding 768-D, dan Cosine Similarity.
