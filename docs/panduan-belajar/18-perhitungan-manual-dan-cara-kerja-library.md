# Bab 18 — Perhitungan Manual Lengkap & Cara Kerja Library (Persiapan Sidang)

## 1. Tujuan Pembelajaran

Bab ini disusun khusus untuk membantu Anda menjelaskan **secara matematis, manual (hitungan tangan/kalkulator), dan detail teknis** ketika dosen penguji bertanya:
- *"Bagaimana proses scraping hingga data siap dilatih?"*
- *"Apa yang sebenarnya dihitung oleh PyTorch & Transformers saat fine-tuning IndoBERT?"*
- *"Bagaimana cara mengambil vektor fitur 768 dimensi dan mengapa harus dinormalisasi L2?"*
- *"Coba hitung manual Cosine Similarity antara profil user dan kriteria beasiswa!"*
- *"Dari sisi user, bagaimana jawaban kuesioner digabung sampai menjadi peringkat rekomendasi akhir?"*

---

## 2. Peta Besar Dua Jalur Perhitungan

```mermaid
flowchart LR
    subgraph JalurBeasiswa ["JALUR A: SISI BEASISWA (Admin & Training)"]
        A1["1. Web Scraping\n(requests + BeautifulSoup4)"] --> A2["2. Preprocessing\n(RegEx + Case Folding)"]
        A2 --> A3["3. Tokenisasi WordPiece\n(AutoTokenizer, max 512)"]
        A3 --> A4["4. Fine-Tuning IndoBERT\n(Attention + Softmax + CrossEntropy + AdamW)"]
        A4 --> A5["5. Ekstraksi [CLS] 768-D\n+ Normalisasi L2"]
        A5 --> A6["6. Simpan Matriks .npy\n& CSV Embedded"]
    end

    subgraph JalurUser ["JALUR B: SISI USER (Real-Time Saat Kuesioner)"]
        U1["1. Input 6 Langkah\nKuesioner Siswa"] --> U2["2. Gabung Narasi\n(text_profile_combined)"]
        U2 --> U3["3. Hard Pre-Filtering\n(6 Aturan Kelayakan)"]
        U3 --> U4["4. Clean + Tokenize\n+ Ekstraksi [CLS] 768-D + L2"]
        U4 --> U5["5. Cosine Similarity\n(user_vec · beasiswa_vec)"]
        U5 --> U6["6. Boost/Penalty + Threshold >=60%\n+ Ranking base_score (Top-20)"]
    end

    A6 --> U5
```

---

## BAGIAN 1 — SISI BEASISWA (Scraping -> Fine-Tuning -> Ekstraksi Fitur -> Cosine Similarity)

### Langkah 1.1 — Web Scraping & Auto-Labeling Awal

**Lokasi Kode:** `recsys/pipeline_manager.py` (`test_selector_fast` baris 103–128, `crawl_webpage` baris 345–442, dan `tentukan_kategori_otomatis` baris 299–325)

#### Bedah Kode Line-by-Line: `headers`, `requests`, dan `BeautifulSoup4`

Berikut adalah cuplikan kode asli dari `recsys/pipeline_manager.py` baris 350–410:

```python
    import requests
    from bs4 import BeautifulSoup

    if not url.startswith("http://") and not url.startswith("https://"):
        url = "https://" + url

    all_cfg = get_all_kampus_config()
    domain = urlparse(url).netloc.replace("www.", "")
    if selected_domain and selected_domain in all_cfg:
        domain = selected_domain

    headers = {
        "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36",
        "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
        "Accept-Language": "id,en-US;q=0.9,en;q=0.8",
    }

    try:
        resp = requests.get(url, headers=headers, timeout=12)
        resp.raise_for_status()
        html = resp.text
    except Exception as e:
        raise RuntimeError(f"Gagal mengakses URL ({url}): {str(e)}")

    soup = BeautifulSoup(html, "html.parser")

    # Bersihkan skrip dan styling
    for tag in soup(["script", "style", "nav", "footer", "header", "noscript"]):
        tag.decompose()
```

##### A. Penjelasan Detail Dictionary `headers` (Baris 361–365 & 103–107)
Ketika browser (Chrome/Edge) membuka suatu website, browser selalu mengirimkan "kartu identitas" bernama **HTTP Request Headers**. Jika script Python memanggil `requests.get(url)` **tanpa** `headers`, identitas bawaannya adalah `python-requests/2.x`, sehingga banyak server kampus/Cloudflare langsung curiga sebagai bot dan memblokir akses dengan error **403 Forbidden**.

| Baris | Isi Kode | Penjelasan Sederhana & Teknis |
| :--- | :--- | :--- |
| 361 | `headers = { ... }` | Membuat **dictionary Python** (pasangan `key: value`) untuk menyamar sebagai browser manusia yang normal. |
| 362 | `"User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) ... Chrome/122.0.0.0 Safari/537.36"` | Memberi tahu server website bahwa pengakses adalah **browser Google Chrome versi 122 di Windows 10/11 64-bit** (bukan script bot). Catatan: kata `Mozilla/5.0`, `AppleWebKit/537.36`, `Safari/537.36` adalah format standar historis agar kompatibel dengan semua web server. |
| 363 | `"Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,...*/*;q=0.8"` | Memberi tahu server jenis dokumen yang diinginkan: prioritas utama halaman **HTML (`text/html`)**, dengan nilai bobot preferensi (`q=0.9`, `q=0.8`) jika server menawarkan format lain (`*/*`). *(Di `test_selector_fast` baris 105 nilainya sedikit lebih ringkas tanpa `image/avif,image/webp`.)* |
| 364 | `"Accept-Language": "id,en-US;q=0.9,en;q=0.8"` | Meminta server mengirim versi **Bahasa Indonesia (`id`)** terlebih dahulu jika website punya versi multi-bahasa; jika tidak ada, barulah Bahasa Inggris AS (`en-US`, prioritas `0.9`) atau Inggris umum (`en`, prioritas `0.8`). |

