@extends('layouts.app')

@section('title', 'Bertsi - Sistem Rekomendasi Beasiswa Cerdas')

@section('content')
    <!-- Hero Section -->
    <div class="relative overflow-hidden pt-12 pb-16 md:pt-20 md:pb-24 border-b border-gray-200/70 bg-linear-to-b from-white via-cream-light to-cream/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">
                <div class="lg:col-span-7 text-center lg:text-left">
                    <h1 class="font-heading text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-gray-900 leading-[1.15] mb-5">
                        Temukan Peluang <span class="text-primary-dark">Beasiswa</span> yang Relevan untukmu
                    </h1>

                    <p class="text-sm sm:text-base md:text-lg text-gray-600 leading-relaxed max-w-2xl mx-auto lg:mx-0 mb-8">
                        Bertsi membantu kamu menemukan beasiswa S1 yang paling sesuai berdasarkan asal sekolah,
                        kota asal, kampus tujuan, peminatan jurusan, prestasi, serta kebutuhan bantuan ekonomi.
                    </p>

                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-3.5">
                        @guest
                            <x-button href="{{ route('register') }}" variant="primary" size="lg" class="font-bold">
                                Mulai Cari Beasiswa &rarr;
                            </x-button>
                            <x-button href="{{ route('login') }}" variant="white" size="lg" class="font-semibold">
                                Masuk ke Akun
                            </x-button>
                        @else
                            <x-button href="{{ route('recommendation.index') }}" variant="primary" size="lg" class="font-bold">
                                Lihat Rekomendasi Saya &rarr;
                            </x-button>
                            <x-button href="{{ route('questionnaire.index') }}" variant="white" size="lg" class="font-semibold">
                                Edit Profil Diri
                            </x-button>
                        @endguest
                    </div>
                </div>

                <div class="lg:col-span-5 flex justify-center items-center">
                    <img src="{{ asset('images/mascot/Happy.png') }}" alt="Maskot Bertsi"
                        class="h-56 sm:h-64 md:h-72 lg:h-84 w-auto object-contain select-none transition-transform duration-300 hover:scale-[1.02]">
                </div>
            </div>
        </div>
    </div>

    <!-- Value Showcase -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 sm:-mt-8 relative z-20 mb-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-7 surface-card flex flex-col justify-between">
                <div>
                    <span class="reason-badge mb-3 uppercase tracking-wider text-[11px]">
                        Standar Kurasi Resmi
                    </span>
                    <h3 class="card-title mb-2.5">
                        Informasi Terverifikasi Langsung dari Sumber Resmi
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
                        Setiap program beasiswa dalam direktori Bertsi dikurasi langsung dari portal
                        universitas terakreditasi dan instansi resmi, memastikan persyaratan dan batas waktu
                        pendaftaran akurat.
                    </p>
                </div>
            </div>

            <div class="lg:col-span-5 surface-card flex flex-col justify-between">
                <div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 border border-gray-200 mb-3">
                        Kategori Terfokus
                    </span>
                    <h3 class="card-title mb-3">
                        Jalur Prestasi & Bantuan Ekonomi
                    </h3>
                    <div class="space-y-2.5 text-xs text-gray-600">
                        <div class="flex items-start gap-2.5 bg-gray-50/70 p-2.5 rounded-xl border border-gray-100">
                            <span class="font-bold text-primary-dark shrink-0">1.</span>
                            <span><b>Jalur Prestasi:</b> Rekomendasi beasiswa untuk capaian akademik, kompetisi, dan bakat minat.</span>
                        </div>
                        <div class="flex items-start gap-2.5 bg-gray-50/70 p-2.5 rounded-xl border border-gray-100">
                            <span class="font-bold text-primary-dark shrink-0">2.</span>
                            <span><b>Jalur Afirmasi / Ekonomi:</b> Bantuan pembiayaan studi untuk calon mahasiswa dari keluarga prasejahtera.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Latest Scholarships Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16 relative z-10">
        <div class="surface-card lg:p-10">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                <div>
                    <span class="section-tag-muted">Direktori Terkini</span>
                    <h2 class="section-title">Katalog Beasiswa Terbaru</h2>
                    <p class="text-gray-500 text-xs sm:text-sm mt-1">
                        Daftar peluang beasiswa aktif yang siap didaftarkan oleh siswa
                    </p>
                </div>

                @guest
                    <x-button href="{{ route('login') }}" variant="outline" size="sm" class="hidden sm:inline-flex font-semibold">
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
