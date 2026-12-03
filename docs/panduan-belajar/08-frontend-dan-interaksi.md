# Bab 08 — Frontend: Blade, Sistem Desain CSS, & Interaksi Vanilla JS

## 1. Tujuan Pembelajaran

Setelah mempelajari bab ini, Anda diharapkan mampu:
- Memahami bagaimana layout induk `layouts/app.blade.php` membungkus seluruh halaman Bertsi.
- Memahami cara kerja 18 komponen Blade `<x-...>` di `web/resources/views/components/`.
- Memahami katalog class CSS reusable di `web/resources/css/app.css` (Tailwind CSS v4 + `@apply`).
- Menelusuri 4 interaksi Vanilla JavaScript utama: Wizard Kuesioner 6 Langkah, Pop-up Modal Global, Live Selector Test Crawler, dan Polling Status Retrain AI.

## 2. Prasyarat

- Sudah membaca [Bab 03](./03-teknologi-yang-digunakan.md) dan [Bab 07](./07-backend-dan-routing.md).

---

## 3. Konsep Layout & Komponen Blade

### Analogi Bingkai Foto & Stempel
- **Layout (`web/resources/views/layouts/app.blade.php`)** adalah **bingkai utama** website: setiap halaman punya `<head>`, font Google (`Outfit` & `Plus Jakarta Sans`), CSS/JS dari `@vite`, Navbar (`<x-navbar />`), kotak notifikasi flash (`session('success'|'warning'|'error')`), Footer (`<x-footer />`), dan Modal Global (`<x-popup-modal />`).
- Setiap halaman spesifik (misalnya `recommendations/index.blade.php`) cukup menuliskan `@extends('layouts.app')` dan mengisi `@section('content') ... @endsection`.
- **Komponen Blade (`<x-button>`, `<x-card>`, `<x-scholarship-card>`, dll.)** seperti **stempel siap pakai** agar kita tidak perlu menyalin kode HTML tombol atau kartu berulang-ulang di banyak file.

### Peta Lokasi File Frontend

| Path File | Fungsi |
| :--- | :--- |
| `web/resources/css/app.css` | Palet warna (`@theme`) & katalog class CSS reusable (`.page-container`, `.surface-card`, `.option-card`, dll.) |
| `web/resources/views/layouts/app.blade.php` | Layout induk semua halaman + flash alert + modal global + welcome guide |
| `web/resources/views/components/navbar.blade.php` | Navigasi adaptif (menu berbeda untuk Admin, Siswa, dan Pengunjung) |
| `web/resources/views/components/popup-modal.blade.php` | Modal pop-up global pengganti `alert()` dan `confirm()` bawaan browser |
| `web/resources/views/components/scholarship-card.blade.php` | Kartu beasiswa reusable di Beranda & Rekomendasi |
| `web/resources/views/questionnaire/index.blade.php` | Form wizard 6 langkah + Vanilla JS validasi per langkah |
| `web/resources/views/recommendations/index.blade.php` | Spotlight #1 + grid rekomendasi + tombol Rekomendasi Ulang |
| `web/resources/views/scholarships/show.blade.php` | Detail beasiswa + reason badges + konfirmasi link eksternal |
| `web/resources/views/admin/scholarships/index.blade.php` | Tabel admin + filter + polling status Retrain AI setiap 3 detik |
| `web/resources/views/admin/crawler/index.blade.php` | Tab Domain/Manual + modal tambah domain + Live Selector Test (`fetch`) |

---

## 4. Bedah Kode Sistem Desain `web/resources/css/app.css`

**File:** `web/resources/css/app.css` | **Lokasi:** Baris 8–31 & 42–81

```css
@theme {
    --font-sans: 'Plus Jakarta Sans', system-ui, ...;
    --font-heading: 'Outfit', sans-serif;

    --color-primary: #9B8EC7;
    --color-primary-dark: #7E6EB2;
    --color-cream: #F8F5F0;
}
```
- Di **Tailwind CSS v4**, blok `@theme` mendefinisikan token desain kustom. Begitu `--color-primary` dan `--color-cream` didefinisikan di sini, kita langsung bisa memakai class seperti `bg-cream`, `text-primary-dark`, `border-primary/40` di seluruh Blade!
- Di bawahnya (baris 42–206), pola class panjang dibungkus menjadi class semantik pendek memakai `@apply` (misalnya `.surface-card`, `.banner-card`, `.option-card-active`, `.reason-badge`, `.table-head`) sesuai aturan `DESIGN.md`.
- **Ingat**: Setiap kali Anda mengubah `web/resources/css/app.css`, jalankan `npm run build` di folder `web/` agar Vite memperbarui file bundle di `web/public/build/assets/`.

---

## 5. Bedah Kode Interaksi Vanilla JavaScript

