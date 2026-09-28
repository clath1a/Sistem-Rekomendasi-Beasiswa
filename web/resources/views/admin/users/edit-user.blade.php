@extends('layouts.app')

@section('title', 'Edit Akun Siswa - Admin Bertsi')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <div class="flex items-center gap-2 mb-1">
            <a href="{{ route('admin.users.index', ['role' => 'siswa']) }}" class="text-xs font-semibold text-gray-500 hover:text-primary">&larr; Kembali ke Daftar Akun Siswa</a>
        </div>
        <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
            Edit Profil Siswa
        </h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">
            Perbarui identitas, kredensial, dan data kuisioner siswa: {{ $account->nama_lengkap }}.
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

        <form action="{{ route('admin.users.update-student', $account->idusers) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <x-input 
                        label="Nama Lengkap Siswa *" 
                        name="nama_lengkap" 
                        value="{{ old('nama_lengkap', $account->nama_lengkap) }}" 
                        required 
                    />
                </div>

                <div>
                    <x-input 
                        label="Email Siswa *" 
                        name="email" 
                        type="email" 
                        value="{{ old('email', $account->email) }}" 
                        required 
                    />
                </div>

                <div>
                    <x-input 
                        label="Password Baru (Kosongkan jika tidak diubah)" 
                        name="password" 
                        type="password" 
                        placeholder="Minimal 6 karakter" 
                    />
                </div>

                <div>
                    <x-input 
                        label="Asal Sekolah / Kampus" 
                        name="asal_pendidikan" 
                        value="{{ old('asal_pendidikan', $account->asal_pendidikan) }}" 
                    />
                </div>

                <div>
                    <x-input 
                        label="Jenjang Pendidikan" 
                        name="pendidikan_terakhir" 
                        value="{{ old('pendidikan_terakhir', $account->pendidikan_terakhir) }}" 
                    />
                </div>

                <div>
                    <x-input 
                        label="Bidang Peminatan / Jurusan" 
                        name="peminatan" 
                        value="{{ old('peminatan', $account->peminatan) }}" 
                    />
                </div>

                <div class="sm:col-span-2">
                    <x-textarea 
                        label="Prestasi yang Pernah Diraih" 
                        name="prestasi_diraih" 
                        rows="3" 
                    >{{ old('prestasi_diraih', $account->prestasi_diraih) }}</x-textarea>
                </div>

                <div class="sm:col-span-2">
                    <x-textarea 
                        label="Pengalaman Organisasi / Kepanitiaan" 
                        name="pengalaman_organisasi" 
                        rows="3" 
                    >{{ old('pengalaman_organisasi', $account->pengalaman_organisasi) }}</x-textarea>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.users.index', ['role' => 'siswa']) }}" class="px-5 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-semibold text-xs sm:text-sm hover:bg-gray-200 transition-colors">
                    Batal
                </a>
                <x-button type="submit" variant="primary" size="md" class="font-bold">
                    Perbarui Akun Siswa &rarr;
                </x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
