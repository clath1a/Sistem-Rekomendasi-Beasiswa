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

            <a href="{{ route('admin.scholarships.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-gray-700 border border-gray-200 font-semibold text-xs sm:text-sm hover:bg-gray-50 transition-all shadow-2xs self-start sm:self-auto">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                </svg>
                <span>Lihat Seluruh DB Beasiswa</span>
            </a>
        </div>

        <!-- PIPELINE EXECUTION RESULT (Jika baru saja selesai crawling) -->
        @if(session('pipeline_result'))
            @php
                $res = session('pipeline_result');
                $dataItem = $res['data'] ?? [];
                $nlp = $res['nlp'] ?? [];
            @endphp
            <div
                class="bg-white rounded-3xl border-2 border-emerald-500/40 p-6 sm:p-8 shadow-sm mb-10 relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 w-48 h-48 bg-emerald-50 rounded-full blur-2xl -mr-10 -mt-10 pointer-events-none">
                </div>

                <div class="flex items-start justify-between gap-4 mb-6 relative z-10">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl font-bold shrink-0">
                            ✅
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Hasil Eksekusi
                                    Pipeline Berhasil</span>
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                    {{ $nlp['validation_status'] ?? 'Valid' }}
                                </span>
                            </div>
                            <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 mt-0.5">
                                {{ $dataItem['judul'] ?? '-' }}
                            </h2>
                        </div>
                    </div>

                    <div class="shrink-0 flex items-center gap-2">
                        <a href="{{ route('admin.scholarships.index') }}"
                            class="px-3.5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold transition-colors">
                            Buka di Tabel Database &rarr;
                        </a>
                    </div>
                </div>

                <!-- Detail Matrix Result -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 relative z-10 text-xs sm:text-sm">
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
        <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-8 shadow-xs mb-10">
            <!-- Tab Navigation Buttons -->
            <div class="flex items-center gap-3 p-1.5 bg-gray-100/80 rounded-2xl max-w-md mb-8">
                <button type="button" id="tabBtnDomain" onclick="switchTab('domain')"
                    class="flex-1 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all text-center shadow-xs bg-white text-primary-dark cursor-pointer">
                    🌐 Opsi 1: Sesuai Instansi / Domain
                </button>
                <button type="button" id="tabBtnManual" onclick="switchTab('manual')"
                    class="flex-1 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all text-center text-gray-600 hover:text-gray-900 cursor-pointer">
                    ✍️ Opsi 2: Input Manual
                </button>
            </div>

            <!-- FORM TAB 1: CRAWLING BERDASARKAN INSTANSI / DOMAIN KAMPUS -->
            <div id="tabContentDomain">
                <div class="max-w-3xl mb-6">
                    <h3 class="font-heading text-lg sm:text-xl font-extrabold text-gray-900">
                        Opsi 1: Crawling Otomatis Berdasarkan Instansi & Domain
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">
                        Pilih institusi kampus yang sudah terdaftar dalam sistem (26 kampus), masukkan URL detail pengumuman
                        beasiswa, dan biarkan sistem mengekstrak konten secara otomatis.
                    </p>
                </div>

                <form action="{{ route('admin.crawler.crawl') }}" method="POST" class="space-y-6"
                    onsubmit="showLoadingSpinner(this)">
                    @csrf
                    <input type="hidden" name="mode" value="domain">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Dropdown Pilihan Kampus / Instansi -->
                        <div class="sm:col-span-2">
                            <x-select 
                                label="Pilih Kampus / Instansi Terdaftar" 
                                name="domain" 
                                id="selectDomain" 
                                required 
                                onchange="onDomainSelected(this)"
                                placeholder="-- Pilih Kampus / Instansi Penyelenggara (26 Terdaftar) --"
                            >
                                @foreach($domains as $d)
                                    <option value="{{ $d['domain'] }}" data-nama="{{ $d['nama_kampus'] }}" {{ old('domain') === $d['domain'] ? 'selected' : '' }}>
                                        🏛️ {{ $d['nama_kampus'] }} ({{ $d['domain'] }})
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
                                <button 
                                    type="button" 
                                    onclick="fillSampleUrl()" 
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:text-primary-dark transition-colors cursor-pointer"
                                >
                                    <span>💡 Gunakan Contoh URL (AMN Surabaya)</span>
                                </button>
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

                        <!-- Pilihan Kategori Beasiswa (Opsi Override) -->
                        <div class="sm:col-span-2">
                            <x-select 
                                label="Penetapan Kategori Beasiswa" 
                                name="kategori" 
                                helper="Pilih 'Otomatis' agar model IndoBERT mendeteksi dan mengklasifikasikan kategori secara cerdas."
                            >
                                <option value="auto">✨ Otomatis Deteksi Kata Kunci & IndoBERT (Rekomendasi)</option>
                                <option value="Beasiswa Prestasi">🏆 Beasiswa Prestasi (Akademik / Non-Akademik / Lomba)</option>
                                <option value="Beasiswa Ekonomi">🤝 Beasiswa Ekonomi (KIP-K / SKTM / Bantuan Biaya)</option>
                            </x-select>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
                        <span class="text-xs text-gray-400">
                            ⚡ Otomatis masuk ke CSV, diekstraksi embedding, dan diklasifikasi oleh model.
                        </span>

                        <x-button 
                            type="submit" 
                            variant="primary" 
                            size="md" 
                            class="btn-submit-crawler font-bold"
                        >
                            <span>Mulai Crawling & Ekstraksi AI &rarr;</span>
                        </x-button>
                    </div>
                </form>
            </div>

            <!-- FORM TAB 2: INPUT BEASISWA SECARA MANUAL -->
            <div id="tabContentManual" style="display: none;">
                <div class="max-w-3xl mb-6">
                    <h3 class="font-heading text-lg sm:text-xl font-extrabold text-gray-900">
                        Opsi 2: Input Data Beasiswa Secara Manual
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">
                        Sesuai alur script <code>input_beasiswa_manual.py</code>. Masukkan URL sumber, nama kampus, judul,
                        poin-poin detail persyaratan, serta pilih 2 kategori resmi (Prestasi / Ekonomi).
                    </p>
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
                                <option value="Beasiswa Prestasi" {{ old('kategori') === 'Beasiswa Prestasi' ? 'selected' : '' }}>🏆 Beasiswa Prestasi</option>
                                <option value="Beasiswa Ekonomi" {{ old('kategori') === 'Beasiswa Ekonomi' ? 'selected' : '' }}>🤝 Beasiswa Ekonomi</option>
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
                            ⚡ Data manual langsung disinkronkan ke CSV dan diekstraksi ke matriks vektor AI.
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
        <div class="bg-white rounded-3xl border border-gray-100 shadow-xs overflow-hidden">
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

                btnDomain.className = "flex-1 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all text-center shadow-xs bg-white text-primary-dark cursor-pointer";
                btnManual.className = "flex-1 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all text-center text-gray-600 hover:text-gray-900 cursor-pointer";
            } else {
                tabDomain.style.display = 'none';
                tabManual.style.display = 'block';

                btnManual.className = "flex-1 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all text-center shadow-xs bg-white text-primary-dark cursor-pointer";
                btnDomain.className = "flex-1 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all text-center text-gray-600 hover:text-gray-900 cursor-pointer";
            }
        }

        function onDomainSelected(selectEl) {
            const domain = selectEl.value;
            if (domain) {
                const inputUrl = document.getElementById('inputUrl');
                if (!inputUrl.value.trim() || inputUrl.value.includes('.ac.id') || inputUrl.value.includes('.id') || inputUrl.value.includes('.edu')) {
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
    </script>
@endsection