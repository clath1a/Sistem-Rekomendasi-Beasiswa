# DESIGN.md
# Panduan Sistem Desain, Re-use CSS, dan Standar Penulisan Blade

Dokumen ini berkesinambungan langsung dengan [`AGENT.md`](./AGENT.md) dan menjadi acuan wajib saat membuat atau merevisi tampilan antarmuka (`web/resources/views/**/*.blade.php`) maupun stylesheet (`web/resources/css/app.css`).

---

## 1. Prinsip Utama Penulisan Kode UI & Blade

1. **Wajib Re-use CSS (`web/resources/css/app.css`)**:
   - File `.blade.php` **hanya boleh berisi struktur HTML penting, pemanggilan komponen `<x-...>`, dan variabel data**.
   - **Dilarang** menuliskan deretan panjang class Tailwind yang berulang-ulang di setiap elemen HTML jika pola tersebut dipakai berulang kali.
   - Gunakan class komponen semantik yang sudah didefinisikan di `web/resources/css/app.css`.

2. **Jangan Gunakan Syntax Aneh atau Terlalu Advanced**:
   - **Dilarang** memakai *nested ternary* berlapis-lapis di dalam atribut `class="..."` pada Blade.
   - **Dilarang** memakai manipulasi `style="display: none !important;"` atau `style.setProperty(..., 'important')` jika cukup menggunakan class standar `hidden`.
   - **Dilarang** menaruh logika bisnis, query database, atau pemrosesan string rumit di dalam `.blade.php` (letakkan di Controller atau Service).
   - **Dilarang** menyisakan atribut `data-*`, fungsi JavaScript, atau elemen HTML yang tidak lagi dipakai.

3. **Konsistensi Arsitektur Model Tunggal (`indobert_base_48_combination`)**:
   - Sistem hanya menggunakan satu model IndoBERT aktif yaitu `indobert_base_48_combination`.
   - Tampilan Admin dan Siswa fokus pada alur utama (Kuesioner SMA ke S1, Rekomendasi Terfilter, Detail Beasiswa, Panduan, Kelola Beasiswa, Crawling, dan Kelola Akun) tanpa menu/kode pergantian model yang tidak terpakai.

---

## 2. Palet Warna & Tipografi (`@theme` di `app.css`)

- **Font Utama (`--font-sans`)**: `'Plus Jakarta Sans'` — untuk teks isi, label, tabel, dan tombol.
- **Font Judul (`--font-heading`)**: `'Outfit'` — untuk judul halaman (`h1`, `h2`, `h3`) dan angka metrik.
- **Warna Tema**:
  - `primary`: `#9B8EC7` | `primary-dark`: `#7E6EB2` | `primary-subtle`: `#F3F1F9`
  - `secondary`: `#BDA6CE` | `secondary-dark`: `#A58BBA`
  - `accent`: `#B4D3D9` | `accent-dark`: `#8BBAC2`
  - `cream`: `#F8F5F0` (latar belakang halaman utama)

---

## 3. Katalog Class CSS Re-use (`web/resources/css/app.css`)

Seluruh halaman `.blade.php` wajib menggunakan class-class berikut agar kode HTML tetap pendek, rapi, dan seragam:

### A. Layout & Container Halaman
| Class CSS | Kegunaan |
| :--- | :--- |
| `.page-container` | Container halaman standar (`max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10`) |
| `.page-container-lg` | Container halaman menengah (`max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10`) |
| `.page-container-md` | Container form / detail (`max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10`) |
| `.page-container-sm` | Container kuesioner (`max-w-2xl mx-auto py-8 sm:py-12 px-4 sm:px-6 lg:px-8`) |
| `.auth-container` | Wrapper tengah untuk halaman Login, Register, dan Reset Password |

