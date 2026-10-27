@extends('layouts.app')

@section('title', 'Manajemen Beasiswa - Admin Bertsi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Header with Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-gray-500 hover:text-primary">&larr; Dashboard</a>
                <span class="text-gray-300">/</span>
                <span class="text-xs font-semibold text-primary">Kelola Beasiswa</span>
            </div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                Manajemen Data Beasiswa
            </h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                Tambah beasiswa via crawling website instansi, ubah kriteria, aktifkan/nonaktifkan, dan kelola seluruh program beasiswa.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <x-button href="{{ route('admin.crawler.index') }}" variant="primary" size="md" class="font-bold">
                <svg class="w-4 h-4 shrink-0 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                </svg>
                <span>Crawling Beasiswa Baru</span>
            </x-button>
        </div>
    </div>

    <!-- Interactive Filter & Search Section -->
    <div class="bg-white rounded-2xl border border-gray-200/90 p-6 mb-8 space-y-5">
        <form id="filterForm" action="{{ route('admin.scholarships.index') }}" method="GET" class="space-y-5">
            <!-- Hidden inputs for active pill filters -->
            <input type="hidden" name="kategori" id="inputKategori" value="{{ request('kategori') }}">
            <input type="hidden" name="deadline" id="inputDeadline" value="{{ request('deadline') }}">

            <!-- Row 1: Search Bar & Penyelenggara Dropdown -->
            <div class="flex flex-col md:flex-row gap-3 items-stretch">

                <!-- Penyelenggara / Universitas Dropdown (Auto-populated from DB) -->
                <div class="w-full md:w-72">
                    <select 
                        name="penyelenggara" 
                        onchange="document.getElementById('filterForm').submit()" 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-gray-50/50 cursor-pointer font-medium text-gray-700"
                    >
                        <option value="">Semua Penyelenggara / Kampus</option>
                        @foreach($organizers as $org)
                            <option value="{{ $org }}" {{ request('penyelenggara') === $org ? 'selected' : '' }}>
                                {{ $org }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Submit Button -->
                <x-button type="submit" variant="primary" size="md" class="whitespace-nowrap">
                    Cari Beasiswa
                </x-button>
            </div>

            <!-- Row 2: Kategori Button Pills -->
            <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider shrink-0">Kategori:</span>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button 
                        type="button" 
                        onclick="setKategori('')" 
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ !request('kategori') ? 'bg-primary text-white font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                    >
                        Semua Kategori
                    </button>
                    @foreach($categories as $cat)
                        <button 
                            type="button" 
                            onclick="setKategori('{{ $cat }}')" 
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ request('kategori') === $cat ? 'bg-primary text-white font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        >
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Row 3: Deadline Status Button Pills (No dots) -->
            <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider shrink-0">Status Deadline:</span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button 
                            type="button" 
                            onclick="setDeadline('')" 
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ !request('deadline') ? 'bg-primary text-white font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        >
                            Semua
                        </button>
                        <button 
                            type="button" 
                            onclick="setDeadline('open')" 
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ request('deadline') === 'open' ? 'bg-emerald-700 text-white font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        >
                            Masih Dibuka
                        </button>
                        <button 
                            type="button" 
                            onclick="setDeadline('upcoming')" 
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ request('deadline') === 'upcoming' ? 'bg-amber-600 text-white font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        >
                            Deadline Terdekat
                        </button>
                        <button 
                            type="button" 
                            onclick="setDeadline('closed')" 
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ request('deadline') === 'closed' ? 'bg-rose-700 text-white font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        >
                            Sudah Ditutup
                        </button>
                    </div>
                </div>

                @if(request('search') || request('kategori') || request('penyelenggara') || request('deadline'))
                    <a href="{{ route('admin.scholarships.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-rose-600 hover:text-rose-700 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Reset Semua Filter
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-gray-200/90 overflow-hidden shadow-xs">
        <!-- Table Top Header Toolbar: Judul & Tombol Retrain di Pojok Kanan Atas Table -->
        <div class="p-4 sm:px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white">
            <div class="flex items-center gap-3">
                <h2 class="font-heading font-extrabold text-sm sm:text-base text-gray-900">
                    Daftar Program Beasiswa
                </h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-primary/10 text-primary-dark">
                    {{ $scholarships->total() }} Total Beasiswa
                </span>
            </div>

            <!-- Tombol Retrain Seluruh Dataset di Pojok Kanan Atas Tabel -->
            <form action="{{ route('admin.scholarships.retrain-all') }}" method="POST" onsubmit="return confirm('Mulai proses sinkronisasi seluruh dataset beasiswa dari database ke CSV dan jalankan retraining model AI IndoBERT?');" class="inline">
                @csrf
                <button 
                    type="submit" 
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm shadow-xs transition-all active:scale-[0.98] cursor-pointer"
                    title="Sinkronkan seluruh beasiswa baru/edit ke CSV dan jalankan retraining model IndoBERT"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>Retrain Model AI (Semua Dataset)</span>
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100 text-gray-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3.5 px-4 w-12 text-center">No</th>
                        <th class="py-3.5 px-4 w-44">Institusi / Kampus</th>
                        <th class="py-3.5 px-4 w-60">Judul Beasiswa</th>
                        <th class="py-3.5 px-4 min-w-60">Info Beasiswa (Deskripsi & Kriteria)</th>
                        <th class="py-3.5 px-4 w-36">Kategori</th>
                        <th class="py-3.5 px-4 w-28">Status</th>
                        <th class="py-3.5 px-4 w-28 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($scholarships as $index => $b)
                        <tr class="hover:bg-primary-subtle/20 transition-colors">
                            <td class="py-3.5 px-4 font-medium text-gray-500 text-center">
                                {{ $scholarships->firstItem() + $index }}
                            </td>
                            <!-- Institusi -->
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-gray-900 block">
                                    {{ $b->penyelenggara_beasiswa ?? 'Umum' }}
                                </span>
                            </td>
                            <!-- Judul Beasiswa -->
                            <td class="py-3.5 px-4">
                                <span class="font-extrabold text-gray-900 block leading-snug" title="{{ $b->nama_beasiswa }}">
                                    {{ $b->nama_beasiswa }}
                                </span>
                                @if($b->link_pendaftaran)
                                    <a href="{{ $b->link_pendaftaran }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] text-primary hover:underline truncate max-w-xs mt-0.5">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                        <span>Link Pendaftaran Resmi</span>
                                    </a>
                                @endif
                            </td>
                            <!-- Info Beasiswa (Deskripsi & Kriteria) -->
                            <td class="py-3.5 px-4">
                                <div class="space-y-1">
                                    @php
                                        $infoText = $b->deskripsi_beasiswa ?: $b->kriteria_persyaratan;
                                    @endphp
                                    @if($infoText)
                                        <p class="text-xs text-gray-600 line-clamp-2 leading-relaxed" title="{{ $infoText }}">
                                            {{ \Illuminate\Support\Str::limit($infoText, 120) }}
                                        </p>
                                    @else
                                        <span class="text-gray-400 italic text-xs">Informasi detail belum diisi</span>
                                    @endif

                                    @if($b->kriteria_persyaratan && $b->deskripsi_beasiswa)
                                        <div class="text-[11px] text-gray-500 flex items-center gap-1">
                                            <span class="font-semibold text-gray-700">Syarat:</span>
                                            <span class="truncate max-w-50">{{ \Illuminate\Support\Str::limit($b->kriteria_persyaratan, 60) }}</span>
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <!-- Kategori (Kotak, Ungu/Kuning) -->
                            <td class="py-3.5 px-4">
                                @if(str_contains(strtolower($b->kategori ?? ''), 'ekonomi'))
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        {{ $b->kategori }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-purple-50 text-primary-dark border border-purple-200">
                                        {{ $b->kategori }}
                                    </span>
                                @endif
                            </td>
                            <!-- Status & Deadline -->
                            <td class="py-3.5 px-4">
                                @if($b->status_aktif)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                                        Nonaktif
                                    </span>
                                @endif
                                @if($b->deadline_pendaftaran)
                                    <span class="block text-[10px] text-gray-500 mt-1">
                                        {{ date('d M Y', strtotime($b->deadline_pendaftaran)) }}
                                    </span>
                                @endif
                            </td>
                            <!-- Aksi Edit, Retrain (Icon Aja), & Hapus -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a 
                                        href="{{ route('admin.scholarships.edit', $b->idbeasiswa) }}" 
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-primary/10 text-primary-dark hover:bg-primary hover:text-white transition-all text-xs font-bold" 
                                        title="Edit Beasiswa"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        Edit
                                    </a>

                                    <form action="{{ route('admin.scholarships.destroy', $b->idbeasiswa) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus beasiswa ini?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition-colors cursor-pointer" title="Hapus Beasiswa">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-gray-500">
                                <p class="text-sm font-medium">Tidak ditemukan data beasiswa yang sesuai dengan filter.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($scholarships->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $scholarships->links() }}
            </div>
        @endif
    </div>
</div>

<script>
function setKategori(value) {
    document.getElementById('inputKategori').value = value;
    document.getElementById('filterForm').submit();
}

function setDeadline(value) {
    document.getElementById('inputDeadline').value = value;
    document.getElementById('filterForm').submit();
}
</script>
@endsection
