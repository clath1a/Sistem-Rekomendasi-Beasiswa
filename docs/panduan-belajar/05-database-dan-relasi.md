# Bab 05 — Database, Migrasi, Model Eloquent, & Relasi

## 1. Tujuan Pembelajaran

Setelah mempelajari bab ini, Anda diharapkan mampu:
- Membaca **ERD aktual** sistem Bertsi beserta alasan setiap relasi antar tabel.
- Menjelaskan setiap kolom pada tabel `users`, `beasiswa`, dan `rekomendasi`.
- Memahami riwayat perubahan skema lewat 8 file migrasi (termasuk penggabungan tabel `admins` ke `users`).
- Memahami cara kerja Model Eloquent (`User`, `Beasiswa`, `Rekomendasi`) dan relasi `hasMany` / `belongsTo`.

## 2. Prasyarat

- Sudah membaca [Bab 02](./02-fondasi-pemrograman.md) dan [Bab 04](./04-arsitektur-dan-struktur-proyek.md).

---

## 3. Diagram ERD Aktual (Berdasarkan Migration Terakhir)

Perhatikan bahwa tabel `admins` awalnya sempat dibuat oleh migrasi `0001_01_01_000003_create_admins_table.php`, **tetapi kemudian dihapus dan digabung ke tabel `users`** oleh migrasi `2026_10_19_000001_merge_admins_into_users_table.php` dengan menambahkan kolom `role` (`enum('admin', 'siswa')`).

```mermaid
erDiagram
    USERS {
        bigint idusers PK
        enum role "admin | siswa (default: siswa)"
        varchar nama_lengkap
        varchar email UK
        varchar password
        date tanggal_lahir "nullable"
        varchar pendidikan_terakhir "nullable"
        varchar asal_pendidikan "nullable"
        varchar kota_asal "nullable"
        varchar kota_tujuan_studi "nullable"
        varchar kampus_tujuan "nullable"
        varchar ada_keluarga_di_tujuan "default: tidak"
        varchar kekurangan_ekonomi "default: tidak"
        varchar penyebab_ekonomi "default: tidak_ada"
        longtext prestasi_diraih "nullable"
        longtext pengalaman_organisasi "nullable"
        longtext peminatan "nullable"
        longtext text_profile_combined "nullable"
        timestamp created_at
        timestamp updated_at
    }

    BEASISWA {
        bigint idbeasiswa PK
        varchar nama_beasiswa
        varchar penyelenggara_beasiswa "nullable"
        varchar kategori "nullable"
        longtext deskripsi_beasiswa "nullable"
        longtext kriteria_persyaratan "nullable"
        longtext text_kriteria_combined "nullable"
        date deadline_pendaftaran "nullable"
        text link_pendaftaran "nullable"
        text poster_url "nullable"
        tinyint status_aktif "default: 1"
        timestamp created_at
        timestamp updated_at
    }

    REKOMENDASI {
        bigint idrekomendasi PK
        bigint beasiswa_id FK
        bigint users_id FK
        float similarity_score "nullable"
        int ranking "nullable"
        text match_reasons "JSON array, nullable"
        timestamp created_at "useCurrent"
    }

    USERS ||--o{ REKOMENDASI : "memiliki banyak (users_id -> idusers, CASCADE)"
    BEASISWA ||--o{ REKOMENDASI : "direkomendasikan di (beasiswa_id -> idbeasiswa, CASCADE)"
```

### Mengapa Relasi Ini Dibentuk?
- **Satu Siswa (`users`) bisa punya banyak baris rekomendasi (`rekomendasi`)** (hingga 20 beasiswa terbaik per sesi rekomendasi) -> relasi **One-to-Many** (`1 : N`).
- **Satu Beasiswa (`beasiswa`) bisa muncul di rekomendasi banyak siswa** -> relasi **One-to-Many** (`1 : N`).
- Tabel `rekomendasi` berfungsi sebagai **tabel penghubung (pivot) sekaligus penyimpan hasil skor** (`similarity_score`, `ranking`, `match_reasons`).
- Kedua Foreign Key memakai `onDelete('cascade')`: jika akun siswa atau program beasiswa dihapus, baris rekomendasi terkait otomatis ikut terhapus agar tidak ada data yatim (*orphan records*).
- **Aturan Sesi Tunggal**: Setiap kali rekomendasi dihitung ulang, `RecommendationService` menjalankan `Rekomendasi::where('users_id', $user->idusers)->delete()` terlebih dahulu sebelum menyimpan hasil baru, sehingga histori lama tidak menumpuk.

---

## 4. Peta Lokasi File Database & Model

