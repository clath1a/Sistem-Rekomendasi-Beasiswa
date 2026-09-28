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

        <a href="{{ route('admin.scholarships.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary text-white font-bold text-xs sm:text-sm shadow-sm hover:bg-primary-dark transition-all self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Beasiswa Baru
        </a>
    </div>

    <!-- Filter & Search Bar -->
    <x-card class="mb-6 border-gray-100 p-4">
        <form action="{{ route('admin.scholarships.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}" 
                    placeholder="Cari judul beasiswa, penyelenggara, atau deskripsi..." 
                    class="w-full pl-10 pr-4 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary"
                >
                <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>

            <div class="w-full sm:w-56">
                <select name="kategori" class="w-full px-3 py-2 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ request('kategori') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="submit" variant="primary" size="sm" class="px-5 font-semibold">
                Filter
            </x-button>
            @if(request('search') || request('kategori'))
                <a href="{{ route('admin.scholarships.index') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-600 text-xs font-semibold hover:bg-gray-200 flex items-center justify-center">
                    Reset
                </a>
            @endif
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
                            <td class="py-3 px-4 text-gray-500">
                                {{ $b->deadline_pendaftaran ? date('d M Y', strtotime($b->deadline_pendaftaran)) : 'Terbuka' }}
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
                                        <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition-colors" title="Hapus Beasiswa">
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
                            <td colspan="7" class="py-10 text-center text-gray-500">
                                Tidak ditemukan data beasiswa yang sesuai.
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
