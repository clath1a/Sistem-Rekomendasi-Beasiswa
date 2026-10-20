@extends('layouts.app')

@section('title', 'Bertsi - Sistem Rekomendasi Beasiswa Cerdas')

@section('content')
<!-- Hero Section (Solid Dark, No Gradients, No Blur Circles) -->
<div class="relative overflow-hidden text-white pt-12 pb-16 md:pt-16 md:pb-20 bg-[#1E1938] border-b border-gray-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
            <!-- Hero Text -->
            <div class="md:col-span-8 text-center md:text-left">
                
                <h1 class="font-heading text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-extrabold tracking-tight mb-4 text-white leading-tight">
                    Temukan Peluang Beasiswa yang Relevan dengan Profil Anda
                </h1>
                
                <p class="text-sm sm:text-base md:text-lg mb-8 text-gray-300 leading-relaxed max-w-2xl mx-auto md:mx-0">
                    Sistem rekomendasi Bertsi memadukan representasi semantik IndoBERT dengan preferensi jenjang studi, kota asal, serta kriteria prestasi dan bantuan ekonomi secara terukur.
                </p>

                @guest
                    <div class="flex flex-wrap items-center justify-center md:justify-start gap-3.5">
                        <x-button href="{{ route('register') }}" variant="primary" size="lg" class="font-bold">
                            Mulai Cari Beasiswa
                        </x-button>
                        <x-button href="{{ route('login') }}" variant="white" size="lg" class="font-semibold">
                            Masuk ke Akun
                        </x-button>
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-center md:justify-start gap-3.5">
                        <x-button href="{{ route('recommendation.index') }}" variant="primary" size="lg" class="font-bold">
                            Lihat Rekomendasi Saya &rarr;
                        </x-button>
                        <x-button href="{{ route('questionnaire.index') }}" variant="white" size="lg" class="font-semibold">
                            Perbarui Profil
                        </x-button>
                    </div>
                @endguest
            </div>

            <!-- Hero Mascot Illustration -->
            <div class="md:col-span-4 flex justify-center items-center">
                <img 
                    src="{{ asset('images/mascot/Happy.png') }}" 
                    alt="Maskot Bertsi" 
                    class="h-36 sm:h-48 md:h-56 w-auto object-contain select-none"
                >
            </div>
        </div>
    </div>
</div>

<!-- Asymmetric Value Showcase (Replaces 3 Identical Cards: 1 Primary Card + Secondary Strip) -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 sm:-mt-8 relative z-20 mb-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- 1 UTAMA (LEBIH BESAR): Kurasi & Pipeline AI (7 Cols) -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-200/90 p-6 sm:p-7 flex flex-col justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-primary-dark block mb-1">
                    Standar Kurasi Resmi
                </span>
                <h3 class="font-heading font-extrabold text-gray-900 text-lg sm:text-xl mb-2">
                    Informasi Terverifikasi Langsung dari Sumber Resmi
                </h3>
                <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
                    Setiap program beasiswa dalam direktori Bertsi dikurasi dan dipreproses langsung dari portal universitas terakreditasi Unggul/A dan instansi resmi, memastikan persyaratan dan batas waktu pendaftaran akurat.
                </p>
            </div>
            <div class="pt-4 mt-4 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                <span>Model AI: IndoBERT (768-D Semantic Vectors)</span>
                <span class="font-semibold text-emerald-700">Terbuka untuk Umum</span>
            </div>
        </div>

        <!-- SECONDARY STRIP: Keunggulan Sistem (5 Cols) -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-200/90 p-6 sm:p-7 flex flex-col justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 block mb-1">
                    Kategori Terfokus
                </span>
                <h3 class="font-heading font-extrabold text-gray-900 text-base sm:text-lg mb-3">
                    Jalur Prestasi & Bantuan Ekonomi
                </h3>
                <div class="space-y-2.5 text-xs text-gray-600">
                    <div class="flex items-start gap-2">
                        <span class="font-bold text-gray-900 shrink-0">1.</span>
                        <span><b>Jalur Prestasi:</b> Rekomendasi beasiswa untuk capaian akademik, kompetisi, dan bakat minat.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="font-bold text-gray-900 shrink-0">2.</span>
                        <span><b>Jalur Afirmasi / Ekonomi:</b> Bantuan pembiayaan studi untuk mahasiswa dari keluarga prasejahtera.</span>
                    </div>
                </div>
            </div>
            <div class="pt-3 mt-3 border-t border-gray-100 text-xs font-semibold text-primary">
                Pencocokan Otomatis via Kuesioner Profil &rarr;
            </div>
        </div>
    </div>
</div>

<!-- Latest Scholarships Section (Pure text heading, no dot, no shadow) -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16 relative z-10">
    <div class="bg-white rounded-2xl border border-gray-200/90 p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-gray-500 block mb-1">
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
                    <x-empty-state 
                        mascot="Searching.png"
                        title="Belum ada beasiswa aktif"
                        description="Silakan kembali lagi nanti untuk melihat pembaruan dan informasi beasiswa terbaru."
                    />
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