##### B. Penjelasan Library `requests` (Baris 350 & 367–372)
| Baris | Kode | Penjelasan |
| :--- | :--- | :--- |
| 350 | `import requests` | Mengimpor library **`requests`** (library HTTP client paling populer di Python untuk mengirim permintaan GET/POST ke internet). Diimpor di dalam fungsi agar cepat saat modul di-load. |
| 353–354 | `if not url.startswith("http://") ...` | Guard clause: jika admin mengetik `daftar.ubaya.ac.id` tanpa `https://`, otomatis ditambahkan `https://` di depannya. |
| 357–359 | `domain = urlparse(url).netloc.replace("www.", "")` | `urlparse(url).netloc` mengambil nama domain saja dari URL penuh (misal `https://www.petra.ac.id/beasiswa` -> `www.petra.ac.id`), lalu menghapus `www.` agar cocok dengan kunci di `KAMPUS_CONFIG`. |
| 368 | `resp = requests.get(url, headers=headers, timeout=12)` | Mengirim permintaan **HTTP GET** ke `url` dengan menyertakan `headers` dan batas waktu tunggu maksimal **12 detik** (`timeout=12`). Jika server kampus down/lambat > 12 detik, program berhenti menunggu agar aplikasi web tidak *hang*. |
| 369 | `resp.raise_for_status()` | Memeriksa kode status HTTP balasan server. Jika statusnya sukses (`200 OK`), lanjut. Jika error (`403 Forbidden`, `404 Not Found`, `500`), otomatis melempar *exception* `HTTPError` agar ditangkap blok `except`. *(Pada `test_selector_fast` baris 111 tidak memakai `raise_for_status()` karena kode statusnya `resp.status_code` ingin dilaporkan ke UI.)* |
| 370 | `html = resp.text` | Mengambil isi respon mentah dari server dalam bentuk **string HTML** utuh (`<!DOCTYPE html><html>...</html>`). |
| 371–372 | `except Exception as e: raise RuntimeError(...)` | Menangkap kegagalan koneksi/timeout/HTTP error dan mengubahnya menjadi pesan bahasa Indonesia yang jelas untuk ditampilkan di halaman Admin. |

##### C. Penjelasan Library `BeautifulSoup4` (`bs4`) (Baris 351, 374–434)
Setelah mendapatkan string HTML mentah (`html`), komputer melihatnya hanya sebagai teks panjang. Library **`BeautifulSoup4`** mengubah teks HTML itu menjadi struktur pohon objek yang mudah dicari.

```python
        if t_class:
            t_el = soup.find(t_tag, class_=lambda c: c and t_class in c)
        else:
            t_el = soup.find(t_tag) if t_tag else None

        if t_el:
            title = t_el.get_text(strip=True)

        if c_class:
            c_box = soup.find(c_tag, class_=lambda c: c and c_class in c)
        else:
            c_box = soup.find(c_tag) if c_tag else None

        if c_box:
            for el in c_box.find_all(['p', 'span', 'li', 'div', 'td']):
                txt = " ".join(el.get_text().split())
                if len(txt) > 5 and txt not in detail_lines:
                    detail_lines.append(txt)
```

| Baris | Kode | Penjelasan |
| :--- | :--- | :--- |
| 351 | `from bs4 import BeautifulSoup` | Mengimpor kelas `BeautifulSoup` dari package `beautifulsoup4` (`bs4`). |
| 374 | `soup = BeautifulSoup(html, "html.parser")` | Mem-parsing string `html` menjadi objek pohon DOM `soup` menggunakan parser HTML bawaan Python (`"html.parser"`). |
| 377–378 | `for tag in soup(["script", "style", "nav", "footer", "header", "noscript"]): tag.decompose()` | Mencari seluruh elemen pengganggu (kode JavaScript, CSS, menu navigasi, footer, header) lalu membuangnya permanen dari pohon DOM memakai `.decompose()`. Tanpa langkah ini, teks menu seperti `"Beranda Hubungi Kami Login"` ikut terekstrak ke dataset! |
| 385–390 | `conf = all_cfg[domain]` ... `t_tag, t_class, c_tag, c_class` | Mengambil konfigurasi tag & class CSS khusus untuk kampus tersebut dari `domainBeasiswa.py` / `custom_domains.json` (contoh UBAYA: `t_tag="h4"`, `t_class="text-gradient-magenta-orange-2"`). |
| 393 | `soup.find(t_tag, class_=lambda c: c and t_class in c)` | Mencari **1 elemen pertama** bertag `t_tag` yang daftar class CSS-nya (`c`) mengandung teks `t_class`. Penggunaan `lambda` (fungsi anonim 1 baris) membuat pencocokan fleksibel terhadap elemen yang punya banyak class sekaligus! *(Di `test_selector_fast` baris 125 ditambah `.lower()` agar tidak sensitif huruf besar/kecil.)* |
| 398 | `title = t_el.get_text(strip=True)` | Mengambil teks bersih di dalam tag judul (tanpa tag HTML seperti `<h4>` atau `<span>`) dan membuang spasi kosong di awal/akhir (`strip=True`). |
| 401–403 | `c_box = soup.find(c_tag, class_=...)` | Mencari kotak pembungkus (*container*) utama yang berisi deskripsi & syarat beasiswa. |
| 406 | `for el in c_box.find_all(['p', 'span', 'li', 'div', 'td']):` | Berbeda dengan `.find()` (ambil 1 saja), `.find_all([...])` mengambil **semua** elemen paragraf (`p`), daftar (`li`), teks (`span`), kotak (`div`), atau sel tabel (`td`) di dalam `c_box`. |
| 407 | `txt = " ".join(el.get_text().split())` | Trik Python rapi: `.split()` memecah teks berdasarkan spasi/enter/tab berlebih, lalu `" ".join(...)` menyatukannya kembali dengan tepat 1 spasi antar kata. |
| 408–409 | `if len(txt) > 5 and txt not in detail_lines:` | Mengabaikan teks terlalu pendek ($\le 5$ karakter) dan mencegah baris duplikat (karena `div` sering membungkus `p` di dalamnya). |
| 412–434 | Fallback `['h1', 'h2', 'h3', 'h4']` & `" \| ".join(detail_lines[:25])` | Jika selector spesifik kampus gagal menemukan judul/konten, sistem otomatis mencari heading `h1`–`h4` atau `<p>`/`<li>` di `<body>`, lalu menggabungkan maksimal 25 baris pertama dipisah tanda `" | "`. |

#### Contoh Perhitungan Manual Auto-Labeling (`tentukan_kategori_otomatis`, Baris 299–325)
Misal hasil scraping berbunyi:
- **Judul**: `"Beasiswa KIP Kuliah dan Bantuan UKT Mahasiswa"`
- **Detail**: `"Diperuntukkan bagi calon mahasiswa kurang mampu pemilik KIP atau SKTM dengan nilai rapor baik."`

