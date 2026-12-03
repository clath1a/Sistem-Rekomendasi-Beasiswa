@extends('layouts.app')

@section('title', 'Panduan Penggunaan - Bertsi')

@section('content')
    <div class="page-container-lg">
        <!-- Header -->
        <section class="banner-card mb-8">
            <div class="max-w-2xl">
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
            <h2 id="stepsHeading" class="section-title mb-6">Cara Mendapatkan Rekomendasi</h2>

            <ol class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($steps as $i => $step)
                    <li
                        class="group surface-card hover:border-primary/40 hover:shadow-md transition-all duration-300 flex gap-4">
                        <div class="shrink-0 flex flex-col items-center">
                            <div class="step-icon-box group-hover:scale-105 transition-transform">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="{{ $step['icon'] }}" />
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
                        <span>Persentase menunjukkan <b>seberapa sesuai</b> beasiswa dengan profilmu. Semakin tinggi,
                            semakin cocok.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="font-bold text-primary-dark shrink-0">&bull;</span>
                        <span>Beasiswa dengan skor tertinggi ditampilkan paling atas sebagai <b>Rekomendasi
                                Utama</b>.</span>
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
                        <div
                            class="flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-3 bg-gray-50/70 p-3 rounded-xl border border-gray-100">
                            <span class="reason-badge self-start shrink-0">{{ $label['name'] }}</span>
                            <span class="text-xs text-gray-600">{{ $label['desc'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>




    </div>
@endsection