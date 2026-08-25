@extends('layouts.app')

@section('title', 'Detail Beasiswa - ' . $beasiswa->nama_beasiswa . ' | Bertsi')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <a href="{{ url()->previous() }}" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-primary mb-6 transition-colors">
        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        Kembali
    </a>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        @if($beasiswa->poster_url)
            <div class="h-64 w-full bg-gray-100">
                <img src="{{ $beasiswa->poster_url }}" alt="{{ $beasiswa->nama_beasiswa }}" class="w-full h-full object-cover">
            </div>
        @else
            <div class="h-36 w-full bg-gradient-to-r from-primary/10 via-accent/20 to-secondary/10 flex items-center justify-center">
                <img src="{{ asset('images/mascot/Hat.png') }}" alt="Beasiswa" class="h-16 w-auto drop-shadow-sm select-none">
            </div>
        @endif

        <div class="p-8 md:p-10">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                <div>
                    <span class="inline-block px-3 py-1 bg-accent/30 text-primary text-xs font-bold rounded-full mb-3 uppercase tracking-wide">
                        {{ $beasiswa->kategori ?? 'Umum' }}
                    </span>
                    <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900 leading-tight">{{ $beasiswa->nama_beasiswa }}</h1>
                    <p class="text-lg text-gray-600 mt-2 font-medium">{{ $beasiswa->penyelenggara_beasiswa }}</p>
                </div>
                
                @if($beasiswa->deadline_pendaftaran)
                    <div class="bg-red-50 border border-red-100 rounded-lg p-3 text-center min-w-[120px]">
                        <p class="text-xs text-red-500 font-bold uppercase tracking-wider mb-1">Deadline</p>
                        <p class="text-lg font-bold text-red-700">{{ date('d M Y', strtotime($beasiswa->deadline_pendaftaran)) }}</p>
                    </div>
                @endif
            </div>

            <div class="prose prose-primary max-w-none mt-8">
                <h3 class="text-xl font-bold text-gray-900 border-b border-gray-100 pb-2 mb-4">Deskripsi Beasiswa</h3>
                <div class="text-gray-700 leading-relaxed mb-8 whitespace-pre-line">
                    {{ $beasiswa->deskripsi_beasiswa ?? 'Tidak ada deskripsi' }}
                </div>

                <h3 class="text-xl font-bold text-gray-900 border-b border-gray-100 pb-2 mb-4">Kriteria Persyaratan</h3>
                <div class="text-gray-700 leading-relaxed mb-8 whitespace-pre-line">
                    {{ $beasiswa->kriteria_persyaratan ?? 'Tidak ada informasi persyaratan' }}
                </div>
            </div>

            <div class="mt-10 pt-8 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-sm text-gray-500">Dipublikasikan pada: {{ $beasiswa->created_at ? $beasiswa->created_at->format('d M Y') : '-' }}</p>
                
                @if($beasiswa->link_pendaftaran)
                    <a href="{{ $beasiswa->link_pendaftaran }}" target="_blank" rel="noopener noreferrer" class="w-full sm:w-auto text-center bg-primary hover:bg-opacity-90 text-white font-bold py-3 px-8 rounded-full transition-all shadow-md hover:shadow-lg">
                        Daftar Beasiswa Sekarang
                    </a>
                @else
                    <button disabled class="w-full sm:w-auto text-center bg-gray-300 text-gray-500 font-bold py-3 px-8 rounded-full cursor-not-allowed">
                        Link Pendaftaran Belum Tersedia
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