Hitung skor kemunculan kata kunci:
- `keyword_ekonomi` yang muncul: `"kip"` (2x), `"kurang mampu"` (1x), `"sktm"` (1x), `"kip kuliah"` (1x) -> **`skor_ekonomi = 5`** (tergantung daftar frasa pada baris 302–307).
- `keyword_prestasi` yang muncul: `"nilai rapor"` (1x) -> **`skor_prestasi = 1`**.
- Aturan kode (baris 317): `if skor_ekonomi > 0 and skor_ekonomi >= skor_prestasi:` -> karena $5 \ge 1$, kategori otomatis ditetapkan **`"Beasiswa Ekonomi"`**.

---

### Langkah 1.2 — Preprocessing Teks (`clean_text` & Tokenisasi Kata)

**Lokasi Kode:** `recsys/main.py` (baris 69–81) & `recsys/pipeline_manager.py` (baris 286–297)

```python
def clean_text(text: str) -> str:
    if not isinstance(text, str):
        return ""
    # 1. Cleaning Data / Noise Removal
    text = re.sub(r'http\S+|www\S+|https\S+', '', text, flags=re.MULTILINE)
    text = re.sub(r'[^a-zA-Z0-9\s]', ' ', text)
    text = re.sub(r'\s+', ' ', text).strip()

    # 2. Case Folding
    text = text.lower()

    return text
```

#### Bedah Kode Line-by-Line (`re` RegEx Python)
| Baris | Kode | Penjelasan |
| :--- | :--- | :--- |
| 71–72 | `if not isinstance(text, str): return ""` | Mengecek tipe data: jika `text` ternyata `None`/`NaN`/angka, langsung kembalikan string kosong `""` agar `re.sub` tidak error. |
| 74 | `re.sub(r'http\S+\|www\S+\|https\S+', '', text, flags=re.MULTILINE)` | `re.sub(pola, pengganti, teks)` dari modul bawaan **`re`** mengganti setiap URL (`http...` atau `www...` sampai bertemu spasi `\S+`) menjadi string kosong `''`. `flags=re.MULTILINE` memastikan pengecekan bekerja di setiap baris teks. |
| 75 | `re.sub(r'[^a-zA-Z0-9\s]', ' ', text)` | Simbol `^` di dalam `[...]` berarti **kecuali**. Artinya: ganti semua karakter **selain** huruf (`a-z`, `A-Z`), angka (`0-9`), dan spasi/enter (`\s`) menjadi 1 spasi `' '`. Tanda baca seperti `!`, `.`, `,`, `(`, `)` ikut terhapus. |
| 76 | `re.sub(r'\s+', ' ', text).strip()` | `\s+` berarti 1 atau lebih spasi/tab/enter berurutan -> diringkas menjadi tepat 1 spasi `' '`, lalu `.strip()` membuang spasi di ujung kiri dan kanan. |
| 79 | `text = text.lower()` | *Case folding*: mengubah seluruh huruf kapital menjadi huruf kecil agar `"ITS"` dan `"its"` dianggap token yang sama. |

#### Simulasi Manual Baris demi Baris
Misalkan teks gabungan awal:
`"Beasiswa Prestasi ITS! IPK >= 3.50, info: https://its.ac.id/beasiswa (S1)."`

| Tahap | Operasi RegEx / Python | Hasil Teks |
| :--- | :--- | :--- |
| Awal | Input mentah | `"Beasiswa Prestasi ITS! IPK >= 3.50, info: https://its.ac.id/beasiswa (S1)."` |
| 1. Hapus URL | `re.sub(r'http\S+\|www\S+\|https\S+', '', text)` | `"Beasiswa Prestasi ITS! IPK >= 3.50, info:  (S1)."` |
| 2. Hapus Simbol (Angka Disimpan!) | `re.sub(r'[^a-zA-Z0-9\s]', ' ', text)` | `"Beasiswa Prestasi ITS  IPK    3 50  info    S1  "` |
| 3. Rapikan Spasi | `re.sub(r'\s+', ' ', text).strip()` | `"Beasiswa Prestasi ITS IPK 3 50 info S1"` |
| 4. Case Folding | `text.lower()` | `"beasiswa prestasi its ipk 3 50 info s1"` |
| 5. Token Kata CSV | `text_clean.split()` | `['beasiswa', 'prestasi', 'its', 'ipk', '3', '50', 'info', 's1']` |

> **Mengapa angka (`0-9`) sengaja tidak dihapus?** Karena dalam kriteria beasiswa, angka seperti `s1`, `3 50` (IPK), atau semester sangat penting maknanya.

---

### Langkah 1.3 — Tokenisasi WordPiece oleh `AutoTokenizer` (`transformers`)

**Lokasi Kode:** `recsys/main.py` (baris 132–138) & `fineTuneBeasiswa.py` (baris 50–56)

Saat memanggil `tokenizer(cleaned, truncation=True, max_length=512, padding=True, return_tensors="pt")`, library `transformers` melakukan 4 hal:
1. Memecah kalimat menjadi potongan kata (**WordPiece subword**). Kata umum tetap utuh (`"beasiswa"`), kata jarang bisa dipecah (`"terpersonalisasi"` -> `"ter"`, `"##personal"`, `"##isasi"`).
2. Menambahkan token khusus **`[CLS]`** di posisi index `0` (sebagai wadah ringkasan makna seluruh kalimat) dan **`[SEP]`** di akhir kalimat.
3. Mengubah tiap token menjadi angka ID kamus (*vocabulary*, misal `[2, 4512, 1890, ..., 3]`) -> **`input_ids`**.
4. Membuat **`attention_mask`**: bernilai `1` untuk token asli dan `0` untuk token pengisi `[PAD]` (jika jumlah token < panjang terpanjang batch, atau dipotong jika > 512 token).

---

### Langkah 1.4 — Fine-Tuning Model IndoBERT (`transformers` + `torch`)

**Lokasi Kode:** `recsys/scriptBeasiswa/fineTuneBeasiswa.py` (baris 71–239) & `recsys/pipeline_manager.py` (baris 847–971)