### A. Wizard Kuesioner 6 Langkah (`web/resources/views/questionnaire/index.blade.php`, Baris 370–440)
```javascript
let currentStep = 1;
const totalSteps = 6;

function updateWizardUI() {
    for (let i = 1; i <= totalSteps; i++) {
        const stepEl = document.getElementById('step' + i);
        if (stepEl) {
            stepEl.classList.toggle('hidden', i !== currentStep);
        }
    }

    const progressPercent = Math.round((currentStep / totalSteps) * 100);
    document.getElementById('progressBar').style.width = progressPercent + '%';
    document.getElementById('stepCounterText').innerText = `Pertanyaan ${currentStep} dari ${totalSteps}`;
    document.getElementById('stepPercentText').innerText = `${progressPercent}%`;

    document.getElementById('wrapBtnPrev')?.classList.toggle('hidden', currentStep === 1);
    document.getElementById('wrapBtnNext')?.classList.toggle('hidden', currentStep === totalSteps);
    document.getElementById('wrapBtnSubmit')?.classList.toggle('hidden', currentStep !== totalSteps);
}
```
- **Cara kerjanya sangat bersih**: Keenam langkah (`#step1` sampai `#step6`) berada dalam **satu `<form>` HTML yang sama**.
- `classList.toggle('hidden', i !== currentStep)` menyembunyikan semua langkah kecuali langkah yang sedang aktif.
- Saat tombol "Selanjutnya" diklik, `nextStep()` memanggil `validateCurrentStep()` dulu. Jika ada input wajib yang kosong (atau tanggal lahir < 12 tahun), ia menampilkan pop-up `window.showWarningPopup(...)` dari komponen `popup-modal.blade.php` dan membatalkan perpindahan langkah.
- Tombol **"Selesai"** (`type="submit"`) baru muncul di langkah 6 (`currentStep === totalSteps`).

### B. Pop-up Modal Global (`web/resources/views/components/popup-modal.blade.php`)
Bertsi tidak memakai `alert()` atau `confirm()` bawaan browser yang kaku. Komponen `popup-modal.blade.php` (dimuat di `layouts/app.blade.php` baris 55) menyediakan fungsi global berbasis **Promise**:
- `window.showWarningPopup(message, options)` — pop-up peringatan 1 tombol ("Mengerti").
- `window.showConfirmPopup(message, options)` — pop-up konfirmasi 2 tombol ("Batal" / "Ya, Lanjutkan") yang mengembalikan `Promise<boolean>`.
- Dipakai di: tombol **Rekomendasi Ulang** (`recommendations/index.blade.php` baris 173), konfirmasi **Hapus Beasiswa/Akun**, serta konfirmasi **Link Beasiswa eksternal** (`data-confirm-link` di `scholarships/show.blade.php` baris 116).

### C. Polling Real-Time Status Retrain AI (`web/resources/views/admin/scholarships/index.blade.php`, Baris 298–350)
```javascript
const statusUrl = @json(route('admin.scholarships.retrain-status'));
...
if (st === 'running') {
    ...
    setTimeout(pollStatus, 3000);
}
```
- Blade menyuntikkan URL route Laravel ke JavaScript secara aman menggunakan direktif `@json(...)`.
- Selama `status === 'running'`, JavaScript memanggil `fetch(statusUrl)` setiap **3 detik** (`3000` ms) ke `/admin/scholarships/retrain-status`, lalu memperbarui teks banner (misalnya `"Sedang melatih model (Epoch 3/100 — Batch 15/30, 50%)"`) tanpa me-reload halaman!
- Ketika status berubah menjadi `completed`, banner berubah hijau dan menampilkan **Akurasi** serta **F1-Score** terbaru.

---

## 6. Error & Debugging Frontend

| Gejala | Penyebab | Solusi |
| :--- | :--- | :--- |
| Class CSS baru di `app.css` tidak muncul di browser | Belum menjalankan `npm run build` | Jalankan `cd web && npm run build` lalu Hard Reload (`Ctrl+Shift+R`) |
| Perubahan Blade tidak langsung berubah | Cache view Laravel masih menyimpan versi lama | Jalankan `cd web && php artisan view:clear` |
| Modal atau tombol wizard tidak merespons klik | Ada error JS di browser | Buka Chrome DevTools (`F12`) -> tab **Console** untuk melihat baris error |
| Live Selector Test di Crawler gagal | Respon HTTP 422 / 500 dari backend | Buka DevTools (`F12`) -> tab **Network** -> klik request `test-domain` -> lihat tab **Response** |

---

## 7. Kuis Pemahaman

1. Di file mana Navbar, Footer, dan Pop-up Modal Global dipasang sehingga otomatis muncul di hampir semua halaman?
2. Mengapa tombol "Selesai" di Kuesioner tidak perlu mengirim 6 request terpisah ke server untuk tiap langkah?
3. Perintah apa yang wajib dijalankan setelah mengubah `web/resources/css/app.css`?

<details>
<summary>Klik untuk melihat Kunci Jawaban</summary>

1. Di `web/resources/views/layouts/app.blade.php` (baris 20, 53, dan 55).
2. Karena seluruh 6 langkah (`#step1`–`#step6`) berada di dalam satu tag `<form id="questionnaireForm">` yang sama; perpindahan langkah hanya menyembunyikan/menampilkan `div` memakai class `hidden`, dan seluruh data dikirim sekaligus saat tombol "Selesai" ditekan di langkah 6.
3. `npm run build` di folder `web/` (dan `php artisan view:clear` jika mengubah file Blade).

</details>

---

## 8. Rangkuman & Checklist

- **Inti Materi**: Frontend Bertsi dibangun dengan Blade layout + 18 komponen reusable, Tailwind CSS v4 dengan class semantik di `app.css`, serta Vanilla JS sederhana tanpa framework eksternal.
- **Bab Berikutnya**: Di [Bab 09 — Engine AI IndoBERT & Algoritma Rekomendasi](./09-engine-ai-indobert-dan-rekomendasi.md), kita akan membedah algoritma inti skripsi Anda secara mendalam!

- [ ] Saya memahami peran `layouts/app.blade.php` dan komponen `<x-...>`.
- [ ] Saya tahu lokasi definisi warna dan class reusable di `web/resources/css/app.css`.
- [ ] Saya dapat menjelaskan cara kerja Wizard JS, Modal Global, dan Polling status Retrain.
