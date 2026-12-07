@extends('layouts.app')

@section('title', 'Kuesioner Rekomendasi Beasiswa - Bertsi')

@section('content')
    <div class="page-container-sm">
        <!-- Top Actions: Back to Recommendations & Re-open Guide Popup -->
        <div class="mb-4 flex items-center justify-between gap-3">
            <div>
                @if($hasCompletedProfile)
                    <a href="{{ route('recommendation.index') }}"
                        class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-gray-600 hover:text-primary transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Kembali ke Rekomendasi
                    </a>
                @endif
            </div>
        </div>

        <!-- Progress Indicator -->
        <div class="mb-6">
            <div class="flex items-center justify-between text-xs sm:text-sm font-semibold text-gray-500 mb-2">
                <span id="stepCounterText">Pertanyaan 1 dari 6</span>
                <span id="stepPercentText" class="font-bold text-primary-dark">16%</span>
            </div>
            <div class="w-full h-2.5 bg-gray-200/80 rounded-full overflow-hidden">
                <div id="progressBar" class="h-full bg-primary transition-all duration-300 rounded-full" style="width: 16%;"></div>
            </div>
        </div>

        <!-- Main Questionnaire Card -->
        <div class="surface-card sm:p-10">
            <form id="questionnaireForm" action="{{ route('questionnaire.store') }}" method="POST">
                @csrf

                @if ($errors->any())
                    <div class="mb-6">
                        <x-alert type="danger">
                            <ul class="list-disc pl-4 space-y-1 text-xs">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    </div>
                @endif

                <!-- STEP 1: Tanggal Lahir & Kota Asal -->
                <div class="wizard-step" id="step1">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div class="step-icon-box">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h2 class="step-heading">Kapan tanggal lahir dan dari mana asal kamu?</h2>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="input_tanggal_lahir" class="form-label">
                                Tanggal Lahir <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="tanggal_lahir" id="input_tanggal_lahir"
                                min="{{ $minBirthDate }}" max="{{ $maxBirthDate }}"
                                value="{{ old('tanggal_lahir', Auth::user()?->tanggal_lahir) }}" required
                                class="form-input-lg">
                            <p class="text-[11px] text-gray-500 mt-1">Minimal berusia 12 tahun (tidak dapat memilih tanggal hari ini atau masa depan).</p>
                        </div>

                        <div>
                            <label for="input_kota_asal" class="form-label">
                                Kota / Kabupaten Asal Lahir atau Domisili <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="kota_asal" id="input_kota_asal"
                                value="{{ old('kota_asal', Auth::user()?->kota_asal) }}"
                                placeholder="Contoh: Surabaya, Kediri, Jember, Malang, Bogor, Jakarta..." required
                                class="form-input-lg">
                            <div class="flex flex-wrap items-center gap-1.5 pt-2">
                                @foreach(['Surabaya', 'Kediri', 'Jember', 'Malang', 'Batu', 'Bogor', 'Bekasi', 'Jakarta', 'Bandung', 'Yogyakarta'] as $kota)
                                    <button type="button" onclick="setKotaAsal('{{ $kota }}')" class="quick-chip">
                                        {{ $kota }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: Asal Sekolah Saat Ini (Khusus Siswa SMA/SMK/Sederajat menuju S1) -->
                <div class="wizard-step hidden" id="step2">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div class="step-icon-box">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                            </svg>
                        </div>
                        <h2 class="step-heading">Dari mana asal sekolah kamu saat ini?</h2>
                    </div>

                    <input type="hidden" name="pendidikan_terakhir" id="input_pendidikan_terakhir" value="SMA/SMK">

                    <div>
                        <label for="input_asal_pendidikan" class="form-label">
                            Nama Asal Sekolah (SMA / SMK / MA / Sederajat) <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="asal_pendidikan" id="input_asal_pendidikan"
                            value="{{ old('asal_pendidikan', Auth::user()?->asal_pendidikan) }}"
                            placeholder="Contoh: SMAN 1 Surabaya, SMAN 5 Surabaya, SMKN 1 Bandung, MAN 1..." required
                            class="form-input-lg">
                        <div class="flex flex-wrap items-center gap-1.5 pt-2">
                            @foreach(['SMAN 1 Surabaya', 'SMAN 5 Surabaya', 'SMAN 2 Kediri', 'SMAN 1 Malang', 'SMAN 1 Jember', 'SMKN 1 Surabaya', 'MAN 1'] as $sekolah)
                                <button type="button" onclick="setAsal('{{ $sekolah }}')" class="quick-chip">
                                    {{ $sekolah }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Rencana Studi Lanjut (Lokasi & Kampus Tujuan) -->
                <div class="wizard-step hidden" id="step3">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div class="step-icon-box">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <h2 class="step-heading">Di mana rencana kuliah atau studi lanjut kamu?</h2>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="input_kota_tujuan_studi" class="form-label">
                                Kota Tujuan Kuliah <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="kota_tujuan_studi" id="input_kota_tujuan_studi"
                                value="{{ old('kota_tujuan_studi', Auth::user()?->kota_tujuan_studi) }}"
                                placeholder="Contoh: Bandung, Yogyakarta, Surabaya, Jakarta, Malang..." required
                                class="form-input-lg">
                            <div class="flex flex-wrap items-center gap-1.5 pt-2">
                                @foreach(['Surabaya', 'Bandung', 'Yogyakarta', 'Jakarta', 'Malang', 'Semarang'] as $tujuan)
                                    <button type="button" onclick="setKotaTujuan('{{ $tujuan }}')" class="quick-chip">
                                        {{ $tujuan }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="relative" id="kampus_autocomplete_wrapper">
                            <label for="input_kampus_tujuan" class="form-label">
                                Kampus Tujuan <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="kampus_tujuan" id="input_kampus_tujuan" required autocomplete="off"
                                value="{{ $currentKampus }}"
                                oninput="filterKampusOptions(this.value)"
                                onfocus="showKampusDropdown()"
                                placeholder="Ketik nama kampus tujuan (contoh: Universitas Indonesia)..."
                                class="form-input-lg">
                            <div id="kampus_dropdown"
                                class="hidden absolute z-30 left-0 right-0 mt-1.5 max-h-56 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-lg py-1">
                                @foreach($universities as $univ)
                                    <button type="button"
                                        data-univ="{{ $univ }}"
                                        onclick="selectKampus(this.dataset.univ)"
                                        class="kampus-option w-full text-left px-3.5 py-2 text-xs sm:text-sm text-gray-800 hover:bg-primary/10 hover:text-primary-dark transition-colors cursor-pointer">
                                        {{ $univ }}
                                    </button>
                                @endforeach
                            </div>
                            <p class="text-[11px] text-gray-500 mt-1">Ketik untuk memunculkan daftar kampus secara otomatis, atau ketik nama kampus tujuan Anda.</p>
                        </div>

                        <div>
                            <label class="form-label">
                                Apakah Kamu Memiliki Keluarga / Kerabat di Kota Tujuan? <span class="text-rose-500">*</span>
                            </label>
                            <input type="hidden" name="ada_keluarga_di_tujuan" id="input_ada_keluarga_di_tujuan" value="{{ $keluargaDefault }}">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div onclick="selectKeluarga('ya')" id="keluarga_card_ya"
                                    class="{{ $keluargaDefault === 'ya' ? 'option-card-active' : 'option-card' }}">
                                    <span class="text-sm font-bold text-gray-900">Ada Keluarga / Kerabat</span>
                                    <div class="option-circle {{ $keluargaDefault === 'ya' ? 'option-radio-active' : 'option-radio' }}">
                                        <svg class="w-3 h-3 {{ $keluargaDefault === 'ya' ? '' : 'hidden' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>

                                <div onclick="selectKeluarga('tidak')" id="keluarga_card_tidak"
                                    class="{{ $keluargaDefault === 'tidak' ? 'option-card-active' : 'option-card' }}">
                                    <span class="text-sm font-bold text-gray-900">Tidak Ada (Merantau Mandiri)</span>
                                    <div class="option-circle {{ $keluargaDefault === 'tidak' ? 'option-radio-active' : 'option-radio' }}">
                                        <svg class="w-3 h-3 {{ $keluargaDefault === 'tidak' ? '' : 'hidden' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 4: Peminatan / Program Studi -->
                <div class="wizard-step hidden" id="step4">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div class="step-icon-box">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                            </svg>
                        </div>
                        <h2 class="step-heading">Apa bidang studi atau minat yang kamu tuju?</h2>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="input_peminatan" class="form-label">
                                Peminatan / Jurusan yang Diminati <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="peminatan" id="input_peminatan"
                                value="{{ old('peminatan', Auth::user()?->peminatan) }}"
                                placeholder="Contoh: Teknik Informatika, Ilmu Komputer, Manajemen Bisnis..." required
                                class="form-input-lg">
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                            @foreach(['Teknik Informatika', 'Data Science & AI', 'Manajemen & Bisnis', 'Kedokteran & Kesehatan', 'Ilmu Komunikasi', 'Desain & Seni', 'Sains & Teknologi', 'Hukum'] as $m)
                                <button type="button" onclick="setPeminatan('{{ $m }}')" class="quick-chip-primary">
                                    + {{ $m }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- STEP 5: Kondisi Ekonomi & Finansial -->
                <div class="wizard-step hidden" id="step5">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div class="step-icon-box">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <h2 class="step-heading">Apakah kamu sedang mengalami kekurangan ekonomi?</h2>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label class="form-label">
                                Kondisi Ekonomi Saat Ini <span class="text-rose-500">*</span>
                            </label>
                            <input type="hidden" name="kekurangan_ekonomi" id="input_kekurangan_ekonomi" value="{{ $ekonomiDefault }}">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div onclick="selectEkonomi('ya')" id="ekonomi_card_ya"
                                    class="{{ $ekonomiDefault === 'ya' ? 'option-card-active' : 'option-card' }}">
                                    <span class="text-sm font-bold text-gray-900">Ya, Mengalami Kendala Ekonomi</span>
                                    <div class="option-circle {{ $ekonomiDefault === 'ya' ? 'option-radio-active' : 'option-radio' }}">
                                        <svg class="w-3 h-3 {{ $ekonomiDefault === 'ya' ? '' : 'hidden' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>

                                <div onclick="selectEkonomi('tidak')" id="ekonomi_card_tidak"
                                    class="{{ $ekonomiDefault === 'tidak' ? 'option-card-active' : 'option-card' }}">
                                    <span class="text-sm font-bold text-gray-900">Tidak (Keluarga Mampu)</span>
                                    <div class="option-circle {{ $ekonomiDefault === 'tidak' ? 'option-radio-active' : 'option-radio' }}">
                                        <svg class="w-3 h-3 {{ $ekonomiDefault === 'tidak' ? '' : 'hidden' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Sub-tanya: Penyebab Kekurangan Ekonomi (Hanya tampil jika Ya) -->
                        <div id="penyebabEkonomiBox"
                            class="p-5 rounded-2xl bg-purple-50/50 border-2 border-purple-200 {{ $ekonomiDefault === 'ya' ? '' : 'hidden' }}">
                            <label class="block text-xs font-bold text-primary-dark uppercase tracking-wider mb-2">
                                Faktor Penyebab Kendala Ekonomi <span class="text-rose-500">*</span>
                            </label>
                            <input type="hidden" name="penyebab_ekonomi" id="input_penyebab_ekonomi" value="{{ $penyebabDefault }}">

                            <div class="space-y-2.5">
                                @foreach($penyebabList as $pVal => $pTitle)
                                    <div onclick="selectPenyebab('{{ $pVal }}')" id="penyebab_card_{{ $pVal }}"
                                        class="{{ $penyebabDefault === $pVal ? 'sub-option-card-active' : 'sub-option-card' }}">
                                        <span class="block text-xs sm:text-sm font-bold text-gray-900">{{ $pTitle }}</span>
                                        <div class="sub-circle {{ $penyebabDefault === $pVal ? 'sub-option-radio-active' : 'sub-option-radio' }}">
                                            <div class="sub-dot w-1.5 h-1.5 rounded-full bg-white {{ $penyebabDefault === $pVal ? '' : 'hidden' }}"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 6: Prestasi & Pengalaman Organisasi -->
                <div class="wizard-step hidden" id="step6">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div class="step-icon-box">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                            </svg>
                        </div>
                        <h2 class="step-heading">Apa prestasi atau pengalaman organisasi yang kamu miliki? (Opsional)</h2>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="input_prestasi_diraih" class="form-label">Prestasi yang Pernah Diraih</label>
                            <textarea name="prestasi_diraih" id="input_prestasi_diraih" rows="3"
                                placeholder="Contoh: Juara 1 Lomba Web Design Nasional, Finalis Olimpiade Sains, Nilai Rapor / IPK Tinggi..."
                                class="form-textarea-lg">{{ old('prestasi_diraih', Auth::user()?->prestasi_diraih) }}</textarea>
                        </div>

                        <div>
                            <label for="input_pengalaman_organisasi" class="form-label">Pengalaman Organisasi / Kepanitiaan</label>
                            <textarea name="pengalaman_organisasi" id="input_pengalaman_organisasi" rows="3"
                                placeholder="Contoh: Pengurus OSIS, Divisi IT Himpunan Mahasiswa, Relawan Sosial..."
                                class="form-textarea-lg">{{ old('pengalaman_organisasi', Auth::user()?->pengalaman_organisasi) }}</textarea>
                            <p class="text-[11px] text-gray-500 mt-1">Catatan: Mengisi bagian ini dengan detail akan membantu menghasilkan rekomendasi beasiswa yang lebih baik lagi.</p>
                        </div>
                    </div>
                </div>

                <!-- Wizard Navigation Footer -->
                <div class="mt-8 pt-6 border-t border-gray-100 flex items-center justify-between gap-4">
                    <div id="wrapBtnPrev" class="hidden">
                        <x-button type="button" id="btnPrev" onclick="prevStep()" variant="outline" size="md" class="font-semibold">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                            Sebelumnya
                        </x-button>
                    </div>

                    <div class="ml-auto flex items-center gap-3">
                        <div id="wrapBtnNext">
                            <x-button type="button" id="btnNext" onclick="nextStep()" variant="primary" size="md" class="font-bold">
                                Selanjutnya
                                <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </x-button>
                        </div>

                        <div id="wrapBtnSubmit" class="hidden">
                            <x-button type="submit" id="btnSubmit" variant="primary" size="md" class="font-bold">
                                Selesai
                                <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </x-button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentStep = 1;
        const totalSteps = 6;

        function updateWizardUI() {
            for (let i = 1; i <= totalSteps; i++) {
                const stepEl = document.getElementById('step' + i);
                if (stepEl) {
                    stepEl.classList.toggle('hidden', i !== currentStep);
                }
            }

            const progressPercent = Math.round((currentStep / totalSteps) * 100);
            document.getElementById('progressBar').style.width = progressPercent + '%';
            document.getElementById('stepCounterText').innerText = `Pertanyaan ${currentStep} dari ${totalSteps}`;
            document.getElementById('stepPercentText').innerText = `${progressPercent}%`;

            document.getElementById('wrapBtnPrev')?.classList.toggle('hidden', currentStep === 1);
            document.getElementById('wrapBtnNext')?.classList.toggle('hidden', currentStep === totalSteps);
            document.getElementById('wrapBtnSubmit')?.classList.toggle('hidden', currentStep !== totalSteps); // "Selesai" hanya di pertanyaan terakhir (no. 6)

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function validateCurrentStep() {
            const warn = (msg, focusId) => {
                window.showWarningPopup(msg, { title: 'Data Belum Lengkap', type: 'warning' })
                    .then(() => focusId && document.getElementById(focusId)?.focus());
                return false;
            };

            if (currentStep === 1) {
                const dobVal = document.getElementById('input_tanggal_lahir').value;
                if (!dobVal) {
                    return warn('Mohon pilih tanggal lahir Anda.', 'input_tanggal_lahir');
                }
                if (dobVal > @json($maxBirthDate) || dobVal < @json($minBirthDate)) {
                    return warn('Tanggal lahir tidak valid (minimal berusia 12 tahun, tidak boleh tanggal hari ini atau masa depan).', 'input_tanggal_lahir');
                }
                if (!document.getElementById('input_kota_asal').value.trim()) {
                    return warn('Mohon isi kota atau kabupaten asal lahir/domisili Anda.', 'input_kota_asal');
                }
            } else if (currentStep === 2) {
                if (!document.getElementById('input_asal_pendidikan').value.trim()) {
                    return warn('Mohon isi nama asal sekolah Anda.', 'input_asal_pendidikan');
                }
            } else if (currentStep === 3) {
                if (!document.getElementById('input_kota_tujuan_studi').value.trim()) {
                    return warn('Mohon isi kota tempat Anda ingin melanjutkan kuliah.', 'input_kota_tujuan_studi');
                }
            } else if (currentStep === 4) {
                if (!document.getElementById('input_peminatan').value.trim()) {
                    return warn('Mohon isi bidang peminatan atau program studi yang diminati.', 'input_peminatan');
                }
            }
            return true;
        }

        function nextStep() {
            if (!validateCurrentStep()) return;
            if (currentStep < totalSteps) {
                currentStep++;
                updateWizardUI();
            }
        }

        function prevStep() {
            if (currentStep > 1) {
                currentStep--;
                updateWizardUI();
            }
        }

        function setKotaAsal(kota) {
            document.getElementById('input_kota_asal').value = kota;
        }

        function setKotaTujuan(kota) {
            document.getElementById('input_kota_tujuan_studi').value = kota;
        }

        function showKampusDropdown() {
            const dropdown = document.getElementById('kampus_dropdown');
            const input = document.getElementById('input_kampus_tujuan');
            if (!dropdown || !input) return;
            filterKampusOptions(input.value, true);
        }

        function filterKampusOptions(keyword, forceOpen = false) {
            const dropdown = document.getElementById('kampus_dropdown');
            if (!dropdown) return;
            const q = keyword.trim().toLowerCase();
            let visibleCount = 0;

            dropdown.querySelectorAll('.kampus-option').forEach((btn) => {
                const name = (btn.dataset.univ || '').toLowerCase();
                const match = q === '' || name.includes(q);
                btn.classList.toggle('hidden', !match);
                if (match) visibleCount++;
            });

            if (visibleCount > 0 && (forceOpen || q !== '')) {
                dropdown.classList.remove('hidden');
            } else {
                dropdown.classList.add('hidden');
            }
        }

        function selectKampus(nama) {
            const input = document.getElementById('input_kampus_tujuan');
            const dropdown = document.getElementById('kampus_dropdown');
            if (input) {
                input.value = nama;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (dropdown) dropdown.classList.add('hidden');
        }

        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('kampus_autocomplete_wrapper');
            const dropdown = document.getElementById('kampus_dropdown');
            if (wrapper && dropdown && !wrapper.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        function setAsal(nama) {
            document.getElementById('input_asal_pendidikan').value = nama;
        }

        function setPeminatan(jurusan) {
            const input = document.getElementById('input_peminatan');
            input.value = input.value.trim() ? input.value + ', ' + jurusan : jurusan;
        }

        function toggleOptionGroup(prefix, keys, selectedVal) {
            keys.forEach(k => {
                const el = document.getElementById(prefix + '_card_' + k);
                if (!el) return;
                const isSelected = (k === selectedVal);
                el.className = isSelected ? 'option-card-active' : 'option-card';
                const circle = el.querySelector('.option-circle');
                const svg = el.querySelector('svg');
                if (circle) circle.className = 'option-circle ' + (isSelected ? 'option-radio-active' : 'option-radio');
                if (svg) svg.classList.toggle('hidden', !isSelected);
            });
        }

        function selectKeluarga(val) {
            document.getElementById('input_ada_keluarga_di_tujuan').value = val;
            toggleOptionGroup('keluarga', ['ya', 'tidak'], val);
        }

        function selectEkonomi(val) {
            document.getElementById('input_kekurangan_ekonomi').value = val;
            toggleOptionGroup('ekonomi', ['ya', 'tidak'], val);
            document.getElementById('penyebabEkonomiBox').classList.toggle('hidden', val !== 'ya');
        }

        function selectPenyebab(val) {
            document.getElementById('input_penyebab_ekonomi').value = val;
            ['kurang_mampu', 'bencana_alam', 'tidak_ada'].forEach(k => {
                const el = document.getElementById('penyebab_card_' + k);
                if (!el) return;
                const isSelected = (k === val);
                el.className = isSelected ? 'sub-option-card-active' : 'sub-option-card';
                const circle = el.querySelector('.sub-circle');
                const dot = el.querySelector('.sub-dot');
                if (circle) circle.className = 'sub-circle ' + (isSelected ? 'sub-option-radio-active' : 'sub-option-radio');
                if (dot) dot.classList.toggle('hidden', !isSelected);
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') {
                e.preventDefault();
                if (currentStep < totalSteps) {
                    nextStep();
                } else {
                    document.getElementById('questionnaireForm').submit();
                }
            }
        });

        document.addEventListener('DOMContentLoaded', updateWizardUI);
    </script>
@endsection
