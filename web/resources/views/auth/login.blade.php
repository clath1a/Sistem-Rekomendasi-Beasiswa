@extends('layouts.app')

@section('title', 'Masuk - Bertsi')

@section('content')
<div class="min-h-[82vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
    <!-- Ambient glowing backdrop -->
    <div class="absolute -top-10 right-1/4 w-72 h-72 bg-primary/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-10 left-1/4 w-72 h-72 bg-accent/20 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-md w-full relative z-10">
        <x-card padding="lg" class="shadow-md border-primary/20">
            <!-- Header with Mascot -->
            <div class="text-center mb-8">
                <div class="relative inline-block mb-3">
                    <div class="absolute inset-0 bg-primary/15 rounded-full blur-lg transform scale-90"></div>
                    <img 
                        src="{{ asset('images/mascot/Sitting.png') }}" 
                        alt="Maskot Bertsi" 
                        class="relative z-10 h-16 w-auto object-contain drop-shadow-sm select-none mx-auto transition-transform hover:scale-105 duration-200"
                    >
                </div>
                
                <h2 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                    Selamat Datang Kembali
                </h2>
                <p class="mt-2 text-xs sm:text-sm text-gray-500">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="font-semibold text-primary hover:text-primary-dark transition-colors">
                        Daftar akun baru di sini
                    </a>
                </p>
            </div>
            
            <form class="space-y-5" action="{{ route('login') }}" method="POST">
                @csrf
                
                @if (session('success'))
                    <x-alert type="success">
                        {{ session('success') }}
                    </x-alert>
                @endif

                @if ($errors->any())
                    <x-alert type="danger">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                <div class="space-y-4">
                    <x-input 
                        label="Alamat Email" 
                        name="email" 
                        type="email" 
                        autocomplete="email" 
                        placeholder="nama@email.com" 
                        required
                    />

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs sm:text-sm font-semibold text-gray-700">Password</label>
                            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-primary hover:text-primary-dark transition-colors">
                                Lupa Password?
                            </a>
                        </div>
                        <input 
                            name="password" 
                            type="password" 
                            autocomplete="current-password" 
                            placeholder="••••••••" 
                            required
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all duration-200"
                        />
                    </div>
                </div>

                <div class="pt-2">
                    <x-button type="submit" variant="primary" size="lg" block class="shadow-md font-bold">
                        Masuk ke Akun
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