#### Bedah Kode Line-by-Line Proses Training (`recsys/pipeline_manager.py`, Baris 847–971)
| Baris | Kode | Penjelasan |
| :--- | :--- | :--- |
| 847–853 | `train_test_split(..., test_size=0.2, random_state=42, stratify=df['label'])` | Fungsi **`scikit-learn`** untuk membagi dataset 80% latih : 20% validasi. `stratify=df['label']` menjaga rasio Prestasi vs Ekonomi tetap seimbang di kedua bagian; `random_state=42` agar pembagian selalu konsisten (*reproducible*). |
| 861–868 | `AutoModelForSequenceClassification.from_pretrained(..., num_labels=2, ...).to(device)` | Fungsi **`transformers`** untuk memuat bobot IndoBERT beserta *Classification Head* (2 kelas output), lalu memindahkannya ke GPU (`cuda`) atau `cpu`. |
| 873–878 | `DataLoader(..., batch_size=4, shuffle=True, collate_fn=collate_fn)` | Kelas **`torch.utils.data`** yang memecah data latih menjadi *micro-batch* isi 4 teks. `shuffle=True` mengacak urutan data tiap epoch; `collate_fn` melakukan *dynamic padding* sesuai teks terpanjang di batch itu saja agar hemat RAM. |
| 887 | `optimizer = AdamW(model.parameters(), lr=2e-5, weight_decay=0.01)` | Optimizer **`torch.optim.AdamW`** untuk memperbarui bobot model dengan *learning rate* `2e-5` dan penalti *weight decay* `0.01`. |
| 905–909 | `outputs = model(input_ids=..., attention_mask=..., labels=...)` | *Forward pass*: IndoBERT menghitung prediksi logits sekaligus **Cross-Entropy Loss** (`outputs.loss`) karena `labels` ikut dikirim. |
| 912–915 | `(outputs.loss / grad_accum_steps).backward()` ... `optimizer.step()` | *Backward pass*: membagi loss dengan `2` (`grad_accum_steps`), menghitung gradien, lalu memanggil `optimizer.step()` tiap 2 batch (setara effective `batch_size = 8`) dan mereset gradien (`optimizer.zero_grad()`). |
| 936–947 | `if avg_val_loss < best_val_loss: ... copy.deepcopy(model.state_dict())` | *Early Stopping*: menyalin bobot terbaik ke memori tiap kali `val_loss` turun; jika `patience_counter >= 5`, loop berhenti (`break`). |
| 970–971 | `model.save_pretrained(MODEL_DIR)` & `tokenizer.save_pretrained(MODEL_DIR)` | Menyimpan bobot terbaik (`model.safetensors`, `config.json`) dan tokenizer kembali ke `recsys/models/indobert_base_48_combination`. |

IndoBERT (`indobenchmark/indobert-base-p1`) memiliki **12 lapisan Transformer Encoder**, ukuran vektor tersembunyi $d_{\text{model}} = 768$, dan **12 Attention Heads** ($d_k = 768 / 12 = 64$). Agar Anda dapat menghitung di kertas saat ditanya dosen, berikut simulasi **skala mini** menggunakan rumus matematika yang **identik** dengan yang dijalankan PyTorch:

#### A. Mekanisme Self-Attention (Inti dari Transformer Encoder)
Rumus resmi Attention:
$$\text{Attention}(Q, K, V) = \text{softmax}\left(\frac{Q K^T}{\sqrt{d_k}}\right) V$$

**Contoh Hitungan Tangan Mini ($d_k = 2$, 2 token: `t1 = [CLS]`, `t2 = prestasi`)**:
Misalkan setelah dikalikan matriks bobot $W_Q, W_K, W_V$, didapat vektor 2 dimensi:
- Query: $q_1 = [1, 0]$, $q_2 = [0, 1]$
- Key: $k_1 = [1, 1]$, $k_2 = [2, 0]$
- Value: $v_1 = [1, 2]$, $v_2 = [3, 1]$

Untuk token `t1` (`[CLS]`) memperhatikan `t1` dan `t2`:
1. **Dot product skor mentah ($Q K^T$)**:
   - Skor `t1 -> t1`: $q_1 \cdot k_1 = (1)(1) + (0)(1) = 1$
   - Skor `t1 -> t2`: $q_1 \cdot k_2 = (1)(2) + (0)(0) = 2$
2. **Skalakan dengan $\sqrt{d_k} = \sqrt{2} \approx 1.414$**:
   - $s_1 = \frac{1}{1.414} \approx 0.707$, $s_2 = \frac{2}{1.414} \approx 1.414$
3. **Softmax menjadi bobot probabilitas atensi**:
   - $e^{0.707} \approx 2.028$, $e^{1.414} \approx 4.112$, jumlah $= 6.140$
   - $\alpha_{11} = \frac{2.028}{6.140} \approx 0.330$ (33%), $\alpha_{12} = \frac{4.112}{6.140} \approx 0.670$ (67%)
4. **Keluaran vektor baru `t1` (kombinasi terbobot dari Value $V$)**:
   - $z_1 = 0.330 \cdot [1, 2] + 0.670 \cdot [3, 1] = [0.330 + 2.010,\; 0.660 + 0.670] = [2.340,\; 1.330]$

Proses ini diulang oleh **12 head × 12 lapisan encoder**, diikuti **Add & LayerNorm** dan **Feed-Forward Network**, hingga akhirnya token posisi `0` (`[CLS]`) di lapisan ke-12 membawa vektor 768 angka yang merangkum konteks seluruh kalimat!

#### B. Classification Head, Softmax, dan Cross-Entropy Loss saat Fine-Tuning
Saat *fine-tuning* (`AutoModelForSequenceClassification` dengan `num_labels=2`), vektor `[CLS]` berdimensi 768 ($h$) masuk ke lapisan linear (classifier head) untuk menghasilkan 2 angka skor mentah (*logits*):
$$z = W \cdot h + b = [z_0, z_1]$$
di mana indeks `0 = Beasiswa Prestasi` dan indeks `1 = Beasiswa Ekonomi` (`LABEL_MAP` di `pipeline_manager.py` baris 282).

**Contoh Hitungan Manual**:
Misal untuk 1 teks beasiswa berlabel asli **`0` (Beasiswa Prestasi)**, model menghasilkan logits: $z = [2.1,\; 0.4]$.
1. **Hitung Probabilitas Softmax** (`torch.softmax(outputs.logits, dim=1)`):
   $$P(\text{Prestasi}) = \frac{e^{2.1}}{e^{2.1} + e^{0.4}} = \frac{8.166}{8.166 + 1.492} = \frac{8.166}{9.658} \approx 0.8455 \;(84.55\%)$$
   $$P(\text{Ekonomi}) = \frac{1.492}{9.658} \approx 0.1545 \;(15.45\%)$$
