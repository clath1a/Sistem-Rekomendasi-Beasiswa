@extends('layouts.app')

@section('title', 'Rekomendasi Beasiswa - Bertsi')

@section('content')
    <div class="page-container">
        <!-- Header Banner Card -->
        <div class="banner-card">
            <div class="max-w-2xl">
                <span class="section-tag">Hasil Pencocokan Profil Anda</span>
                <h1 class="section-title md:text-4xl mb-3">
                    Rekomendasi Beasiswa Terpilih
                </h1>
                <p class="text-gray-600 text-xs sm:text-sm md:text-base leading-relaxed mb-4">
                    Peringkat beasiswa ini disusun dan disaring berdasarkan kesesuaian dengan profil Anda, mulai dari
                    kampus tujuan, peminatan jurusan, kota asal, hingga kondisi ekonomi &amp; prestasi yang Anda miliki.
                </p>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('questionnaire.index') }}" id="btnEditProfile"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gray-50 text-gray-800 border border-gray-200 text-xs sm:text-sm font-semibold hover:bg-gray-100 transition-colors">
                        <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Edit Profil Diri
                    </a>

                    @if(Auth::check() && Auth::user()->role === 'siswa')
                        <form action="{{ route('recommendation.refresh') }}" method="POST" id="refreshRecommendationForm"
                            onsubmit="return handleRefreshRecommendation(this);">
                            @csrf
                            <button type="submit" id="btnRefreshRecommendation"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary text-white border border-primary text-xs sm:text-sm font-semibold hover:bg-primary-dark transition-colors disabled:opacity-70 cursor-pointer">
                                <svg class="w-4 h-4 refresh-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span class="refresh-label">Rekomendasi Ulang</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="shrink-0">
                <img src="{{ asset('images/mascot/Matched.png') }}" alt="Maskot Bertsi"
                    class="h-20 sm:h-24 md:h-28 w-auto object-contain select-none">
            </div>
        </div>

        <!-- Section Header -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
            <div>
                <span class="section-tag-muted">Peringkat Terkini</span>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="section-title">Daftar Rekomendasi</h2>
                    @if($recommendations->isNotEmpty())
                        <span class="reason-badge">
                            {{ $recommendations->count() }} Program Tersedia
                        </span>
                    @endif
                </div>
            </div>

            @if($recommendations->isNotEmpty())
                <div class="hidden sm:inline-flex items-center text-xs font-medium text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-3 py-1.5 shrink-0">
                    <span>Terurut dari skor kecocokan tertinggi</span>
                </div>
            @endif
        </div>

        @if($recommendations->isEmpty())
            <div class="surface-card sm:p-12">
                <x-empty-state mascot="Sad.png" title="Belum Ada Rekomendasi yang Cocok"
                    description="Kami belum menemukan beasiswa yang sesuai dengan profil saat ini. Coba perbarui data profil Anda."
                    :actionHref="route('questionnaire.index')" actionText="Edit Profil Diri &rarr;"
                    actionVariant="primary" />
            </div>
        @else
            @php
                $topMatch = $recommendations->first();
                $otherMatches = $recommendations->slice(1);
            @endphp

            <!-- #1 Top Rank Match Spotlight -->
            <div class="spotlight-card">
                <div class="flex flex-col md:flex-row gap-6 items-start">
                    <div class="w-full md:w-72 shrink-0">
                        <div class="relative h-44 rounded-xl bg-gray-100 border border-gray-200 overflow-hidden flex items-center justify-center">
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

                    <div class="flex-1 flex flex-col justify-between h-full">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <x-category-badge :category="$topMatch->kategori" size="sm" />
                                @if(isset($topMatch->similarity_score))
                                    <span class="score-badge">
                                        Skor Kecocokan: {{ number_format((float) $topMatch->similarity_score, 1) }}%
                                    </span>
                                @endif
                            </div>

                            <h3 class="font-heading font-extrabold text-xl sm:text-2xl text-gray-900 mb-2 leading-snug">
                                {{ $topMatch->nama_beasiswa }}
                            </h3>

                            <p class="text-xs sm:text-sm text-gray-500 font-medium mb-3">
                                Penyelenggara: <span class="text-gray-800 font-semibold">{{ $topMatch->penyelenggara_beasiswa }}</span>
                            </p>

                            @if(!empty($topMatch->deskripsi_beasiswa))
                                <p class="text-xs sm:text-sm text-gray-600 line-clamp-3 leading-relaxed mb-4">
                                    {{ $topMatch->deskripsi_beasiswa }}
                                </p>
                            @endif
                        </div>

                        <div class="pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
                            <span class="text-xs text-gray-500">
                                Batas Pendaftaran: <span class="font-semibold text-gray-800">{{ !empty($topMatch->deadline_pendaftaran) ? date('d M Y', strtotime($topMatch->deadline_pendaftaran)) : 'Terbuka' }}</span>
                            </span>
                            @auth
                                <x-button href="{{ route('scholarship.show', $topMatch->idbeasiswa) }}" variant="primary" size="sm" class="font-bold">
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
                    <h3 class="font-heading font-bold text-lg text-gray-900">Peluang Beasiswa Lainnya</h3>
                    <p class="text-xs text-gray-500">Pilihan program lain yang juga sesuai dengan kriteria Anda</p>
                </div>
                <div id="recommendationsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($otherMatches as $beasiswa)
                        <x-scholarship-card :beasiswa="$beasiswa" :rank="$loop->iteration + 1" :showSimilarity="true" />
                    @endforeach
                </div>
            @endif
        @endif
    </div>

    <script>
        function handleRefreshRecommendation(form) {
            if (form.dataset.confirmed === '1') {
                return true;
            }
            window.showConfirmPopup('Hitung ulang rekomendasi beasiswa berdasarkan data profil Anda saat ini?', {
                title: 'Rekomendasi Ulang',
                type: 'info',
                confirmText: 'Ya, Hitung Ulang'
            }).then((ok) => {
                if (!ok) return;
                const btn = form.querySelector('#btnRefreshRecommendation');
                btn.disabled = true;
                btn.querySelector('.refresh-icon').classList.add('animate-spin');
                btn.querySelector('.refresh-label').textContent = 'Sedang memproses...';
                form.dataset.confirmed = '1';
                form.submit();
            });
            return false;
        }
    </script>
@endsection
