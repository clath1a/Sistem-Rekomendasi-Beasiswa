@extends('layouts.app')

@section('title', 'Ganti / Reset Password - Bertsi')

@section('content')
    <div class="min-h-[82vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
        <!-- Ambient background effect -->
        <div class="absolute -top-10 right-1/4 w-72 h-72 bg-primary/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-10 left-1/4 w-72 h-72 bg-accent/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-md w-full relative z-10">
            <x-card padding="lg" class="shadow-md border-primary/20">
                <!-- Header with Mascot -->
                <div class="text-center mb-8">
                    <div class="relative inline-block mb-3">
                        <div class="absolute inset-0 bg-primary/15 rounded-full blur-lg transform scale-90"></div>
                        <img src="{{ asset('images/mascot/Sad.png') }}" alt="Maskot Bertsi"
                            class="relative z-10 h-16 w-auto object-contain drop-shadow-sm select-none mx-auto transition-transform hover:scale-105 duration-200">
                    </div>

                    <h2 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                        Reset / Ganti Password
                    </h2>
                    <p class="mt-2 text-xs sm:text-sm text-gray-500 leading-relaxed">
                        Masukkan email akun Anda dan tentukan password baru yang ingin digunakan.
                    </p>
                </div>

                @if (session('status'))
                    <x-alert type="success" class="mb-5">
                        {{ session('status') }}
                    </x-alert>
                @endif

                @if ($errors->any())
                    <x-alert type="danger" class="mb-5">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                <form class="space-y-5" action="{{ route('password.update') }}" method="POST">
                    @csrf

                    <div class="space-y-4">
                        <x-input 
                            label="Alamat Email Terdaftar" 
                            name="email" 
                            type="email" 
                            value="{{ old('email') }}"
                            autocomplete="email" 
                            placeholder="contoh: nama@email.com" 
                            required 
                        />

                        <x-input 
                            label="Password Baru" 
                            name="password" 
                            type="password" 
                            autocomplete="new-password" 
                            placeholder="Minimal 8 karakter" 
                            required 
                        />

                        <x-input 
                            label="Konfirmasi Password Baru" 
                            name="password_confirmation" 
                            type="password" 
                            autocomplete="new-password" 
                            placeholder="Ketik ulang password baru" 
                            required 
                        />
                    </div>

                    <div class="pt-2 space-y-3">
                        <x-button type="submit" variant="primary" size="lg" block class="shadow-md font-bold">
                            Perbarui Password &rarr;
                        </x-button>

                        <a href="{{ route('login') }}"
                            class="block text-center text-xs sm:text-sm font-semibold text-gray-600 hover:text-primary transition-colors pt-2">
                            &larr; Kembali ke Halaman Masuk
                        </a>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
@endsection