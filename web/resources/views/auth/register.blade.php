@extends('layouts.app')

@section('title', 'Daftar Akun - Bertsi')

@section('content')
<div class="min-h-[85vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
    <!-- Ambient glowing backdrop -->
    <div class="absolute -top-10 left-1/4 w-72 h-72 bg-primary/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-10 right-1/4 w-72 h-72 bg-secondary/20 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-md w-full relative z-10">
        <x-card padding="lg" class="shadow-md border-primary/20">
            <!-- Header with Mascot -->
            <div class="text-center mb-8">
                <div class="relative inline-block mb-3">
                    <div class="absolute inset-0 bg-primary/15 rounded-full blur-lg transform scale-90"></div>
                    <img 
                        src="{{ asset('images/mascot/Basic.png') }}" 
                        alt="Maskot Bertsi" 
                        class="relative z-10 h-16 w-auto object-contain drop-shadow-sm select-none mx-auto transition-transform hover:scale-105 duration-200"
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
