@extends('layouts.app')

@section('title', 'Beranda - Bertsi')

@section('content')
<!-- Hero Section -->
<div class="relative overflow-hidden text-white pt-10 pb-16 md:pt-14 md:pb-20 shadow-inner" style="background: linear-gradient(135deg, #6B5B9E 0%, #8574B7 50%, #9B8EC7 100%);">
    <!-- Ambient glowing lights -->
    <div class="absolute -top-20 -right-20 w-80 h-80 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-[#B4D3D9]/20 rounded-full blur-3xl pointer-events-none"></div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
            <!-- Hero Text -->
            <div class="md:col-span-8 text-center md:text-left">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 backdrop-blur-md border border-white/30 text-xs font-semibold uppercase tracking-wider mb-3.5 text-white">
                    <span>✨ Solusi Cerdas Beasiswa</span>
                </div>
                <h1 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-extrabold tracking-tight mb-3 text-white leading-tight">
                    Temukan Beasiswa yang <span class="text-[#F8F5F0] underline decoration-[#B4D3D9] decoration-wavy decoration-2">Tepat</span> Untuk Masa Depanmu
                </h1>
                <p class="text-sm sm:text-base md:text-lg mb-6 text-white/95 leading-relaxed max-w-xl mx-auto md:mx-0">
                    Sistem rekomendasi cerdas Bertsi menganalisa profil akademik dan minat Anda untuk menemukan peluang beasiswa dengan kecocokan tertinggi.
                </p>
                @guest
                    <div class="flex flex-wrap items-center justify-center md:justify-start gap-3">
                        <a href="{{ route('register') }}" class="bg-white text-[#6B5B9E] hover:bg-[#F8F5F0] font-bold py-2.5 px-6 rounded-full shadow-md hover:shadow-lg transition-all text-sm sm:text-base">
                            Mulai Cari Beasiswa
                        </a>
                        <a href="{{ route('login') }}" class="bg-white/20 border border-white/40 text-white hover:bg-white/30 font-semibold py-2.5 px-6 rounded-full transition-all text-sm sm:text-base">
                            Masuk ke Akun
                        </a>
                    </div>
                @else
                    <a href="{{ route('recommendation.index') }}" class="bg-white text-[#6B5B9E] hover:bg-[#F8F5F0] font-bold py-2.5 px-6 rounded-full shadow-md hover:shadow-lg transition-all inline-block text-sm sm:text-base">
                        Lihat Rekomendasi Saya &rarr;
                    </a>
                @endguest
            </div>

            <!-- Hero Mascot Image -->
            <div class="md:col-span-4 flex justify-center items-center mt-4 md:mt-0">
                <div class="relative">
                    <div class="absolute inset-0 bg-white/20 rounded-full blur-xl transform scale-90"></div>
                    <img src="{{ asset('images/mascot/Happy.png') }}" alt="Maskot Bertsi" class="relative z-10 h-32 sm:h-40 md:h-48 w-auto object-contain drop-shadow-lg select-none">
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 3 Info Cards (1 Card Per Info) -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 sm:-mt-8 relative z-20 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
        <!-- Card 1: Media Informasi Saja -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-md border border-gray-100 hover:shadow-lg transition-all duration-200 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 text-primary flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-primary bg-purple-50 px-2.5 py-0.5 rounded-full">Informasi</span>
                </div>
                <h3 class="font-bold text-gray-900 text-base mb-1.5">Media Informasi</h3>
                <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">Website ini hadir membantu memberikan sarana informasi dan panduan rekomendasi beasiswa untuk mendukung studi Anda.</p>
            </div>
        </div>

        <!-- Card 2: Info Beasiswa Terpercaya -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-md border border-gray-100 hover:shadow-lg transition-all duration-200 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-green-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                    </div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 bg-green-50 px-2.5 py-0.5 rounded-full">Terpercaya</span>
                </div>
                <h3 class="font-bold text-gray-900 text-base mb-1.5">Info Beasiswa Terpercaya</h3>
                <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">Seluruh data beasiswa telah dikurasi dan diverifikasi langsung dari lembaga serta instansi penyelenggara resmi.</p>
            </div>
        </div>

        <!-- Card 3: Khusus Kampus Akreditasi A/Unggul -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-md border border-gray-100 hover:shadow-lg transition-all duration-200 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"></path>
                        </svg>
                    </div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-full">Akreditasi A</span>
                </div>
                <h3 class="font-bold text-gray-900 text-base mb-1.5">Kampus Akreditasi A/Unggul</h3>
                <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">Khusus menyajikan peluang beasiswa untuk universitas dan program studi yang terakreditasi A atau Unggul.</p>
            </div>
        </div>
    </div>
