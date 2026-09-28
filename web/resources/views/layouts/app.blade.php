<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Bertsi - Sistem Rekomendasi Beasiswa')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/mascot/Hat.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-cream min-h-screen font-sans text-gray-800 antialiased selection:bg-primary selection:text-white flex flex-col">
    <!-- Navbar -->
    <header class="glass-nav border-b border-gray-100/90 sticky top-0 z-50 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Brand / Logo -->
                <div class="flex items-center gap-3">
                    <a href="{{ route('home') }}" class="shrink-0 flex items-center gap-2.5 group">
                        <div class="w-9 h-9 rounded-xl bg-primary/15 border border-primary/25 flex items-center justify-center transition-transform group-hover:scale-105">
                            <img src="{{ asset('images/mascot/Hat.png') }}" alt="Logo Bertsi" class="h-6 w-auto object-contain">
                        </div>
                        <span class="font-heading font-extrabold text-xl text-primary-dark tracking-tight">
                            Bert<span class="text-secondary-dark">si</span>
                        </span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <nav class="flex items-center gap-2 sm:gap-4">
                    @if(Auth::guard('admin')->check())
                        <a 
                            href="{{ route('admin.dashboard') }}" 
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-primary/15 text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary/5' }}"
                        >
                            Dashboard Admin
                        </a>
                        <a 
                            href="{{ route('admin.scholarships.index') }}" 
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.scholarships.*') ? 'bg-primary/15 text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary/5' }}"
                        >
                            Kelola Beasiswa
                        </a>
                        <a 
                            href="{{ route('admin.users.index') }}" 
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.users.*') ? 'bg-primary/15 text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary/5' }}"
                        >
                            Kelola Akun
                        </a>
                        <a 
                            href="{{ route('recommendation.index') }}" 
                            class="hidden md:inline-block px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('recommendation.*') ? 'bg-primary/15 text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary/5' }}"
                        >
                            Katalog
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline-block ml-1">
                            @csrf
                            <x-button type="submit" variant="ghost" size="sm" class="text-rose-600 hover:text-rose-700 hover:bg-rose-50">
                                Keluar (Admin)
                            </x-button>
                        </form>
                    @elseif(Auth::guard('web')->check())
                        <a 
                            href="{{ route('recommendation.index') }}" 
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('recommendation.*') ? 'bg-primary/15 text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary/5' }}"
                        >
                            Rekomendasi
                        </a>
                        <a 
                            href="{{ route('questionnaire.index') }}" 
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('questionnaire.*') ? 'bg-primary/15 text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary/5' }}"
                        >
                            Profil Saya
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline-block ml-1">
                            @csrf
                            <x-button type="submit" variant="ghost" size="sm" class="text-rose-600 hover:text-rose-700 hover:bg-rose-50">
                                Keluar ({{ explode(' ', Auth::guard('web')->user()->nama_lengkap ?? 'Akun')[0] }})
                            </x-button>
                        </form>
                    @else
                        <a 
                            href="{{ route('home') }}" 
                            class="hidden sm:inline-block px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('home') ? 'text-primary font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary/5' }}"
                        >
                            Beranda
                        </a>
                        <x-button href="{{ route('login') }}" variant="ghost" size="sm" class="font-semibold">
                            Masuk
                        </x-button>
                        <x-button href="{{ route('register') }}" variant="primary" size="sm" class="font-bold">
                            Daftar Sekarang
                        </x-button>
                    @endif
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="grow">
        @if (session('success'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
                <x-alert type="success">
                    {{ session('success') }}
                </x-alert>
            </div>
        @endif

        @if (session('warning'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
                <x-alert type="warning">
                    {{ session('warning') }}
                </x-alert>
            </div>
        @endif

        @if (session('error'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
                <x-alert type="danger">
                    {{ session('error') }}
                </x-alert>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-100/90 mt-auto">
        <div class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-center pb-8 border-b border-gray-100">
                <!-- Brand Description -->
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-7 h-7 rounded-lg bg-primary/15 flex items-center justify-center">
                            <img src="{{ asset('images/mascot/Hat.png') }}" alt="Logo" class="h-4.5 w-auto">
                        </div>
                        <span class="font-heading font-extrabold text-lg text-primary-dark">Bert<span class="text-secondary-dark">si</span></span>
                    </div>
                    <p class="text-xs text-gray-500 max-w-sm leading-relaxed">
                        Sistem rekomendasi beasiswa cerdas untuk membantu generasi muda menemukan peluang pendidikan terbaik.
                    </p>
                </div>

                <!-- Quick Nav -->
                <div class="flex flex-wrap gap-4 text-xs font-semibold text-gray-600 justify-start md:justify-center">
                    <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Beranda</a>
                    @auth
                        <a href="{{ route('recommendation.index') }}" class="hover:text-primary transition-colors">Rekomendasi</a>
                        <a href="{{ route('questionnaire.index') }}" class="hover:text-primary transition-colors">Profil Saya</a>
                    @else
                        <a href="{{ route('login') }}" class="hover:text-primary transition-colors">Masuk</a>
                        <a href="{{ route('register') }}" class="hover:text-primary transition-colors">Daftar</a>
                    @endauth
                </div>

                <!-- Palette Accents / Badge -->
                <div class="text-left md:text-right">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-cream border border-cream-dark text-[11px] font-semibold text-gray-600">
                        <span class="w-2 h-2 rounded-full bg-primary"></span>
                        Cerdas &bull; Terkurasi &bull; Tepat
                    </span>
                </div>
            </div>

            <div class="pt-6 text-center text-xs text-gray-400">
                &copy; {{ date('Y') }} <span class="text-gray-600 font-semibold">Bertsi</span>. All rights reserved.
            </div>
        </div>
    </footer>
</body>
</html>
