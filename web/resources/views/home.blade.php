@extends('layouts.app')

@section('title', 'Bertsi - Sistem Rekomendasi Beasiswa Cerdas')

@section('content')
    <!-- Hero Section (Modern Tech-Studio / Soft UI - Clean, No Dots, No Blur Circles) -->
    <div
        class="relative overflow-hidden pt-12 pb-16 md:pt-20 md:pb-24 border-b border-gray-200/70 bg-linear-to-b from-white via-cream-light to-cream/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">
                <!-- Hero Text -->
                <div class="lg:col-span-7 text-center lg:text-left">

                    <h1
                        class="font-heading text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-gray-900 leading-[1.15] mb-5">
                        Temukan Peluang <span class="text-primary-dark">Beasiswa</span> yang Relevan untukmu
                    </h1>

                    <p
                        class="text-sm sm:text-base md:text-lg text-gray-600 leading-relaxed max-w-2xl mx-auto lg:mx-0 mb-8 font-normal">
                        Sistem rekomendasi Bertsi memadukan representasi semantik IndoBERT dengan preferensi jenjang studi,
                        kota asal, serta kriteria prestasi dan bantuan ekonomi secara terukur.
                    </p>

                    @guest
                        <div class="flex flex-wrap items-center justify-center lg:justify-start gap-3.5">
                            <x-button href="{{ route('register') }}" variant="primary" size="lg" class="font-bold">
                                Mulai Cari Beasiswa &rarr;
                            </x-button>
                            <x-button href="{{ route('login') }}" variant="white" size="lg" class="font-semibold">
                                Masuk ke Akun
                            </x-button>
                        </div>
                    @else
                        <div class="flex flex-wrap items-center justify-center lg:justify-start gap-3.5">
                            <x-button href="{{ route('recommendation.index') }}" variant="primary" size="lg" class="font-bold">
                                Lihat Rekomendasi Saya &rarr;
                            </x-button>
                            <x-button href="{{ route('questionnaire.index') }}" variant="white" size="lg" class="font-semibold">
                                Perbarui Profil
                            </x-button>
                        </div>
                    @endguest
                </div>

                <!-- Hero Mascot (Natural, Free Standing, No Box Wrappers) -->
                <div class="lg:col-span-5 flex justify-center items-center">
                    <img src="{{ asset('images/mascot/Happy.png') }}" alt="Maskot Bertsi"
                        class="h-56 sm:h-64 md:h-72 lg:h-84 w-auto object-contain select-none transition-transform duration-300 hover:scale-[1.02]">
                </div>
            </div>
        </div>
    </div>

    <!-- Asymmetric Value Showcase (Modern Tech-Studio Cards) -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 sm:-mt-8 relative z-20 mb-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- 1 UTAMA: Kurasi & Pipeline AI (7 Cols) -->
            <div
                class="lg:col-span-7 bg-white rounded-2xl border border-gray-200/80 hover:border-primary/40 hover:shadow-md transition-all duration-300 p-6 sm:p-8 flex flex-col justify-between shadow-xs">
                <div>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider bg-primary-subtle text-primary-dark border border-primary/20 mb-3">
                        Standar Kurasi Resmi
                    </span>
                    <h3 class="font-heading font-extrabold text-gray-900 text-lg sm:text-xl mb-2.5">
                        Informasi Terverifikasi Langsung dari Sumber Resmi
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
                        Setiap program beasiswa dalam direktori Bertsi dikurasi dan dipreproses langsung dari portal
                        universitas terakreditasi Unggul/A dan instansi resmi, memastikan persyaratan dan batas waktu
                        pendaftaran akurat.
                    </p>
                </div>
            </div>

            <!-- SECONDARY STRIP: Keunggulan Sistem (5 Cols) -->
            <div
                class="lg:col-span-5 bg-white rounded-2xl border border-gray-200/80 hover:border-primary/40 hover:shadow-md transition-all duration-300 p-6 sm:p-8 flex flex-col justify-between shadow-xs">
                <div>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 border border-gray-200 mb-3">
                        Kategori Terfokus
                    </span>
                    <h3 class="font-heading font-extrabold text-gray-900 text-base sm:text-lg mb-3">
                        Jalur Prestasi & Bantuan Ekonomi
                    </h3>
                    <div class="space-y-2.5 text-xs text-gray-600">
                        <div class="flex items-start gap-2.5 bg-gray-50/70 p-2.5 rounded-xl border border-gray-100">
                            <span class="font-bold text-primary-dark shrink-0">1.</span>
                            <span><b>Jalur Prestasi:</b> Rekomendasi beasiswa untuk capaian akademik, kompetisi, dan bakat
                                minat.</span>
                        </div>
                        <div class="flex items-start gap-2.5 bg-gray-50/70 p-2.5 rounded-xl border border-gray-100">
                            <span class="font-bold text-primary-dark shrink-0">2.</span>
                            <span><b>Jalur Afirmasi / Ekonomi:</b> Bantuan pembiayaan studi untuk mahasiswa dari keluarga
                                prasejahtera.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Latest Scholarships Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16 relative z-10">
        <div class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 sm:p-8 lg:p-10">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400 block mb-1">
                        Direktori Terkini
                    </span>
                    <h2 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900">
                        Katalog Beasiswa Terbaru
                    </h2>
                    <p class="text-gray-500 text-xs sm:text-sm mt-1">
                        Daftar peluang beasiswa aktif yang siap didaftarkan oleh siswa
                    </p>
                </div>

                @guest
                    <x-button href="{{ route('login') }}" variant="outline" size="sm"
                        class="hidden sm:inline-flex font-semibold">
                        Lihat Semua Beasiswa &rarr;
                    </x-button>
                @endguest
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($beasiswas as $beasiswa)
                    <x-scholarship-card :beasiswa="$beasiswa" :showSimilarity="false" />
                @empty
                    <div class="col-span-full">
                        <x-empty-state mascot="Searching.png" title="Belum ada beasiswa aktif"
                            description="Silakan kembali lagi nanti untuk melihat pembaruan dan informasi beasiswa terbaru." />
                    </div>
                @endforelse
            </div>

            @guest
                <div class="mt-8 text-center sm:hidden">
                    <x-button href="{{ route('login') }}" variant="outline" size="md" block>
                        Lihat Semua Beasiswa &rarr;
                    </x-button>
                </div>
            @endguest
        </div>
    </div>
@endsection