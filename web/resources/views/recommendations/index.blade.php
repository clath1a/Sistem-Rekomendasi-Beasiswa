@extends('layouts.app')

@section('title', 'Rekomendasi Beasiswa - Bertsi')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <!-- Header Banner Card -->
        <div
            class="bg-gradient-to-r from-primary-subtle via-white to-secondary-subtle rounded-3xl border border-primary/20 p-6 sm:p-8 md:p-10 shadow-xs mb-8 flex flex-col md:flex-row items-center justify-between gap-6 relative overflow-hidden">
            <!-- Ambient background circle -->
            <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-accent/20 rounded-full blur-3xl pointer-events-none">
            </div>

            <div class="relative z-10 max-w-2xl">
                <h1 class="font-heading text-2xl sm:text-3xl md:text-4xl font-extrabold text-gray-900 tracking-tight mb-3">
                    Rekomendasi Beasiswa Untuk Anda
                </h1>
                <p class="text-gray-600 text-xs sm:text-sm md:text-base leading-relaxed mb-4">
                    Peringkat beasiswa ini dipadukan dari representasi semantik IndoBERT dengan preferensi kota asal,
                    wilayah/kampus tujuan studi, serta kondisi ekonomi & prestasi Anda.
                </p>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('questionnaire.index') }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-gray-800 border border-gray-200/90 text-xs sm:text-sm font-semibold hover:bg-gray-50 hover:border-primary/40 transition-all shadow-2xs">
                        <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Ubah Profil
                    </a>
                </div>
            </div>

            <div class="shrink-0 relative z-10">
                <div class="relative">
                    <div class="absolute inset-0 bg-primary/20 rounded-full blur-xl transform scale-90"></div>
                    <img src="{{ asset('images/mascot/Matched.png') }}" alt="Maskot Cocok"
                        class="relative z-10 h-20 sm:h-24 md:h-28 w-auto object-contain drop-shadow-md select-none transform hover:scale-105 transition-transform duration-300">
                </div>
            </div>
        </div>

        <!-- Section Header above Recommendation Grid -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div>
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                    <span class="text-xs font-bold uppercase tracking-wider text-primary">Hasil Rekomendasi Terpilih</span>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900">
                        Daftar Rekomendasi Beasiswa
                    </h2>
                    @if($recommendations->isNotEmpty())
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-primary/10 text-primary-dark border border-primary/20">
                            {{ $recommendations->count() }} Beasiswa Tersedia
                        </span>
                    @endif
                </div>
                <p class="text-gray-500 text-xs sm:text-sm mt-1.5 leading-relaxed">
                    Berikut peluang beasiswa yang diurutkan berdasarkan tingkat kecocokan tertinggi dengan profil dan kuesioner Anda.
                </p>
            </div>

            @if($recommendations->isNotEmpty())
                <div class="hidden sm:inline-flex items-center gap-2 text-xs font-medium text-gray-500 bg-white border border-gray-200/90 rounded-xl px-3.5 py-2 shadow-2xs shrink-0">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Terurut dari skor tertinggi</span>
                </div>
            @endif
        </div>

        <!-- Recommendations Grid -->
        <div id="recommendationsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
            @forelse ($recommendations as $index => $beasiswa)
                <x-scholarship-card :beasiswa="$beasiswa" :rank="$index + 1" :showSimilarity="true" />
            @empty
                <div class="col-span-full">
                    <x-empty-state mascot="Sad.png" title="Belum Ada Rekomendasi yang Cocok"
                        description="Kami belum menemukan beasiswa yang sesuai dengan profil saat ini. Coba perbarui data profil atau jenjang pendidikan Anda."
                        :actionHref="route('questionnaire.index')" actionText="Perbarui Data Profil &rarr;"
                        actionVariant="primary" />
                </div>
            @endforelse
        </div>
    </div>
@endsection