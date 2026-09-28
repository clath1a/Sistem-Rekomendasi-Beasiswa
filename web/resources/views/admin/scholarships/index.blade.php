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
                Tambah, ubah kriteria, aktifkan/nonaktifkan, dan hapus program beasiswa.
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

    <!-- Filter & Search Bar -->
    <x-card class="mb-6 border-gray-100 p-5 shadow-xs">
        <form action="{{ route('admin.scholarships.index') }}" method="GET" class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <!-- 1. Search Keyword -->
                <div class="relative">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Cari Beasiswa</label>
                    <div class="relative">
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ request('search') }}" 
                            placeholder="Judul, kata kunci, syarat..." 
                            class="w-full pl-9 pr-3 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white"
                        >
                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>

                <!-- 2. Filter Penyelenggara / Universitas -->
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Penyelenggara / Universitas</label>
                    <div class="relative">
                        <input 
                            type="text" 
                            name="penyelenggara" 
                            value="{{ request('penyelenggara') }}" 
                            placeholder="Contoh: UNAIR, Djarum, Kemendikbud..." 
                            class="w-full pl-9 pr-3 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white"
                        >
                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                </div>

                <!-- 3. Filter Kategori -->
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Kategori</label>
                    <select name="kategori" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('kategori') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- 4. Filter Status Deadline -->
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Status Deadline</label>
                    <select name="deadline" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white">
                        <option value="">Semua Deadline</option>
                        <option value="open" {{ request('deadline') == 'open' ? 'selected' : '' }}>Masih Dibuka / Aktif</option>
                        <option value="upcoming" {{ request('deadline') == 'upcoming' ? 'selected' : '' }}>Deadline Terdekat (Segera Ditutup)</option>
                        <option value="closed" {{ request('deadline') == 'closed' ? 'selected' : '' }}>Sudah Ditutup / Berakhir</option>
                    </select>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                @if(request('search') || request('kategori') || request('penyelenggara') || request('deadline'))
                    <a href="{{ route('admin.scholarships.index') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-600 text-xs font-semibold hover:bg-gray-200 transition-colors">
                        Reset Filter
                    </a>
                @endif
                <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-primary text-white font-bold text-xs sm:text-sm hover:bg-primary-dark transition-colors shadow-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    Terapkan Filter
                </button>
            </div>
        </form>
    </x-card>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-xs overflow-hidden">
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
                            <td class="py-3 px-4 font-medium text-gray-500">
                                {{ $scholarships->firstItem() + $index }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-gray-900 block max-w-xs truncate" title="{{ $b->nama_beasiswa }}">
                                    {{ $b->nama_beasiswa }}
                                </span>
                                @if($b->link_pendaftaran)
                                    <a href="{{ $b->link_pendaftaran }}" target="_blank" class="text-[11px] text-primary hover:underline block truncate max-w-xs">
                                        🔗 {{ $b->link_pendaftaran }}
                                    </a>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-600">
                                {{ $b->penyelenggara_beasiswa ?? '-' }}
                            </td>
                            <td class="py-3 px-4">
                                <x-badge variant="{{ str_contains(strtolower($b->kategori), 'ekonomi') ? 'warning' : 'primary' }}" size="sm">
                                    {{ $b->kategori }}
                                </x-badge>
                            </td>
                            <td class="py-3 px-4">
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
                            <td class="py-3 px-4">
                                @if($b->status_aktif)
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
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
@endsection
