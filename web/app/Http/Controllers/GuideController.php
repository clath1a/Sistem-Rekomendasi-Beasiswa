<?php

namespace App\Http\Controllers;

class GuideController extends Controller
{
    public function index()
    {
        $steps = [
            [
                'title' => 'Lengkapi Profil Diri',
                'desc' => 'Jawab 6 pertanyaan singkat: tanggal lahir & kota asal, asal sekolah, rencana kota/kampus tujuan, bidang minat jurusan, kondisi ekonomi, serta prestasi & pengalaman organisasi.',
                'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
            ],
            [
                'title' => 'Lihat Daftar Rekomendasi',
                'desc' => 'Setelah menekan tombol "Selesai", Bertsi langsung menampilkan daftar beasiswa yang diurutkan dari yang paling sesuai dengan profilmu.',
                'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            ],
            [
                'title' => 'Buka Detail Beasiswa',
                'desc' => 'Klik tombol "Detail" untuk membaca deskripsi, kriteria & persyaratan, serta batas waktu pendaftaran setiap beasiswa.',
                'icon' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
            ],
            [
                'title' => 'Daftar di Situs Resmi',
                'desc' => 'Jika merasa cocok, tekan tombol "Link Beasiswa" untuk menuju halaman pendaftaran resmi penyelenggara dan siapkan berkas yang diminta.',
                'icon' => 'M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14',
            ],
        ];

        $labels = [
            ['name' => 'Sesuai Kampus Tujuan / Wilayah Studi', 'desc' => 'Beasiswa yang berlaku di kampus atau kota tujuan kuliahmu.'],
            ['name' => 'Sesuai Peminatan', 'desc' => 'Beasiswa yang selaras dengan bidang minat atau jurusan S1 pilihanmu.'],
            ['name' => 'Beasiswa Pemda [Kota Asal]', 'desc' => 'Beasiswa dari pemerintah daerah kota/kabupaten asalmu.'],
            ['name' => 'Tunjangan Biaya Hidup & Tempat Tinggal Rantau', 'desc' => 'Ada bantuan biaya hidup/asrama, cocok jika kamu merantau tanpa keluarga.'],
            ['name' => 'Bantuan Biaya Ekonomi', 'desc' => 'Ditujukan untuk siswa yang sedang mengalami kendala ekonomi.'],
            ['name' => 'Bantuan Musibah Bencana Alam', 'desc' => 'Program khusus bagi siswa yang terdampak bencana.'],
            ['name' => 'Sesuai Prestasi yang Anda Miliki', 'desc' => 'Beasiswa berbasis prestasi yang selaras dengan capaianmu.'],
        ];

        $faqs = [
            [
                'q' => 'Bagaimana jika rekomendasi yang muncul kurang sesuai?',
                'a' => 'Klik tombol "Edit Profil Diri" di halaman Rekomendasi, perbarui jawabanmu (terutama kota/kampus tujuan, bidang minat, dan prestasi), lalu simpan. Daftar rekomendasi akan menyesuaikan.',
            ],
            [
                'q' => 'Apa bedanya "Edit Profil Diri" dan "Rekomendasi Ulang"?',
                'a' => '"Edit Profil Diri" dipakai untuk mengubah jawaban kuesioner. "Rekomendasi Ulang" menghitung ulang daftar beasiswa memakai data profil yang sudah tersimpan, berguna ketika ada beasiswa baru yang ditambahkan.',
            ],
            [
                'q' => 'Apakah skor kecocokan 100% menjamin saya diterima?',
                'a' => 'Tidak. Skor hanya menunjukkan seberapa sesuai beasiswa dengan profilmu. Keputusan penerimaan sepenuhnya ada pada penyelenggara beasiswa, jadi tetap baca persyaratannya dengan teliti.',
            ],
            [
                'q' => 'Apakah saya bisa mendaftar beasiswa langsung di Bertsi?',
                'a' => 'Bertsi membantu menemukan beasiswa yang cocok. Pendaftaran tetap dilakukan di situs resmi penyelenggara melalui tombol "Link Beasiswa" pada halaman detail.',
            ],
            [
                'q' => 'Seberapa sering daftar beasiswa diperbarui?',
                'a' => 'Admin secara berkala menambahkan dan memperbarui beasiswa dari sumber resmi. Gunakan tombol "Rekomendasi Ulang" sesekali agar daftar rekomendasimu selalu terbaru.',
            ],
            [
                'q' => 'Apakah data profil saya aman?',
                'a' => 'Data profil hanya digunakan untuk mencocokkan beasiswa yang sesuai untukmu dan tidak ditampilkan kepada pengguna lain.',
            ],
        ];

        return view('guide.index', compact('steps', 'labels', 'faqs'));
    }
}