2. **Hitung Cross-Entropy Loss** (`outputs.loss`):
   $$\mathcal{L} = -\sum_{c \in \{0,1\}} y_c \ln(P_c) = -\ln(0.8455) \approx 0.1678$$
   *(Jika tebakan model meleset jauh, misalnya $P(\text{Prestasi}) = 0.10$, maka $\mathcal{L} = -\ln(0.10) = 2.3026$ — hukumannya jauh lebih besar!)*

#### C. Backpropagation, Gradient Accumulation, AdamW, dan Early Stopping
1. **`loss.backward()`**: PyTorch menghitung turunan parsial (gradien $g = \frac{\partial \mathcal{L}}{\partial w}$) untuk setiap bobot model. Di `pipeline_manager.py` baris 912, loss dibagi `grad_accum_steps = 2` (`(outputs.loss / 2).backward()`) dengan `batch_size = 4`, sehingga gradien dari 2 micro-batch dijumlahkan menjadi **effective batch size = 8** sebelum memanggil `optimizer.step()`.
2. **`AdamW` Optimizer**: Memperbarui setiap bobot memakai adaptive learning rate ($\eta = 5\times 10^{-5}$ saat GridSearch terbaik di `fineTuneBeasiswa.py`, atau $\eta = 2\times 10^{-5}$ saat retrain di `pipeline_manager.py`) ditambah *decoupled weight decay* ($\lambda w$):
   $$w_{t+1} = w_t - \eta \left( \frac{\hat{m}_t}{\sqrt{\hat{v}_t} + \epsilon} + \lambda w_t \right)$$
   - **Contoh sederhana (SGD/Adam step)**: Jika bobot $w_t = 0.5000$, gradien efektif arah turun bernilai $-0.40$, $\eta = 0.00005$, dan weight decay $\lambda = 0.001$: bobot digeser sedikit ke arah yang menurunkan loss ($\approx 0.5000 + \text{langkah kecil}$).
3. **Early Stopping (`patience = 5`)**: Setiap akhir epoch, `val_loss` dihitung pada 20% data validasi. Pada eksperimen Laporan TA Bab 6.2.2:
   - `val_loss` terendah tercapai di **Epoch 4** (`train_loss = 0.2597`, `val_loss = 0.3199`), bobot disimpan (`copy.deepcopy(model.state_dict())`).
   - Epoch 5, 6, 7, 8, 9 mengalami `val_loss >= 0.3199` (5 kali berturut-turut tidak membaik -> `patience_counter == 5` -> `break`).
   - Bobot dikembalikan ke **Epoch 4** (`model.load_state_dict(best_model_weights)`), lalu disimpan dengan `model.save_pretrained(MODEL_DIR)`.

---

### Langkah 1.5 — Ekstraksi Fitur `[CLS]` 768-D & Normalisasi L2

**Lokasi Kode:** `recsys/main.py` (baris 126–149) & `recsys/pipeline_manager.py` (baris 570–588)

```python
    def extract_cls_embedding(self, text: str) -> np.ndarray:
        cleaned = clean_text(text)
        if not cleaned:
            return np.zeros((768,), dtype=np.float32)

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

        return cls_repr
```

#### Bedah Kode Line-by-Line (`transformers`, `torch`, `numpy`)
| Baris | Kode | Penjelasan |
| :--- | :--- | :--- |
| 129–130 | `return np.zeros((768,), dtype=np.float32)` | Jika teks kosong setelah dibersihkan, kembalikan vektor berisi 768 angka nol (`float32`) agar dimensi matriks tidak rusak. |
| 132–138 | `self.tokenizer(cleaned, return_tensors="pt", truncation=True, max_length=512, padding=True)` | Mengubah teks menjadi tensor PyTorch (`"pt"`): memotong teks jika > 512 token (`truncation=True`) dan menambah `[PAD]` jika perlu. Menghasilkan `input_ids` dan `attention_mask`. |
| 139 | `{k: v.to(self.device) for k, v in inputs.items()}` | Memindahkan tensor input ke perangkat yang dipakai model (`cuda` GPU atau `cpu`). |
| 141–142 | `with torch.no_grad(): outputs = self.base_model(**inputs)` | `torch.no_grad()` mematikan pelacakan gradien (hemat memori & cepat karena bukan fase training). `**inputs` membongkar dictionary `input_ids=...`, `attention_mask=...` ke encoder IndoBERT (`base_model`). |
| 144 | `outputs.last_hidden_state[:, 0, :].squeeze(0).cpu().numpy()` | `last_hidden_state` berbentuk `(1, N_token, 768)`. `[:, 0, :]` mengambil **token index 0 (`[CLS]`)** -> `(1, 768)`; `.squeeze(0)` membuang dimensi batch 1 -> `(768,)`; `.cpu().numpy()` memindahkan dari PyTorch Tensor ke array **NumPy** agar bisa dihitung `scikit-learn`. |
| 145–147 | `norm = np.linalg.norm(cls_repr)` ... `cls_repr / norm` | Menghitung panjang Euclidean vector ($\|v\|_2$) dan membaginya sehingga panjang vektor tepat `1.0` (Normalisasi L2). |

#### Mengapa `[CLS]` dan Mengapa Encoder Dasarnya (`clf_model.bert`)?
- `clf_model.bert` menghasilkan matriks berukuran `(1, jumlah_token, 768)`.
- `[:, 0, :]` mengambil **baris ke-0** (token `[CLS]`) berukuran `(768,)` — bukan output 2 kelas klasifikasi — karena 768 angka tersebut menyimpan profil semantik teks secara utuh.

#### Perhitungan Manual Normalisasi L2
Rumus panjang vektor (*L2-norm* / Euclidean norm):
$$\|v\|_2 = \sqrt{v_0^2 + v_1^2 + \dots + v_{767}^2}, \qquad \hat{v} = \frac{v}{\|v\|_2}$$

**Contoh Hitungan Tangan (Ilustrasi 4 Dimensi)**:
Misal vektor `[CLS]` sebelum normalisasi adalah $v = [3,\; -4,\; 0,\; 0]$:
1. Hitung kuadrat tiap elemen dan jumlahkan: $3^2 + (-4)^2 + 0^2 + 0^2 = 9 + 16 = 25$.
2. Akar kuadratkan: $\|v\|_2 = \sqrt{25} = 5$.
3. Bagi setiap elemen dengan $5$:
   $$\hat{v} = \left[\frac{3}{5},\; \frac{-4}{5},\; 0,\; 0\right] = [0.6,\; -0.8,\; 0,\; 0]$$
