@extends('layouts.app')

@section('title', 'Pusat Operasional Admin - Bertsi')

@section('content')
    <div class="page-container">
        <!-- Top Operational Header -->
        <div class="rounded-2xl p-6 sm:p-8 text-white mb-8 bg-primary border">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div>
                    <h1 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-white mb-2">
                        Administrasi Sistem Rekomendasi Beasiswa
                    </h1>
                    <p class="text-gray-300 text-xs sm:text-sm max-w-2xl leading-relaxed">
                        Untuk mengelola sistem rekomendasi beasiswa, model IndoBERT serta segala dataset program
                    </p>
                </div>
            </div>
        </div>

        <!-- Asymmetric Operational Metrics -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8">
            <!-- 1 UTAMA: Repositori Program Beasiswa (7 Cols) -->
            <div class="lg:col-span-7 surface-card sm:p-8 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-6">
                        <div>
                            <span class="section-tag-muted">Repositori Utama</span>
                            <h2 class="card-title sm:text-xl">Ketersediaan Program Beasiswa</h2>
                        </div>
                    </div>

                    <div class="w-full p-6 sm:p-7 rounded-2xl bg-gray-50/80 border border-gray-100 mb-6">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider block mb-2">
                            Beasiswa Aktif Terbuka
                        </span>
                        <div class="flex items-baseline gap-3">
                            <span class="font-heading text-4xl sm:text-5xl lg:text-6xl font-extrabold text-gray-900 tracking-tight">
                                {{ number_format($stats['beasiswa_aktif']) }}
                            </span>
                            <span class="text-sm font-semibold text-gray-500">
                                / {{ number_format($stats['total_beasiswa']) }} total program
                            </span>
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
            <div class="lg:col-span-5 surface-card sm:p-8 flex flex-col justify-between">
                <div>
                    <div class="pb-4 border-b border-gray-100 mb-6">
                        <span class="section-tag-muted">Ringkasan Sistem</span>
                        <h2 class="card-title sm:text-xl">Pengguna & Aktivitas Model</h2>
                    </div>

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
                                <span class="text-xs text-gray-500">Perankingan kecocokan profil terhitung</span>
                            </div>
                            <span class="font-heading text-2xl font-extrabold text-primary-dark tabular-nums">
                                {{ number_format($stats['total_rekomendasi']) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Asymmetric Management Sections -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Primary Section (7 Cols): Beasiswa Terkini -->
            <div class="lg:col-span-7 surface-card-flush">
                <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="card-title">Pembaruan Beasiswa Terkini</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Daftar beasiswa yang baru ditambahkan atau diperbarui</p>
                    </div>
                    <a href="{{ route('admin.scholarships.index') }}" class="text-xs font-bold text-primary hover:text-primary-dark transition-colors">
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
                                    <span>&bull;</span>
                                    <x-category-badge :category="$b->kategori" size="sm" />
                                </div>
                            </div>
                            <div class="shrink-0">
                                <a href="{{ route('admin.scholarships.edit', $b->idbeasiswa) }}" class="btn-edit-sm" title="Edit Beasiswa">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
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
            <div class="lg:col-span-5 surface-card-flush">
                <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="card-title">Registrasi Siswa Terbaru</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Akun siswa yang baru bergabung</p>
                    </div>
                    <a href="{{ route('admin.users.index') }}" class="text-xs font-bold text-primary hover:text-primary-dark transition-colors">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="divide-y divide-gray-100">
                    @forelse($recentUsers as $u)
                        <div class="p-4 sm:px-6 hover:bg-gray-50/70 transition-colors flex items-center justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <h4 class="font-bold text-sm text-gray-900 truncate">{{ $u->nama_lengkap }}</h4>
                                <p class="text-xs text-gray-500 truncate mt-0.5">
                                    {{ $u->email }} &bull; <span class="text-gray-600">{{ $u->asal_pendidikan ?? 'Sekolah' }}</span>
                                </p>
                            </div>
                            <div class="shrink-0">
                                <a href="{{ route('admin.users.edit', ['user' => $u->idusers, 'role' => 'siswa']) }}" class="btn-edit-sm">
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
