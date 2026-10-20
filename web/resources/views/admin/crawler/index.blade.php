@extends('layouts.app')

@section('title', 'Crawling & Input Beasiswa - Admin Bertsi')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <a href="{{ route('admin.dashboard') }}"
                        class="text-xs font-semibold text-gray-500 hover:text-primary">&larr; Dashboard</a>
                    <span class="text-gray-300">/</span>
                    <a href="{{ route('admin.scholarships.index') }}"
                        class="text-xs font-semibold text-gray-500 hover:text-primary">Kelola Beasiswa</a>
                    <span class="text-gray-300">/</span>
                    <span class="text-xs font-semibold text-primary">Crawling & Pipeline AI</span>
                </div>
                <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                    Crawling & Input Data Beasiswa
                </h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Ambil beasiswa dari instansi terdaftar atau input manual, otomatis tersimpan ke CSV, dipreproses,
                    diekstraksi ke vektor IndoBERT (768-D), dan divalidasi model.
                </p>
            </div>
        </div>

        <!-- PIPELINE EXECUTION RESULT (Jika baru saja selesai crawling) -->
        @if(session('pipeline_result'))
            @php
                $res = session('pipeline_result');
                $dataItem = $res['data'] ?? [];
                $nlp = $res['nlp'] ?? [];
            @endphp
            <div
                class="bg-white rounded-2xl border-2 border-emerald-500/40 p-6 sm:p-8 mb-10">
                <div class="flex items-start justify-between gap-4 mb-6">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xs font-bold text-emerald-800 uppercase tracking-wider">Hasil Eksekusi Pipeline Berhasil</span>
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                {{ $nlp['validation_status'] ?? 'Valid' }}
                            </span>
                        </div>
                        <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900">
                            {{ $dataItem['judul'] ?? '-' }}
                        </h2>
                    </div>

                    <div class="shrink-0 flex items-center gap-2">
                        <a href="{{ route('admin.scholarships.index') }}"
                            class="px-3.5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold transition-colors">
                            Buka di Tabel Database &rarr;
                        </a>
                    </div>
                </div>

                <!-- Detail Matrix Result -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 text-xs sm:text-sm">
                    <!-- Box 1: Info & Kategori -->
                    <div class="p-4 rounded-2xl bg-gray-50/90 border border-gray-100 space-y-2">
                        <div class="text-gray-500 text-[11px] font-bold uppercase tracking-wider">Institusi & Kategori</div>
                        <div class="font-bold text-gray-900 text-base">
                            {{ $dataItem['nama_kampus'] ?? $dataItem['domain'] ?? '-' }}
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <span class="text-gray-500 text-xs">Label Kategori:</span>
                            <x-badge
                                variant="{{ str_contains(strtolower($dataItem['kategori'] ?? ''), 'ekonomi') ? 'warning' : 'primary' }}"
                                size="sm">
                                {{ $dataItem['kategori'] ?? '-' }}
                            </x-badge>
                        </div>
                    </div>

                    <!-- Box 2: Model Classification Inference -->
                    <div class="p-4 rounded-2xl bg-gray-50/90 border border-gray-100 space-y-2">
                        <div class="text-gray-500 text-[11px] font-bold uppercase tracking-wider">Inference Model IndoBERT</div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600 text-xs">Prediksi Model:</span>
                            <span class="font-bold text-primary-dark">{{ $nlp['predicted_category'] ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600 text-xs">Skor Keyakinan:</span>
                            <span class="font-extrabold text-emerald-600">{{ $nlp['confidence_pct'] ?? '0' }}%</span>
                        </div>
                        <div class="w-full bg-gray-200 h-1.5 rounded-full overflow-hidden mt-1">
                            <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $nlp['confidence_pct'] ?? 0 }}%">
                            </div>
                        </div>
                    </div>

                    <!-- Box 3: Embedding Vector [CLS] -->
                    <div class="p-4 rounded-2xl bg-gray-50/90 border border-gray-100 space-y-2">
                        <div class="text-gray-500 text-[11px] font-bold uppercase tracking-wider">Ekstraksi Representasi Vektor
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600 text-xs">Dimensi Fitur:</span>
                            <span class="font-bold text-gray-900 font-mono">{{ $nlp['embedding_dimension'] ?? 768 }} Dimensi
                                ([CLS])</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600 text-xs">Normalisasi:</span>
                            <span class="font-semibold text-emerald-600 font-mono">||v||_2 = 1.0 (L2 Norm)</span>
                        </div>
                        <div class="text-[10px] text-gray-500 pt-1">
                            Tersimpan di: <code
                                class="font-mono bg-white px-1.5 py-0.5 rounded border border-gray-200">matriks_vektor_beasiswa.npy</code>
                        </div>
                    </div>
                </div>

                <!-- Preprocessed Text Accordion/Preview -->
                <div class="p-4 rounded-2xl bg-gray-50/60 border border-gray-100 relative z-10">
                    <div class="text-xs font-bold text-gray-600 mb-1.5 flex items-center justify-between">
                        <span>Preview Teks Hasil Preprocessing (Tokens: {{ $nlp['tokens_count'] ?? 0 }} kata):</span>
                        <span class="text-[11px] text-gray-400 font-normal">LowerCase + Punctuation Removal + URL Strip</span>
                    </div>
                    <p
                        class="text-xs font-mono text-gray-700 bg-white p-3 rounded-xl border border-gray-200/80 leading-relaxed max-h-24 overflow-y-auto">
                        {{ $nlp['text_clean_sample'] ?? '-' }}
                    </p>
                </div>
            </div>
        @endif

        <!-- MAIN INTERACTIVE SECTION: 2 OPTIONS (Domain Crawling vs Manual Input) -->
        <div class="bg-white rounded-2xl border border-gray-200/90 p-6 sm:p-8 mb-10">
            <!-- Tab Navigation Buttons -->
            <div class="flex items-center gap-3 p-1.5 bg-gray-100/80 rounded-xl max-w-md mb-8">
                <button type="button" id="tabBtnDomain" onclick="switchTab('domain')"
                    class="flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-bold transition-all text-center bg-white text-primary-dark cursor-pointer">
                    Sesuai Instansi / Domain
                </button>
                <button type="button" id="tabBtnManual" onclick="switchTab('manual')"
                    class="flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-semibold transition-all text-center text-gray-600 hover:text-gray-900 cursor-pointer">
                    Input Manual
                </button>
            </div>

            <!-- FORM TAB 1: CRAWLING BERDASARKAN INSTANSI / DOMAIN KAMPUS -->
            <div id="tabContentDomain">
                <div class="max-w-3xl mb-6">
                    <h3 class="font-heading text-lg sm:text-xl font-extrabold text-gray-900">
                        Crawling Otomatis Berdasarkan Instansi & Domain
                    </h3>
                </div>

                <form action="{{ route('admin.crawler.crawl') }}" method="POST" class="space-y-6"
                    onsubmit="showLoadingSpinner(this)">
                    @csrf
                    <input type="hidden" name="mode" value="domain">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Dropdown Pilihan Kampus / Instansi -->
                        <div class="sm:col-span-2 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label for="selectDomain" class="block text-sm font-semibold text-gray-700">
                                    Pilih Kampus / Instansi Terdaftar <span class="text-rose-500 font-bold ml-0.5">*</span>
                                </label>
                                <button type="button" onclick="openNewDomainModal()"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-primary hover:text-primary-dark bg-primary/10 hover:bg-primary/20 px-3 py-1.5 rounded-lg border border-primary/20 transition-all cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Daftarkan Instansi / Domain Baru</span>
                                </button>
                            </div>
                            <x-select 
                                name="domain" 
                                id="selectDomain" 
                                required 
                                onchange="onDomainSelected(this)"
                                placeholder="-- Pilih Kampus / Instansi Penyelenggara ({{ count($domains) }} Terdaftar) --"
                            >
                                <option value="__new_domain__" class="font-bold text-primary bg-primary-subtle/50">+ [Daftarkan Kampus / Domain Baru...]</option>
                                @foreach($domains as $d)
                                    <option value="{{ $d['domain'] }}" data-nama="{{ $d['nama_kampus'] }}" data-sample="{{ $d['sample_url'] ?? '' }}" {{ old('domain') === $d['domain'] ? 'selected' : '' }}>
                                        {{ $d['nama_kampus'] }} ({{ $d['domain'] }}) {{ !empty($d['is_custom']) ? '[Kustom]' : '' }}
                                    </option>
                                @endforeach
                            </x-select>
                        </div>

                        <!-- Input Target URL -->
                        <div class="sm:col-span-2 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label for="inputUrl" class="block text-sm font-semibold text-gray-700">
                                    URL Sumber Pengumuman Beasiswa <span class="text-rose-500 font-bold ml-0.5">*</span>
                                </label>
                            </div>
                            <x-input 
                                name="url" 
                                id="inputUrl" 
                                type="url" 
                                required 
                                placeholder="https://..." 
                                value="{{ old('url') }}"
                                helper="Masukkan URL halaman detail program beasiswa kampus tersebut."
                            />
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
                        <span class="text-xs text-gray-400">
                            Otomatis masuk ke CSV, diekstraksi embedding, dan diklasifikasi oleh model.
                        </span>

                        <x-button 
                            type="submit" 
                            variant="primary" 
                            size="md" 
                            class="btn-submit-crawler font-bold"
                        >
                            <span>Crawl Beasiswa</span>
                        </x-button>
                    </div>
                </form>
            </div>

            <!-- FORM TAB 2: INPUT BEASISWA SECARA MANUAL -->
            <div id="tabContentManual" style="display: none;">
                <div class="max-w-3xl mb-6">
                    <h3 class="font-heading text-lg sm:text-xl font-extrabold text-gray-900">
                        Input Data Beasiswa Secara Manual
                    </h3>
                </div>

                <form action="{{ route('admin.crawler.crawl') }}" method="POST" class="space-y-6"
                    onsubmit="showLoadingSpinner(this)">
                    @csrf
                    <input type="hidden" name="mode" value="manual">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Judul Beasiswa -->
                        <div class="sm:col-span-2">
                            <x-input 
                                label="Judul Program Beasiswa" 
                                name="judul" 
                                required 
                                placeholder="Contoh: Beasiswa Unggulan Mahasiswa Berprestasi 2026" 
                                value="{{ old('judul') }}" 
                            />
                        </div>

                        <!-- Nama Kampus / Instansi -->
                        <div>
                            <x-input 
                                label="Nama Kampus / Institusi Penyelenggara" 
                                name="nama_kampus" 
                                placeholder="Contoh: Universitas Indonesia / Djarum Foundation" 
                                value="{{ old('nama_kampus') }}" 
                            />
                        </div>

                        <!-- Kategori Resmi TA -->
                        <div>
                            <x-select 
                                label="Pilih Kategori Beasiswa" 
                                name="kategori" 
                                required
                            >
                                <option value="Beasiswa Prestasi" {{ old('kategori') === 'Beasiswa Prestasi' ? 'selected' : '' }}>Beasiswa Prestasi</option>
                                <option value="Beasiswa Ekonomi" {{ old('kategori') === 'Beasiswa Ekonomi' ? 'selected' : '' }}>Beasiswa Ekonomi</option>
                            </x-select>
                        </div>

                        <!-- URL Sumber -->
                        <div class="sm:col-span-2">
                            <x-input 
                                label="URL Sumber / Link Pendaftaran (Opsional)" 
                                name="url" 
                                type="url" 
                                placeholder="https://..." 
                                value="{{ old('url') }}" 
                            />
                        </div>

                        <!-- Detail Poin Persyaratan / Kriteria -->
                        <div class="sm:col-span-2">
                            <x-textarea 
                                label="Detail Kriteria & Poin Persyaratan Beasiswa" 
                                name="detail" 
                                rows="5" 
                                required 
                                placeholder="Masukkan rincian persyaratan beasiswa, dipisahkan baris enter atau karakter '|'. Contoh:
