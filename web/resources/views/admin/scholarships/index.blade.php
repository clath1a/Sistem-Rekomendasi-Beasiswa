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
                Tambah, ubah kriteria, aktifkan/nonaktifkan, dan kelola seluruh program beasiswa.
            </p>
        </div>

        <a href="{{ route('admin.scholarships.create') }}" class="inline-flex items-center gap-2 px-4.5 py-2.5 rounded-xl bg-primary text-white font-bold text-xs sm:text-sm shadow-sm hover:bg-primary-dark transition-all whitespace-nowrap self-start sm:self-auto">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Beasiswa Baru</span>
        </a>
    </div>

    @if (session('success'))
        <x-alert type="success" class="mb-6">
            {{ session('success') }}
        </x-alert>
    @endif

    <!-- Interactive Filter & Search Section -->
    <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-xs mb-8 space-y-5">
        <form id="filterForm" action="{{ route('admin.scholarships.index') }}" method="GET" class="space-y-5">
            <!-- Hidden inputs for active pill filters -->
            <input type="hidden" name="kategori" id="inputKategori" value="{{ request('kategori') }}">
            <input type="hidden" name="deadline" id="inputDeadline" value="{{ request('deadline') }}">

            <!-- Row 1: Search Bar & Penyelenggara Dropdown -->
            <div class="flex flex-col md:flex-row gap-3 items-stretch">
                <!-- Search Input -->
                <div class="relative flex-1">
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="Cari berdasarkan judul beasiswa atau persyaratan..." 
                        class="w-full pl-10 pr-4 py-2.5 rounded-2xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-gray-50/50"
                    >
                    <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <!-- Penyelenggara / Universitas Dropdown (Auto-populated from DB) -->
                <div class="w-full md:w-72">
                    <select 
                        name="penyelenggara" 
                        onchange="document.getElementById('filterForm').submit()" 
                        class="w-full px-3.5 py-2.5 rounded-2xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-gray-50/50 cursor-pointer font-medium text-gray-700"
                    >
                        <option value="">🏛️ Semua Penyelenggara / Kampus</option>
                        @foreach($organizers as $org)
                            <option value="{{ $org }}" {{ request('penyelenggara') === $org ? 'selected' : '' }}>
                                {{ $org }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="px-5 py-2.5 rounded-2xl bg-primary text-white font-bold text-xs sm:text-sm hover:bg-primary-dark transition-colors shadow-xs whitespace-nowrap cursor-pointer">
                    Cari Beasiswa
                </button>
            </div>

            <!-- Row 2: Kategori Button Pills -->
            <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider shrink-0">Kategori:</span>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button 
                        type="button" 
                        onclick="setKategori('')" 
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-all cursor-pointer {{ !request('kategori') ? 'bg-primary text-white shadow-xs font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                    >
                        Semua Kategori
                    </button>
                    @foreach($categories as $cat)
                        <button 
                            type="button" 
                            onclick="setKategori('{{ $cat }}')" 
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-all cursor-pointer {{ request('kategori') === $cat ? 'bg-primary text-white shadow-xs font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        >
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Row 3: Deadline Status Button Pills -->
            <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider shrink-0">Status Deadline:</span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button 
                            type="button" 
                            onclick="setDeadline('')" 
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-all cursor-pointer {{ !request('deadline') ? 'bg-primary text-white shadow-xs font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        >
                            Semua
                        </button>
                        <button 
                            type="button" 
                            onclick="setDeadline('open')" 
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-all cursor-pointer flex items-center gap-1.5 {{ request('deadline') === 'open' ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        >
                            <span class="w-1.5 h-1.5 rounded-full {{ request('deadline') === 'open' ? 'bg-white' : 'bg-emerald-500' }}"></span>
                            Masih Dibuka
                        </button>
                        <button 
                            type="button" 
                            onclick="setDeadline('upcoming')" 
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-all cursor-pointer flex items-center gap-1.5 {{ request('deadline') === 'upcoming' ? 'bg-amber-600 text-white shadow-xs font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        >
                            <span class="w-1.5 h-1.5 rounded-full {{ request('deadline') === 'upcoming' ? 'bg-white' : 'bg-amber-500' }}"></span>
                            Deadline Terdekat
                        </button>
                        <button 
                            type="button" 
                            onclick="setDeadline('closed')" 
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-all cursor-pointer flex items-center gap-1.5 {{ request('deadline') === 'closed' ? 'bg-rose-600 text-white shadow-xs font-bold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        >
                            <span class="w-1.5 h-1.5 rounded-full {{ request('deadline') === 'closed' ? 'bg-white' : 'bg-rose-500' }}"></span>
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
    <div class="bg-white rounded-3xl border border-gray-100 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100 text-gray-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3.5 px-4">No</th>
                        <th class="py-3.5 px-4">Nama Program Beasiswa</th>
                        <th class="py-3.5 px-4">Penyelenggara / Kampus</th>
                        <th class="py-3.5 px-4">Kategori</th>
                        <th class="py-3.5 px-4">Deadline</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($scholarships as $index => $b)
                        <tr class="hover:bg-primary-subtle/20 transition-colors">
                            <td class="py-3.5 px-4 font-medium text-gray-500">
                                {{ $scholarships->firstItem() + $index }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-gray-900 block max-w-xs truncate" title="{{ $b->nama_beasiswa }}">
                                    {{ $b->nama_beasiswa }}
                                </span>
                                @if($b->link_pendaftaran)
                                    <a href="{{ $b->link_pendaftaran }}" target="_blank" class="text-[11px] text-primary hover:underline block truncate max-w-xs">
                                        🔗 {{ $b->link_pendaftaran }}
                                    </a>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-gray-600">
                                {{ $b->penyelenggara_beasiswa ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <x-badge variant="{{ str_contains(strtolower($b->kategori), 'ekonomi') ? 'warning' : 'primary' }}" size="sm">
                                    {{ $b->kategori }}
                                </x-badge>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($b->deadline_pendaftaran)
                                    @php
                                        $isPast = strtotime($b->deadline_pendaftaran) < strtotime(date('Y-m-d'));
                                    @endphp
                                    <span class="{{ $isPast ? 'text-rose-600 font-medium' : 'text-gray-700' }}">
                                        {{ date('d M Y', strtotime($b->deadline_pendaftaran)) }}
                                    </span>
                                    @if($isPast)
                                        <span class="block text-[10px] text-rose-500 font-medium">Lewat Deadline</span>
                                    @endif
                                @else
                                    <span class="text-gray-500">Terbuka / Tetap</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($b->status_aktif)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.scholarships.edit', $b->idbeasiswa) }}" class="p-1.5 rounded-lg text-primary hover:bg-primary/10 transition-colors" title="Edit Beasiswa">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>

                                    <form action="{{ route('admin.scholarships.destroy', $b->idbeasiswa) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus beasiswa ini?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition-colors cursor-pointer" title="Hapus Beasiswa">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