4. **Bukti**: Panjang vektor baru $\|\hat{v}\|_2 = \sqrt{0.6^2 + (-0.8)^2} = \sqrt{0.36 + 0.64} = \sqrt{1} = 1.0$.

> **Manfaat**: Setelah seluruh vektor beasiswa dinormalisasi L2 dan disimpan ke `matriks_vektor_beasiswa.npy` (ukuran `561 × 768`) dan `data_beasiswa_indobert_embedded.csv`, panjang semua vektor tepat `1.0`.

---

## BAGIAN 2 — SISI USER / SISWA (Jawaban Kuesioner -> Narasi -> Embedding -> Cosine Similarity -> Ranking)

### Langkah 2.1 — Input Jawaban User & Penggabungan Narasi (`text_profile_combined`)

**Lokasi Kode:** `web/app/Http/Controllers/QuestionnaireController.php` (baris 135–184)

Misalkan siswa **Budi** mengisi 6 langkah kuesioner (`/kuisioner`):
- `tanggal_lahir`: `2008-05-12`
- `kota_asal`: `Surabaya`
- `asal_pendidikan`: `SMAN 5 Surabaya`
- `kota_tujuan_studi`: `Surabaya`
- `kampus_tujuan`: `Institut Teknologi Sepuluh Nopember (ITS)` *(wajib diisi)*
- `ada_keluarga_di_tujuan`: `ya`
- `peminatan`: `Teknik Informatika`
- `kekurangan_ekonomi`: `tidak`
- `prestasi_diraih`: `Juara 1 Olimpiade Komputer Nasional`
- `pengalaman_organisasi`: `Ketua Klub Robotika SMA`

Laravel menggabungkannya dengan `implode(' ', $narrative)` (baris 140–168) menjadi string **`text_profile_combined`**:
> *"Kota asal kelahiran atau domisili: Surabaya. Pendidikan saat ini: siswa SMA/SMK sederajat asal sekolah SMAN 5 Surabaya (calon mahasiswa S1). Rencana studi lanjut S1 menuju kota: Surabaya, perguruan tinggi tujuan: Institut Teknologi Sepuluh Nopember (ITS). Keberadaan keluarga di wilayah tujuan: Ada keluarga di daerah tujuan. Bidang minat dan program studi S1: Teknik Informatika. Kondisi ekonomi: Mampu / mandiri secara finansial. Prestasi yang pernah diraih: Juara 1 Olimpiade Komputer Nasional. Pengalaman organisasi: Ketua Klub Robotika SMA."*

---

### Langkah 2.2 — Hard Pre-Filtering di Laravel (Sebelum Dikirim ke AI)

**Lokasi Kode:** `web/app/Services/RecommendationService.php` (baris 260–346)

Misal di database ada 5 beasiswa aktif, inilah hasil penyaringan untuk **Budi**:

| Kandidat Beasiswa | Hasil Filter (`filterCandidateScholarships`) | Aturan yang Memutuskan |
| :--- | :--- | :--- |
| **B1**: *Beasiswa Magister S2 Informatika* | **GUGUR** (`false`) | Aturan 1 (`isPostgraduateOnlyScholarship`): khusus S2 tanpa menyebut S1/SMA |
| **B2**: *Beasiswa Pemkab Bogor* | **GUGUR** (`false`) | Aturan 2 (`isForeignPemdaScholarship`): bukan Surabaya (`kota_asal` / `kota_tujuan`) |
| **B3**: *Beasiswa Internal UI Jakarta* | **GUGUR** (`false`) | Aturan 3 (`isForeignCampusScholarship`): domain `.ac.id`/alias UI bukan ITS |
| **B4**: *Beasiswa Bantuan SKTM Dhuafa* | **GUGUR** (`false`) | Aturan 5: Budi `kekurangan_ekonomi = 'tidak'`, beasiswa SKTM non-prestasi dibuang |
| **B5**: *Beasiswa Prestasi Unggul ITS* | **LOLOS** (`true`) | Dikirim ke FastAPI `POST /recommend` |

---

### Langkah 2.3 — Preprocessing, Embedding User, & Perhitungan Cosine Similarity

**Lokasi Kode:** `recsys/main.py` (`recommend()`, baris 213–251)

```python
    user_vector = model_manager.extract_cls_embedding(data.profile_text).reshape(1, -1)

    scholarship_texts = [
        s.text_kriteria if s.text_kriteria and s.text_kriteria.strip() else s.title
        for s in data.scholarships
    ]
    scholarship_vectors = model_manager.extract_batch_embeddings(scholarship_texts)

    sim_scores = cosine_similarity(user_vector, scholarship_vectors).flatten()

    raw_results = []
    for idx, s in enumerate(data.scholarships):
        raw_sim = float(sim_scores[idx])
        clipped_sim = max(0.0, min(1.0, raw_sim))
        percentage = round(clipped_sim * 100, 2)

        raw_results.append({
            "scholarship_id": s.id,
            "score": percentage
        })

    raw_results.sort(key=lambda x: x["score"], reverse=True)
```

#### Bedah Kode Line-by-Line (`numpy` & `scikit-learn`)
| Baris | Kode | Penjelasan |
| :--- | :--- | :--- |
| 221 | `.extract_cls_embedding(data.profile_text).reshape(1, -1)` | Mengubah vektor 1D `(768,)` menjadi matriks 2D `(1, 768)` karena fungsi `cosine_similarity()` dari `scikit-learn` mewajibkan input array 2D. |
| 223–227 | `extract_batch_embeddings(scholarship_texts)` | Mengambil `text_kriteria` tiap kandidat beasiswa (fallback ke `s.title` jika kosong), lalu mengekstrak matriks vektor `(N, 768)` dalam batch berukuran `16` (`batch_size=16`). |
| 229 | `cosine_similarity(user_vector, scholarship_vectors).flatten()` | Menghitung kemiripan `(1, 768)` vs `(N, 768)` menghasilkan matriks `(1, N)`, lalu `.flatten()` meratakannya menjadi array 1D berisi `N` skor kemiripan. |
| 233–235 | `clipped_sim = max(0.0, min(1.0, raw_sim))` -> `round(clipped_sim * 100, 2)` | Mengubah `np.float32` ke `float` Python, membatasi nilainya di rentang `[0.0, 1.0]` (agar nilai negatif tipis akibat sudut > 90° menjadi `0.0`), lalu mengalikannya `100` dengan 2 angka desimal. |
| 242 | `raw_results.sort(key=lambda x: x["score"], reverse=True)` | Mengurutkan kandidat dari skor persentase tertinggi ke terendah sebelum dikembalikan ke Laravel sebagai JSON. |

