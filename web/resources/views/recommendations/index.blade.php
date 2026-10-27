@extends('layouts.app')

@section('title', 'Rekomendasi Beasiswa - Bertsi')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <!-- Header Banner Card (Solid, No Gradients, No Shadows) -->
        <div
            class="bg-white rounded-2xl border border-gray-200/90 p-6 sm:p-8 md:p-10 mb-8 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="max-w-2xl">
                <span class="text-xs font-semibold uppercase tracking-wider text-primary-dark block mb-1">
                    Hasil Analisis Kecocokan AI IndoBERT
                </span>
                <h1 class="font-heading text-2xl sm:text-3xl md:text-4xl font-extrabold text-gray-900 tracking-tight mb-3">
                    Rekomendasi Beasiswa Terpilih
                </h1>
                <p class="text-gray-600 text-xs sm:text-sm md:text-base leading-relaxed mb-4">
                    Peringkat beasiswa ini dipadukan dari representasi semantik IndoBERT dengan preferensi kota asal,
                    wilayah/kampus tujuan studi, serta kondisi ekonomi & prestasi Anda.
                </p>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('questionnaire.index') }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gray-50 text-gray-800 border border-gray-200 text-xs sm:text-sm font-semibold hover:bg-gray-100 hover:border-gray-300 transition-colors">
                        <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Ubah Data Profil & Kuesioner
                    </a>
                </div>
            </div>

            <div class="shrink-0">
                <img src="{{ asset('images/mascot/Matched.png') }}" alt="Maskot Bertsi"
                    class="h-20 sm:h-24 md:h-28 w-auto object-contain select-none">
            </div>
        </div>

        <!-- Section Header (Pure text, no dots, no icon tiles) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-gray-500 block mb-1">
                    Peringkat Terkini
                </span>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900">
                        Daftar Rekomendasi
                    </h2>
                    @if($recommendations->isNotEmpty())
                        <span
                            class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-bold bg-primary/10 text-primary-dark border border-primary/20">
                            {{ $recommendations->count() }} Program Tersedia
                        </span>
                    @endif
                </div>
            </div>

            @if($recommendations->isNotEmpty())
                <div
                    class="hidden sm:inline-flex items-center text-xs font-medium text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-3 py-1.5 shrink-0">
                    <span>Terurut dari skor kecocokan tertinggi</span>
                </div>
            @endif
        </div>

        @if($recommendations->isEmpty())
            <div class="bg-white rounded-2xl border border-gray-200/90 p-8 sm:p-12">
                <x-empty-state mascot="Sad.png" title="Belum Ada Rekomendasi yang Cocok"
                    description="Kami belum menemukan beasiswa yang sesuai dengan profil saat ini. Coba perbarui data profil atau jenjang pendidikan Anda."
                    :actionHref="route('questionnaire.index')" actionText="Perbarui Data Profil &rarr;"
                    actionVariant="primary" />
            </div>
        @else
            @php
                $topMatch = $recommendations->first();
                $otherMatches = $recommendations->slice(1);
            @endphp

            <!-- 1 UTAMA (LEBIH BESAR): Top Rank Match Spotlight -->
            <div class="bg-white rounded-2xl border-2 border-primary/40 overflow-hidden p-6 sm:p-8 mb-8">
                <div class="flex flex-col md:flex-row gap-6 items-start">
                    <!-- Top Match Poster/Badge -->
                    <div class="w-full md:w-72 shrink-0">
                        <div
                            class="relative h-44 rounded-xl bg-gray-100 border border-gray-200 overflow-hidden flex items-center justify-center">
                            @if(!empty($topMatch->poster_url))
                                <img src="{{ $topMatch->poster_url }}" alt="{{ $topMatch->nama_beasiswa }}"
                                    class="w-full h-full object-cover">
                            @else
                                <span class="font-heading font-extrabold text-4xl text-primary-dark">
                                    {{ substr($topMatch->nama_beasiswa ?? 'B', 0, 1) }}
                                </span>
                            @endif
                            <div class="absolute top-3 left-3">
                                <span class="px-2.5 py-1 rounded bg-gray-900 text-white font-bold text-xs">
                                    #1 Rekomendasi Utama
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Top Match Content Details -->
                    <div class="flex-1 flex flex-col justify-between h-full">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span
                                    class="px-2.5 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-800 border border-gray-200">
                                    {{ $topMatch->kategori ?? 'Umum' }}
                                </span>
                                @if(isset($topMatch->similarity_score))
                                    <span
                                        class="px-2.5 py-0.5 rounded text-xs font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200 font-mono">
                                        Skor Kecocokan: {{ number_format((float) $topMatch->similarity_score, 1) }}%
                                    </span>
                                @endif
                            </div>

                            <h3 class="font-heading font-extrabold text-xl sm:text-2xl text-gray-900 mb-2 leading-snug">
                                {{ $topMatch->nama_beasiswa }}
                            </h3>

                            <p class="text-xs sm:text-sm text-gray-500 font-medium mb-3">
                                Penyelenggara: <span
                                    class="text-gray-800 font-semibold">{{ $topMatch->penyelenggara_beasiswa }}</span>
                            </p>

                            @if(!empty($topMatch->match_reasons) && count($topMatch->match_reasons) > 0)
                                <div class="flex flex-wrap items-center gap-1.5 mb-3">
                                    @foreach($topMatch->match_reasons as $reason)
                                        <span
                                            class="inline-flex items-center text-xs font-semibold px-2 py-0.5 rounded bg-purple-50 text-primary-dark border border-purple-200">
                                            {{ $reason }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            @if(!empty($topMatch->deskripsi_beasiswa))
                                <p class="text-xs sm:text-sm text-gray-600 line-clamp-3 leading-relaxed mb-4">
                                    {{ $topMatch->deskripsi_beasiswa }}
                                </p>
                            @endif
                        </div>

                        <div class="pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
                            <span class="text-xs text-gray-500">
                                Batas Pendaftaran: <span
                                    class="font-semibold text-gray-800">{{ !empty($topMatch->deadline_pendaftaran) ? date('d M Y', strtotime($topMatch->deadline_pendaftaran)) : 'Terbuka' }}</span>
                            </span>
                            @auth
                                <x-button href="{{ route('scholarship.show', $topMatch->idbeasiswa) }}" variant="primary" size="sm"
                                    class="font-bold">
                                    Lihat Detail Beasiswa Utama &rarr;
                                </x-button>
                            @else
                                <x-button href="{{ route('login') }}" variant="primary" size="sm" class="font-bold">
                                    Masuk untuk Detail &rarr;
                                </x-button>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recommendations Grid for Other Matches -->
            @if($otherMatches->isNotEmpty())
                <div class="mb-4">
                    <h3 class="font-heading font-bold text-lg text-gray-900">
                        Peluang Beasiswa Lainnya
                    </h3>
                    <p class="text-xs text-gray-500">Pilihan program lain yang juga sesuai dengan kriteria Anda</p>
                </div>
                <div id="recommendationsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($otherMatches as $index => $beasiswa)
                        <x-scholarship-card :beasiswa="$beasiswa" :rank="$index + 2" :showSimilarity="true" />
                    @endforeach
                </div>
            @endif
        @endif
    </div>
@endsection