- Mahasiswa aktif semester 3 s/d 5
- IPK minimal 3.50 skala 4.00
- Memiliki prestasi kejuaraan tingkat provinsi/nasional
- Surat rekomendasi dari dekan fakultas"
                                helper="Semakin lengkap kriteria yang dimasukkan, representasi vektor embedding IndoBERT akan semakin akurat dalam perhitungan kecocokan profil siswa."
                            >{{ old('detail') }}</x-textarea>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
                        <span class="text-xs text-gray-400">
                            Data manual langsung disinkronkan ke CSV dan diekstraksi ke matriks vektor AI.
                        </span>

                        <x-button 
                            type="submit" 
                            variant="primary" 
                            size="md" 
                            class="btn-submit-crawler font-bold"
                        >
                            <span>Simpan, Preproses & Ekstraksi AI &rarr;</span>
                        </x-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- RECENT SCHOLARSHIPS TABLE -->
        <div class="bg-white rounded-2xl border border-gray-200/90 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="font-heading text-base sm:text-lg font-extrabold text-gray-900">
                        Beasiswa Terbaru dalam Database
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Data terkini yang telah masuk ke dalam alur inferensi sistem rekomendasi.
                    </p>
                </div>
                <a href="{{ route('admin.scholarships.index') }}" class="text-xs font-bold text-primary hover:underline">
                    Kelola Semua &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr
                            class="bg-gray-50/80 border-b border-gray-100 text-gray-600 font-semibold uppercase tracking-wider text-[11px]">
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 px-4">Institusi / Kampus</th>
                            <th class="py-3 px-4">Judul Beasiswa</th>
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($recentScholarships as $idx => $b)
                            <tr class="hover:bg-primary-subtle/20 transition-colors">
                                <td class="py-3 px-4 font-medium text-gray-500">{{ $idx + 1 }}</td>
                                <td class="py-3 px-4 font-semibold text-gray-900">{{ $b->penyelenggara_beasiswa ?? '-' }}</td>
                                <td class="py-3 px-4">
                                    <span class="font-bold text-gray-900 block max-w-sm truncate"
                                        title="{{ $b->nama_beasiswa }}">
                                        {{ $b->nama_beasiswa }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <x-badge
                                        variant="{{ str_contains(strtolower($b->kategori), 'ekonomi') ? 'warning' : 'primary' }}"
                                        size="sm">
                                        {{ $b->kategori }}
                                    </x-badge>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <a href="{{ route('admin.scholarships.edit', $b->idbeasiswa) }}"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-primary/10 hover:text-primary text-gray-700 text-xs font-semibold transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        Edit & Retrain
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-gray-400 text-xs">
                                    Belum ada data beasiswa yang tersimpan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- DAFTAR DOMAIN KUSTOM YANG DITAMBAHKAN -->
        @php
            $customDomains = array_filter($domains, fn($d) => !empty($d['is_custom']));
        @endphp
        @if(count($customDomains) > 0)
            <div class="bg-white rounded-2xl border border-gray-200/90 p-6 mb-10">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <span class="text-base font-bold text-gray-900">Instansi / Domain Kustom yang Didaftarkan</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-primary/10 text-primary">{{ count($customDomains) }} Domain</span>
                    </div>
                    <button type="button" onclick="openNewDomainModal()" class="text-xs font-bold text-primary hover:underline cursor-pointer">
                        + Tambah Domain Lain
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    @foreach($customDomains as $cd)
                        <div class="p-3.5 rounded-2xl bg-gray-50/80 border border-gray-100 flex items-start justify-between gap-3 text-xs">
                            <div class="min-w-0 space-y-1">
                                <div class="font-bold text-gray-900 truncate" title="{{ $cd['nama_kampus'] }}">{{ $cd['nama_kampus'] }}</div>
                                <div class="text-[11px] font-mono text-gray-500 truncate">{{ $cd['domain'] }}</div>
                                <div class="text-[10px] text-gray-400">
                                    Judul: <code class="bg-white px-1 py-0.2 rounded border text-gray-700">&lt;{{ $cd['title_tag'] ?? 'h1' }}&gt;{{ !empty($cd['title_class']) ? '.'.$cd['title_class'] : '' }}</code>
                                    <span class="mx-1">•</span>
                                    Konten: <code class="bg-white px-1 py-0.2 rounded border text-gray-700">&lt;{{ $cd['content_tag'] ?? 'div' }}&gt;{{ !empty($cd['content_class']) ? '.'.$cd['content_class'] : '' }}</code>
                                </div>
                            </div>
                            <button type="button" onclick="deleteCustomDomain('{{ $cd['domain'] }}')" title="Hapus Domain"
                                class="text-gray-400 hover:text-rose-600 p-1.5 rounded-lg hover:bg-rose-50 transition-colors shrink-0 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <style>
        #modalNewDomain .modal-scroll-body {
            overflow-y: scroll !important;
            max-height: calc(88vh - 140px) !important;
            scrollbar-width: thin;
            scrollbar-color: #94a3b8 #f1f5f9;
        }
        #modalNewDomain .modal-scroll-body::-webkit-scrollbar {
            width: 8px !important;
            display: block !important;
        }
        #modalNewDomain .modal-scroll-body::-webkit-scrollbar-track {
            background: #f1f5f9 !important;
            border-radius: 8px !important;
        }
        #modalNewDomain .modal-scroll-body::-webkit-scrollbar-thumb {
            background: #94a3b8 !important;
            border-radius: 8px !important;
        }
        #modalNewDomain .modal-scroll-body::-webkit-scrollbar-thumb:hover {
            background: #64748b !important;
        }
    </style>

    <!-- MODAL: DAFTAR INSTANSI & STRUKTUR WEB BARU -->
    <div id="modalNewDomain" class="fixed inset-0 z-50 overflow-y-auto hidden" style="overflow-y: auto;" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <!-- Backdrop transparan gelap + blur halus (hanya di background belakang modal) -->
        <div class="fixed inset-0 bg-gray-950/60 backdrop-blur-xs transition-opacity" style="background-color: rgba(3, 7, 18, 0.6);" onclick="closeNewDomainModal()"></div>

        <!-- Layer konten modal: relative z-10 memastikan modal berada DI ATAS backdrop dan TIDAK TER-BLUR -->
        <div class="relative z-10 flex min-h-screen items-center justify-center p-3 sm:p-6 text-left pointer-events-none" style="min-height: 100vh;">
            <!-- Modal Dialog Panel (Tinggi terkontrol max-h-[88vh], flex flex-col agar Header & Footer tetap di tempat dan Body dapat di-scroll lancar) -->
            <div class="pointer-events-auto relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-gray-200 flex flex-col my-auto overflow-hidden" style="max-height: 88vh; height: auto; display: flex; flex-direction: column;">
                <!-- Header (Tetap di atas, tidak ikut ter-scroll) -->
                <div class="shrink-0 p-5 sm:p-6 border-b border-gray-100 bg-gray-50 flex items-start justify-between gap-4" style="flex-shrink: 0;">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-heading text-lg sm:text-xl font-extrabold text-gray-900" id="modal-title">
                                Daftarkan Instansi & Struktur Website Baru
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Tata letak website tiap instansi berbeda. Tentukan selector agar crawling judul & persyaratan berjalan presisi.
                            </p>
                        </div>
                    </div>
                    <button type="button" onclick="closeNewDomainModal()" class="text-gray-400 hover:text-gray-600 rounded-xl p-1.5 hover:bg-gray-100 transition-colors cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Body Form (BISA DI-SCROLL NAIK TURUN DENGAN LANCAR) -->
                <div id="modalNewDomainBody" class="modal-scroll-body flex-1 overflow-y-auto p-5 sm:p-7 space-y-6 overscroll-contain" style="flex: 1 1 auto; min-height: 0; max-height: calc(88vh - 140px); overflow-y: scroll !important; overscroll-behavior: contain; -webkit-overflow-scrolling: touch;">
                    <!-- STEP 1: IDENTITAS & CONTOH URL -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 pb-1 border-b border-gray-100">
                            <span class="w-5 h-5 rounded-full bg-primary text-white text-[11px] font-bold flex items-center justify-center">1</span>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700">Identitas Instansi & URL Uji Coba</h4>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2 space-y-1">
                                <label class="block text-xs font-bold text-gray-700">Nama Kampus / Instansi Penyelenggara <span class="text-rose-500">*</span></label>
                                <input type="text" id="newNamaKampus" placeholder="Contoh: Institut Teknologi Sepuluh Nopember (ITS)" 
                                    class="w-full text-xs sm:text-sm rounded-xl border border-gray-200 px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                            </div>

                            <div class="sm:col-span-2 space-y-1">
                                <label class="block text-xs font-bold text-gray-700">Contoh URL Pengumuman Beasiswa <span class="text-rose-500">*</span></label>
                                <input type="url" id="newSampleUrl" oninput="autoExtractDomain(this)" placeholder="https://its.ac.id/beasiswa/detail/beasiswa-prestasi-2026" 
                                    class="w-full text-xs sm:text-sm rounded-xl border border-gray-200 px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                                <p class="text-[11px] text-gray-400">Masukkan 1 link berita/halaman detail beasiswa aktif untuk dijadikan bahan uji coba selector.</p>
                            </div>

                            <div class="sm:col-span-2 space-y-1">
                                <label class="block text-xs font-bold text-gray-700">Domain Website Target <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 text-xs">
                                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                                        </svg>
                                    </span>
                                    <input type="text" id="newDomain" placeholder="its.ac.id" 
                                        class="w-full text-xs sm:text-sm font-mono rounded-xl border border-gray-200 pl-9 pr-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary bg-gray-50/50">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 2: STRUKTUR ELEMEN JUDUL -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 pb-1 border-b border-gray-100">
                            <span class="w-5 h-5 rounded-full bg-primary text-white text-[11px] font-bold flex items-center justify-center">2</span>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700">Struktur Elemen Judul (Title Selector)</h4>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-xs font-bold text-gray-700">Tag HTML Judul <span class="text-rose-500">*</span></label>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @foreach(['h1', 'h2', 'h3', 'h4', 'strong', 'div'] as $t)
                                        <button type="button" onclick="setTagSelector('title', '{{ $t }}')" id="btnTagTitle_{{ $t }}" 
                                            class="tag-title-pill px-2.5 py-1 text-xs font-mono font-bold rounded-lg border transition-all cursor-pointer {{ $t === 'h1' ? 'bg-primary text-white border-primary' : 'bg-gray-50 text-gray-600 border-gray-200 hover:border-gray-300' }}">
                                            &lt;{{ $t }}&gt;
                                        </button>
                                    @endforeach
                                </div>
                                <input type="hidden" id="newTitleTag" value="h1">
                            </div>

                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-gray-700">Class CSS Judul <span class="text-gray-400 font-normal">(Opsional)</span></label>
                                <input type="text" id="newTitleClass" placeholder="Misal: title-page, entry-title, modal-title" 
                                    class="w-full text-xs sm:text-sm font-mono rounded-xl border border-gray-200 px-3.5 py-2 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                                <p class="text-[11px] text-gray-400">Kosongkan jika tag judul di halaman target sudah spesifik/tunggal.</p>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 3: STRUKTUR ELEMEN KONTEN PERSYARATAN -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 pb-1 border-b border-gray-100">
                            <span class="w-5 h-5 rounded-full bg-primary text-white text-[11px] font-bold flex items-center justify-center">3</span>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700">Struktur Container Konten Persyaratan</h4>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-xs font-bold text-gray-700">Tag Pembungkus Konten <span class="text-rose-500">*</span></label>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @foreach(['div', 'article', 'main', 'section', 'ul'] as $ct)
                                        <button type="button" onclick="setTagSelector('content', '{{ $ct }}')" id="btnTagContent_{{ $ct }}" 
                                            class="tag-content-pill px-2.5 py-1 text-xs font-mono font-bold rounded-lg border transition-all cursor-pointer {{ $ct === 'div' ? 'bg-primary text-white border-primary' : 'bg-gray-50 text-gray-600 border-gray-200 hover:border-gray-300' }}">
                                            &lt;{{ $ct }}&gt;
                                        </button>
                                    @endforeach
                                </div>
                                <input type="hidden" id="newContentTag" value="div">
                            </div>

                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-gray-700">Class CSS Container Konten <span class="text-rose-500">*</span></label>
                                <input type="text" id="newContentClass" placeholder="Misal: entry-content, prose, read__content" 
                                    class="w-full text-xs sm:text-sm font-mono rounded-xl border border-gray-200 px-3.5 py-2 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                                <p class="text-[11px] text-gray-400">Class pembungkus artikel rincian/poin kriteria beasiswa.</p>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 4: LIVE SELECTOR TEST (FITUR INTERAKTIF) -->
                    <div class="p-4 rounded-2xl bg-gray-50/90 border border-gray-200/80 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="text-xs font-bold text-gray-900 flex items-center gap-1.5">
                                    <span>Uji Coba Ekstraksi Selektor (Live Test)</span>
                                </div>
                                <p class="text-[11px] text-gray-500">
                                    Sistem akan mencoba mengakses URL sampel dan memvalidasi apakah Judul & Detail dapat tertangkap.
                                </p>
                            </div>
                            <button type="button" id="btnTestSelector" onclick="runSelectorTest()" 
                                class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-white border border-gray-300 hover:border-primary text-gray-800 text-xs font-bold transition-all hover:bg-primary/5 cursor-pointer shrink-0">
                                <span id="testBtnIcon">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </span>
                                <span id="testBtnText">Uji Coba Sekarang</span>
                            </button>
                        </div>

                        <!-- Sandbox Result Box -->
                        <div id="testResultBox" class="hidden pt-3 border-t border-gray-200/70 space-y-2.5">
                            <!-- Dynamic Result Content injected via JS -->
                        </div>
                    </div>
                </div>

                <!-- Footer Actions (Tetap di bawah, selalu terlihat) -->
                <div class="shrink-0 p-4 sm:p-5 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                    <button type="button" onclick="closeNewDomainModal()" 
                        class="px-4 py-2 text-xs font-semibold text-gray-600 hover:text-gray-900 transition-colors cursor-pointer">
                        Batal
                    </button>

                    <button type="button" id="btnSaveNewDomain" onclick="saveNewDomain()" 
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs sm:text-sm font-bold transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan & Daftarkan Instansi</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            const tabDomain = document.getElementById('tabContentDomain');
            const tabManual = document.getElementById('tabContentManual');
            const btnDomain = document.getElementById('tabBtnDomain');
            const btnManual = document.getElementById('tabBtnManual');

            if (tab === 'domain') {
                tabDomain.style.display = 'block';
                tabManual.style.display = 'none';

                btnDomain.className = "flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-bold transition-all text-center bg-white text-primary-dark cursor-pointer";
                btnManual.className = "flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-semibold transition-all text-center text-gray-600 hover:text-gray-900 cursor-pointer";
            } else {
                tabDomain.style.display = 'none';
                tabManual.style.display = 'block';

                btnManual.className = "flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-bold transition-all text-center bg-white text-primary-dark cursor-pointer";
                btnDomain.className = "flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-semibold transition-all text-center text-gray-600 hover:text-gray-900 cursor-pointer";
            }
        }

        function onDomainSelected(selectEl) {
            const domain = selectEl.value;
            if (domain === '__new_domain__') {
                selectEl.value = '';
                openNewDomainModal();
                return;
            }

            if (domain) {
                const selectedOption = selectEl.options[selectEl.selectedIndex];
                const sampleUrl = selectedOption ? selectedOption.getAttribute('data-sample') : '';
                const inputUrl = document.getElementById('inputUrl');
                
                if (sampleUrl) {
                    inputUrl.value = sampleUrl;
                } else if (!inputUrl.value.trim() || inputUrl.value.includes('.ac.id') || inputUrl.value.includes('.id') || inputUrl.value.includes('.edu')) {
                    inputUrl.value = 'https://' + domain;
                }
            }
        }

        function fillSampleUrl() {
            const select = document.getElementById('selectDomain');
            const inputUrl = document.getElementById('inputUrl');

            // Set ke AMN Surabaya yang sudah terverifikasi
            select.value = 'amnsurabaya.id';
            inputUrl.value = 'https://amnsurabaya.id/informasi-beasiswa/1';
        }

        function showLoadingSpinner(formEl) {
            const btn = formEl.querySelector('.btn-submit-crawler');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `
                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Sedang Memproses AI Pipeline...
                `;
            }
        }

        // ==========================================
        // FITUR PENDAFTARAN DOMAIN & STRUKTUR WEB
        // ==========================================
        function openNewDomainModal() {
            document.getElementById('modalNewDomain').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            setTimeout(() => {
                document.getElementById('newNamaKampus').focus();
            }, 100);
        }

        function closeNewDomainModal() {
            document.getElementById('modalNewDomain').classList.add('hidden');
            document.body.style.overflow = '';
        }

        function autoExtractDomain(inputEl) {
            const url = inputEl.value.trim();
            if (!url) return;

            try {
                let testUrl = url;
                if (!testUrl.startsWith('http://') && !testUrl.startsWith('https://')) {
                    testUrl = 'https://' + testUrl;
                }
                const parsed = new URL(testUrl);
                const host = parsed.hostname.replace('www.', '');
                const domainEl = document.getElementById('newDomain');
                if (domainEl && (!domainEl.value || domainEl.dataset.auto === 'true')) {
                    domainEl.value = host;
                    domainEl.dataset.auto = 'true';
                }
            } catch (e) {}
        }

        function setTagSelector(type, tagVal) {
            if (type === 'title') {
                document.getElementById('newTitleTag').value = tagVal;
                document.querySelectorAll('.tag-title-pill').forEach(btn => {
                    if (btn.id === 'btnTagTitle_' + tagVal) {
                        btn.className = 'tag-title-pill px-2.5 py-1 text-xs font-mono font-bold rounded-lg border transition-all cursor-pointer bg-primary text-white border-primary';
                    } else {
                        btn.className = 'tag-title-pill px-2.5 py-1 text-xs font-mono font-bold rounded-lg border transition-all cursor-pointer bg-gray-50 text-gray-600 border-gray-200 hover:border-gray-300';
                    }
                });
            } else {
                document.getElementById('newContentTag').value = tagVal;
                document.querySelectorAll('.tag-content-pill').forEach(btn => {
                    if (btn.id === 'btnTagContent_' + tagVal) {
                        btn.className = 'tag-content-pill px-2.5 py-1 text-xs font-mono font-bold rounded-lg border transition-all cursor-pointer bg-primary text-white border-primary';
                    } else {
                        btn.className = 'tag-content-pill px-2.5 py-1 text-xs font-mono font-bold rounded-lg border transition-all cursor-pointer bg-gray-50 text-gray-600 border-gray-200 hover:border-gray-300';
                    }
                });
            }
        }

        function runSelectorTest() {
            const url = document.getElementById('newSampleUrl').value.trim();
            if (!url) {
                alert('Silakan masukkan contoh URL pengumuman beasiswa terlebih dahulu.');
                document.getElementById('newSampleUrl').focus();
                return;
            }

            const titleTag = document.getElementById('newTitleTag').value;
            const titleClass = document.getElementById('newTitleClass').value.trim();
            const contentTag = document.getElementById('newContentTag').value;
            const contentClass = document.getElementById('newContentClass').value.trim();

            const btn = document.getElementById('btnTestSelector');
            const icon = document.getElementById('testBtnIcon');
            const txt = document.getElementById('testBtnText');
            const resultBox = document.getElementById('testResultBox');

            btn.disabled = true;
            icon.innerHTML = `<svg class="animate-spin h-3.5 w-3.5 text-primary" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>`;
            txt.innerText = 'Menguji...';
            resultBox.classList.remove('hidden');
            resultBox.innerHTML = `
                <div class="p-3 bg-white rounded-xl border border-gray-200 text-xs text-gray-500 flex items-center gap-2">
                    <svg class="animate-spin h-3.5 w-3.5 text-primary" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span>Mengakses URL dan menganalisis elemen DOM halaman...</span>
                </div>
            `;

            fetch("{{ route('admin.crawler.test-domain') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    url: url,
                    title_tag: titleTag,
                    title_class: titleClass,
                    content_tag: contentTag,
                    content_class: contentClass
                })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                icon.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>`;
                txt.innerText = 'Uji Ulang';

                if (data.status === 'error') {
                    resultBox.innerHTML = `
                        <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700">
                            <strong>Gagal Uji Coba:</strong> ${data.message}
                        </div>
                    `;
                    return;
                }

                // Render detail hasil live test
                const isReady = data.is_ready;
                const isExactContent = data.content_status === 'exact_match';
                let suggestionsHtml = '';

                if (data.suggested_classes && data.suggested_classes.length > 0) {
                    suggestionsHtml = `
                        <div class="mt-2 pt-2 border-t border-gray-100">
                            <span class="text-[11px] font-bold text-gray-700 block mb-1">Saran class yang terdeteksi di halaman (Klik untuk auto-fill):</span>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                ${data.suggested_classes.map(c => `
                                    <button type="button" onclick="applySuggestedClass('${c}')" class="px-2 py-0.5 rounded-lg bg-primary-subtle text-primary font-mono text-[11px] hover:bg-primary hover:text-white transition-colors cursor-pointer border border-primary/20">
                                        .${c}
                                    </button>
                                `).join('')}
                            </div>
                        </div>
                    `;
                }

                resultBox.innerHTML = `
                    <div class="p-4 rounded-xl border ${isReady ? 'bg-emerald-50/80 border-emerald-200' : 'bg-amber-50/80 border-amber-200'} space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5 font-bold ${isReady ? 'text-emerald-800' : 'text-amber-800'}">
                                <span>${isReady ? 'Selektor Berhasil Diekstrak!' : 'Selektor Perlu Penyesuaian'}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-bold ${isReady ? 'bg-emerald-200/70 text-emerald-900' : 'bg-amber-200/70 text-amber-900'}">
                                HTTP ${data.http_code} OK
                            </span>
                        </div>

                        <!-- Judul Preview -->
                        <div class="bg-white p-2.5 rounded-lg border border-gray-200/80 space-y-1">
                            <div class="text-[10px] uppercase font-bold text-gray-400">Judul Tertangkap:</div>
                            <div class="font-bold text-gray-900">${data.title}</div>
                        </div>

                        <!-- Konten Preview -->
                        <div class="bg-white p-2.5 rounded-lg border border-gray-200/80 space-y-1">
                            <div class="flex items-center justify-between text-[10px] uppercase font-bold text-gray-400">
                                <span>Detail Persyaratan Tertangkap:</span>
                                <span class="font-mono text-primary font-bold">${data.content_lines_count} poin baris</span>
                            </div>
                            <div class="text-gray-600 line-clamp-3 text-[11px] leading-relaxed font-sans">${data.content_sample}</div>
                        </div>

                        ${suggestionsHtml}
                    </div>
                `;
            })
            .catch(err => {
                btn.disabled = false;
                icon.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>`;
                txt.innerText = 'Uji Ulang';
                resultBox.innerHTML = `
                    <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700">
                        <strong>Error:</strong> Terjadi kesalahan jaringan atau server (${err.message}).
                    </div>
                `;
            });
        }

        function applySuggestedClass(className) {
            document.getElementById('newContentClass').value = className;
            runSelectorTest();
        }

        function saveNewDomain() {
            const namaKampus = document.getElementById('newNamaKampus').value.trim();
            const sampleUrl = document.getElementById('newSampleUrl').value.trim();
            const domain = document.getElementById('newDomain').value.trim();
            const titleTag = document.getElementById('newTitleTag').value;
            const titleClass = document.getElementById('newTitleClass').value.trim();
            const contentTag = document.getElementById('newContentTag').value;
            const contentClass = document.getElementById('newContentClass').value.trim();

            if (!namaKampus) {
                alert('Silakan isi Nama Kampus / Instansi.');
                document.getElementById('newNamaKampus').focus();
                return;
            }
            if (!domain) {
                alert('Silakan isi Domain Website Target.');
                document.getElementById('newDomain').focus();
                return;
            }

            const btn = document.getElementById('btnSaveNewDomain');
            btn.disabled = true;
            btn.innerHTML = `<svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Menyimpan...`;

            fetch("{{ route('admin.crawler.store-domain') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    nama_kampus: namaKampus,
                    url: sampleUrl,
                    domain: domain,
                    title_tag: titleTag,
                    title_class: titleClass,
                    content_tag: contentTag,
                    content_class: contentClass
                })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = `<span>Simpan & Daftarkan Instansi</span>`;

                if (data.status === 'success') {
                    // Update dropdown #selectDomain
                    const select = document.getElementById('selectDomain');
                    const newOpt = document.createElement('option');
                    newOpt.value = data.domain.domain;
                    newOpt.innerText = `${data.domain.nama_kampus} (${data.domain.domain}) [Kustom]`;
                    newOpt.setAttribute('data-nama', data.domain.nama_kampus);
                    newOpt.setAttribute('data-sample', data.domain.sample_url || '');
                    newOpt.selected = true;

                    // Masukkan di urutan teratas setelah placeholder
                    if (select.children.length > 1) {
                        select.insertBefore(newOpt, select.children[2] || select.children[1]);
                    } else {
                        select.appendChild(newOpt);
                    }

                    // Isi otomatis input URL target dengan sample URL jika ada
                    if (data.domain.sample_url) {
                        document.getElementById('inputUrl').value = data.domain.sample_url;
                    } else {
                        document.getElementById('inputUrl').value = 'https://' + data.domain.domain;
                    }

                    closeNewDomainModal();
                    alert(`Sukses! Instansi '${data.domain.nama_kampus}' berhasil didaftarkan dan siap untuk crawling!`);
                } else {
                    alert('Gagal: ' + (data.message || 'Terjadi kesalahan saat menyimpan domain.'));
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = `<span>Simpan & Daftarkan Instansi</span>`;
                alert('Gagal menyimpan: ' + err.message);
            });
        }

        function deleteCustomDomain(domain) {
            if (!confirm(`Hapus instansi '${domain}' dari daftar domain kustom?`)) {
                return;
            }

            fetch("{{ url('admin/crawler/delete-domain') }}/" + encodeURIComponent(domain), {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    window.location.reload();
                } else {
                    alert('Gagal menghapus: ' + (data.message || 'Terjadi kesalahan.'));
                }
            })
            .catch(err => alert('Error: ' + err.message));
        }

        // Handle Escape key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeNewDomainModal();
            }
        });
    </script>
@endsection