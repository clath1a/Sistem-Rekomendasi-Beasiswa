@extends('layouts.app')

@section('title', 'Kelola Akun Pengguna - Admin Bertsi')

@section('content')
    <div class="page-container">
        <x-page-header
            title="Kelola Akun Pengguna"
            subtitle="Daftar semua akun siswa dan administrator yang terdaftar dalam sistem."
            backUrl="{{ route('admin.dashboard') }}"
            backLabel="Kembali ke Dashboard"
        >
            <x-slot:actions>
                <x-button href="{{ route('admin.users.create') }}" variant="primary" size="md" class="font-bold whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Akun Baru</span>
                </x-button>
            </x-slot:actions>
        </x-page-header>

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
                <span class="ml-1 text-xs font-bold px-2 py-0.5 rounded {{ $role === 'siswa' ? 'bg-primary/10 text-primary' : 'bg-gray-100 text-gray-600' }}">
                    {{ $totalSiswa }}
                </span>
            </a>
            <a href="{{ route('admin.users.index', ['role' => 'admin']) }}"
               class="pb-3 px-2 text-sm font-semibold border-b-2 transition-colors flex items-center gap-2 {{ $role === 'admin' ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                Administrator
                <span class="ml-1 text-xs font-bold px-2 py-0.5 rounded {{ $role === 'admin' ? 'bg-primary/10 text-primary' : 'bg-gray-100 text-gray-600' }}">
                    {{ $totalAdmin }}
                </span>
            </a>
        </div>

        <!-- Filter & Search Bar -->
        <x-card padding="md" class="border-gray-200/90 mb-6">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-3">
                <input type="hidden" name="role" value="{{ $role }}">
                <div class="flex-1">
                    <x-input
                        name="search"
                        placeholder="Cari berdasarkan nama, email{{ $role === 'siswa' ? ', atau asal sekolah' : '' }}..."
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
        <div class="surface-card-flush">
            @if($role === 'admin')
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="table-head">
                                <th class="table-cell sm:px-6">ID</th>
                                <th class="table-cell">Nama Administrator</th>
                                <th class="table-cell">Email</th>
                                <th class="table-cell sm:px-6 text-center w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs sm:text-sm">
                            @forelse ($admins as $admin)
                                <tr class="table-row">
                                    <td class="table-cell sm:px-6 font-mono text-xs text-gray-500">
                                        #{{ $admin->idusers }}
                                    </td>
                                    <td class="table-cell font-bold text-gray-900">
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                                                {{ strtoupper(substr($admin->nama_lengkap, 0, 1)) }}
                                            </div>
                                            <span>{{ $admin->nama_lengkap }}</span>
                                        </div>
                                    </td>
                                    <td class="table-cell text-gray-600 font-mono text-xs">
                                        {{ $admin->email }}
                                    </td>
                                    <td class="table-cell sm:px-6 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('admin.users.edit', ['user' => $admin->idusers, 'role' => 'admin']) }}"
                                               class="btn-edit-sm" title="Edit Administrator">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.users.destroy', ['user' => $admin->idusers, 'role' => 'admin']) }}" method="POST"
                                                data-confirm="Apakah Anda yakin ingin menghapus akun admin ini?"
                                                data-confirm-title="Hapus Akun Admin"
                                                data-confirm-type="danger"
                                                data-confirm-text="Ya, Hapus"
                                                class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-delete-sm" title="Hapus Administrator">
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
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="table-head">
                                <th class="table-cell sm:px-6">ID</th>
                                <th class="table-cell">Nama Lengkap</th>
                                <th class="table-cell">Email</th>
                                <th class="table-cell">Asal Sekolah</th>
                                <th class="table-cell">Peminatan</th>
                                <th class="table-cell sm:px-6 text-center w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs sm:text-sm">
                            @forelse ($students as $student)
                                <tr class="table-row">
                                    <td class="table-cell sm:px-6 font-mono text-xs text-gray-500">
                                        #{{ $student->idusers }}
                                    </td>
                                    <td class="table-cell font-bold text-gray-900">
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                                                {{ strtoupper(substr($student->nama_lengkap, 0, 1)) }}
                                            </div>
                                            <span>{{ $student->nama_lengkap }}</span>
                                        </div>
                                    </td>
                                    <td class="table-cell text-gray-600 font-mono text-xs">
                                        {{ $student->email }}
                                    </td>
                                    <td class="table-cell text-gray-600">
                                        {{ $student->asal_pendidikan ?? '-' }}
                                    </td>
                                    <td class="table-cell text-gray-600">
                                        <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium bg-gray-100 text-gray-700">
                                            {{ $student->peminatan ?? 'Belum Diisi' }}
                                        </span>
                                    </td>
                                    <td class="table-cell sm:px-6 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('admin.users.edit', ['user' => $student->idusers, 'role' => 'siswa']) }}"
                                               class="btn-edit-sm" title="Edit Siswa">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.users.destroy', ['user' => $student->idusers, 'role' => 'siswa']) }}" method="POST"
                                                data-confirm="Apakah Anda yakin ingin menghapus akun siswa ini beserta riwayat rekomendasinya?"
                                                data-confirm-title="Hapus Akun Siswa"
                                                data-confirm-type="danger"
                                                data-confirm-text="Ya, Hapus"
                                                class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-delete-sm" title="Hapus Siswa">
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
        </div>
    </div>
@endsection
