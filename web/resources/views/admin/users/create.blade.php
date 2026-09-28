@extends('layouts.app')

@section('title', 'Tambah Akun Pengguna - Admin Bertsi')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="{ role: '{{ old('role', 'siswa') }}' }">
    <div class="mb-8">
        <div class="flex items-center gap-2 mb-1">
            <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-gray-500 hover:text-primary">&larr; Kembali ke Daftar Akun</a>
        </div>
        <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
            Tambah Akun Pengguna Baru
        </h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">
            Buat akun baru untuk siswa (pencari beasiswa) atau administrator sistem.
        </p>
    </div>

    <x-card padding="lg" class="border-gray-100 shadow-xs">
        @if ($errors->any())
            <x-alert type="danger" class="mb-6">
                <ul class="list-disc pl-4 space-y-1 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Role Selector -->
            <div>
                <label class="block text-xs sm:text-sm font-bold text-gray-700 mb-2">Tipe / Role Akun *</label>
                <div class="grid grid-cols-2 gap-4">
                    <label class="relative flex items-center p-3.5 border rounded-xl cursor-pointer transition-colors"
                           :class="role === 'siswa' ? 'border-primary bg-primary/5 text-primary' : 'border-gray-200 text-gray-700 hover:bg-gray-50'">
                        <input type="radio" name="role" value="siswa" x-model="role" class="hidden">
                        <div class="flex items-center gap-3">
                            <div class="w-4 h-4 rounded-full border flex items-center justify-center"
                                 :class="role === 'siswa' ? 'border-primary' : 'border-gray-300'">
                                <div class="w-2 h-2 rounded-full bg-primary" x-show="role === 'siswa'"></div>
                            </div>
                            <div>
                                <span class="block text-xs sm:text-sm font-bold">Siswa / User</span>
                                <span class="block text-[11px] text-gray-500">Pencari beasiswa dengan profil & rekomendasi</span>
                            </div>
                        </div>
                    </label>

                    <label class="relative flex items-center p-3.5 border rounded-xl cursor-pointer transition-colors"
                           :class="role === 'admin' ? 'border-primary bg-primary/5 text-primary' : 'border-gray-200 text-gray-700 hover:bg-gray-50'">
                        <input type="radio" name="role" value="admin" x-model="role" class="hidden">
                        <div class="flex items-center gap-3">
                            <div class="w-4 h-4 rounded-full border flex items-center justify-center"
                                 :class="role === 'admin' ? 'border-primary' : 'border-gray-300'">
                                <div class="w-2 h-2 rounded-full bg-primary" x-show="role === 'admin'"></div>
                            </div>
                            <div>
                                <span class="block text-xs sm:text-sm font-bold">Administrator</span>
                                <span class="block text-[11px] text-gray-500">Akses penuh ke dashboard & pengelolaan data</span>
                            </div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Fields for Admin -->
            <div x-show="role === 'admin'" class="space-y-4 pt-2">
                <div>
                    <x-input 
                        label="Nama Lengkap Administrator *" 
                        name="nama" 
                        value="{{ old('nama') }}" 
                        placeholder="Contoh: Admin Utama" 
                    />
                </div>
                <div>
                    <x-input 
                        label="Email Administrator *" 
                        name="email" 
                        type="email" 
                        value="{{ old('email') }}" 
                        placeholder="admin@beasiswa.id" 
                    />
                </div>
                <div>
                    <x-input 
                        label="Password *" 
                        name="password" 
                        type="password" 
                        placeholder="Minimal 6 karakter" 
                    />
                </div>
            </div>

            <!-- Fields for Siswa / User -->
            <div x-show="role === 'siswa'" class="space-y-5 pt-2">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input 
                            label="Nama Lengkap Siswa *" 
                            name="nama_lengkap" 
                            value="{{ old('nama_lengkap') }}" 
                            placeholder="Contoh: Budi Santoso" 
                        />
                    </div>
                    <div>
                        <x-input 
                            label="Email Siswa *" 
                            name="email" 
                            type="email" 
                            value="{{ old('email') }}" 
                            placeholder="budi@example.com" 
                        />
                    </div>
                    <div>
                        <x-input 
                            label="Password *" 
                            name="password" 
                            type="password" 
                            placeholder="Minimal 6 karakter" 
                        />
                    </div>
                    <div>
                        <x-input 
                            label="Asal Sekolah / Kampus" 
                            name="asal_pendidikan" 
                            value="{{ old('asal_pendidikan') }}" 
                            placeholder="Contoh: SMAN 1 Surabaya / UNAIR" 
                        />
                    </div>
                    <div>
                        <x-input 
                            label="Jenjang Pendidikan" 
                            name="pendidikan_terakhir" 
                            value="{{ old('pendidikan_terakhir', 'SMA/SMK Sederajat') }}" 
                            placeholder="Contoh: SMA/SMK Sederajat / S1" 
                        />
                    </div>
                    <div>
                        <x-input 
                            label="Bidang Peminatan / Jurusan" 
                            name="peminatan" 
                            value="{{ old('peminatan') }}" 
                            placeholder="Contoh: Teknologi Informasi / Sains" 
                        />
                    </div>
                </div>

                <div>
                    <x-textarea 
                        label="Prestasi yang Pernah Diraih" 
                        name="prestasi_diraih" 
                        rows="2" 
                        placeholder="Contoh: Juara 1 Olimpiade Matematika Nasional..."
                    >{{ old('prestasi_diraih') }}</x-textarea>
                </div>

                <div>
                    <x-textarea 
                        label="Pengalaman Organisasi / Kepanitiaan" 
                        name="pengalaman_organisasi" 
                        rows="2" 
                        placeholder="Contoh: Ketua OSIS SMA, Anggota Relawan..."
                    >{{ old('pengalaman_organisasi') }}</x-textarea>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.users.index') }}" class="px-5 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-semibold text-xs sm:text-sm hover:bg-gray-200 transition-colors">
                    Batal
                </a>
                <x-button type="submit" variant="primary" size="md" class="font-bold">
                    Buat Akun &rarr;
                </x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
