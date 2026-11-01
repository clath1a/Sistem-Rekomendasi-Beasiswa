<header {{ $attributes->merge(['class' => 'bg-white/95 backdrop-blur-md border-b border-gray-200 sticky top-0 z-50']) }}>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <!-- Brand / Logo -->
            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="shrink-0 flex items-center gap-2 group">
                    <x-logo size="md" textSize="text-xl" />
                    <div class="flex items-baseline">
                        @if(Auth::check() && Auth::user()->role === 'admin')
                            <span class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-700 border border-gray-200 ml-1">
                                Admin
                            </span>
                        @else
                            <span class="hidden md:inline text-xs font-medium text-gray-400 pl-2.5 ml-1 border-l border-gray-200">
                                Sistem Rekomendasi Beasiswa
                            </span>
                        @endif
                    </div>
                </a>
            </div>

            <!-- Navigation Links -->
            <nav class="flex items-center gap-2 sm:gap-4">
                @if(Auth::check() && Auth::user()->role === 'admin')
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'nav-link-active' : 'nav-link' }}">
                        Dashboard Admin
                    </a>
                    <a href="{{ route('admin.scholarships.index') }}" class="{{ request()->routeIs('admin.scholarships.*') ? 'nav-link-active' : 'nav-link' }}">
                        Kelola Beasiswa
                    </a>
                    <a href="{{ route('admin.crawler.index') }}" class="{{ request()->routeIs('admin.crawler.*') ? 'nav-link-active' : 'nav-link' }}">
                        Crawling Beasiswa
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'nav-link-active' : 'nav-link' }}">
                        Kelola Akun
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="inline-block ml-1">
                        @csrf
                        <x-button type="submit" variant="ghost" size="sm" class="text-rose-600 hover:text-rose-700 hover:bg-rose-50">
                            Keluar
                        </x-button>
                    </form>
                @elseif(Auth::check() && Auth::user()->role === 'siswa')
                    <a href="{{ route('recommendation.index') }}" class="{{ request()->routeIs('recommendation.*') ? 'nav-link-active' : 'nav-link' }}">
                        Rekomendasi
                    </a>
                    <a href="{{ route('guide.index') }}" id="navGuideLink" class="{{ request()->routeIs('guide.*') ? 'nav-link-active' : 'nav-link' }}">
                        Panduan
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="inline-block ml-1">
                        @csrf
                        <x-button type="submit" variant="ghost" size="sm" class="text-rose-600 hover:text-rose-700 hover:bg-rose-50">
                            Keluar
                        </x-button>
                    </form>
                @else
                    <a href="{{ route('home') }}" class="hidden sm:inline-block {{ request()->routeIs('home') ? 'nav-link-active' : 'nav-link' }}">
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
