@extends('layouts.app')

@section('title', 'Lengkapi Profil Kuesioner - Bertsi')

@section('content')
<div class="max-w-2xl mx-auto py-8 sm:py-12 px-4 sm:px-6 lg:px-8">
    <!-- Progress Indicator -->
    <div class="mb-6">
        <div class="flex items-center justify-between text-xs sm:text-sm font-semibold text-gray-500 mb-2">
            <span id="stepCounterText">Langkah 1 dari 6</span>
            <span id="stepPercentText" class="font-bold text-primary-dark">16%</span>
        </div>
        <div class="w-full h-2.5 bg-gray-200/80 rounded-full overflow-hidden">
            <div id="progressBar" class="h-full bg-linear-to-r from-primary to-primary-dark transition-all duration-300 rounded-full" style="width: 16%;"></div>
        </div>
    </div>

    <!-- Main Questionnaire Card -->
    <div class="bg-white rounded-3xl shadow-md border border-gray-100 p-6 sm:p-10">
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

            <!-- STEP 1: Tanggal Lahir -->
            <div class="wizard-step" id="step1">
                <div class="flex items-center gap-3.5 mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-primary/15 text-primary-dark flex items-center justify-center font-bold text-2xl shrink-0">
                        🎂
                    </div>
                    <div>
                        <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                            Kapan tanggal lahir kamu?
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                            *pilih tanggal lahir untuk penyesuaian kriteria usia beasiswa
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    <input 
                        type="date" 
                        name="tanggal_lahir" 
                        id="input_tanggal_lahir" 
                        value="{{ old('tanggal_lahir', Auth::user()->tanggal_lahir) }}" 
                        required
                        class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-base font-semibold focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50"
                    >
                    <p class="text-xs text-gray-400">
                        Format: Tanggal / Bulan / Tahun
                    </p>
                </div>
            </div>

            <!-- STEP 2: Jenjang Pendidikan Terakhir -->
            <div class="wizard-step" id="step2" style="display: none;">
                <div class="flex items-center gap-3.5 mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-primary/15 text-primary-dark flex items-center justify-center font-bold text-2xl shrink-0">
                        🎓
                    </div>
                    <div>
                        <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                            Jenjang pendidikan kamu saat ini?
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                            *pilih jenjang terakhir atau yang sedang ditempuh
                        </p>
                    </div>
                </div>

                <input type="hidden" name="pendidikan_terakhir" id="input_pendidikan_terakhir" value="{{ old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir ?? 'SMA/SMK') }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    @php
                        $levels = [
                            'SMA/SMK' => ['title' => 'SMA / SMK / Sederajat', 'desc' => 'Lulusan atau siswa tingkat akhir'],
                            'D3' => ['title' => 'D3 (Diploma Tiga)', 'desc' => 'Mahasiswa / alumni vokasi'],
                            'S1' => ['title' => 'S1 (Sarjana)', 'desc' => 'Mahasiswa aktif atau lulusan S1'],
                            'S2' => ['title' => 'S2 (Magister)', 'desc' => 'Program pascasarjana / master']
                        ];
                    @endphp
                    @foreach($levels as $val => $data)
                        <div 
                            onclick="selectPendidikan('{{ $val }}')" 
                            id="pendidikan_card_{{ $val }}" 
                            class="pendidikan-option p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 flex items-center justify-between select-none {{ old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) === $val ? 'border-primary bg-primary/5 text-primary shadow-xs' : 'border-gray-200 bg-white hover:bg-gray-50' }}"
                        >
                            <div>
                                <span class="block text-sm font-bold text-gray-900">{{ $data['title'] }}</span>
                                <span class="block text-xs text-gray-500 mt-0.5">{{ $data['desc'] }}</span>
                            </div>
                            <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) === $val ? 'border-primary bg-primary text-white' : 'border-gray-300' }}">
                                <svg class="w-3 h-3 {{ old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) === $val ? '' : 'hidden' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- STEP 3: Asal Sekolah / Perguruan Tinggi -->
            <div class="wizard-step" id="step3" style="display: none;">
                <div class="flex items-center gap-3.5 mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-primary/15 text-primary-dark flex items-center justify-center font-bold text-2xl shrink-0">
                        🏫
                    </div>
                    <div>
                        <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                            Dari mana asal institusi pendidikan kamu?
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                            *tulis nama sekolah atau universitas kamu
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    <input 
                        type="text" 
                        name="asal_pendidikan" 
                        id="input_asal_pendidikan" 
                        value="{{ old('asal_pendidikan', Auth::user()->asal_pendidikan) }}" 
                        placeholder="Contoh: SMAN 1 Surabaya, Universitas Airlangga, ITB..." 
                        required
                        class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base font-semibold focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50"
                    >
                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <span class="text-xs text-gray-400 font-medium mr-1">Rekomendasi cepat:</span>
                        <button type="button" onclick="setAsal('Universitas Indonesia')" class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">UI</button>
                        <button type="button" onclick="setAsal('Universitas Gadjah Mada')" class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">UGM</button>
                        <button type="button" onclick="setAsal('Universitas Airlangga')" class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">UNAIR</button>
                        <button type="button" onclick="setAsal('Institut Teknologi Bandung')" class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">ITB</button>
                        <button type="button" onclick="setAsal('SMAN 1')" class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">SMAN 1</button>
                    </div>
                </div>
            </div>

            <!-- STEP 4: Peminatan / Program Studi -->
            <div class="wizard-step" id="step4" style="display: none;">
                <div class="flex items-center gap-3.5 mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-primary/15 text-primary-dark flex items-center justify-center font-bold text-2xl shrink-0">
                        💡
                    </div>
                    <div>
                        <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                            Apa bidang studi atau minat yang kamu minati?
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                            *jurusan atau bidang spesialisasi yang relevan untuk beasiswa
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    <input 
                        type="text" 
                        name="peminatan" 
                        id="input_peminatan" 
                        value="{{ old('peminatan', Auth::user()->peminatan) }}" 
                        placeholder="Contoh: Teknik Informatika, Ilmu Komputer, Bisnis..." 
                        required
                        class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base font-semibold focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50"
                    >
                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <span class="text-xs text-gray-400 font-medium block w-full mb-1">Pilihan bidang populer:</span>
                        @php
                            $majors = ['Teknik Informatika', 'Data Science & AI', 'Manajemen & Bisnis', 'Kedokteran & Kesehatan', 'Ilmu Komunikasi', 'Desain & Seni', 'Sains & Teknologi', 'Hukum'];
                        @endphp
                        @foreach($majors as $m)
                            <button type="button" onclick="setPeminatan('{{ $m }}')" class="text-xs px-3 py-1.5 rounded-xl bg-purple-50 hover:bg-purple-100 text-primary-dark font-medium transition-colors cursor-pointer">
                                + {{ $m }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- STEP 5: Prestasi yang Pernah Diraih -->
            <div class="wizard-step" id="step5" style="display: none;">
                <div class="flex items-center gap-3.5 mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-primary/15 text-primary-dark flex items-center justify-center font-bold text-2xl shrink-0">
                        🏆
                    </div>
                    <div>
                        <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                            Prestasi yang pernah kamu raih?
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                            *opsional - kejuaraan, olimpiade, sertifikat, atau penghargaan akademik/non-akademik
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    <textarea 
                        name="prestasi_diraih" 
                        id="input_prestasi_diraih" 
                        rows="4" 
                        placeholder="Tuliskan prestasi kamu, contoh: Juara 1 Lomba Web Design Tingkat Nasional 2025, Finalis Olimpiade Matematika, TOEFL Score 550..." 
                        class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50"
                    >{{ old('prestasi_diraih', Auth::user()->prestasi_diraih) }}</textarea>
                    <p class="text-xs text-gray-400">
                        💡 Tips: Prestasi yang detail akan meningkatkan akurasi rekomendasi beasiswa berbasis prestasi/talent.
                    </p>
                </div>
            </div>

            <!-- STEP 6: Pengalaman Organisasi & Review -->
            <div class="wizard-step" id="step6" style="display: none;">
                <div class="flex items-center gap-3.5 mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-primary/15 text-primary-dark flex items-center justify-center font-bold text-2xl shrink-0">
                        👥
                    </div>
                    <div>
                        <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                            Pengalaman organisasi atau kepanitiaan?
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                            *opsional - kegiatan ekstrakurikuler, relawan, komunitas, kepemimpinan
                        </p>
                    </div>
                </div>

                <div class="space-y-4">
                    <textarea 
                        name="pengalaman_organisasi" 
                        id="input_pengalaman_organisasi" 
                        rows="4" 
                        placeholder="Contoh: Ketua Divisi IT Himpunan Mahasiswa 2024, Anggota Relawan Mengajar Indonesia, Panitia Seminar Nasional..." 
                        class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 text-sm sm:text-base focus:outline-hidden focus:border-primary focus:ring-4 focus:ring-primary/15 transition-all bg-gray-50/50"
                    >{{ old('pengalaman_organisasi', Auth::user()->pengalaman_organisasi) }}</textarea>
                    
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 flex items-start gap-3">
                        <span class="text-lg shrink-0">✨</span>
                        <div class="text-xs text-emerald-800">
                            <span class="font-bold block mb-0.5">Siap Menemukan Beasiswa Terbaik!</span>
                            Anda dapat mengedit dan memperbarui profil kuesioner ini kapan saja melalui menu Profil Saya.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Buttons (Using standard project button component) -->
            <div class="mt-8 pt-6 border-t border-gray-100 flex items-center justify-between gap-4">
                <div>
                    <x-button 
                        type="button" 
                        id="btnPrev" 
                        onclick="prevStep()" 
                        variant="outline" 
                        size="md"
                        class="hidden font-semibold"
                    >
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        Sebelumnya
                    </x-button>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <x-button 
                        type="button" 
                        id="btnNext" 
                        onclick="nextStep()" 
                        variant="primary" 
                        size="md" 
                        class="font-bold shadow-sm"
                    >
                        Selanjutnya
                        <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </x-button>

                    <x-button 
                        type="submit" 
                        id="btnSubmit" 
                        variant="primary" 
                        size="md" 
                        class="hidden font-bold shadow-md"
                    >
                        Selesai & Lihat Rekomendasi
                        <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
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
    if (stepCounterText) stepCounterText.innerText = `Langkah ${currentStep} dari ${totalSteps}`;
    
    const stepPercentText = document.getElementById('stepPercentText');
    if (stepPercentText) stepPercentText.innerText = `${progressPercent}%`;

    // Toggle Navigation Buttons
    const btnPrev = document.getElementById('btnPrev');
    const btnNext = document.getElementById('btnNext');
    const btnSubmit = document.getElementById('btnSubmit');

    if (btnPrev) {
        if (currentStep === 1) {
            btnPrev.classList.add('hidden');
        } else {
            btnPrev.classList.remove('hidden');
        }
    }

    if (btnNext) {
        if (currentStep === totalSteps) {
            btnNext.classList.add('hidden');
        } else {
            btnNext.classList.remove('hidden');
        }
    }

    if (btnSubmit) {
        if (currentStep === totalSteps) {
            btnSubmit.classList.remove('hidden');
        } else {
            btnSubmit.classList.add('hidden');
        }
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function validateCurrentStep() {
    if (currentStep === 1) {
        const val = document.getElementById('input_tanggal_lahir').value;
        if (!val) {
            alert('Mohon pilih tanggal lahir Anda.');
            return false;
        }
    } else if (currentStep === 2) {
        const val = document.getElementById('input_pendidikan_terakhir').value;
        if (!val) {
            alert('Mohon pilih jenjang pendidikan Anda.');
            return false;
        }
    } else if (currentStep === 3) {
        const val = document.getElementById('input_asal_pendidikan').value.trim();
        if (!val) {
            alert('Mohon isi nama asal sekolah atau perguruan tinggi Anda.');
            return false;
        }
    } else if (currentStep === 4) {
        const val = document.getElementById('input_peminatan').value.trim();
        if (!val) {
            alert('Mohon isi bidang peminatan atau jurusan Anda.');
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

// Allow Enter key to proceed
document.addEventListener('keydown', function(e) {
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
