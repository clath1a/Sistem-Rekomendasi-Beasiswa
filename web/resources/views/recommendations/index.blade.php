@extends('layouts.app')

@section('title', 'Rekomendasi Beasiswa - Bertsi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Header Banner Card -->
    <div class="bg-gradient-to-r from-primary-subtle via-white to-secondary-subtle rounded-3xl border border-primary/20 p-6 sm:p-8 md:p-10 shadow-xs mb-10 flex flex-col md:flex-row items-center justify-between gap-6 relative overflow-hidden">
        <!-- Ambient background circle -->
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-accent/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 max-w-2xl">
            <x-badge variant="primary" size="sm" class="mb-3">
                🎯 Hasil Pencocokan Cerdas
            </x-badge>
            <h1 class="font-heading text-2xl sm:text-3xl md:text-4xl font-extrabold text-gray-900 tracking-tight mb-3">
                Rekomendasi Beasiswa Untuk Anda
            </h1>
            <p class="text-gray-600 text-xs sm:text-sm md:text-base leading-relaxed mb-4">
                Berdasarkan data profil akademik, jenjang pendidikan, serta peminatan yang Anda simpan, berikut daftar program beasiswa yang memiliki tingkat kecocokan tertinggi.
            </p>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('recommendation.index', ['refresh' => 1]) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-primary text-white text-xs sm:text-sm font-semibold shadow-xs hover:bg-primary-dark transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Hitung Ulang Rekomendasi (Deep Learning)
                </a>
                <a href="{{ route('questionnaire.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white text-gray-700 border border-gray-200 text-xs sm:text-sm font-medium hover:bg-gray-50 transition-colors">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Edit Data Profil
                </a>
            </div>
        </div>

        <div class="shrink-0 relative z-10">
            <div class="relative">
                <div class="absolute inset-0 bg-primary/20 rounded-full blur-xl transform scale-90"></div>
                <img 
                    src="{{ asset('images/mascot/Matched.png') }}" 
                    alt="Maskot Cocok" 
                    class="relative z-10 h-20 sm:h-24 md:h-28 w-auto object-contain drop-shadow-md select-none transform hover:scale-105 transition-transform duration-300"
                >
            </div>
        </div>
    </div>

    <!-- Recommendations Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
        @forelse ($recommendations as $index => $beasiswa)
            <x-scholarship-card 
                :beasiswa="$beasiswa" 
                :rank="$index + 1" 
                :showSimilarity="true" 
            />
        @empty
            <div class="col-span-full">
                <x-empty-state 
                    mascot="Sad.png"
                    title="Belum Ada Rekomendasi yang Cocok"
                    description="Kami belum menemukan beasiswa yang sesuai dengan profil saat ini. Coba perbarui data profil atau jenjang pendidikan Anda."
                    :actionHref="route('questionnaire.index')"
                    actionText="Perbarui Data Profil &rarr;"
                    actionVariant="primary"
                />
            </div>
        @endforelse
    </div>
</div>
@endsection
