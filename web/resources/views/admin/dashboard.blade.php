@extends('layouts.app')

@section('title', 'Pusat Operasional Admin - Bertsi')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <!-- Top Operational Header -->
        <div class="rounded-2xl p-6 sm:p-8 text-white mb-8 bg-[#201A38] border border-gray-800">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-primary-light block mb-1">
                        Sistem Rekomendasi Beasiswa • Pusat Operasional
                    </span>
                    <h1 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-white mb-2">
                        Pusat Kendali Data & Inferensi AI
                    </h1>
                    <p class="text-gray-300 text-xs sm:text-sm max-w-2xl leading-relaxed">
                        Pantau ketersediaan program beasiswa aktif, jalankan pipeline ekstraksi korpus IndoBERT (768-D), dan kelola akun pengguna dalam satu kendali terpusat.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <x-button href="{{ route('admin.models.index') }}" variant="white" size="md" class="font-semibold">
                        <span>Model AI</span>
                    </x-button>
                    <x-button href="{{ route('admin.crawler.index') }}" variant="primary" size="md" class="font-bold">
                        <span>Crawling Beasiswa Baru</span>
                    </x-button>
                    <x-button href="{{ route('admin.users.create') }}" variant="white" size="md" class="font-semibold">
                        <span>Tambah Akun</span>
                    </x-button>
                </div>
            </div>
        </div>

        <!-- Asymmetric Operational Metrics (1 Primary Dominant Card + Secondary Unified Summary) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8">
            <!-- 1 UTAMA (LEBIH BESAR): Repositori Program Beasiswa (7 Cols) -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-200/90 p-6 sm:p-8 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-6">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 block mb-0.5">Repositori Utama</span>
                            <h2 class="font-heading text-lg sm:text-xl font-extrabold text-gray-900">
                                Ketersediaan Program Beasiswa
                            </h2>
                        </div>
                        <span class="px-2.5 py-1 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Korpus Siap Inferensi
                        </span>
                    </div>

                    <!-- Hero Metric Split -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
                        <div class="p-4 rounded-xl bg-gray-50/70 border border-gray-100">
                            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">
                                Beasiswa Aktif Terbuka
                            </span>
                            <div class="flex items-baseline gap-2">
                                <span class="font-heading text-4xl sm:text-5xl font-extrabold text-gray-900 tracking-tight">
                                    {{ number_format($stats['beasiswa_aktif']) }}
                                </span>
                                <span class="text-xs font-medium text-gray-500">
                                    / {{ number_format($stats['total_beasiswa']) }} total
                                </span>
                            </div>
                            <p class="text-xs text-emerald-700 font-medium mt-2">
                                Program siap dicocokkan dengan profil siswa
                            </p>
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50/70 border border-gray-100">
                            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">
                                Status Pipeline AI
                            </span>
                            <div class="flex items-baseline gap-2">
                                <span class="font-heading text-2xl font-extrabold text-primary-dark">
                                    IndoBERT
                                </span>
                                <span class="text-xs font-mono text-gray-500">
                                    768-D [CLS]
                                </span>
                            </div>
                            <p class="text-xs text-gray-600 mt-2">
                                Sinkronisasi representasi teks semantik aktif
                            </p>
                        </div>
                    </div>

                    <!-- Ratio Distribution -->
                    @php
                        $totalBeasiswa = max(1, $stats['total_beasiswa']);
                        $pctAktif = round(($stats['beasiswa_aktif'] / $totalBeasiswa) * 100);
                    @endphp
                    <div class="space-y-2 mb-6">
                        <div class="flex items-center justify-between text-xs font-semibold text-gray-600">
                            <span>Rasio Program Aktif Terhadap Arsip</span>
                            <span class="font-bold text-gray-900">{{ $pctAktif }}%</span>
                        </div>
                        <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-primary h-full rounded-full transition-all duration-500" style="width: {{ $pctAktif }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <span class="text-gray-500">
                        Diperbarui otomatis saat proses crawling atau penambahan beasiswa baru.
                    </span>
                    <a href="{{ route('admin.scholarships.index') }}" class="font-bold text-primary hover:text-primary-dark transition-colors">
                        Buka Repositori Beasiswa &rarr;
                    </a>
                </div>
            </div>

            <!-- SECONDARY PANEL: Statistik Pengguna & Inferensi (5 Cols) -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-200/90 p-6 sm:p-8 flex flex-col justify-between">
                <div>
                    <div class="pb-4 border-b border-gray-100 mb-6">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 block mb-0.5">Ringkasan Sistem</span>
                        <h2 class="font-heading text-lg sm:text-xl font-extrabold text-gray-900">
                            Pengguna & Aktivitas Model
                        </h2>
                    </div>

                    <!-- Structured Metric List (No cloned cards, high hierarchy contrast) -->
                    <div class="divide-y divide-gray-100">
                        <div class="py-3.5 flex items-center justify-between">
                            <div>
                                <span class="text-xs font-bold text-gray-700 block">Akun Siswa Terdaftar</span>
                                <span class="text-xs text-gray-500">Pencari beasiswa aktif</span>
                            </div>
                            <span class="font-heading text-2xl font-extrabold text-gray-900 tabular-nums">
                                {{ number_format($stats['total_siswa']) }}
                            </span>
                        </div>

                        <div class="py-3.5 flex items-center justify-between">
                            <div>
                                <span class="text-xs font-bold text-gray-700 block">Administrator Sistem</span>
                                <span class="text-xs text-gray-500">Akses pengelolaan & scraping</span>
                            </div>
                            <span class="font-heading text-2xl font-extrabold text-gray-900 tabular-nums">
                                {{ number_format($stats['total_admin']) }}
                            </span>
                        </div>

                        <div class="py-3.5 flex items-center justify-between">
                            <div>
                                <span class="text-xs font-bold text-gray-700 block">Catatan Inferensi AI</span>
                                <span class="text-xs text-gray-500">Perankingan kemiripan profil terhitung</span>
                            </div>
                            <span class="font-heading text-2xl font-extrabold text-primary-dark tabular-nums">
                                {{ number_format($stats['total_rekomendasi']) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-between text-xs">
                    <a href="{{ route('admin.users.index') }}" class="font-bold text-gray-700 hover:text-primary transition-colors">
                        Kelola Akun Pengguna &rarr;
                    </a>
                    <a href="{{ route('admin.models.index') }}" class="font-bold text-slate-700 hover:text-primary transition-colors">
                        Model AI &rarr;
                    </a>
                    <a href="{{ route('admin.crawler.index') }}" class="font-bold text-primary hover:text-primary-dark transition-colors">
                        Pipeline Crawling &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- Asymmetric Management Sections -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Primary Section (7 Cols): Beasiswa Terkini -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-200/90 overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-heading font-bold text-base sm:text-lg text-gray-900">
                            Pembaruan Beasiswa Terkini
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Daftar beasiswa yang baru ditambahkan atau diperbarui</p>
                    </div>
                    <a href="{{ route('admin.scholarships.index') }}"
                        class="text-xs font-bold text-primary hover:text-primary-dark transition-colors">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="divide-y divide-gray-100">
                    @forelse($recentScholarships as $b)
                        <div class="p-4 sm:px-6 hover:bg-gray-50/70 transition-colors flex items-center justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <h4 class="font-bold text-sm text-gray-900 truncate">{{ $b->nama_beasiswa }}</h4>
                                <div class="flex items-center gap-2 mt-1 text-xs text-gray-500">
                                    <span class="font-medium text-gray-700 truncate max-w-xs">{{ $b->penyelenggara_beasiswa ?? 'Umum' }}</span>
                                    <span>•</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ str_contains(strtolower($b->kategori), 'ekonomi') ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-primary/10 text-primary-dark border border-primary/20' }}">
                                        {{ $b->kategori }}
                                    </span>
                                </div>
                            </div>
                            <div class="shrink-0">
                                <a href="{{ route('admin.scholarships.edit', $b->idbeasiswa) }}"
                                    class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-gray-50 border border-gray-200 text-gray-700 hover:bg-gray-100 hover:text-gray-900 transition-colors">
                                    Edit
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-gray-500">
                            Belum ada program beasiswa yang terdaftar.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Secondary Section (5 Cols): Pengguna Siswa Terbaru -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-200/90 overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-heading font-bold text-base sm:text-lg text-gray-900">
                            Registrasi Siswa Terbaru
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Akun siswa yang baru bergabung</p>
                    </div>
                    <a href="{{ route('admin.users.index') }}"
                        class="text-xs font-bold text-primary hover:text-primary-dark transition-colors">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="divide-y divide-gray-100">
                    @forelse($recentUsers as $u)
                        <div class="p-4 sm:px-6 hover:bg-gray-50/70 transition-colors flex items-center justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <h4 class="font-bold text-sm text-gray-900 truncate">{{ $u->nama_lengkap }}</h4>
                                <p class="text-xs text-gray-500 truncate mt-0.5">
                                    {{ $u->email }} • <span class="text-gray-600">{{ $u->asal_pendidikan ?? 'Sekolah/Kampus' }}</span>
                                </p>
                            </div>
                            <div class="shrink-0">
                                <a href="{{ route('admin.users.edit', ['user' => $u->idusers, 'role' => 'siswa']) }}"
                                    class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-gray-50 border border-gray-200 text-gray-700 hover:bg-gray-100 hover:text-gray-900 transition-colors">
                                    Edit
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-gray-500">
                            Belum ada akun siswa terdaftar.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection