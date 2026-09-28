@extends('layouts.app')

@section('title', 'Edit Akun Admin - Admin Bertsi')

@section('content')
<div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <div class="flex items-center gap-2 mb-1">
            <a href="{{ route('admin.users.index', ['role' => 'admin']) }}" class="text-xs font-semibold text-gray-500 hover:text-primary">&larr; Kembali ke Daftar Akun Admin</a>
        </div>
        <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
            Edit Profil Administrator
        </h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">
            Perbarui data administrator: {{ $account->nama }}.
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

        <form action="{{ route('admin.users.update-admin', $account->idadmins) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <x-input 
                    label="Nama Administrator *" 
                    name="nama" 
                    value="{{ old('nama', $account->nama) }}" 
                    required 
                />
            </div>

            <div>
                <x-input 
                    label="Email Administrator *" 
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

            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.users.index', ['role' => 'admin']) }}" class="px-5 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-semibold text-xs sm:text-sm hover:bg-gray-200 transition-colors">
                    Batal
                </a>
                <x-button type="submit" variant="primary" size="md" class="font-bold">
                    Perbarui Akun Admin &rarr;
                </x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
