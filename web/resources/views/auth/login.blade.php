@extends('layouts.app')

@section('title', 'Masuk - Bertsi')

@section('content')
<div class="min-h-[82vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full">
        <x-card padding="lg" class="border-gray-200/90">
            <!-- Header with Mascot -->
            <div class="text-center mb-8">
                <div class="inline-block mb-3">
                    <img 
                        src="{{ asset('images/mascot/Sitting.png') }}" 
                        alt="Maskot Bertsi" 
                        class="h-16 w-auto object-contain select-none mx-auto"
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