### B. Card & Panel Permukaan
| Class CSS | Kegunaan |
| :--- | :--- |
| `.surface-card` | Kartu putih standar dengan border halus (`bg-white rounded-2xl border border-gray-200/90 p-6 sm:p-8`) |
| `.surface-card- flush` | Kartu putih untuk pembungkus tabel (`bg-white rounded-2xl border border-gray-200/90 overflow-hidden`) |
| `.surface-panel` | Panel abu-abu lembut untuk seksi informasi (`bg-gray-50/70 rounded-2xl p-6 border border-gray-200/80`) |
| `.banner-card` | Banner header atas pada halaman Rekomendasi & Panduan |
| `.spotlight-card` | Kartu `#1 Rekomendasi Utama` dengan border aksen `primary` |

### C. Tipografi & Judul Seksi
| Class CSS | Kegunaan |
| :--- | :--- |
| `.section-tag` | Label kecil uppercase ungu di atas judul (`text-xs font-bold uppercase tracking-wider text-primary-dark block mb-1`) |
| `.section-tag-muted` | Label kecil uppercase abu-abu di atas judul |
| `.section-title` | Judul seksi utama (`font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight`) |
| `.card-title` | Judul di dalam kartu (`font-heading text-lg sm:text-xl font-extrabold text-gray-900`) |

### D. Navigasi, Kuesioner, & Tombol Filter
| Class CSS | Kegunaan |
| :--- | :--- |
| `.nav-link` / `.nav-link-active` | Item menu di Topbar / Navbar (`components/navbar.blade.php`) |
| `.form-label` | Label input huruf kapital tebal pada kuesioner & modal |
| `.form-input-lg` | Input teks/tanggal ukuran besar pada kuesioner |
| `.quick-chip` / `.quick-chip-primary` | Tombol pilihan cepat kota, sekolah, kampus, dan jurusan |
| `.option-card` / `.option-card-active` | Kartu pilihan radio interaktif (Kuesioner & pilih Role) |
| `.option-radio` / `.option-radio-active` | Indikator lingkaran radio di dalam `.option-card` |
| `.filter-pill` / `.filter-pill-active` | Tombol filter kategori/status pada tabel admin |
| `.reason-badge` | Kotak label alasan kecocokan profil pada halaman Detail Beasiswa |

### E. Tabel & Aksi Admin
| Class CSS | Kegunaan |
| :--- | :--- |
| `.table-head` | Baris header `<thead>` tabel admin |
| `.table-row` | Baris `<tr>` tabel dengan efek hover lembut |
| `.table-cell` | Padding standar sel tabel (`py-3.5 px-4`) |
| `.btn-edit-sm` | Tombol aksi Edit ukuran kecil di tabel admin |
| `.btn-delete-sm` | Tombol ikon Hapus ukuran kecil di tabel admin |

---

## 4. Penggunaan Komponen Blade (`web/resources/views/components/`)

Gunakan komponen Blade berikut sebelum membuat elemen HTML manual:
- `<x-navbar />` & `<x-footer />` — Di-mount otomatis melalui `layouts/app.blade.php`.
- `<x-page-header title="..." subtitle="..." backUrl="..." />` — Header halaman standar Admin & form.
- `<x-card padding="lg">` — Wrapper kartu standar.
- `<x-button variant="primary|outline|ghost|white|light" size="sm|md|lg">` — Tombol aksi atau link.
- `<x-input />`, `<x-select />`, `<x-textarea />` — Komponen form input standar dengan dukungan error message otomatis.
- `<x-category-badge :category="..." />` & `<x-status-badge :active="..." />` — Badge kategori dan status aktif beasiswa.
- `<x-scholarship-card :beasiswa="..." />` — Kartu katalog/daftar beasiswa.

---

## 5. Checklist Setiap Kali Mengubah Tampilan
1. Apakah ada class Tailwind panjang yang diulang-ulang? Jika ya, gunakan class dari `web/resources/css/app.css`.
2. Apakah kode di `.blade.php` sudah pendek, bersih, dan tanpa logika/syntax rumit?
3. Setelah mengedit `web/resources/css/app.css`, jalankan `npm run build` di folder `web/` dan bersihkan cache view (`php artisan view:clear`).
