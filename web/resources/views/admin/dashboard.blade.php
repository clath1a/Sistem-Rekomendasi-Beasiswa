@extends('layouts.app')

@section('title', 'Dashboard Administrator - Bertsi')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <!-- Header Banner -->
        <div class="rounded-3xl p-6 sm:p-8 md:p-10 text-white shadow-xl mb-8 relative overflow-hidden"
            style="background: linear-gradient(135deg, #7E6EB2 0%, #5E4B8B 100%);">
            <div class="absolute -right-10 -bottom-10 w-72 h-72 bg-white/10 rounded-full blur-2xl pointer-events-none">
            </div>

            <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div>
                    <div
                        class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 text-xs font-semibold backdrop-blur-md mb-3 border border-white/25 text-white">
                        ⚙️ Panel Administrator
                    </div>
                    <h1 class="font-heading text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight mb-2 text-white">
                        Selamat Datang, {{ Auth::guard('admin')->user()->nama }}
                    </h1>
                    <p class="text-white/95 text-xs sm:text-sm md:text-base max-w-2xl leading-relaxed">
                        Kelola data program beasiswa, pantau akun siswa, dan tinjau aktivitas inferensi rekomendasi AI di
                        seluruh sistem.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('admin.crawler.index') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-400 text-gray-900 font-extrabold text-xs sm:text-sm shadow-md hover:bg-amber-300 transition-all duration-200 whitespace-nowrap">
                        <span>Crawling Beasiswa</span>
                    </a>
                    <a href="{{ route('admin.scholarships.create') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-[#5E4B8B] font-extrabold text-xs sm:text-sm shadow-md hover:bg-gray-50 transition-all duration-200 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Tambah Beasiswa</span>
                    </a>
                    <a href="{{ route('admin.users.create') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white/20 border border-white/40 text-white font-bold text-xs sm:text-sm hover:bg-white/30 transition-all duration-200 whitespace-nowrap backdrop-blur-xs">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span>Tambah Akun</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-10">
            <!-- Stat 1: Total Beasiswa -->
            <x-card class="border-gray-100 hover:border-primary/30 transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">Total
                            Beasiswa</span>
                        <span
                            class="font-heading text-3xl font-extrabold text-gray-900">{{ number_format($stats['total_beasiswa']) }}</span>
                        <span class="text-xs text-emerald-600 font-medium block mt-1">
                            {{ $stats['beasiswa_aktif'] }} program aktif
                        </span>
                    </div>
                    <div
                        class="w-12 h-12 rounded-2xl bg-primary/10 text-primary-dark flex items-center justify-center font-bold text-xl">
                        🎓
                    </div>
                </div>
            </x-card>

            <!-- Stat 2: Total Siswa -->
            <x-card class="border-gray-100 hover:border-secondary/30 transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">Akun
                            Siswa</span>
                        <span
                            class="font-heading text-3xl font-extrabold text-gray-900">{{ number_format($stats['total_siswa']) }}</span>
                        <span class="text-xs text-gray-500 font-medium block mt-1">Terdaftar di sistem</span>
                    </div>
                    <div
                        class="w-12 h-12 rounded-2xl bg-secondary/10 text-secondary-dark flex items-center justify-center font-bold text-xl">
                        👥
                    </div>
                </div>
            </x-card>

            <!-- Stat 3: Total Admin -->
            <x-card class="border-gray-100 hover:border-accent/30 transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <span
                            class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">Administrator</span>
                        <span
                            class="font-heading text-3xl font-extrabold text-gray-900">{{ number_format($stats['total_admin']) }}</span>
                        <span class="text-xs text-gray-500 font-medium block mt-1">Pengelola sistem</span>
                    </div>
                    <div
                        class="w-12 h-12 rounded-2xl bg-accent/20 text-accent-dark flex items-center justify-center font-bold text-xl">
                        🛡️
                    </div>
                </div>
            </x-card>

            <!-- Stat 4: Rekomendasi Terhitung -->
            <x-card class="border-gray-100 hover:border-primary/30 transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">Catatan AI
                            Rekomendasi</span>
                        <span
                            class="font-heading text-3xl font-extrabold text-gray-900">{{ number_format($stats['total_rekomendasi']) }}</span>
                        <span class="text-xs text-primary font-medium block mt-1">Hasil ranking dihitung</span>
                    </div>
                    <div
                        class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xl">
                        📊
                    </div>
                </div>
            </x-card>
        </div>

        <!-- Quick Management Sections -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Beasiswa Management Summary -->
            <x-card class="border-gray-100">
                <div class="flex items-center justify-between mb-5 pb-3 border-b border-gray-100">
                    <div>
                        <h3 class="font-heading font-bold text-lg text-gray-900">Program Beasiswa Terbaru</h3>
                        <p class="text-xs text-gray-500">Daftar beasiswa yang baru ditambahkan/dimutakhirkan</p>
                    </div>
                    <a href="{{ route('admin.scholarships.index') }}"
                        class="text-xs font-semibold text-primary hover:text-primary-dark transition-colors">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="space-y-3">
                    @forelse($recentScholarships as $b)
                        <div
                            class="flex items-center justify-between p-3 rounded-xl bg-gray-50/80 hover:bg-gray-100/80 transition-colors">
                            <div class="min-w-0 flex-1 pr-3">
                                <h4 class="font-bold text-sm text-gray-900 truncate">{{ $b->nama_beasiswa }}</h4>
                                <p class="text-xs text-gray-500 truncate">{{ $b->penyelenggara_beasiswa ?? 'Umum' }} • <span
                                        class="text-primary font-medium">{{ $b->kategori }}</span></p>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.scholarships.edit', $b->idbeasiswa) }}"
                                    class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-50">
                                    Edit
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 text-center py-4">Belum ada beasiswa yang ditambahkan.</p>
                    @endforelse
                </div>
            </x-card>

            <!-- User Accounts Summary -->
            <x-card class="border-gray-100">
                <div class="flex items-center justify-between mb-5 pb-3 border-b border-gray-100">
                    <div>
                        <h3 class="font-heading font-bold text-lg text-gray-900">Pengguna Siswa Terbaru</h3>
                        <p class="text-xs text-gray-500">Akun siswa yang terdaftar di sistem</p>
                    </div>
                    <a href="{{ route('admin.users.index') }}"
                        class="text-xs font-semibold text-primary hover:text-primary-dark transition-colors">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="space-y-3">
                    @forelse($recentUsers as $u)
                        <div
                            class="flex items-center justify-between p-3 rounded-xl bg-gray-50/80 hover:bg-gray-100/80 transition-colors">
                            <div class="min-w-0 flex-1 pr-3">
                                <h4 class="font-bold text-sm text-gray-900 truncate">{{ $u->nama_lengkap }}</h4>
                                <p class="text-xs text-gray-500 truncate">{{ $u->email }} •
                                    {{ $u->asal_pendidikan ?? 'Sekolah/Kampus' }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.users.edit', ['user' => $u->idusers, 'role' => 'siswa']) }}"
                                    class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-50">
                                    Edit
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 text-center py-4">Belum ada akun siswa.</p>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
@endsection