@extends('layouts.app')

@section('title', 'Daftar Akun - Bertsi')

@section('content')
<div class="min-h-[85vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full">
        <x-card padding="lg" class="border-gray-200/90">
            <!-- Header with Mascot -->
            <div class="text-center mb-8">
                <div class="inline-block mb-3">
                    <img 
                        src="{{ asset('images/mascot/Basic.png') }}" 
                        alt="Maskot Bertsi" 
                        class="h-16 w-auto object-contain select-none mx-auto"
                    >
                </div>
                
                <h2 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                    Buat Akun Baru
                </h2>
                <p class="mt-2 text-xs sm:text-sm text-gray-500">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="font-semibold text-primary hover:text-primary-dark transition-colors">
                        Masuk di sini
                    </a>
                </p>
            </div>
            
            <form class="space-y-4" action="{{ route('register') }}" method="POST">
                @csrf
                
                @if ($errors->any())
                    <x-alert type="danger">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                <x-input 
                    label="Nama Lengkap" 
                    name="nama_lengkap" 
                    type="text" 
                    placeholder="Contoh: Maria Olivia" 
                    required 
                />

                <x-input 
                    label="Alamat Email" 
                    name="email" 
                    type="email" 
                    autocomplete="email" 
                    placeholder="nama@email.com" 
                    required 
                />

                <x-input 
                    label="Password" 
                    name="password" 
                    type="password" 
                    placeholder="Minimal 8 karakter" 
                    required 
                />

                <x-input 
                    label="Konfirmasi Password" 
                    name="password_confirmation" 
                    type="password" 
                    placeholder="Ketik ulang password" 
                    required 
                />

                <div class="pt-3">
                    <x-button type="submit" variant="primary" size="lg" block class="shadow-md font-bold">
                        Daftar Sekarang
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
