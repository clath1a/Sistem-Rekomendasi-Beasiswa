@extends('layouts.app')

@section('title', 'Detail Beasiswa - ' . $beasiswa->nama_beasiswa . ' | Bertsi')

@section('content')
    <div class="page-container-md">
        <!-- Back Navigation -->
        <div class="mb-6">
            <x-button href="{{ url()->previous() }}" variant="ghost" size="sm" class="text-gray-600 hover:text-primary pl-0">
                <x-slot:iconLeading>
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </x-slot:iconLeading>
                Kembali ke Daftar
            </x-button>
        </div>

        <!-- Scholarship Detail Card -->
        <div class="surface-card-flush">
            @if(!empty($beasiswa->poster_url))
                <div class="h-64 sm:h-80 w-full bg-gray-100 border-b border-gray-200 relative overflow-hidden">
                    <img src="{{ $beasiswa->poster_url }}" alt="{{ $beasiswa->nama_beasiswa }}" class="w-full h-full object-cover">
                </div>
            @else
                <div class="h-44 sm:h-52 w-full bg-gray-100 border-b border-gray-200 flex items-center justify-center">
                    <div class="w-16 h-16 rounded-2xl bg-white border border-gray-200 flex items-center justify-center">
                        <img src="{{ asset('images/mascot/Hat.png') }}" alt="Beasiswa" class="h-10 w-auto object-contain">
                    </div>
                </div>
            @endif

            <div class="p-6 sm:p-10">
                <!-- Header Info & Deadline -->
                <div class="flex flex-col md:flex-row md:items-start justify-between gap-6 pb-8 border-b border-gray-100">
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-3">
                            <x-category-badge :category="$beasiswa->kategori" size="sm" />
                            @if(isset($beasiswa->similarity_score))
                                <x-badge variant="success" size="sm">
                                    Kecocokan {{ number_format($beasiswa->similarity_score, 1) }}%
                                </x-badge>
                            @endif
                        </div>

                        <h1 class="section-title md:text-4xl leading-tight">
                            {{ $beasiswa->nama_beasiswa }}
                        </h1>

                        <p class="text-sm sm:text-base text-gray-600 mt-2 font-medium flex items-center gap-2">
                            <svg class="w-5 h-5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            {{ $beasiswa->penyelenggara_beasiswa }}
                        </p>

                        @if(!empty($beasiswa->match_reasons) && count($beasiswa->match_reasons) > 0)
                            <div class="mt-4 pt-3 border-t border-gray-100">
                                <span class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2">
                                    Kesesuaian dengan Profil Anda
                                </span>
                                <div class="flex flex-wrap items-center gap-2">
                                    @foreach($beasiswa->match_reasons as $reason)
                                        <span class="reason-badge">
                                            {{ $reason }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    @if(!empty($beasiswa->deadline_pendaftaran))
                        <div class="bg-rose-50/80 border border-rose-200/80 rounded-2xl p-4 text-center shrink-0 min-w-37.5">
                            <p class="text-[11px] text-rose-600 font-bold uppercase tracking-wider mb-1 flex items-center justify-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Batas Pendaftaran
                            </p>
                            <p class="text-base font-extrabold text-rose-700">
                                {{ date('d M Y', strtotime($beasiswa->deadline_pendaftaran)) }}
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Content Details -->
                <div class="py-8 space-y-8">
                    <div class="surface-panel">
                        <h2 class="font-heading text-lg font-bold text-gray-900 mb-3">Deskripsi Beasiswa</h2>
                        <div class="text-sm sm:text-base text-gray-700 leading-relaxed whitespace-pre-line">
                            {{ $beasiswa->deskripsi_beasiswa ?? 'Tidak ada deskripsi rinci untuk beasiswa ini.' }}
                        </div>
                    </div>

                    <div class="surface-panel">
                        <h2 class="font-heading text-lg font-bold text-gray-900 mb-3">Kriteria & Persyaratan</h2>
                        <div class="text-sm sm:text-base text-gray-700 leading-relaxed whitespace-pre-line">
                            {{ $beasiswa->kriteria_persyaratan ?? 'Tidak ada informasi persyaratan khusus.' }}
                        </div>
                    </div>
                </div>

                <!-- Action & Link Footer -->
                <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <p class="text-xs text-gray-400">
                        Dipublikasikan pada: {{ $beasiswa->created_at ? $beasiswa->created_at->format('d M Y') : '-' }}
                    </p>

                    @if(!empty($beasiswa->link_pendaftaran))
                        <x-button href="{{ $beasiswa->link_pendaftaran }}" target="_blank" rel="noopener noreferrer"
                            variant="primary" size="lg" class="w-full sm:w-auto font-bold"
                            data-confirm-link="Apakah Anda yakin ingin meninggalkan aplikasi Bertsi dan menuju ke situs resmi penyelenggara beasiswa?"
                            data-confirm-title="Meninggalkan Aplikasi"
                            data-confirm-type="warning"
                            data-confirm-text="Ya, Lanjutkan">
                            <x-slot:iconTrailing>
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </x-slot:iconTrailing>
                            Link Beasiswa
                        </x-button>
                    @else
                        <x-button disabled variant="ghost" size="lg"
                            class="w-full sm:w-auto bg-gray-100 text-gray-400 cursor-not-allowed">
                            Link Pendaftaran Belum Tersedia
                        </x-button>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
