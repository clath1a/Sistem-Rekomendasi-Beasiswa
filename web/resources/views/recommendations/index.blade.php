@extends('layouts.app')

@section('title', 'Rekomendasi Beasiswa - Bertsi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="bg-white rounded-2xl border border-gray-100 p-6 md:p-8 shadow-sm mb-10 flex flex-col md:flex-row items-center justify-between gap-6">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 text-primary text-xs font-bold uppercase tracking-wider mb-3">
                <span>🎯 Hasil Analisis Cerdas</span>
            </div>
            <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900 mb-2">Rekomendasi Beasiswa Anda</h1>
            <p class="text-gray-600 text-sm md:text-base max-w-2xl leading-relaxed">Berdasarkan profil yang telah Anda isi, berikut daftar beasiswa dengan kecocokan tertinggi untuk Anda.</p>
        </div>
        <div class="flex-shrink-0 flex items-center justify-center">
            <img src="{{ asset('images/mascot/Matched.png') }}" alt="Maskot Cocok" class="h-16 md:h-20 w-auto object-contain drop-shadow-sm select-none">
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @forelse ($recommendations as $index => $beasiswa)
            <div class="bg-white border border-gray-100 rounded-2xl overflow-hidden hover:shadow-lg transition-all group flex flex-col h-full transform hover:-translate-y-1 relative">
                
                <!-- Rank Badge -->
                <div class="absolute -top-3 -left-3 w-10 h-10 bg-secondary rounded-full flex items-center justify-center text-white font-bold text-lg shadow-md z-10 border-4 border-cream">
                    #{{ $index + 1 }}
                </div>

                <div class="h-48 bg-accent/20 flex items-center justify-center relative overflow-hidden">
                    @if($beasiswa->poster_url)
                        <img src="{{ $beasiswa->poster_url }}" alt="{{ $beasiswa->nama_beasiswa }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-20 h-20 bg-white/50 rounded-full flex items-center justify-center text-primary font-bold text-3xl">
                            {{ substr($beasiswa->nama_beasiswa, 0, 1) }}
                        </div>
                    @endif
                    
                    <!-- Match Score Badge -->
                    <div class="absolute bottom-4 right-4 bg-white/95 backdrop-blur-sm px-4 py-2 rounded-lg shadow-sm border border-gray-100 flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full border-4 border-green-400 border-t-transparent flex items-center justify-center animate-spin" style="animation-duration: 3s; border-color: #9B8EC7 transparent #9B8EC7 #9B8EC7;"></div>
                        <div>
                            <p class="text-xs text-gray-500 font-medium">Tingkat Kecocokan</p>
                            <p class="font-bold text-primary">{{ number_format($beasiswa->similarity_score, 1) }}%</p>
                        </div>
                    </div>
                </div>

                <div class="p-6 flex-grow flex flex-col">
                    <div class="text-xs font-semibold text-secondary mb-2 uppercase tracking-wider">{{ $beasiswa->kategori ?? 'Umum' }}</div>
                    <h3 class="font-bold text-xl text-gray-900 mb-2 leading-tight group-hover:text-primary transition-colors">{{ $beasiswa->nama_beasiswa }}</h3>
                    <p class="text-sm text-gray-500 font-medium mb-4 flex items-center gap-2">
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        {{ $beasiswa->penyelenggara_beasiswa }}
                    </p>
                    
                    <p class="text-gray-600 text-sm mb-6 line-clamp-3">
                        {{ $beasiswa->deskripsi_beasiswa ?? 'Tidak ada deskripsi tersedia.' }}
                    </p>
                    
                    <div class="mt-auto">
                        <a href="{{ route('scholarship.show', $beasiswa->idbeasiswa) }}" class="block w-full py-2.5 px-4 bg-primary/10 hover:bg-primary text-primary hover:text-white border border-primary/20 text-center rounded-lg font-medium transition-colors">
                            Lihat Detail Beasiswa
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-gray-100 shadow-sm">
                <img src="{{ asset('images/mascot/Sad.png') }}" alt="Belum ada beasiswa" class="mx-auto h-16 w-auto mb-3 drop-shadow-sm">
                <h3 class="text-lg font-bold text-gray-900 mb-1.5">Belum Ada Rekomendasi</h3>
                <p class="text-gray-500 text-sm mb-5">Kami belum menemukan beasiswa yang cocok dengan profil Anda saat ini.</p>
                <a href="{{ route('questionnaire.index') }}" class="inline-block bg-primary text-white text-sm font-medium py-2 px-5 rounded-full hover:bg-opacity-90 shadow-sm transition-colors">
                    Perbarui Profil
                </a>
            </div>
        @endforelse
    </div>
</div>
@endsection