1. `profile_text` milik Budi melewati `clean_text()` -> `tokenizer` (max 512) -> `indobert_base_48_combination` -> token `[CLS]` 768-D -> Normalisasi L2 menjadi **`user_vector`** berukuran `(1, 768)`.
2. Teks kandidat beasiswa yang lolos filter diproses dalam batch (`batch_size=16`) menjadi **`scholarship_vectors`** berukuran `(N, 768)` yang juga sudah dinormalisasi L2.
3. Library `scikit-learn` menjalankan `cosine_similarity(user_vector, scholarship_vectors)`:

$$\text{Cosine Similarity}(\vec{x}, \vec{y}) = \frac{\sum_{i=0}^{767} x_i y_i}{\sqrt{\sum_{i=0}^{767} x_i^2} \cdot \sqrt{\sum_{i=0}^{767} y_i^2}}$$

> **Trik Matematika Penting (Untuk Dijelaskan ke Dosen!)**: Karena `user_vector` ($\hat{x}$) dan `scholarship_vectors` ($\hat{y}$) **sudah dinormalisasi L2** di `extract_cls_embedding()`, maka $\|\hat{x}\|_2 = 1$ dan $\|\hat{y}\|_2 = 1$, sehingga penyebutnya $= 1 \times 1 = 1$. Oleh karena itu, Cosine Similarity nilainya **sama persis dengan Dot Product** dari kedua vektor yang sudah dinormalisasi!

#### A. Contoh Hitungan Kalkulator 4-Dimensi (Ilustrasi Demo Sidang)
Misalkan vektor `[CLS]` mentah (sebelum L2-norm) dari user dan 1 beasiswa disederhanakan menjadi 4 dimensi:
- User $\vec{x} = [2,\; 1,\; 0,\; 2]$
- Beasiswa $\vec{y} = [1,\; 2,\; 1,\; 2]$

**Cara 1 (Rumus Umum Penuh):**
1. **Dot Product**:
   $$\vec{x} \cdot \vec{y} = (2 \times 1) + (1 \times 2) + (0 \times 1) + (2 \times 2) = 2 + 2 + 0 + 4 = 8$$
2. **Panjang Vektor User ($\|x\|$)**:
   $$\|x\| = \sqrt{2^2 + 1^2 + 0^2 + 2^2} = \sqrt{4 + 1 + 0 + 4} = \sqrt{9} = 3$$
3. **Panjang Vektor Beasiswa ($\|y\|$)**:
   $$\|y\| = \sqrt{1^2 + 2^2 + 1^2 + 2^2} = \sqrt{1 + 4 + 1 + 4} = \sqrt{10} \approx 3.1623$$
4. **Cosine Similarity**:
   $$\cos(\theta) = \frac{8}{3 \times 3.1623} = \frac{8}{9.4868} \approx 0.8433$$
5. **Konversi Persentase di `recsys/main.py` (baris 234–235)**:
   $$\text{score} = \text{round}(\max(0.0, \min(1.0, 0.8433)) \times 100, 2) = \mathbf{84.33\%}$$

**Cara 2 (Membuktikan Hasil Sama Setelah Normalisasi L2 di `extract_cls_embedding`):**
- $\hat{x} = \vec{x}/3 = [0.6667,\; 0.3333,\; 0,\; 0.6667]$
- $\hat{y} = \vec{y}/3.1623 = [0.3162,\; 0.6325,\; 0.3162,\; 0.6325]$
- $\hat{x} \cdot \hat{y} = (0.6667 \times 0.3162) + (0.3333 \times 0.6325) + 0 + (0.6667 \times 0.6325) = 0.2108 + 0.2108 + 0.4217 = \mathbf{0.8433}$ -> **Identik!**

#### B. Angka Nyata 768-D dari Laporan TA (Bab 2 Tabel 2.3 & Persamaan 2.1)
Pada data nyata 768 dimensi di Laporan TA untuk siswa **Budi Darmawan**:
- Vektor profil $x$: `[-0.235269, 2.714968, 0.167211, 1.908485, 1.196799, ..., x[767]]`
- Vektor beasiswa $y$: `[-0.159286, 1.587311, 0.204622, 1.697060, 1.935091, ..., y[767]]`
- **Dot Product 768 elemen**:
  $$(-0.235269 \times -0.159286) + (2.714969 \times 1.587311) + \dots = 0.037475 + 4.309501 + \dots = \mathbf{639.656372}$$
- Setelah dibagi $\|x\| \cdot \|y\|$, diperoleh skor Cosine Similarity:
  - vs *Beasiswa Prestasi Unggul*: **`0.825433`** (`82.54%`)
  - vs *Beasiswa Ekonomi (KIP)*: **`0.811080`** (`81.11%`)
  - Karena $0.825433 > 0.811080$, sistem menempatkan **Beasiswa Prestasi Unggul** di peringkat lebih atas!

---

### Langkah 2.4 — Multi-Factor Boost/Penalty, Post-Filtering, & Ranking Akhir

**Lokasi Kode:** `web/app/Services/RecommendationService.php` (baris 153–254 & 351–459)

Setelah FastAPI mengembalikan `base_score`, Laravel menghitung `final_score` untuk **Budi** (kampus tujuan **ITS**, peminatan **Teknik Informatika**, asal **Surabaya**, mampu, punya **prestasi**):

| Kandidat Lolos Pre-Filter | `base_score` (IndoBERT) | Rincian Boost & Penalty (`evaluateScholarshipCriteria`) | `final_score` `clamp(45.0, 99.5)` | Lolos `>= 60%`? |
| :--- | :--- | :--- | :--- | :--- |
| **K1: Beasiswa Prestasi Unggul ITS** | **`82.5%`** | `+25.0` (Kampus ITS) + `18.0` (Informatika) + `15.0` (Prestasi & Pengembangan Diri) + `4.0` (S1) = `+62.0` | `min(99.5, 82.5 + 62.0) =` **`99.5%`** | **Ya** |
| **K2: Beasiswa Pemkot Surabaya** | **`78.2%`** | `+24.0` (Pemda Surabaya) + `15.0` (Prestasi) + `4.0` (S1) = `+43.0` | `min(99.5, 78.2 + 43.0) =` **`99.5%`** | **Ya** |
| **K3: Beasiswa Umum Nasional (Non-IT)** | **`52.0%`** | `+4.0` (S1) = `+4.0` | `52.0 + 4.0 =` **`56.0%`** | **Tidak** (`< 60%`, dibuang!) |

