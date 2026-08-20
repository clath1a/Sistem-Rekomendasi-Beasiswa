@extends('layouts.app')

@section('title', 'Beranda - Sistem Rekomendasi Beasiswa')

@section('content')
<!-- Hero Section -->
<div class="bg-gradient-to-br from-primary to-secondary pt-20 pb-24 text-white relative overflow-hidden">
    <!-- Decorative circles -->
    <div class="absolute top-0 right-0 -mt-20 -mr-20 w-96 h-96 bg-white opacity-10 rounded-full blur-3xl"></div>
    <div class="absolute bottom-0 left-0 -mb-20 -ml-20 w-80 h-80 bg-accent opacity-20 rounded-full blur-2xl"></div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="text-center max-w-3xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight mb-6 leading-tight">
                Temukan Beasiswa yang <span class="text-cream">Tepat</span> Untuk Masa Depanmu
            </h1>
            <p class="text-lg md:text-xl mb-10 text-white/90">
                Sistem rekomendasi cerdas kami akan menganalisa profil akademik dan minatmu untuk mencarikan beasiswa dengan tingkat kecocokan tertinggi.
            </p>
            @guest
                <div class="flex flex-col sm:flex-row justify-center gap-4">
                    <a href="{{ route('register') }}" class="bg-white text-primary hover:bg-cream hover:text-primary font-bold py-3 px-8 rounded-full shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-1">
                        Mulai Cari Beasiswa
                    </a>
                    <a href="{{ route('login') }}" class="bg-primary border border-white/30 text-white hover:bg-white/10 font-bold py-3 px-8 rounded-full transition-all">
                        Masuk
                    </a>
                </div>
            @else
                <a href="{{ route('recommendation.index') }}" class="bg-white text-primary hover:bg-cream font-bold py-3 px-8 rounded-full shadow-lg hover:shadow-xl transition-all inline-block transform hover:-translate-y-1">
                    Lihat Rekomendasi Saya
                </a>
            @endguest
        </div>
    </div>
</div>

<!-- Latest Scholarships Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 -mt-10 relative z-20">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <div class="flex justify-between items-end mb-8">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Beasiswa Terbaru</h2>
                <p class="text-gray-500 mt-1">Daftar beasiswa yang baru saja ditambahkan</p>
            </div>
            @guest
                <a href="{{ route('login') }}" class="text-primary hover:text-secondary font-medium hidden sm:block">Lihat Semua &rarr;</a>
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
                <div class="col-span-full py-12 text-center text-gray-500 bg-gray-50 rounded-xl border border-gray-100 border-dashed">
                    <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="text-lg font-medium">Belum ada beasiswa aktif.</p>
                </div>
            @endforelse
        </div>
        
        @guest
            <div class="mt-8 text-center sm:hidden">
                <a href="{{ route('login') }}" class="text-primary font-medium hover:underline">Lihat Semua Beasiswa &rarr;</a>
            </div>
        @endguest
    </div>
</div>
@endsection
