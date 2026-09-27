@extends('layouts.app')

@section('title', 'Beranda - Bertsi Sistem Rekomendasi Beasiswa')

@section('content')
<!-- Hero Section -->
<div class="relative overflow-hidden text-white pt-12 pb-18 md:pt-16 md:pb-24 shadow-inner bg-gradient-to-br from-[#7E6EB2] via-primary to-secondary">
    <!-- Ambient glowing lights & grid overlay -->
    <div class="absolute inset-0 bg-grid-white opacity-20 pointer-events-none"></div>
    <div class="absolute -top-24 -right-24 w-96 h-96 bg-white/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-accent/25 rounded-full blur-3xl pointer-events-none"></div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
            <!-- Hero Text -->
            <div class="md:col-span-8 text-center md:text-left">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/20 backdrop-blur-md border border-white/30 text-xs font-semibold tracking-wide mb-4 text-white shadow-xs">
                    <span>✨ Solusi Cerdas Pencarian Beasiswa</span>
                </div>
                
                <h1 class="font-heading text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-extrabold tracking-tight mb-4 text-white leading-tight">
                    Temukan Beasiswa yang <span class="text-cream underline decoration-accent decoration-wavy decoration-2">Tepat</span> Untuk Masa Depanmu
                </h1>
                
                <p class="text-sm sm:text-base md:text-lg mb-8 text-white/95 leading-relaxed max-w-xl mx-auto md:mx-0">
                    Sistem rekomendasi cerdas Bertsi menganalisis latar belakang akademik, peminatan, serta prestasi Anda untuk mencocokkan peluang beasiswa terbaik.
                </p>

                @guest
                    <div class="flex flex-wrap items-center justify-center md:justify-start gap-3.5">
                        <x-button href="{{ route('register') }}" variant="white" size="lg" class="font-bold shadow-lg">
                            Mulai Cari Beasiswa Sekarang
                        </x-button>
                        <x-button href="{{ route('login') }}" variant="outline" size="lg" class="border-white/50 text-white hover:bg-white/20 hover:border-white">
                            Masuk ke Akun
                        </x-button>
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-center md:justify-start gap-3.5">
                        <x-button href="{{ route('recommendation.index') }}" variant="white" size="lg" class="font-bold shadow-lg">
                            Lihat Rekomendasi Saya &rarr;
                        </x-button>
                        <x-button href="{{ route('questionnaire.index') }}" variant="outline" size="lg" class="border-white/50 text-white hover:bg-white/20 hover:border-white">
                            Perbarui Profil
                        </x-button>
                    </div>
                @endguest
            </div>

            <!-- Hero Mascot Illustration -->
            <div class="md:col-span-4 flex justify-center items-center">
                <div class="relative group">
                    <div class="absolute inset-0 bg-white/20 rounded-full blur-2xl transform scale-95 group-hover:scale-105 transition-transform"></div>
                    <img 
                        src="{{ asset('images/mascot/Happy.png') }}" 
                        alt="Maskot Bertsi Senang" 
                        class="relative z-10 h-36 sm:h-48 md:h-56 w-auto object-contain drop-shadow-xl select-none transform transition-transform hover:-translate-y-1.5 duration-300"
                    >
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 3 Info / Feature Cards -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 sm:-mt-10 relative z-20 mb-10">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 sm:gap-6">
        <!-- Card 1: Media Informasi Saja -->
        <x-card hover class="flex flex-col justify-between border-primary/20">
            <div>
                <div class="flex items-center justify-between mb-3.5">
                    <div class="w-11 h-11 rounded-xl bg-primary-subtle text-primary-dark border border-primary/25 flex items-center justify-center shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <x-badge variant="primary" size="sm">Informasi</x-badge>
                </div>
                <h3 class="font-heading font-bold text-gray-900 text-base mb-1.5">Panduan & Media Informasi</h3>
                <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">Website ini hadir memberikan sarana informasi lengkap dan panduan rekomendasi beasiswa untuk mendukung masa depan studi Anda.</p>
            </div>
        </x-card>

        <!-- Card 2: Info Beasiswa Terpercaya -->
        <x-card hover class="flex flex-col justify-between border-accent/40">
            <div>
                <div class="flex items-center justify-between mb-3.5">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                    </div>
                    <x-badge variant="success" size="sm">Terverifikasi</x-badge>
                </div>
                <h3 class="font-heading font-bold text-gray-900 text-base mb-1.5">Beasiswa Resmi Terpercaya</h3>
                <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">Seluruh data beasiswa telah dikurasi dan diverifikasi langsung dari lembaga resmi, yayasan, dan instansi penyelenggara.</p>
            </div>
        </x-card>

        <!-- Card 3: Khusus Kampus Akreditasi A/Unggul -->
        <x-card hover class="flex flex-col justify-between border-secondary/30">
            <div>
                <div class="flex items-center justify-between mb-3.5">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"></path>
                        </svg>
                    </div>
                    <x-badge variant="warning" size="sm">Akreditasi A</x-badge>
                </div>
                <h3 class="font-heading font-bold text-gray-900 text-base mb-1.5">Kampus Akreditasi A / Unggul</h3>
                <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">Fokus menghadirkan program beasiswa berkualitas tinggi untuk perguruan tinggi dan program studi terakreditasi Unggul/A.</p>
            </div>
        </x-card>
    </div>
</div>

<!-- Latest Scholarships Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16 relative z-10">
    <div class="bg-white rounded-3xl shadow-xs border border-gray-100 p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div>
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                    <span class="text-xs font-bold uppercase tracking-wider text-primary">Koleksi Terupdate</span>
                </div>
                <h2 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900">Beasiswa Terbaru</h2>
                <p class="text-gray-500 text-xs sm:text-sm mt-1">Daftar peluang beasiswa yang baru saja ditambahkan dan aktif untuk pendaftaran</p>
            </div>
            
            @guest
                <x-button href="{{ route('login') }}" variant="light" size="sm" class="hidden sm:inline-flex font-semibold">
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
                <x-button href="{{ route('login') }}" variant="light" size="md" block>
                    Lihat Semua Beasiswa &rarr;
                </x-button>
            </div>
        @endguest
    </div>
</div>
@endsection
