@extends('layouts.app')

@section('title', 'Kelola Akun Pengguna - Admin Bertsi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-gray-500 hover:text-primary">&larr; Kembali ke Dashboard</a>
            </div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                Kelola Akun Pengguna
            </h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                Daftar semua akun siswa dan administrator yang terdaftar dalam sistem.
            </p>
        </div>

        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 px-4.5 py-2.5 rounded-xl bg-primary text-white font-bold text-xs sm:text-sm shadow-sm hover:bg-primary-dark transition-all whitespace-nowrap self-start sm:self-auto">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Akun Baru</span>
        </a>
    </div>

    @if (session('success'))
        <x-alert type="success" class="mb-6">
            {{ session('success') }}
        </x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="danger" class="mb-6">
            <ul class="list-disc pl-4 space-y-1 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <!-- Tabs Role Selection -->
    <div class="flex items-center gap-3 border-b border-gray-200 mb-6">
        <a href="{{ route('admin.users.index', ['role' => 'siswa']) }}" 
           class="pb-3 px-2 text-sm font-semibold border-b-2 transition-colors flex items-center gap-2 {{ $role === 'siswa' ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            Siswa / User
            <span class="ml-1 text-xs font-bold px-2 py-0.5 rounded-full {{ $role === 'siswa' ? 'bg-primary/10 text-primary' : 'bg-gray-100 text-gray-600' }}">
                {{ $totalSiswa }}
            </span>
        </a>
        <a href="{{ route('admin.users.index', ['role' => 'admin']) }}" 
           class="pb-3 px-2 text-sm font-semibold border-b-2 transition-colors flex items-center gap-2 {{ $role === 'admin' ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
            Administrator
            <span class="ml-1 text-xs font-bold px-2 py-0.5 rounded-full {{ $role === 'admin' ? 'bg-primary/10 text-primary' : 'bg-gray-100 text-gray-600' }}">
                {{ $totalAdmin }}
            </span>
        </a>
    </div>

    <!-- Filter & Search Bar -->
    <x-card padding="md" class="border-gray-100 shadow-xs mb-6">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="hidden" name="role" value="{{ $role }}">
            <div class="flex-1">
                <x-input 
                    name="search" 
                    placeholder="Cari berdasarkan nama, email{{ $role === 'siswa' ? ', atau asal sekolah/kampus' : '' }}..." 
                    value="{{ $search }}"
                />
            </div>
            <div class="flex items-center gap-2">
                <x-button type="submit" variant="primary" size="md">
                    Cari
                </x-button>
                @if($search)
                    <a href="{{ route('admin.users.index', ['role' => $role]) }}" class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-600 font-semibold text-xs sm:text-sm hover:bg-gray-200">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </x-card>

    <!-- Table Section -->
    <x-card padding="none" class="border-gray-100 shadow-xs overflow-hidden">
        @if($role === 'admin')
            <!-- Admins Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/50 text-xs font-bold uppercase tracking-wider text-gray-500">
                            <th class="py-3.5 px-4 sm:px-6">ID</th>
                            <th class="py-3.5 px-4">Nama Administrator</th>
                            <th class="py-3.5 px-4">Email</th>
                            <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs sm:text-sm">
                        @forelse ($admins as $admin)
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="py-4 px-4 sm:px-6 font-mono text-xs text-gray-500">
                                    #{{ $admin->idadmins }}
                                </td>
                                <td class="py-4 px-4 font-bold text-gray-900">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                                            {{ strtoupper(substr($admin->nama, 0, 1)) }}
                                        </div>
                                        <span>{{ $admin->nama }}</span>
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-gray-600 font-mono text-xs">
                                    {{ $admin->email }}
                                </td>
                                <td class="py-4 px-4 sm:px-6 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.users.edit', ['user' => $admin->idadmins, 'role' => 'admin']) }}" 
                                           class="px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors">
                                            Edit
                                        </a>
                                        <form action="{{ route('admin.users.destroy', ['user' => $admin->idadmins, 'role' => 'admin']) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun admin ini?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-red-200 text-xs font-semibold text-red-600 hover:bg-red-50 transition-colors">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-12 text-center text-gray-500">
                                    <p class="text-sm font-medium">Tidak ada akun admin yang ditemukan.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($admins->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $admins->links() }}
                </div>
            @endif
        @else
            <!-- Students Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/50 text-xs font-bold uppercase tracking-wider text-gray-500">
                            <th class="py-3.5 px-4 sm:px-6">ID</th>
                            <th class="py-3.5 px-4">Nama Lengkap</th>
                            <th class="py-3.5 px-4">Email</th>
                            <th class="py-3.5 px-4">Pendidikan / Asal</th>
                            <th class="py-3.5 px-4">Peminatan</th>
                            <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs sm:text-sm">
                        @forelse ($students as $student)
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="py-4 px-4 sm:px-6 font-mono text-xs text-gray-500">
                                    #{{ $student->idusers }}
                                </td>
                                <td class="py-4 px-4 font-bold text-gray-900">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                                            {{ strtoupper(substr($student->nama_lengkap, 0, 1)) }}
                                        </div>
                                        <span>{{ $student->nama_lengkap }}</span>
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-gray-600 font-mono text-xs">
                                    {{ $student->email }}
                                </td>
                                <td class="py-4 px-4 text-gray-600">
                                    <div>{{ $student->pendidikan_terakhir ?? '-' }}</div>
                                    <div class="text-xs text-gray-400">{{ $student->asal_pendidikan ?? '-' }}</div>
                                </td>
                                <td class="py-4 px-4 text-gray-600">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                        {{ $student->peminatan ?? 'Belum Diisi' }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 sm:px-6 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.users.edit', ['user' => $student->idusers, 'role' => 'siswa']) }}" 
                                           class="px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors">
                                            Edit
                                        </a>
                                        <form action="{{ route('admin.users.destroy', ['user' => $student->idusers, 'role' => 'siswa']) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun siswa ini beserta riwayat rekomendasinya?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-red-200 text-xs font-semibold text-red-600 hover:bg-red-50 transition-colors">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-gray-500">
                                    <p class="text-sm font-medium">Tidak ada akun siswa yang ditemukan.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($students->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $students->links() }}
                </div>
            @endif
        @endif
    </x-card>
</div>
@endsection
