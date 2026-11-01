@extends('layouts.app')

@section('title', 'Edit Akun Admin - Admin Bertsi')

@section('content')
    <div class="page-container-sm">
        <x-page-header
            title="Edit Profil Administrator"
            subtitle="Perbarui data administrator: {{ $account->nama_lengkap }}."
            backUrl="{{ route('admin.users.index', ['role' => 'admin']) }}"
            backLabel="Kembali ke Daftar Akun Admin"
        />

        <x-card padding="lg" class="border-gray-200/90">
            @if ($errors->any())
                <x-alert type="danger" class="mb-6">
                    <ul class="list-disc pl-4 space-y-1 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <form action="{{ route('admin.users.update-admin', $account->idusers) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <x-input label="Nama Administrator *" name="nama" value="{{ old('nama', $account->nama_lengkap) }}" required />
                <x-input label="Email Administrator *" name="email" type="email" value="{{ old('email', $account->email) }}" required />
                <x-input label="Password Baru (Kosongkan jika tidak diubah)" name="password" type="password" placeholder="Minimal 6 karakter" />

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <x-button href="{{ route('admin.users.index', ['role' => 'admin']) }}" variant="outline" size="md">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="primary" size="md" class="font-bold">
                        Perbarui Akun Admin &rarr;
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