| Path File | Fungsi |
| :--- | :--- |
| `web/database/migrations/0001_01_01_000000_create_users_table.php` | Membuat tabel `users`, `password_reset_tokens`, `sessions` |
| `web/database/migrations/0001_01_01_000001_create_cache_table.php` | Membuat tabel `cache` & `cache_locks` (bawaan Laravel) |
| `web/database/migrations/0001_01_01_000002_create_jobs_table.php` | Membuat tabel `jobs`, `job_batches`, `failed_jobs` (bawaan Laravel) |
| `web/database/migrations/0001_01_01_000003_create_admins_table.php` | Membuat tabel `admins` (lama, nanti di-drop oleh migrasi 2026_10_19) |
| `web/database/migrations/0001_01_01_000004_create_beasiswa_table.php` | Membuat tabel `beasiswa` |
| `web/database/migrations/0001_01_01_000005_create_rekomendasi_table.php` | Membuat tabel `rekomendasi` beserta Foreign Key CASCADE |
| `web/database/migrations/2026_10_14_000001_add_questionnaire_fields_to_users_and_rekomendasi_tables.php` | Menambah 6 kolom kuesioner ke `users` + kolom `match_reasons` ke `rekomendasi` |
| `web/database/migrations/2026_10_19_000001_merge_admins_into_users_table.php` | Menambah kolom `role` ke `users`, memindahkan data `admins` ke `users`, lalu menghapus tabel `admins` |
| `web/app/Models/User.php` | Model Eloquent untuk tabel `users` (PK: `idusers`) |
| `web/app/Models/Beasiswa.php` | Model Eloquent untuk tabel `beasiswa` (PK: `idbeasiswa`) |
| `web/app/Models/Rekomendasi.php` | Model Eloquent untuk tabel `rekomendasi` (PK: `idrekomendasi`) |
| `web/database/seeders/DatabaseSeeder.php` | Orkestrator seeder (memanggil `AdminSeeder`, `BeasiswaCsvSeeder`, `SiswaCsvSeeder`) |

---

## 5. Bedah Kode Model Eloquent Line-by-Line

### A. `web/app/Models/User.php` (Baris 11–95)

```php
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $primaryKey = 'idusers';
```
- **Baris 11**: `extends Authenticatable` — mewarisi kelas autentikasi Laravel agar model `User` bisa dipakai oleh `Auth::attempt()`, `Auth::login()`, dan `Auth::user()`.
- **Baris 16**: `protected $primaryKey = 'idusers';` — **Sangat penting!** Secara default Laravel mengira primary key bernama `id`. Karena di tabel `users` namanya `idusers`, properti ini wajib didefinisikan agar `User::find($id)` dan relasi bekerja dengan benar.
- **Baris 23–41 (`$fillable`)**: Daftar kolom yang diizinkan diisi secara massal (*mass assignment*) lewat `User::create([...])` atau `$user->update([...])`. Kolom di luar daftar ini akan ditolak demi keamanan.
- **Baris 48–50 (`$hidden`)**: Menyembunyikan `password` saat objek user diubah menjadi array/JSON.
- **Baris 57–62 (`casts()`)**: `'password' => 'hashed'` memastikan password selalu ter-hash.
- **Baris 67–78 (`isAdmin()` dan `isSiswa()`)**: Helper sederhana untuk mengecek `$this->role === 'admin'` atau `'siswa'`.
- **Baris 83–86 (`getNamaAttribute()`)**: *Accessor* Laravel sehingga jika ada kode yang memanggil `$user->nama`, otomatis mengembalikan `$this->nama_lengkap`.
- **Baris 91–94 (`rekomendasi()`)**:
  ```php
  public function rekomendasi()
  {
      return $this->hasMany(Rekomendasi::class, 'users_id', 'idusers');
  }
  ```
  Parameter ke-2 (`'users_id'`) adalah nama foreign key di tabel `rekomendasi`; parameter ke-3 (`'idusers'`) adalah primary key di tabel `users`.

### B. `web/app/Models/Rekomendasi.php` (Baris 8–37)

```php
class Rekomendasi extends Model
{
    use HasFactory;

    protected $table = 'rekomendasi';
    protected $primaryKey = 'idrekomendasi';
    public $timestamps = false;

    protected $fillable = [
        'beasiswa_id', 'users_id', 'similarity_score', 'ranking', 'match_reasons',
    ];

    protected $casts = [
        'match_reasons' => 'array',
    ];
```
- **Baris 12**: `protected $table = 'rekomendasi';` — Tanpa baris ini, Laravel akan mencari tabel bentuk jamak bahasa Inggris bernama `rekomendasis` dan menghasilkan error SQL!
- **Baris 14**: `public $timestamps = false;` — Karena tabel `rekomendasi` hanya punya `created_at` (diisi otomatis oleh MySQL `useCurrent()`) dan **tidak punya `updated_at`**. Jika baris ini dihapus, `Rekomendasi::create()` akan gagal dengan error `Unknown column 'updated_at'`.
- **Baris 24–26**: `'match_reasons' => 'array'` — Otomatis mengubah array PHP (seperti `['Sesuai Kampus Tujuan (ITS)', 'Sesuai Peminatan (Informatika)']`) menjadi string JSON saat disimpan ke MySQL, dan mengembalikannya menjadi array PHP saat dibaca!

