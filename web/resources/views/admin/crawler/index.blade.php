@extends('layouts.app')

@section('title', 'Crawling & Input Beasiswa - Admin Bertsi')

@section('content')
    <div class="page-container">
        <x-page-header
            title="Crawling & Input Data Beasiswa"
            subtitle="Tambah beasiswa via crawling website instansi atau secara manual"
        />

        <!-- PIPELINE EXECUTION RESULT -->
        @if(session('pipeline_result'))
            @php
                $res = session('pipeline_result');
                $dataItem = $res['data'] ?? [];
                $nlp = $res['nlp'] ?? [];
            @endphp
            <div class="bg-white rounded-2xl border-2 border-emerald-500/40 p-6 sm:p-8 mb-10">
                <div class="flex items-start justify-between gap-4 mb-6">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xs font-bold text-emerald-800 uppercase tracking-wider">Hasil Eksekusi Pipeline Berhasil</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                {{ $nlp['validation_status'] ?? 'Valid' }}
                            </span>
                        </div>
                        <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900">
                            {{ $dataItem['judul'] ?? '-' }}
                        </h2>
                    </div>

                    <div class="shrink-0">
                        <a href="{{ route('admin.scholarships.index') }}"
                            class="px-3.5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold transition-colors">
                            Buka di Tabel Database &rarr;
                        </a>
                    </div>
                </div>

                <!-- Detail Matrix Result -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 text-xs sm:text-sm">
                    <div class="surface-panel space-y-2">
                        <div class="section-tag-muted">Institusi & Kategori</div>
                        <div class="font-bold text-gray-900 text-base">
                            {{ $dataItem['nama_kampus'] ?? $dataItem['domain'] ?? '-' }}
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <span class="text-gray-500 text-xs">Label Kategori:</span>
                            <x-category-badge :category="$dataItem['kategori'] ?? '-'" size="sm" />
                        </div>
                    </div>

                    <div class="surface-panel space-y-2">
                        <div class="section-tag-muted">Inference Model IndoBERT</div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600 text-xs">Prediksi Model:</span>
                            <span class="font-bold text-primary-dark">{{ $nlp['predicted_category'] ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600 text-xs">Skor Keyakinan:</span>
                            <span class="font-extrabold text-emerald-600">{{ $nlp['confidence_pct'] ?? '0' }}%</span>
                        </div>
                        <div class="w-full bg-gray-200 h-1.5 rounded-full overflow-hidden mt-1">
                            <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $nlp['confidence_pct'] ?? 0 }}%"></div>
                        </div>
                    </div>

                    <div class="surface-panel space-y-2">
                        <div class="section-tag-muted">Ekstraksi Representasi Vektor</div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600 text-xs">Dimensi Fitur:</span>
                            <span class="font-bold text-gray-900 font-mono">{{ $nlp['embedding_dimension'] ?? 768 }} Dimensi ([CLS])</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600 text-xs">Normalisasi:</span>
                            <span class="font-semibold text-emerald-600 font-mono">||v||_2 = 1.0 (L2 Norm)</span>
                        </div>
                        <div class="text-[10px] text-gray-500 pt-1">
                            Tersimpan di: <code class="font-mono bg-white px-1.5 py-0.5 rounded border border-gray-200">matriks_vektor_beasiswa.npy</code>
                        </div>
                    </div>
                </div>

                <!-- Preprocessed Text Preview -->
                <div class="surface-panel">
                    <div class="text-xs font-bold text-gray-600 mb-1.5 flex items-center justify-between">
                        <span>Preview Teks Hasil Preprocessing (Tokens: {{ $nlp['tokens_count'] ?? 0 }} kata):</span>
                        <span class="text-[11px] text-gray-400 font-normal">LowerCase + Punctuation Removal + URL Strip</span>
                    </div>
                    <p class="text-xs font-mono text-gray-700 bg-white p-3 rounded-xl border border-gray-200/80 leading-relaxed max-h-24 overflow-y-auto">
                        {{ $nlp['text_clean_sample'] ?? '-' }}
                    </p>
                </div>
            </div>
        @endif

        <!-- MAIN INTERACTIVE SECTION: 2 OPTIONS (Domain Crawling vs Manual Input) -->
        <div class="surface-card sm:p-8 mb-10">
            <!-- Tab Navigation Buttons -->
            <div class="flex items-center gap-3 p-1.5 bg-gray-100/80 rounded-xl max-w-md mb-8">
                <button type="button" id="tabBtnDomain" onclick="switchTab('domain')"
                    class="flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-bold transition-all text-center bg-white text-primary-dark cursor-pointer">
                    Crawl Website
                </button>
                <button type="button" id="tabBtnManual" onclick="switchTab('manual')"
                    class="flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-semibold transition-all text-center text-gray-600 hover:text-gray-900 cursor-pointer">
                    Input Manual
                </button>
            </div>

            <!-- FORM TAB 1: CRAWLING BERDASARKAN INSTANSI / DOMAIN KAMPUS -->
            <div id="tabContentDomain">
                <div class="max-w-3xl mb-6">
                    <h3 class="card-title sm:text-xl">Crawling Otomatis Berdasarkan Instansi & Domain</h3>
                </div>

                <form action="{{ route('admin.crawler.crawl') }}" method="POST" class="space-y-6" onsubmit="showLoadingSpinner(this)">
                    @csrf
                    <input type="hidden" name="mode" value="domain">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="sm:col-span-2 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label for="selectDomain" class="block text-sm font-semibold text-gray-700">
                                    Pilih Kampus / Instansi Terdaftar <span class="text-rose-500 font-bold ml-0.5">*</span>
                                </label>
                                <button type="button" onclick="openNewDomainModal()" class="btn-edit-sm">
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

                        <div class="sm:col-span-2 space-y-1.5">
                            <x-input
                                label="URL Sumber Pengumuman Beasiswa"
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
                        <x-button type="submit" variant="primary" size="md" class="btn-submit-crawler font-bold">
                            <span>Crawl Beasiswa</span>
                        </x-button>
                    </div>
                </form>
            </div>

            <!-- FORM TAB 2: INPUT BEASISWA SECARA MANUAL -->
            <div id="tabContentManual" class="hidden">
                <div class="max-w-3xl mb-6">
                    <h3 class="card-title sm:text-xl">Input Data Beasiswa Secara Manual</h3>
                </div>

                <form action="{{ route('admin.crawler.crawl') }}" method="POST" class="space-y-6" onsubmit="showLoadingSpinner(this)">
                    @csrf
                    <input type="hidden" name="mode" value="manual">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="sm:col-span-2">
                            <x-input label="Judul Program Beasiswa" name="judul" required placeholder="Contoh: Beasiswa Unggulan Mahasiswa Berprestasi 2026" value="{{ old('judul') }}" />
                        </div>

                        <div>
                            <x-input label="Nama Kampus / Institusi Penyelenggara" name="nama_kampus" placeholder="Contoh: Universitas Indonesia / Djarum Foundation" value="{{ old('nama_kampus') }}" />
                        </div>

                        <div>
                            <x-select label="Pilih Kategori Beasiswa" name="kategori" required>
                                <option value="Beasiswa Prestasi" {{ old('kategori') === 'Beasiswa Prestasi' ? 'selected' : '' }}>Beasiswa Prestasi</option>
                                <option value="Beasiswa Ekonomi" {{ old('kategori') === 'Beasiswa Ekonomi' ? 'selected' : '' }}>Beasiswa Ekonomi</option>
                            </x-select>
                        </div>

                        <div class="sm:col-span-2">
                            <x-input label="URL Sumber / Link Pendaftaran (Opsional)" name="url" type="url" placeholder="https://..." value="{{ old('url') }}" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-textarea
                                label="Detail Kriteria & Poin Persyaratan Beasiswa"
                                name="detail"
                                rows="5"
                                required
                                placeholder="Masukkan rincian persyaratan beasiswa, dipisahkan baris enter atau karakter '|'."
                                helper="Semakin lengkap kriteria yang dimasukkan, representasi vektor embedding IndoBERT akan semakin akurat dalam perhitungan kecocokan profil siswa."
                            >{{ old('detail') }}</x-textarea>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
                        <x-button type="submit" variant="primary" size="md" class="btn-submit-crawler font-bold">
                            <span>Simpan Beasiswa &rarr;</span>
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: DAFTAR INSTANSI & STRUKTUR WEB BARU -->
    <div id="modalNewDomain" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-950/60 backdrop-blur-xs transition-opacity" onclick="closeNewDomainModal()"></div>

        <div class="relative z-10 flex min-h-screen items-center justify-center p-3 sm:p-6 text-left pointer-events-none">
            <div class="pointer-events-auto relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-gray-200 flex flex-col my-auto overflow-hidden max-h-[88vh]">
                <!-- Header -->
                <div class="shrink-0 p-5 sm:p-6 border-b border-gray-100 bg-gray-50 flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="card-title sm:text-xl" id="modal-title">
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

                <!-- Body Form -->
                <div id="modalNewDomainBody" class="flex-1 overflow-y-auto p-5 sm:p-7 space-y-6 overscroll-contain">
                    <!-- STEP 1: IDENTITAS & CONTOH URL -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 pb-1 border-b border-gray-100">
                            <span class="w-5 h-5 rounded-full bg-primary text-white text-[11px] font-bold flex items-center justify-center">1</span>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700">Identitas Instansi & URL Uji Coba</h4>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2 space-y-1">
                                <label for="newNamaKampus" class="block text-xs font-bold text-gray-700">Nama Kampus / Instansi Penyelenggara <span class="text-rose-500">*</span></label>
                                <input type="text" id="newNamaKampus" oninput="clearModalFieldError('newNamaKampus', 'errNewNamaKampus')" placeholder="Contoh: Institut Teknologi Sepuluh Nopember (ITS)"
                                    class="w-full text-xs sm:text-sm rounded-xl border border-gray-200 px-3.5 py-2.5 focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                                <p id="errNewNamaKampus" class="hidden text-xs font-medium text-rose-600 mt-1 items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="err-text"></span>
                                </p>
                            </div>

                            <div class="sm:col-span-2 space-y-1">
                                <label for="newSampleUrl" class="block text-xs font-bold text-gray-700">Contoh URL Pengumuman Beasiswa <span class="text-rose-500">*</span></label>
                                <input type="url" id="newSampleUrl" oninput="clearModalFieldError('newSampleUrl', 'errNewSampleUrl'); autoExtractDomain(this)" placeholder="https://its.ac.id/beasiswa/detail/beasiswa-prestasi-2026"
                                    class="w-full text-xs sm:text-sm rounded-xl border border-gray-200 px-3.5 py-2.5 focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                                <p id="errNewSampleUrl" class="hidden text-xs font-medium text-rose-600 mt-1 items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="err-text"></span>
                                </p>
                                <p class="text-[11px] text-gray-400">Masukkan 1 link berita/halaman detail beasiswa aktif untuk dijadikan bahan uji coba selector.</p>
                            </div>

                            <div class="sm:col-span-2 space-y-1">
                                <label for="newDomain" class="block text-xs font-bold text-gray-700">Domain Website Target <span class="text-rose-500">*</span></label>
                                <input type="text" id="newDomain" oninput="clearModalFieldError('newDomain', 'errNewDomain')" placeholder="its.ac.id"
                                    class="w-full text-xs sm:text-sm font-mono rounded-xl border border-gray-200 px-3.5 py-2.5 focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-gray-50/50 transition-all">
                                <p id="errNewDomain" class="hidden text-xs font-medium text-rose-600 mt-1 items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="err-text"></span>
                                </p>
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
                                            class="tag-title-pill font-mono {{ $t === 'h1' ? 'filter-pill-active' : 'filter-pill' }}">
                                            &lt;{{ $t }}&gt;
                                        </button>
                                    @endforeach
                                </div>
                                <input type="hidden" id="newTitleTag" value="h1">
                            </div>

                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-gray-700">Class CSS Judul <span class="text-gray-400 font-normal">(Opsional)</span></label>
                                <input type="text" id="newTitleClass" placeholder="Misal: title-page, entry-title, modal-title"
                                    class="w-full text-xs sm:text-sm font-mono rounded-xl border border-gray-200 px-3.5 py-2 focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary">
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
                                            class="tag-content-pill font-mono {{ $ct === 'div' ? 'filter-pill-active' : 'filter-pill' }}">
                                            &lt;{{ $ct }}&gt;
                                        </button>
                                    @endforeach
                                </div>
                                <input type="hidden" id="newContentTag" value="div">
                            </div>

                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-gray-700">Class CSS Container Konten <span class="text-rose-500">*</span></label>
                                <input type="text" id="newContentClass" placeholder="Misal: entry-content, prose, read__content"
                                    class="w-full text-xs sm:text-sm font-mono rounded-xl border border-gray-200 px-3.5 py-2 focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary">
                                <p class="text-[11px] text-gray-400">Class pembungkus artikel rincian/poin kriteria beasiswa.</p>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 4: LIVE SELECTOR TEST -->
                    <div class="surface-panel space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="text-xs font-bold text-gray-900">Uji Coba Ekstraksi Selektor (Live Test)</div>
                                <p class="text-[11px] text-gray-500">
                                    Sistem akan mencoba mengakses URL sampel dan memvalidasi apakah Judul & Detail dapat tertangkap.
                                </p>
                            </div>
                            <button type="button" id="btnTestSelector" onclick="runSelectorTest()"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-white border border-gray-300 hover:border-primary text-gray-800 text-xs font-bold transition-all hover:bg-primary/5 cursor-pointer shrink-0">
                                <span id="testBtnText">Uji Coba Sekarang</span>
                            </button>
                        </div>

                        <div id="testResultBox" class="hidden pt-3 border-t border-gray-200/70 space-y-2.5"></div>
                    </div>
                </div>

                <!-- Footer Actions -->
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
            const isDomain = (tab === 'domain');
            document.getElementById('tabContentDomain').classList.toggle('hidden', !isDomain);
            document.getElementById('tabContentManual').classList.toggle('hidden', isDomain);

            document.getElementById('tabBtnDomain').className = isDomain
                ? 'flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-bold transition-all text-center bg-white text-primary-dark cursor-pointer'
                : 'flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-semibold transition-all text-center text-gray-600 hover:text-gray-900 cursor-pointer';
            document.getElementById('tabBtnManual').className = !isDomain
                ? 'flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-bold transition-all text-center bg-white text-primary-dark cursor-pointer'
                : 'flex-1 py-2.5 px-4 rounded-lg text-xs sm:text-sm font-semibold transition-all text-center text-gray-600 hover:text-gray-900 cursor-pointer';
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

        function showLoadingSpinner(formEl) {
            const btn = formEl.querySelector('.btn-submit-crawler');
            if (btn) {
                btn.disabled = true;
                btn.innerText = 'Sedang Memproses...';
            }
        }

        function openNewDomainModal() {
            document.getElementById('modalNewDomain').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('newNamaKampus').focus(), 100);
        }

        function closeNewDomainModal() {
            document.getElementById('modalNewDomain').classList.add('hidden');
            document.body.style.overflow = '';
        }

        function autoExtractDomain(inputEl) {
            const url = inputEl.value.trim();
            if (!url) return;

            try {
                const testUrl = (url.startsWith('http://') || url.startsWith('https://')) ? url : 'https://' + url;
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
                    btn.className = 'tag-title-pill font-mono ' + (btn.id === 'btnTagTitle_' + tagVal ? 'filter-pill-active' : 'filter-pill');
                });
            } else {
                document.getElementById('newContentTag').value = tagVal;
                document.querySelectorAll('.tag-content-pill').forEach(btn => {
                    btn.className = 'tag-content-pill font-mono ' + (btn.id === 'btnTagContent_' + tagVal ? 'filter-pill-active' : 'filter-pill');
                });
            }
        }

        function setModalFieldError(inputId, errId, message) {
            const input = document.getElementById(inputId);
            const err = document.getElementById(errId);
            if (input) {
                input.classList.remove('border-gray-200', 'focus:border-primary', 'focus:ring-primary/20');
                input.classList.add('border-rose-300', 'focus:border-rose-500', 'focus:ring-rose-200');
            }
            if (err) {
                err.querySelector('.err-text').textContent = message;
                err.classList.remove('hidden');
                err.classList.add('flex');
            }
        }

        function clearModalFieldError(inputId, errId) {
            const input = document.getElementById(inputId);
            const err = document.getElementById(errId);
            if (input) {
                input.classList.remove('border-rose-300', 'focus:border-rose-500', 'focus:ring-rose-200');
                input.classList.add('border-gray-200', 'focus:border-primary', 'focus:ring-primary/20');
            }
            if (err) {
                err.classList.add('hidden');
                err.classList.remove('flex');
            }
        }

        function runSelectorTest() {
            clearModalFieldError('newSampleUrl', 'errNewSampleUrl');
            const url = document.getElementById('newSampleUrl').value.trim();
            if (!url) {
                setModalFieldError('newSampleUrl', 'errNewSampleUrl', 'Contoh URL pengumuman beasiswa wajib diisi.');
                document.getElementById('newSampleUrl').focus();
                return;
            }

            const btn = document.getElementById('btnTestSelector');
            const txt = document.getElementById('testBtnText');
            const resultBox = document.getElementById('testResultBox');

            btn.disabled = true;
            txt.innerText = 'Menguji...';
            resultBox.classList.remove('hidden');
            resultBox.innerHTML = '<div class="p-3 bg-white rounded-xl border border-gray-200 text-xs text-gray-500">Mengakses URL dan menganalisis elemen DOM halaman...</div>';

            fetch("{{ route('admin.crawler.test-domain') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    url: url,
                    title_tag: document.getElementById('newTitleTag').value,
                    title_class: document.getElementById('newTitleClass').value.trim(),
                    content_tag: document.getElementById('newContentTag').value,
                    content_class: document.getElementById('newContentClass').value.trim()
                })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                txt.innerText = 'Uji Ulang';

                if (data.status === 'error') {
                    resultBox.innerHTML = `<div class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700"><strong>Gagal Uji Coba:</strong> ${data.message}</div>`;
                    return;
                }

                const isReady = data.is_ready;
                let suggestionsHtml = '';

                if (data.suggested_classes && data.suggested_classes.length > 0) {
                    suggestionsHtml = `
                        <div class="mt-2 pt-2 border-t border-gray-100">
                            <span class="text-[11px] font-bold text-gray-700 block mb-1">Saran class yang terdeteksi di halaman (Klik untuk auto-fill):</span>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                ${data.suggested_classes.map(c => `
                                    <button type="button" onclick="applySuggestedClass('${c}')" class="reason-badge font-mono cursor-pointer hover:bg-primary hover:text-white transition-colors">.${c}</button>
                                `).join('')}
                            </div>
                        </div>
                    `;
                }

                resultBox.innerHTML = `
                    <div class="p-4 rounded-xl border ${isReady ? 'bg-emerald-50/80 border-emerald-200' : 'bg-amber-50/80 border-amber-200'} space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold ${isReady ? 'text-emerald-800' : 'text-amber-800'}">
                                ${isReady ? 'Selektor Berhasil Diekstrak!' : 'Selektor Perlu Penyesuaian'}
                            </span>
                            <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-bold ${isReady ? 'bg-emerald-200/70 text-emerald-900' : 'bg-amber-200/70 text-amber-900'}">
                                HTTP ${data.http_code} OK
                            </span>
                        </div>
                        <div class="bg-white p-2.5 rounded-lg border border-gray-200/80 space-y-1">
                            <div class="text-[10px] uppercase font-bold text-gray-400">Judul Tertangkap:</div>
                            <div class="font-bold text-gray-900">${data.title}</div>
                        </div>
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
                txt.innerText = 'Uji Ulang';
                resultBox.innerHTML = `<div class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700"><strong>Error:</strong> Terjadi kesalahan jaringan atau server (${err.message}).</div>`;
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

            clearModalFieldError('newNamaKampus', 'errNewNamaKampus');
            clearModalFieldError('newDomain', 'errNewDomain');

            let firstInvalid = null;
            if (!namaKampus) {
                setModalFieldError('newNamaKampus', 'errNewNamaKampus', 'Nama kampus / instansi wajib diisi.');
                firstInvalid = firstInvalid || document.getElementById('newNamaKampus');
            }
            if (!domain) {
                setModalFieldError('newDomain', 'errNewDomain', 'Domain website target wajib diisi.');
                firstInvalid = firstInvalid || document.getElementById('newDomain');
            }
            if (firstInvalid) {
                firstInvalid.focus();
                return;
            }

            const btn = document.getElementById('btnSaveNewDomain');
            btn.disabled = true;
            btn.innerHTML = '<span>Menyimpan...</span>';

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
                    title_tag: document.getElementById('newTitleTag').value,
                    title_class: document.getElementById('newTitleClass').value.trim(),
                    content_tag: document.getElementById('newContentTag').value,
                    content_class: document.getElementById('newContentClass').value.trim()
                })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<span>Simpan & Daftarkan Instansi</span>';

                if (data.status === 'success') {
                    const select = document.getElementById('selectDomain');
                    const newOpt = document.createElement('option');
                    newOpt.value = data.domain.domain;
                    newOpt.innerText = `${data.domain.nama_kampus} (${data.domain.domain}) [Kustom]`;
                    newOpt.setAttribute('data-nama', data.domain.nama_kampus);
                    newOpt.setAttribute('data-sample', data.domain.sample_url || '');
                    newOpt.selected = true;

                    if (select.children.length > 1) {
                        select.insertBefore(newOpt, select.children[2] || select.children[1]);
                    } else {
                        select.appendChild(newOpt);
                    }

                    document.getElementById('inputUrl').value = data.domain.sample_url || ('https://' + data.domain.domain);
                    closeNewDomainModal();
                    window.showWarningPopup(`Sukses! Instansi '${data.domain.nama_kampus}' berhasil didaftarkan dan siap untuk crawling!`, { title: 'Berhasil', type: 'success' });
                } else {
                    window.showWarningPopup('Gagal: ' + (data.message || 'Terjadi kesalahan saat menyimpan domain.'), { title: 'Gagal Menyimpan', type: 'danger' });
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<span>Simpan & Daftarkan Instansi</span>';
                window.showWarningPopup('Gagal menyimpan: ' + err.message, { title: 'Terjadi Kesalahan', type: 'danger' });
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeNewDomainModal();
            }
        });
    </script>
@endsection