#### Aturan Pengurutan & Penyimpanan Akhir (Baris 210–252)
1. **Post-Filtering**: `K3` gugur karena `final_score (56.0%) < MIN_SCORE_THRESHOLD (60.0%)`.
2. **Pengurutan Final (Baris 210–218)**: Kandidat yang lolos diurutkan berdasarkan **`base_score` tertinggi**:
   - **Rank 1**: **K1** (`base_score = 82.5%`), disimpan ke tabel `rekomendasi` dengan `similarity_score = 82.5`, `ranking = 1`, `match_reasons = ["Sesuai Kampus Tujuan (INSTITUT TEKNOLOGI SEPULUH NOPEMBER (ITS))", "Sesuai Peminatan (Teknik Informatika)", "Beasiswa Prestasi & Pengembangan Diri"]`.
   - **Rank 2**: **K2** (`base_score = 78.2%`), disimpan dengan `similarity_score = 78.2`, `ranking = 2`, `match_reasons = ["Beasiswa Pemda Surabaya", "Beasiswa Prestasi & Pengembangan Diri"]`.
3. **Batas Akhir**: Maksimal `MAX_SAME_SCORE = 2` beasiswa dengan nilai `base_score` persis sama, maksimal `MAX_RECOMMENDATIONS = 20` baris, setelah menghapus rekomendasi sesi lama user (`Rekomendasi::where('users_id', $user->idusers)->delete()`).

---

## BAGIAN 3 — Perhitungan Manual Evaluasi Model & Rekomendasi (Laporan TA Bab 6.2.2)

Saat sidang, dosen sering meminta pembuktian rumus **Precision, Recall, F1-Score, Top-1 Accuracy, dan Hit Rate @ Top-3** dari Confusion Matrix nyata Anda (`100` profil siswa uji):

- Diketahui dari Laporan TA Bab 6.2.2 (Gambar 6.33–6.34):
  - Aktual `Beasiswa Prestasi` (50 siswa): **50** diprediksi benar (`TP = 50`), **0** salah (`FN = 0`).
  - Aktual `Beasiswa Ekonomi` (50 siswa): **41** diprediksi benar (`TN = 41`), **9** terprediksi `Prestasi` (`FP = 9`).

1. **Top-1 Accuracy**:
   $$\text{Accuracy} = \frac{TP + TN}{TP + TN + FP + FN} = \frac{50 + 41}{100} = \frac{91}{100} = \mathbf{91.00\%}$$
2. **Untuk Kelas `Beasiswa Prestasi`**:
   - $\text{Precision}_{\text{Prestasi}} = \frac{50}{50 + 9} = \frac{50}{59} \approx \mathbf{0.8475 \;(84.75\%)}$
   - $\text{Recall}_{\text{Prestasi}} = \frac{50}{50 + 0} = \mathbf{1.0000 \;(100.00\%)}$
   - $\text{F1}_{\text{Prestasi}} = \frac{2 \times 0.8475 \times 1.0000}{0.8475 + 1.0000} \approx \mathbf{0.9174 \;(91.74\%)}$
3. **Untuk Kelas `Beasiswa Ekonomi`**:
   - $\text{Precision}_{\text{Ekonomi}} = \frac{41}{41 + 0} = \mathbf{1.0000 \;(100.00\%)}$
   - $\text{Recall}_{\text{Ekonomi}} = \frac{41}{41 + 9} = \frac{41}{50} = \mathbf{0.8200 \;(82.00\%)}$
   - $\text{F1}_{\text{Ekonomi}} = \frac{2 \times 1.0000 \times 0.8200}{1.0000 + 0.8200} \approx \mathbf{0.9011 \;(90.11\%)}$
4. **Macro Average F1-Score**:
   $$\text{Macro F1} = \frac{0.9174 + 0.9011}{2} \approx \mathbf{0.9093 \;(90.93\%)}$$
5. **Hit Rate @ Top-3** (`recsys/cosineSimilarity.py` baris 101–103 & 139):
   - Sebanyak **94 dari 100 siswa** memiliki kategori *ground truth* di dalam 3 rekomendasi teratasnya:
   $$\text{Hit Rate @ Top-3} = \frac{94}{100} \times 100\% = \mathbf{94.00\%}$$

---

## BAGIAN 4 — Contekan Ringkas: Library vs Rumus di Balik Layar

| Tahap | Library & Fungsi di Source Code | Perhitungan yang Dijalankan di Balik Layar |
| :--- | :--- | :--- |
| Scraping HTML | `requests.get()` + `BeautifulSoup.find()` | HTTP GET + Parsing pohon DOM HTML berdasarkan tag & class CSS |
| Preprocessing | `re.sub()`, `.strip()`, `.lower()` | Hapus URL, hapus non-alfanumerik (simpan angka), rapikan spasi, lowercase |
| Tokenisasi | `AutoTokenizer.from_pretrained()` | Pecah kata WordPiece + tambah `[CLS]` & `[SEP]` + `input_ids` + `attention_mask` (max 512) |
| Fine-Tuning | `AutoModelForSequenceClassification` + `AdamW` | 12 layer Self-Attention ($\text{softmax}(QK^T/\sqrt{d_k})V$) + Linear Head + Cross-Entropy Loss + AdamW + Early Stopping |
| Ekstraksi Fitur | `base_model(**inputs).last_hidden_state[:, 0, :]` + `np.linalg.norm()` | Ambil vektor `[CLS]` 768-D lalu normalisasi L2 ($\hat{v} = v / \|v\|_2$) |
| Similarity | `sklearn.metrics.pairwise.cosine_similarity()` | $\frac{\vec{x} \cdot \vec{y}}{\|\vec{x}\|\|\vec{y}\|}$ (setara dot product $\hat{x} \cdot \hat{y}$ karena sudah L2-norm), lalu skala `0–100%` |
| Evaluasi | `accuracy_score`, `f1_score`, `confusion_matrix`, `classification_report` | Hitung TP/FP/TN/FN -> Accuracy, Precision, Recall, Macro F1, dan Hit Rate @ Top-3 |

---
*Kembali ke [Bab 14 — Persiapan Sidang](./14-persiapan-sidang.md) atau [Bab 09 — Engine AI IndoBERT](./09-engine-ai-indobert-dan-rekomendasi.md).*
