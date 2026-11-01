@extends('layouts.app')

@section('title', 'Masuk - Bertsi')

@section('content')
    <div class="auth-container">
        <div class="max-w-md w-full">
            <x-card padding="lg" class="border-gray-200/90">
                <!-- Header with Mascot -->
                <div class="text-center mb-8">
                    <img src="{{ asset('images/mascot/Sitting.png') }}" alt="Maskot Bertsi"
                        class="h-16 w-auto object-contain select-none mx-auto mb-3">
                    <h2 class="section-title">Selamat Datang Kembali</h2>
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
                        <x-input label="Alamat Email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" required />

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-700">Password</label>
                                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-primary hover:text-primary-dark transition-colors">
                                    Lupa Password?
                                </a>
                            </div>
                            <x-input name="password" type="password" autocomplete="current-password" placeholder="••••••••" required />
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