---

## 6. Contoh Data Representatif (Disanitasi)

**Tabel `users` (1 baris contoh siswa):**
| idusers | role | nama_lengkap | kota_asal | kampus_tujuan | kekurangan_ekonomi | peminatan |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 101 | siswa | Budi Santoso | Surabaya | Institut Teknologi Sepuluh Nopember (ITS) | tidak | Teknik Informatika |

**Tabel `beasiswa` (1 baris contoh):**
| idbeasiswa | nama_beasiswa | penyelenggara_beasiswa | kategori | status_aktif |
| :--- | :--- | :--- | :--- | :--- |
| 12 | Beasiswa Prestasi Unggulan ITS | ITS | beasiswa prestasi | 1 |

**Tabel `rekomendasi` (1 baris hasil):**
| idrekomendasi | users_id | beasiswa_id | similarity_score | ranking | match_reasons |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 501 | 101 | 12 | 87.4 | 1 | `["Sesuai Kampus Tujuan (ITS)", "Sesuai Peminatan (Teknik Informatika)"]` |

---

## 7. Catatan Audit Penting pada Seeder

1. **`AdminSeeder.php`** sebelumnya masih mengimpor `App\Models\Admin` yang sudah tidak ada setelah tabel `admins` digabung ke `users`. Bug ini telah diperbaiki menjadi `User::updateOrCreate(['email' => 'admin@beasiswa.id'], ['nama_lengkap' => 'Administrator', 'password' => Hash::make('admin123'), 'role' => 'admin'])` (lihat [`laporan/daftar-perbaikan.md`](./laporan/daftar-perbaikan.md)).
2. **`BeasiswaCsvSeeder.php`** baris 61–64 menjalankan `Rekomendasi::truncate()` dan `Beasiswa::truncate()`! **Hati-hati**: menjalankan seeder ini akan mengosongkan seluruh tabel `beasiswa` dan `rekomendasi` lalu mengimpor ulang dari `web/database/data/data_beasiswa_clean.csv`.

---

## 8. Kuis Pemahaman

1. Mengapa di `web/app/Models/Rekomendasi.php` harus ada baris `public $timestamps = false;`?
2. Apa fungsi `$casts = ['match_reasons' => 'array']` di Model `Rekomendasi`?
3. Apa yang terjadi pada data di tabel `rekomendasi` jika seorang admin menghapus satu program beasiswa?

<details>
<summary>Klik untuk melihat Kunci Jawaban</summary>

1. Karena tabel `rekomendasi` tidak memiliki kolom `updated_at`. Jika `$timestamps` dibiarkan `true` (default), Laravel akan mencoba mengisi `updated_at` saat `create()` dan memicu SQL error.
2. Otomatis men-serialisasi array PHP menjadi JSON saat disimpan ke kolom `TEXT` di MySQL, dan men-deserialisasi kembali menjadi array PHP saat dibaca.
3. Semua baris di `rekomendasi` yang merujuk `beasiswa_id` tersebut ikut terhapus — baik secara eksplisit oleh `AdminScholarshipController@destroy` (baris 292) maupun oleh constraint `onDelete('cascade')` di database.

</details>

---

## 9. Rangkuman & Checklist

- **Inti Materi**: Database Bertsi memiliki 3 tabel domain utama (`users`, `beasiswa`, `rekomendasi`) dengan primary key custom (`idusers`, `idbeasiswa`, `idrekomendasi`) dan relasi `1:N` ke `rekomendasi`.
- **Bab Berikutnya**: Di [Bab 06 — Alur Kerja Aplikasi](./06-alur-kerja-aplikasi.md), kita akan melacak perjalanan 1 request dari klik tombol sampai tampil di browser.

- [ ] Saya dapat menggambar dan menjelaskan ERD 3 tabel utama Bertsi.
- [ ] Saya paham mengapa `admins` sudah tidak ada dan diganti kolom `role` di `users`.
- [ ] Saya memahami arti `$primaryKey`, `$fillable`, `$casts`, `hasMany`, dan `belongsTo`.
