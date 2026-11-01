@extends('layouts.app')

@section('title', 'Panduan Penggunaan - Bertsi')

@section('content')
    @php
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
    @endphp

    <div class="page-container-lg">
        <!-- Header -->
        <section class="banner-card mb-8">
            <div class="max-w-2xl">
                <span class="section-tag">Pusat Bantuan</span>
                <h1 class="section-title md:text-4xl mb-3">Panduan Menggunakan Bertsi</h1>
                <p class="text-gray-600 text-xs sm:text-sm md:text-base leading-relaxed">
                    Ikuti langkah-langkah sederhana berikut untuk menemukan beasiswa yang paling sesuai dengan profilmu,
                    mulai dari mengisi data diri hingga mendaftar di situs resmi penyelenggara.
                </p>
            </div>
            <div class="shrink-0">
                <img src="{{ asset('images/mascot/Thinking.png') }}" alt="Maskot Bertsi"
                    class="h-24 sm:h-28 md:h-32 w-auto object-contain select-none">
            </div>
        </section>

        <!-- Langkah-langkah -->
        <section class="mb-10" aria-labelledby="stepsHeading">
            <span class="section-tag-muted">Langkah demi Langkah</span>
            <h2 id="stepsHeading" class="section-title mb-6">Cara Mendapatkan Rekomendasi</h2>

            <ol class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($steps as $i => $step)
                    <li class="group surface-card hover:border-primary/40 hover:shadow-md transition-all duration-300 flex gap-4">
                        <div class="shrink-0 flex flex-col items-center">
                            <div class="step-icon-box group-hover:scale-105 transition-transform">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $step['icon'] }}" />
                                </svg>
                            </div>
                        </div>
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-primary-dark">
                                Langkah {{ $i + 1 }}
                            </span>
                            <h3 class="card-title mb-1.5">{{ $step['title'] }}</h3>
                            <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">{{ $step['desc'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-5 bg-primary-subtle/60 border border-primary/20 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center gap-3 text-xs sm:text-sm text-gray-700">
                <svg class="w-5 h-5 text-primary-dark shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <p>
                    <b>Perbarui kapan saja:</b> gunakan tombol <b>Edit Profil Diri</b> untuk mengubah jawabanmu, atau
                    <b>Rekomendasi Ulang</b> untuk menyegarkan daftar beasiswa dengan data profil yang sama.
                </p>
            </div>
        </section>

        <!-- Arti Skor & Label -->
        <section class="mb-10 grid grid-cols-1 lg:grid-cols-12 gap-5" aria-labelledby="scoreHeading">
            <div class="lg:col-span-5 surface-card">
                <span class="section-tag-muted">Memahami Hasil</span>
                <h2 id="scoreHeading" class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 mb-4">
                    Arti Skor Kecocokan
                </h2>

                <div class="flex items-center gap-2 mb-4">
                    <span class="score-badge">Kecocokan 87.5%</span>
                    <span class="px-2.5 py-1 rounded bg-gray-900 text-white font-bold text-xs">#1 Utama</span>
                </div>

                <ul class="space-y-3 text-xs sm:text-sm text-gray-600 leading-relaxed">
                    <li class="flex gap-2.5">
                        <span class="font-bold text-primary-dark shrink-0">&bull;</span>
                        <span>Persentase menunjukkan <b>seberapa sesuai</b> beasiswa dengan profilmu. Semakin tinggi, semakin cocok.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="font-bold text-primary-dark shrink-0">&bull;</span>
                        <span>Beasiswa dengan skor tertinggi ditampilkan paling atas sebagai <b>Rekomendasi Utama</b>.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="font-bold text-primary-dark shrink-0">&bull;</span>
                        <span>Skor bukan jaminan diterima. Tetap cek persyaratan di halaman detail.</span>
                    </li>
                </ul>
            </div>

            <div class="lg:col-span-7 surface-card">
                <span class="section-tag-muted">Label Kecocokan</span>
                <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 mb-4">
                    Kenapa Beasiswa Ini Direkomendasikan?
                </h2>
                <div class="space-y-2.5">
                    @foreach ($labels as $label)
                        <div class="flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-3 bg-gray-50/70 p-3 rounded-xl border border-gray-100">
                            <span class="reason-badge self-start shrink-0">{{ $label['name'] }}</span>
                            <span class="text-xs text-gray-600">{{ $label['desc'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Tips -->
        <section class="mb-10 surface-card" aria-labelledby="tipsHeading">
            <span class="section-tag-muted">Tips</span>
            <h2 id="tipsHeading" class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 mb-5">
                Agar Rekomendasi Lebih Akurat
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs sm:text-sm text-gray-600">
                <div class="p-4 rounded-xl bg-gray-50/70 border border-gray-100">
                    <p class="font-bold text-gray-900 mb-1">Isi prestasi dengan detail</p>
                    <p>Tuliskan nama lomba, tingkat, dan peringkat. Contoh: "Juara 2 Olimpiade Matematika Tingkat Provinsi".</p>
                </div>
                <div class="p-4 rounded-xl bg-gray-50/70 border border-gray-100">
                    <p class="font-bold text-gray-900 mb-1">Tentukan kampus tujuan</p>
                    <p>Mengisi kampus tujuan membantu menemukan beasiswa khusus dari kampus tersebut.</p>
                </div>
                <div class="p-4 rounded-xl bg-gray-50/70 border border-gray-100">
                    <p class="font-bold text-gray-900 mb-1">Jawab kondisi ekonomi dengan jujur</p>
                    <p>Ini membantu menemukan bantuan biaya pendidikan yang memang kamu butuhkan.</p>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section class="mb-10" aria-labelledby="faqHeading">
            <span class="section-tag-muted">FAQ</span>
            <h2 id="faqHeading" class="section-title mb-6">Pertanyaan yang Sering Diajukan</h2>
            <div class="space-y-3">
                @foreach ($faqs as $i => $faq)
                    <details id="faq-{{ $i + 1 }}" class="group bg-white rounded-2xl border border-gray-200/80 open:border-primary/40 transition-colors">
                        <summary class="flex items-center justify-between gap-4 cursor-pointer list-none p-5 font-semibold text-sm sm:text-base text-gray-900 [&::-webkit-details-marker]:hidden">
                            {{ $faq['q'] }}
                            <svg class="w-5 h-5 text-primary shrink-0 transition-transform duration-200 group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </summary>
                        <p class="px-5 pb-5 -mt-1 text-xs sm:text-sm text-gray-600 leading-relaxed">{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        <!-- CTA -->
        <section class="spotlight-card flex flex-col md:flex-row items-center justify-between gap-5">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/mascot/Happy.png') }}" alt="" class="h-16 w-auto object-contain select-none">
                <div>
                    <h2 class="font-heading font-extrabold text-lg sm:text-xl text-gray-900">Siap mencari beasiswa?</h2>
                    <p class="text-xs sm:text-sm text-gray-600">Mulai dari melengkapi profil atau langsung lihat rekomendasimu.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-button href="{{ route('questionnaire.index') }}" variant="white" size="md" class="font-semibold">
                    Edit Profil Diri
                </x-button>
                <x-button href="{{ route('recommendation.index') }}" variant="primary" size="md" class="font-bold">
                    Lihat Rekomendasi &rarr;
                </x-button>
            </div>
        </section>
    </div>
@endsection
