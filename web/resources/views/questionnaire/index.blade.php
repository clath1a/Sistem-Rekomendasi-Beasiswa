@extends('layouts.app')

@section('title', 'Kuesioner Rekomendasi Beasiswa - Bertsi')

@section('content')
    <div class="max-w-2xl mx-auto py-8 sm:py-12 px-4 sm:px-6 lg:px-8">
        <!-- Progress Indicator -->
        <div class="mb-6">
            <div class="flex items-center justify-between text-xs sm:text-sm font-semibold text-gray-500 mb-2">
                <span id="stepCounterText">Pertanyaan 1 dari 6</span>
                <span id="stepPercentText" class="font-bold text-primary-dark">16%</span>
            </div>
            <div class="w-full h-2.5 bg-gray-200/80 rounded-full overflow-hidden">
                <div id="progressBar"
                    class="h-full bg-primary transition-all duration-300 rounded-full"
                    style="width: 16%;"></div>
            </div>
        </div>

        <!-- Main Questionnaire Card -->
        <div class="bg-white rounded-2xl border border-gray-200/90 p-6 sm:p-10">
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
                        <div
                            class="w-12 h-12 rounded-2xl bg-primary/15 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                                Kapan tanggal lahir dan dari mana asal kamu?
                            </h2>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="input_tanggal_lahir"
                                class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Tanggal Lahir <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="tanggal_lahir" id="input_tanggal_lahir"
                                value="{{ old('tanggal_lahir', Auth::user()?->tanggal_lahir) }}" required
                                class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base font-semibold focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50">
                        </div>

                        <div>
                            <label for="input_kota_asal"
                                class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Kota / Kabupaten Asal Lahir atau Domisili <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="kota_asal" id="input_kota_asal"
                                value="{{ old('kota_asal', Auth::user()?->kota_asal) }}"
                                placeholder="Contoh: Surabaya, Kediri, Jember, Malang, Bogor, Jakarta..." required
                                class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base font-semibold focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50">
                            <div class="flex flex-wrap items-center gap-1.5 pt-2">
                                @foreach(['Surabaya', 'Kediri', 'Jember', 'Malang', 'Batu', 'Bogor', 'Bekasi', 'Jakarta', 'Bandung', 'Yogyakarta'] as $kota)
                                    <button type="button" onclick="setKotaAsal('{{ $kota }}')"
                                        class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer transition-colors">
                                        {{ $kota }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: Pendidikan Saat Ini -->
                <div class="wizard-step" id="step2" style="display: none;">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div
                            class="w-12 h-12 rounded-2xl bg-primary/15 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                                Apa jenjang dan institusi pendidikan kamu saat ini?
                            </h2>
                        </div>
                    </div>

                    <input type="hidden" name="pendidikan_terakhir" id="input_pendidikan_terakhir"
                        value="{{ old('pendidikan_terakhir', Auth::user()?->pendidikan_terakhir ?? 'SMA/SMK') }}">

                    <div class="mb-5">
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                            Jenjang Pendidikan <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @php
                                $levels = [
                                    'SMA/SMK' => 'SMA / SMK / Sederajat',
                                    'D3' => 'D3 (Diploma Tiga)',
                                    'S1' => 'S1 (Sarjana)',
                                    'S2' => 'S2 (Magister)'
                                ];
                            @endphp
                            @foreach($levels as $val => $title)
                                <div onclick="selectPendidikan('{{ $val }}')" id="pendidikan_card_{{ $val }}"
                                    class="pendidikan-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none {{ old('pendidikan_terakhir', Auth::user()?->pendidikan_terakhir ?? 'SMA/SMK') === $val ? 'border-primary bg-primary/5 text-primary shadow-xs' : 'border-gray-200 bg-white hover:bg-gray-50' }}">
                                    <span class="text-sm font-bold text-gray-900">{{ $title }}</span>
                                    <div
                                        class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ old('pendidikan_terakhir', Auth::user()?->pendidikan_terakhir ?? 'SMA/SMK') === $val ? 'border-primary bg-primary text-white' : 'border-gray-300' }}">
                                        <svg class="w-3 h-3 {{ old('pendidikan_terakhir', Auth::user()?->pendidikan_terakhir ?? 'SMA/SMK') === $val ? '' : 'hidden' }}"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="input_asal_pendidikan"
                            class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                            Nama Asal Sekolah / Kampus <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="asal_pendidikan" id="input_asal_pendidikan"
                            value="{{ old('asal_pendidikan', Auth::user()?->asal_pendidikan) }}"
                            placeholder="Contoh: SMAN 1 Surabaya, Universitas Airlangga, ITB..." required
                            class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base font-semibold focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50">
                        <div class="flex flex-wrap items-center gap-1.5 pt-2">
                            <button type="button" onclick="setAsal('SMAN 1')"
                                class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">SMAN
                                1</button>
                            <button type="button" onclick="setAsal('Universitas Indonesia')"
                                class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">UI</button>
                            <button type="button" onclick="setAsal('Universitas Gadjah Mada')"
                                class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">UGM</button>
                            <button type="button" onclick="setAsal('Universitas Airlangga')"
                                class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">UNAIR</button>
                            <button type="button" onclick="setAsal('Institut Teknologi Bandung')"
                                class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">ITB</button>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Rencana Studi Lanjut (Lokasi & Kampus Tujuan) -->
                <div class="wizard-step" id="step3" style="display: none;">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div
                            class="w-12 h-12 rounded-2xl bg-primary/15 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                                Di mana rencana kuliah atau studi lanjut kamu?
                            </h2>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="input_kota_tujuan_studi"
                                class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Kota Tujuan Kuliah <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="kota_tujuan_studi" id="input_kota_tujuan_studi"
                                value="{{ old('kota_tujuan_studi', Auth::user()?->kota_tujuan_studi) }}"
                                placeholder="Contoh: Bandung, Yogyakarta, Surabaya, Jakarta, Malang..." required
                                class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base font-semibold focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50">
                            <div class="flex flex-wrap items-center gap-1.5 pt-2">
                                @foreach(['Surabaya', 'Bandung', 'Yogyakarta', 'Jakarta', 'Malang', 'Semarang'] as $tujuan)
                                    <button type="button" onclick="setKotaTujuan('{{ $tujuan }}')"
                                        class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer transition-colors">
                                        {{ $tujuan }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="input_kampus_tujuan"
                                class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Kampus Tujuan
                            </label>
                            <input type="text" name="kampus_tujuan" id="input_kampus_tujuan"
                                value="{{ old('kampus_tujuan', Auth::user()?->kampus_tujuan) }}"
                                placeholder="Contoh: Institut Teknologi Bandung (ITB), Universitas Airlangga (UNAIR), UGM..."
                                class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base font-semibold focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50">
                            <div class="flex flex-wrap items-center gap-1.5 pt-2">
                                @foreach(['ITB', 'UNAIR', 'ITS', 'UGM', 'UI', 'UB', 'Telkom University'] as $kmp)
                                    <button type="button" onclick="setKampusTujuan('{{ $kmp }}')"
                                        class="text-xs px-2.5 py-1 rounded-lg bg-purple-50 hover:bg-purple-100 text-primary-dark cursor-pointer transition-colors">
                                        {{ $kmp }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Apakah Kamu Memiliki Keluarga / Kerabat di Kota Tujuan? <span class="text-rose-500">*</span>
                            </label>
                            <input type="hidden" name="ada_keluarga_di_tujuan" id="input_ada_keluarga_di_tujuan"
                                value="{{ old('ada_keluarga_di_tujuan', Auth::user()?->ada_keluarga_di_tujuan ?? 'tidak') }}">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div onclick="selectKeluarga('ya')" id="keluarga_card_ya"
                                    class="keluarga-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none {{ old('ada_keluarga_di_tujuan', Auth::user()?->ada_keluarga_di_tujuan) === 'ya' ? 'border-primary bg-primary/5 text-primary shadow-xs' : 'border-gray-200 bg-white hover:bg-gray-50' }}">
                                    <span class="text-sm font-bold text-gray-900">Ada Keluarga / Kerabat</span>
                                    <div
                                        class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ old('ada_keluarga_di_tujuan', Auth::user()?->ada_keluarga_di_tujuan) === 'ya' ? 'border-primary bg-primary text-white' : 'border-gray-300' }}">
                                        <svg class="w-3 h-3 {{ old('ada_keluarga_di_tujuan', Auth::user()?->ada_keluarga_di_tujuan) === 'ya' ? '' : 'hidden' }}"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>

                                <div onclick="selectKeluarga('tidak')" id="keluarga_card_tidak"
                                    class="keluarga-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none {{ old('ada_keluarga_di_tujuan', Auth::user()?->ada_keluarga_di_tujuan ?? 'tidak') === 'tidak' ? 'border-primary bg-primary/5 text-primary shadow-xs' : 'border-gray-200 bg-white hover:bg-gray-50' }}">
                                    <span class="text-sm font-bold text-gray-900">Tidak Ada (Merantau Mandiri)</span>
                                    <div
                                        class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ old('ada_keluarga_di_tujuan', Auth::user()?->ada_keluarga_di_tujuan ?? 'tidak') === 'tidak' ? 'border-primary bg-primary text-white' : 'border-gray-300' }}">
                                        <svg class="w-3 h-3 {{ old('ada_keluarga_di_tujuan', Auth::user()?->ada_keluarga_di_tujuan ?? 'tidak') === 'tidak' ? '' : 'hidden' }}"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 4: Peminatan / Program Studi -->
                <div class="wizard-step" id="step4" style="display: none;">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div
                            class="w-12 h-12 rounded-2xl bg-primary/15 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                                Apa bidang studi atau minat yang kamu tuju?
                            </h2>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="input_peminatan"
                                class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Peminatan / Jurusan yang Diminati <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="peminatan" id="input_peminatan"
                                value="{{ old('peminatan', Auth::user()?->peminatan) }}"
                                placeholder="Contoh: Teknik Informatika, Ilmu Komputer, Manajemen Bisnis..." required
                                class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base font-semibold focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50">
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                @php
                                    $majors = ['Teknik Informatika', 'Data Science & AI', 'Manajemen & Bisnis', 'Kedokteran & Kesehatan', 'Ilmu Komunikasi', 'Desain & Seni', 'Sains & Teknologi', 'Hukum'];
                                @endphp
                                @foreach($majors as $m)
                                    <button type="button" onclick="setPeminatan('{{ $m }}')"
                                        class="text-xs px-3 py-1.5 rounded-xl bg-purple-50 hover:bg-purple-100 text-primary-dark font-medium transition-colors cursor-pointer">
                                        + {{ $m }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 5: Kondisi Ekonomi & Finansial -->
                <div class="wizard-step" id="step5" style="display: none;">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div
                            class="w-12 h-12 rounded-2xl bg-primary/15 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                                Apakah kamu sedang mengalami kekurangan ekonomi?
                            </h2>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Kondisi Ekonomi Saat Ini <span class="text-rose-500">*</span>
                            </label>
                            <input type="hidden" name="kekurangan_ekonomi" id="input_kekurangan_ekonomi"
                                value="{{ old('kekurangan_ekonomi', Auth::user()?->kekurangan_ekonomi ?? 'tidak') }}">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div onclick="selectEkonomi('ya')" id="ekonomi_card_ya"
                                    class="ekonomi-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none {{ old('kekurangan_ekonomi', Auth::user()?->kekurangan_ekonomi) === 'ya' ? 'border-primary bg-primary/5 text-primary shadow-xs' : 'border-gray-200 bg-white hover:bg-gray-50' }}">
                                    <span class="text-sm font-bold text-gray-900">Ya, Mengalami Kendala Ekonomi</span>
                                    <div
                                        class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ old('kekurangan_ekonomi', Auth::user()?->kekurangan_ekonomi) === 'ya' ? 'border-primary bg-primary text-white' : 'border-gray-300' }}">
                                        <svg class="w-3 h-3 {{ old('kekurangan_ekonomi', Auth::user()?->kekurangan_ekonomi) === 'ya' ? '' : 'hidden' }}"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>

                                <div onclick="selectEkonomi('tidak')" id="ekonomi_card_tidak"
                                    class="ekonomi-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none {{ old('kekurangan_ekonomi', Auth::user()?->kekurangan_ekonomi ?? 'tidak') === 'tidak' ? 'border-primary bg-primary/5 text-primary shadow-xs' : 'border-gray-200 bg-white hover:bg-gray-50' }}">
                                    <span class="text-sm font-bold text-gray-900">Tidak (Keluarga Mampu)</span>
                                    <div
                                        class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ old('kekurangan_ekonomi', Auth::user()?->kekurangan_ekonomi ?? 'tidak') === 'tidak' ? 'border-primary bg-primary text-white' : 'border-gray-300' }}">
                                        <svg class="w-3 h-3 {{ old('kekurangan_ekonomi', Auth::user()?->kekurangan_ekonomi ?? 'tidak') === 'tidak' ? '' : 'hidden' }}"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Sub-tanya: Penyebab Kekurangan Ekonomi (Hanya tampil jika Ya) -->
                        <div id="penyebabEkonomiBox"
                            class="p-5 rounded-2xl bg-purple-50/50 border-2 border-purple-200 {{ old('kekurangan_ekonomi', Auth::user()?->kekurangan_ekonomi) === 'ya' ? '' : 'hidden' }}">
                            <label class="block text-xs font-bold text-primary-dark uppercase tracking-wider mb-2">
                                Faktor Penyebab Kendala Ekonomi <span class="text-rose-500">*</span>
                            </label>
                            <input type="hidden" name="penyebab_ekonomi" id="input_penyebab_ekonomi"
                                value="{{ old('penyebab_ekonomi', Auth::user()?->penyebab_ekonomi ?? 'kurang_mampu') }}">

                            <div class="space-y-2.5">
                                @php
                                    $penyebabList = [
                                        'kurang_mampu' => [
                                            'title' => 'Keluarga Kurang Mampu / Prasejahtera'
                                        ],
                                        'bencana_alam' => [
                                            'title' => 'Terdampak Bencana Alam'
                                        ],
                                        'tidak_ada' => [
                                            'title' => 'Keterbatasan Finansial Lainnya'
                                        ],
                                    ];
                                @endphp

                                @foreach($penyebabList as $pVal => $pData)
                                    <div onclick="selectPenyebab('{{ $pVal }}')" id="penyebab_card_{{ $pVal }}"
                                        class="penyebab-option p-3.5 rounded-xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none {{ old('penyebab_ekonomi', Auth::user()?->penyebab_ekonomi ?? 'kurang_mampu') === $pVal ? 'border-primary bg-primary/5 text-primary-dark shadow-xs' : 'border-purple-200/80 bg-white/80 hover:bg-white hover:border-purple-300 text-gray-800' }}">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="block text-xs sm:text-sm font-bold text-gray-900">{{ $pData['title'] }}</span>
                                        </div>
                                        <div
                                            class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 {{ old('penyebab_ekonomi', Auth::user()?->penyebab_ekonomi ?? 'kurang_mampu') === $pVal ? 'border-primary bg-primary text-white' : 'border-purple-300' }}">
                                            <div
                                                class="w-1.5 h-1.5 rounded-full bg-white {{ old('penyebab_ekonomi', Auth::user()?->penyebab_ekonomi ?? 'kurang_mampu') === $pVal ? '' : 'hidden' }}">
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 6: Prestasi & Pengalaman Organisasi -->
                <div class="wizard-step" id="step6" style="display: none;">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div
                            class="w-12 h-12 rounded-2xl bg-primary/15 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                                Apa prestasi atau pengalaman organisasi yang kamu miliki?
                            </h2>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="input_prestasi_diraih"
                                class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Prestasi yang Pernah Diraih
                            </label>
                            <textarea name="prestasi_diraih" id="input_prestasi_diraih" rows="3"
                                placeholder="Contoh: Juara 1 Lomba Web Design Nasional, Finalis Olimpiade Sains, Nilai Rapor / IPK Tinggi..."
                                class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50">{{ old('prestasi_diraih', Auth::user()?->prestasi_diraih) }}</textarea>
                        </div>

                        <div>
                            <label for="input_pengalaman_organisasi"
                                class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Pengalaman Organisasi / Kepanitiaan
                            </label>
                            <textarea name="pengalaman_organisasi" id="input_pengalaman_organisasi" rows="3"
                                placeholder="Contoh: Pengurus OSIS, Divisi IT Himpunan Mahasiswa, Relawan Sosial..."
                                class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50">{{ old('pengalaman_organisasi', Auth::user()?->pengalaman_organisasi) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Wizard Navigation Footer -->
                <div class="mt-8 pt-6 border-t border-gray-100 flex items-center justify-between gap-4">
                    <div>
                        <x-button type="button" id="btnPrev" onclick="prevStep()" variant="outline" size="md"
                            style="display: none !important;" class="font-semibold">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                            Sebelumnya
                        </x-button>
                    </div>

                    <div class="ml-auto flex items-center gap-3">
                        <x-button type="button" id="btnNext" onclick="nextStep()" variant="primary" size="md"
                            class="font-bold">
                            Selanjutnya
                            <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </x-button>

                        <x-button type="submit" id="btnSubmit" variant="primary" size="md" style="display: none !important;"
                            class="font-bold">
                            Selesai
                            <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </x-button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentStep = 1;
        const totalSteps = 6;

        function updateWizardUI() {
            // Show active step, hide others
            for (let i = 1; i <= totalSteps; i++) {
                const stepEl = document.getElementById('step' + i);
                if (stepEl) {
                    stepEl.style.display = (i === currentStep) ? 'block' : 'none';
                }
            }

            // Update Progress Indicator
            const progressPercent = Math.round((currentStep / totalSteps) * 100);
            const progressBar = document.getElementById('progressBar');
            if (progressBar) progressBar.style.width = progressPercent + '%';

            const stepCounterText = document.getElementById('stepCounterText');
            if (stepCounterText) stepCounterText.innerText = `Pertanyaan ${currentStep} dari ${totalSteps}`;

            const stepPercentText = document.getElementById('stepPercentText');
            if (stepPercentText) stepPercentText.innerText = `${progressPercent}%`;

            // Toggle Navigation Buttons: Tombol Selesai HANYA mulai muncul saat di Pertanyaan ke-6 saja
            const btnPrev = document.getElementById('btnPrev');
            const btnNext = document.getElementById('btnNext');
            const btnSubmit = document.getElementById('btnSubmit');

            if (btnPrev) {
                if (currentStep === 1) {
                    btnPrev.style.setProperty('display', 'none', 'important');
                } else {
                    btnPrev.style.setProperty('display', 'inline-flex', 'important');
                }
            }

            if (currentStep === totalSteps) {
                // Pertanyaan ke-6: Selanjutnya disembunyikan, Selesai dimunculkan
                if (btnNext) btnNext.style.setProperty('display', 'none', 'important');
                if (btnSubmit) btnSubmit.style.setProperty('display', 'inline-flex', 'important');
            } else {
                // Pertanyaan 1 s.d. 5: Selesai pasti disembunyikan, Selanjutnya dimunculkan
                if (btnNext) btnNext.style.setProperty('display', 'inline-flex', 'important');
                if (btnSubmit) btnSubmit.style.setProperty('display', 'none', 'important');
            }

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function validateCurrentStep() {
            if (currentStep === 1) {
                const tgl = document.getElementById('input_tanggal_lahir').value;
                const asal = document.getElementById('input_kota_asal').value.trim();
                if (!tgl) {
                    alert('Mohon pilih tanggal lahir Anda.');
                    return false;
                }
                if (!asal) {
                    alert('Mohon isi kota atau kabupaten asal lahir/domisili Anda.');
                    return false;
                }
            } else if (currentStep === 2) {
                const pend = document.getElementById('input_pendidikan_terakhir').value;
                const asalPend = document.getElementById('input_asal_pendidikan').value.trim();
                if (!pend) {
                    alert('Mohon pilih jenjang pendidikan Anda.');
                    return false;
                }
                if (!asalPend) {
                    alert('Mohon isi nama asal sekolah atau institusi Anda.');
                    return false;
                }
            } else if (currentStep === 3) {
                const kotaTujuan = document.getElementById('input_kota_tujuan_studi').value.trim();
                if (!kotaTujuan) {
                    alert('Mohon isi kota tempat Anda ingin melanjutkan kuliah.');
                    return false;
                }
            } else if (currentStep === 4) {
                const peminatan = document.getElementById('input_peminatan').value.trim();
                if (!peminatan) {
                    alert('Mohon isi bidang peminatan atau program studi yang diminati.');
                    return false;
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

        function setKampusTujuan(kampus) {
            document.getElementById('input_kampus_tujuan').value = kampus;
        }

        function setAsal(nama) {
            document.getElementById('input_asal_pendidikan').value = nama;
        }

        function setPeminatan(jurusan) {
            const input = document.getElementById('input_peminatan');
            if (!input.value.trim()) {
                input.value = jurusan;
            } else {
                input.value = input.value + ', ' + jurusan;
            }
        }

        function selectPendidikan(val) {
            document.getElementById('input_pendidikan_terakhir').value = val;
            document.querySelectorAll('.pendidikan-option').forEach(el => {
                el.className = "pendidikan-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none border-gray-200 bg-white hover:bg-gray-50";
                const svg = el.querySelector('svg');
                const circle = el.querySelector('.w-5');
                if (circle) circle.className = "w-5 h-5 rounded-full border-2 border-gray-300 flex items-center justify-center shrink-0";
                if (svg) svg.classList.add('hidden');
            });

            const activeEl = document.getElementById('pendidikan_card_' + val);
            if (activeEl) {
                activeEl.className = "pendidikan-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none border-primary bg-primary/5 text-primary shadow-xs";
                const circle = activeEl.querySelector('.w-5');
                const svg = activeEl.querySelector('svg');
                if (circle) circle.className = "w-5 h-5 rounded-full border-2 border-primary bg-primary text-white flex items-center justify-center shrink-0";
                if (svg) svg.classList.remove('hidden');
            }
        }

        function selectKeluarga(val) {
            document.getElementById('input_ada_keluarga_di_tujuan').value = val;
            ['ya', 'tidak'].forEach(k => {
                const el = document.getElementById('keluarga_card_' + k);
                if (el) {
                    el.className = "keluarga-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none border-gray-200 bg-white hover:bg-gray-50";
                    const circle = el.querySelector('.w-5');
                    const svg = el.querySelector('svg');
                    if (circle) circle.className = "w-5 h-5 rounded-full border-2 border-gray-300 flex items-center justify-center shrink-0";
                    if (svg) svg.classList.add('hidden');
                }
            });

            const activeEl = document.getElementById('keluarga_card_' + val);
            if (activeEl) {
                activeEl.className = "keluarga-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none border-primary bg-primary/5 text-primary shadow-xs";
                const circle = activeEl.querySelector('.w-5');
                const svg = activeEl.querySelector('svg');
                if (circle) circle.className = "w-5 h-5 rounded-full border-2 border-primary bg-primary text-white flex items-center justify-center shrink-0";
                if (svg) svg.classList.remove('hidden');
            }
        }

        function selectEkonomi(val) {
            document.getElementById('input_kekurangan_ekonomi').value = val;
            ['ya', 'tidak'].forEach(k => {
                const el = document.getElementById('ekonomi_card_' + k);
                if (el) {
                    el.className = "ekonomi-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none border-gray-200 bg-white hover:bg-gray-50";
                    const circle = el.querySelector('.w-5');
                    const svg = el.querySelector('svg');
                    if (circle) circle.className = "w-5 h-5 rounded-full border-2 border-gray-300 flex items-center justify-center shrink-0";
                    if (svg) svg.classList.add('hidden');
                }
            });

            const activeEl = document.getElementById('ekonomi_card_' + val);
            if (activeEl) {
                activeEl.className = "ekonomi-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none border-primary bg-primary/5 text-primary shadow-xs";
                const circle = activeEl.querySelector('.w-5');
                const svg = activeEl.querySelector('svg');
                if (circle) circle.className = "w-5 h-5 rounded-full border-2 border-primary bg-primary text-white flex items-center justify-center shrink-0";
                if (svg) svg.classList.remove('hidden');
            }

            const box = document.getElementById('penyebabEkonomiBox');
            if (box) {
                if (val === 'ya') {
                    box.classList.remove('hidden');
                } else {
                    box.classList.add('hidden');
                }
            }
        }

        function selectPenyebab(val) {
            document.getElementById('input_penyebab_ekonomi').value = val;
            ['kurang_mampu', 'bencana_alam', 'tidak_ada'].forEach(k => {
                const el = document.getElementById('penyebab_card_' + k);
                if (el) {
                    el.className = "penyebab-option p-3.5 rounded-xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none border-purple-200/80 bg-white/80 hover:bg-white hover:border-purple-300 text-gray-800";
                    const dot = el.querySelector('.w-1\\.5');
                    const circle = el.querySelector('.w-4');
                    if (circle) circle.className = "w-4 h-4 rounded-full border-2 border-purple-300 flex items-center justify-center shrink-0";
                    if (dot) dot.classList.add('hidden');
                }
            });

            const activeEl = document.getElementById('penyebab_card_' + val);
            if (activeEl) {
                activeEl.className = "penyebab-option p-3.5 rounded-xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none border-primary bg-primary/5 text-primary-dark shadow-xs";
                const circle = activeEl.querySelector('.w-4');
                const dot = activeEl.querySelector('.w-1\\.5');
                if (circle) circle.className = "w-4 h-4 rounded-full border-2 border-primary bg-primary text-white flex items-center justify-center shrink-0";
                if (dot) dot.classList.remove('hidden');
            }
        }

        // Allow Enter key to proceed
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