@extends('layouts.app')

@section('title', 'Lengkapi Profil - Bertsi')

@section('content')
<div class="max-w-3xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Header Banner with Mascot -->
        <div class="bg-gradient-to-r from-primary-subtle via-accent-subtle to-secondary-subtle border-b border-gray-100/80 p-6 sm:p-8 flex flex-col sm:flex-row items-center gap-6 text-center sm:text-left">
            <div class="shrink-0 flex items-center justify-center relative">
                <div class="absolute inset-0 bg-primary/20 rounded-full blur-lg transform scale-90"></div>
                <img 
                    src="{{ asset('images/mascot/Thinking.png') }}" 
                    alt="Maskot Mengisi Profil" 
                    class="relative z-10 h-16 sm:h-20 w-auto object-contain drop-shadow-sm select-none"
                >
            </div>
            <div>
                <x-badge variant="primary" size="sm" class="mb-2">
                    Kuisioner Profil
                </x-badge>
                <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                    Lengkapi Profil Akademik Anda
                </h1>
                <p class="mt-1 text-xs sm:text-sm text-gray-600 leading-relaxed max-w-xl">
                    Sistem cerdas Bertsi akan menggunakan informasi di bawah untuk mencocokkan beasiswa yang paling relevan dengan kualifikasi dan minat Anda.
                </p>
            </div>
        </div>
        
        <!-- Form Section -->
        <div class="p-6 sm:p-10">
            <form action="{{ route('questionnaire.store') }}" method="POST" class="space-y-6">
                @csrf
                
                @if ($errors->any())
                    <x-alert type="danger">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-input 
                        label="Tanggal Lahir" 
                        name="tanggal_lahir" 
                        type="date" 
                        :value="Auth::user()->tanggal_lahir" 
                        required 
                    />

                    <x-select 
                        label="Pendidikan Terakhir / Saat Ini" 
                        name="pendidikan_terakhir" 
                        placeholder="-- Pilih Jenjang Pendidikan --"
                        required
                    >
                        <option value="SMA/SMK" @selected(old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) === 'SMA/SMK')>SMA / SMK / Sederajat</option>
                        <option value="D3" @selected(old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) === 'D3')>D3 (Diploma)</option>
                        <option value="S1" @selected(old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) === 'S1')>S1 (Sarjana)</option>
                        <option value="S2" @selected(old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) === 'S2')>S2 (Magister)</option>
                    </x-select>
                </div>

                <x-input 
                    label="Asal Sekolah / Perguruan Tinggi" 
                    name="asal_pendidikan" 
                    placeholder="Contoh: Universitas Indonesia atau SMAN 1" 
                    :value="Auth::user()->asal_pendidikan" 
                    required 
                />

                <x-input 
                    label="Peminatan / Program Studi" 
                    name="peminatan" 
                    placeholder="Contoh: Teknik Informatika, Ilmu Komunikasi, Manajemen" 
                    :value="Auth::user()->peminatan" 
                    helper="Jurusan yang sedang Anda tempuh atau yang ingin Anda ambil dalam program beasiswa."
                    required 
                />

                <x-textarea 
                    label="Prestasi yang Pernah Diraih (Opsional)" 
                    name="prestasi_diraih" 
                    rows="3" 
                    placeholder="Sebutkan kejuaraan, olimpiade, sertifikasi, penghargaan akademik/non-akademik..."
                    :value="Auth::user()->prestasi_diraih" 
                    helper="Prestasi akan meningkatkan bobot kecocokan pada beasiswa berbasis prestasi."
                />

                <x-textarea 
                    label="Pengalaman Organisasi & Kegiatan Sosial (Opsional)" 
                    name="pengalaman_organisasi" 
                    rows="3" 
                    placeholder="Sebutkan nama organisasi, peran / posisi, kepanitiaan, atau program sukarelawan..."
                    :value="Auth::user()->pengalaman_organisasi" 
                    helper="Pengalaman kepemimpinan akan meningkatkan peluang pada beasiswa dengan kriteria leadership."
                />

                <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <p class="text-xs text-gray-500">
                        Pastikan data yang Anda isi sudah benar sebelum melanjutkan.
                    </p>
                    <x-button type="submit" variant="primary" size="lg" class="w-full sm:w-auto font-bold shadow-md">
                        Simpan & Lihat Rekomendasi &rarr;
                    </x-button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
