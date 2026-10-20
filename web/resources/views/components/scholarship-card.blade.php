@props([
    'beasiswa',
    'rank' => null,
    'showSimilarity' => true,
])

@php
    $hasScore = $showSimilarity && isset($beasiswa->similarity_score);
    $score = $hasScore ? (float)$beasiswa->similarity_score : null;
@endphp

<div 
    class="scholarship-item-card group relative bg-white rounded-2xl border border-gray-200/90 overflow-hidden hover:border-gray-400/80 transition-colors duration-200 flex flex-col h-full"
    data-pemda="{{ !empty($beasiswa->is_pemda_asal) ? '1' : '0' }}"
    data-target="{{ !empty($beasiswa->is_target_daerah) ? '1' : '0' }}"
    data-ekonomi="{{ !empty($beasiswa->is_bantuan_ekonomi) ? '1' : '0' }}"
    data-prestasi="{{ !empty($beasiswa->is_prestasi) ? '1' : '0' }}"
>
    
    @if($rank)
        <!-- Ranking Ribbon/Badge -->
        <div class="absolute top-3 left-3 z-20">
            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-gray-900 text-white font-bold text-xs border border-white">
                #{{ $rank }}
            </span>
        </div>
    @endif

    <!-- Thumbnail & Header Banner (Solid, No Gradient) -->
    <div class="relative h-44 bg-gray-100 border-b border-gray-200/80 flex items-center justify-center overflow-hidden">
        @if(!empty($beasiswa->poster_url))
            <img 
                src="{{ $beasiswa->poster_url }}" 
                alt="{{ $beasiswa->nama_beasiswa }}" 
                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                loading="lazy"
            >
        @else
            <div class="w-14 h-14 rounded-xl bg-white border border-gray-200 flex items-center justify-center text-primary-dark font-extrabold text-2xl">
                {{ substr($beasiswa->nama_beasiswa ?? 'B', 0, 1) }}
            </div>
        @endif

        <!-- Category Badge -->
        <div class="absolute top-3 right-3 z-10">
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-white text-gray-800 border border-gray-200">
                {{ $beasiswa->kategori ?? 'Umum' }}
            </span>
        </div>

        @if($hasScore)
            <!-- Match Score Pill (Clean, No Dot) -->
            <div class="absolute bottom-3 right-3 bg-white px-2.5 py-1 rounded-lg border border-gray-200 flex items-center gap-1.5">
                <span class="text-[10px] font-medium text-gray-500">Kecocokan</span>
                <span class="text-xs font-extrabold text-emerald-700 font-mono">{{ number_format($score, 1) }}%</span>
            </div>
        @endif
    </div>

    <!-- Content Body -->
    <div class="p-5 sm:p-6 flex-1 flex flex-col justify-between">
        <div>
            <h3 class="font-heading font-bold text-lg text-gray-900 line-clamp-2 group-hover:text-primary transition-colors leading-snug mb-1.5">
                {{ $beasiswa->nama_beasiswa }}
            </h3>
            
            <p class="text-xs sm:text-sm text-gray-500 font-medium mb-2.5 flex items-center gap-1.5">
                <svg class="w-4 h-4 shrink-0 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="truncate">{{ $beasiswa->penyelenggara_beasiswa }}</span>
            </p>

            @if(!empty($beasiswa->match_reasons) && count($beasiswa->match_reasons) > 0)
                <!-- Match Reason Tags -->
                <div class="flex flex-wrap items-center gap-1.5 mb-3">
                    @foreach($beasiswa->match_reasons as $reason)
                        <span class="inline-flex items-center text-[10px] sm:text-[11px] font-semibold px-2 py-0.5 rounded-md bg-purple-50 text-primary-dark border border-purple-200/80">
                            {{ $reason }}
                        </span>
                    @endforeach
                </div>
            @endif

            @if(!empty($beasiswa->deskripsi_beasiswa))
                <p class="text-xs sm:text-sm text-gray-600 line-clamp-2 leading-relaxed mb-4">
                    {{ $beasiswa->deskripsi_beasiswa }}
                </p>
            @endif
        </div>

        <!-- Footer Info & Action -->
        <div class="pt-4 border-t border-gray-100 flex items-center justify-between gap-3 mt-auto">
            <div class="flex items-center gap-1 text-[11px] font-medium text-gray-500 bg-cream-dark/50 px-2.5 py-1 rounded-lg">
                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>
                    {{ !empty($beasiswa->deadline_pendaftaran) ? date('d M Y', strtotime($beasiswa->deadline_pendaftaran)) : 'Terbuka' }}
                </span>
            </div>

            @auth
                <x-button 
                    href="{{ route('scholarship.show', $beasiswa->idbeasiswa) }}" 
                    variant="light" 
                    size="sm"
                    class="font-semibold"
                >
                    Detail &rarr;
                </x-button>
            @else
                <x-button 
                    href="{{ route('login') }}" 
                    variant="outline" 
                    size="sm"
                    class="font-semibold"
                >
                    Lihat Detail
                </x-button>
            @endauth
        </div>
    </div>
</div>