</div>

<!-- Latest Scholarships Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16 relative z-10">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
        <div class="flex justify-between items-end mb-6">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-gray-900">Beasiswa Terbaru</h2>
                <p class="text-gray-500 text-sm mt-1">Daftar beasiswa yang baru saja ditambahkan</p>
            </div>
            @guest
                <a href="{{ route('login') }}" class="text-primary hover:text-secondary text-sm font-semibold hidden sm:block">Lihat Semua &rarr;</a>
            @endguest
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($beasiswas as $beasiswa)
                <div class="border border-gray-100 rounded-xl overflow-hidden hover:shadow-md transition-shadow group flex flex-col h-full bg-white">
                    <div class="h-40 bg-accent/20 flex items-center justify-center relative overflow-hidden">
                        @if($beasiswa->poster_url)
                            <img src="{{ $beasiswa->poster_url }}" alt="{{ $beasiswa->nama_beasiswa }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        @else
                            <div class="w-16 h-16 bg-accent rounded-full flex items-center justify-center text-primary font-bold text-2xl group-hover:scale-110 transition-transform duration-300">
                                {{ substr($beasiswa->nama_beasiswa, 0, 1) }}
                            </div>
                        @endif
                        <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm px-3 py-1 rounded-full text-xs font-semibold text-primary">
                            {{ $beasiswa->kategori ?? 'Umum' }}
                        </div>
                    </div>
                    <div class="p-5 flex-grow flex flex-col">
                        <h3 class="font-bold text-lg text-gray-900 mb-1 line-clamp-2 group-hover:text-primary transition-colors">{{ $beasiswa->nama_beasiswa }}</h3>
                        <p class="text-sm text-gray-500 mb-4">{{ $beasiswa->penyelenggara_beasiswa }}</p>
                        
                        <div class="mt-auto flex justify-between items-center pt-4 border-t border-gray-50">
                            <span class="text-xs font-medium text-gray-500 bg-gray-50 px-2 py-1 rounded">
                                Deadline: {{ $beasiswa->deadline_pendaftaran ? date('d M Y', strtotime($beasiswa->deadline_pendaftaran)) : 'Tidak ada' }}
                            </span>
                            @auth
                                <a href="{{ route('scholarship.show', $beasiswa->idbeasiswa) }}" class="text-sm font-semibold text-primary hover:text-secondary">Detail</a>
                            @else
                                <a href="{{ route('login') }}" class="text-sm font-semibold text-primary hover:text-secondary">Login</a>
                            @endauth
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-10 text-center text-gray-500 bg-gray-50/70 rounded-xl border border-gray-100 border-dashed">
                    <img src="{{ asset('images/mascot/Searching.png') }}" alt="Mencari Beasiswa" class="mx-auto h-14 w-auto mb-2 opacity-90 drop-shadow-sm select-none">
                    <p class="text-base font-semibold text-gray-800">Belum ada beasiswa aktif.</p>
                    <p class="text-xs text-gray-500 mt-0.5">Silakan kembali lagi nanti untuk melihat update beasiswa terbaru.</p>
                </div>
            @endforelse
        </div>
        
        @guest
            <div class="mt-6 text-center sm:hidden">
                <a href="{{ route('login') }}" class="text-primary font-semibold text-sm hover:underline">Lihat Semua Beasiswa &rarr;</a>
            </div>
        @endguest
    </div>
</div>
@endsection
