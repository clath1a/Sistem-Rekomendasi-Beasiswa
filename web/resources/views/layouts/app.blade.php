<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Bertsi - Sistem Rekomendasi Beasiswa')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/mascot/Hat.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="bg-cream min-h-screen font-sans text-gray-800 antialiased selection:bg-primary selection:text-white flex flex-col">
    <!-- Navbar -->
    <header class="bg-white/95 backdrop-blur-md border-b border-gray-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Brand / Logo -->
                <div class="flex items-center gap-3">
                    <a href="{{ route('home') }}" class="shrink-0 flex items-center gap-2 group">
                        <x-logo size="md" textSize="text-xl" />
                        <div class="flex items-baseline">
                            @if(Auth::check() && Auth::user()->role === 'admin')
                                <span
                                    class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-700 border border-gray-200 ml-1">
                                    Admin
                                </span>
                            @else
                                <span
                                    class="hidden md:inline text-xs font-medium text-gray-400 pl-2.5 ml-1 border-l border-gray-200">
                                    Sistem Rekomendasi Beasiswa
                                </span>
                            @endif
                        </div>
                    </a>
                </div>

                <!-- Navigation Links -->
                <nav class="flex items-center gap-2 sm:gap-4">
                    @if(Auth::check() && Auth::user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}"
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-primary-subtle text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary-subtle/50' }}">
                            Dashboard Admin
                        </a>
                        <a href="{{ route('admin.scholarships.index') }}"
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.scholarships.*') ? 'bg-primary-subtle text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary-subtle/50' }}">
                            Kelola Beasiswa
                        </a>
                        <a href="{{ route('admin.crawler.index') }}"
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.crawler.*') ? 'bg-primary-subtle text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary-subtle/50' }}">
                            Crawling Beasiswa
                        </a>
                        <a href="{{ route('admin.users.index') }}"
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.users.*') ? 'bg-primary-subtle text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary-subtle/50' }}">
                            Kelola Akun
                        </a>
                        <a href="{{ route('admin.models.index') }}"
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.models.*') ? 'bg-primary-subtle text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary-subtle/50' }}">
                            Model AI
                        </a>
                        <a href="{{ route('recommendation.index') }}"
                            class="hidden md:inline-block px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('recommendation.*') ? 'bg-primary-subtle text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary-subtle/50' }}">
                            Katalog
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline-block ml-1">
                            @csrf
                            <x-button type="submit" variant="ghost" size="sm"
                                class="text-rose-600 hover:text-rose-700 hover:bg-rose-50">
                                Keluar
                            </x-button>
                        </form>
                    @elseif(Auth::check() && Auth::user()->role === 'siswa')
                        <a href="{{ route('recommendation.index') }}"
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('recommendation.*') ? 'bg-primary-subtle text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary-subtle/50' }}">
                            Rekomendasi
                        </a>
                        <a href="{{ route('questionnaire.index') }}"
                            class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('questionnaire.*') ? 'bg-primary-subtle text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary-subtle/50' }}">
                            Profil Saya
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline-block ml-1">
                            @csrf
                            <x-button type="submit" variant="ghost" size="sm"
                                class="text-rose-600 hover:text-rose-700 hover:bg-rose-50">
                                Keluar
                            </x-button>
                        </form>
                    @else
                        <a href="{{ route('home') }}"
                            class="hidden sm:inline-block px-3.5 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('home') ? 'bg-primary-subtle text-primary-dark font-bold' : 'text-gray-600 hover:text-primary hover:bg-primary-subtle/50' }}">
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
    <footer class="bg-white border-t border-gray-200/80 mt-auto">
        <div class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-center pb-8 border-b border-gray-100">
                <!-- Brand Description -->
                <div>
                    <div class="mb-2">
                        <x-logo size="md" textSize="text-lg" />
                    </div>
                    <p class="text-xs text-gray-500 max-w-sm leading-relaxed">
                        Sistem rekomendasi beasiswa cerdas untuk membantu generasi muda menemukan peluang pendidikan
                        terbaik.
                    </p>
                </div>

                <!-- Quick Nav -->
                <div class="flex flex-wrap gap-4 text-xs font-semibold text-gray-600 justify-start md:justify-center">
                    <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Beranda</a>
                    @auth
                        <a href="{{ route('recommendation.index') }}"
                            class="hover:text-primary transition-colors">Rekomendasi</a>
                        <a href="{{ route('questionnaire.index') }}" class="hover:text-primary transition-colors">Profil
                            Saya</a>
                    @else
                        <a href="{{ route('login') }}" class="hover:text-primary transition-colors">Masuk</a>
                        <a href="{{ route('register') }}" class="hover:text-primary transition-colors">Daftar</a>
                    @endauth
                </div>

                <!-- Mascot & Powered By Stamp -->
                <div class="flex items-center justify-start md:justify-end gap-2.5 text-xs text-gray-500">
                    <img src="{{ asset('images/mascot/Hat.png') }}" alt="" class="h-6 w-auto opacity-80">
                    <span class="font-medium">Model AI <span class="font-bold text-gray-700">IndoBERT 768-D</span></span>
                </div>
            </div>

            <div class="pt-6 text-center text-xs text-gray-400">
                &copy; {{ date('Y') }} <span class="text-gray-600 font-semibold">Bertsi</span>. All rights reserved.
            </div>
        </div>
    </footer>
</body>

</html>