@extends('layouts.app')

@section('title', 'Tambah Akun Pengguna - Admin Bertsi')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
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

            <!-- Role Selector Card -->
            <div>
                <label class="block text-xs sm:text-sm font-bold text-gray-700 mb-2">Tipe / Role Akun *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Option 1: Siswa -->
                    <label id="label_siswa" class="relative flex items-center p-4 border-2 rounded-2xl cursor-pointer transition-all duration-200 border-primary bg-primary/5 text-primary shadow-xs">
                        <input type="radio" name="role" id="radio_siswa" value="siswa" onchange="toggleRole('siswa')" class="w-4 h-4 text-primary accent-primary focus:ring-primary mr-3" {{ old('role', 'siswa') === 'siswa' ? 'checked' : '' }}>
                        <div>
                            <span class="block text-sm font-bold text-gray-900">Siswa / User</span>
                            <span class="block text-xs text-gray-500">Pencari beasiswa dengan profil & rekomendasi</span>
                        </div>
                    </label>

                    <!-- Option 2: Admin -->
                    <label id="label_admin" class="relative flex items-center p-4 border-2 rounded-2xl cursor-pointer transition-all duration-200 border-gray-200 text-gray-700 hover:bg-gray-50">
                        <input type="radio" name="role" id="radio_admin" value="admin" onchange="toggleRole('admin')" class="w-4 h-4 text-primary accent-primary focus:ring-primary mr-3" {{ old('role') === 'admin' ? 'checked' : '' }}>
                        <div>
                            <span class="block text-sm font-bold text-gray-900">Administrator</span>
                            <span class="block text-xs text-gray-500">Akses penuh ke dashboard & pengelolaan data</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Fields for Admin Section -->
            <div id="section_admin" class="space-y-4 pt-2 hidden">
                <div class="p-3 bg-purple-50 rounded-xl text-xs text-purple-800 font-medium border border-purple-100">
                    Akun Administrator memiliki hak akses untuk mengelola data beasiswa dan akun pengguna.
                </div>
                <div>
                    <x-input 
                        label="Nama Lengkap Administrator *" 
                        name="nama" 
                        value="{{ old('nama') }}" 
                        placeholder="Contoh: Administrator Utama" 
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

            <!-- Fields for Siswa / User Section -->
            <div id="section_siswa" class="space-y-5 pt-2">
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
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-bold text-xs sm:text-sm hover:bg-primary-dark transition-colors shadow-xs cursor-pointer">
                    Buat Akun &rarr;
                </button>
            </div>
        </form>
    </x-card>
</div>

<script>
function toggleRole(selected) {
    const secSiswa = document.getElementById('section_siswa');
    const secAdmin = document.getElementById('section_admin');
    const lblSiswa = document.getElementById('label_siswa');
    const lblAdmin = document.getElementById('label_admin');

    if (selected === 'admin') {
        secAdmin.classList.remove('hidden');
        secSiswa.classList.add('hidden');
        
        lblAdmin.className = "relative flex items-center p-4 border-2 rounded-2xl cursor-pointer transition-all duration-200 border-primary bg-primary/5 text-primary shadow-xs";
        lblSiswa.className = "relative flex items-center p-4 border-2 rounded-2xl cursor-pointer transition-all duration-200 border-gray-200 text-gray-700 hover:bg-gray-50";
    } else {
        secSiswa.classList.remove('hidden');
        secAdmin.classList.add('hidden');
        
        lblSiswa.className = "relative flex items-center p-4 border-2 rounded-2xl cursor-pointer transition-all duration-200 border-primary bg-primary/5 text-primary shadow-xs";
        lblAdmin.className = "relative flex items-center p-4 border-2 rounded-2xl cursor-pointer transition-all duration-200 border-gray-200 text-gray-700 hover:bg-gray-50";
    }
}

// Initial trigger on page load
document.addEventListener('DOMContentLoaded', function() {
    const initialRole = document.querySelector('input[name="role"]:checked')?.value || 'siswa';
    toggleRole(initialRole);
});
</script>
@endsection
