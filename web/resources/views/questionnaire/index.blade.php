@extends('layouts.app')

@section('title', 'Lengkapi Profil - Bertsi')

@section('content')
<div class="max-w-3xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="bg-gradient-to-r from-primary/10 via-accent/20 to-primary/10 border-b border-gray-100 p-6 sm:p-8 flex flex-col sm:flex-row items-center gap-5 text-center sm:text-left">
            <div class="flex-shrink-0 flex items-center justify-center">
                <img src="{{ asset('images/mascot/Thinking.png') }}" alt="Maskot Mengisi Profil" class="h-14 sm:h-16 w-auto object-contain drop-shadow-sm select-none">
            </div>
            <div>
                <h2 class="text-2xl font-bold text-primary">Lengkapi Profil Anda</h2>
                <p class="mt-1 text-gray-600 text-sm md:text-base leading-relaxed">Bantu kami mencarikan beasiswa yang paling cocok untuk Anda dengan melengkapi kuisioner berikut.</p>
            </div>
        </div>
        
        <div class="p-8">
            <form action="{{ route('questionnaire.store') }}" method="POST" class="space-y-6">
                @csrf
                
                @if ($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg text-sm mb-6">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="tanggal_lahir" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Lahir</label>
                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" required class="appearance-none rounded-md block w-full px-3 py-2 border border-gray-300 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm" value="{{ old('tanggal_lahir', Auth::user()->tanggal_lahir) }}">
                    </div>
                    <div>
                        <label for="pendidikan_terakhir" class="block text-sm font-medium text-gray-700 mb-1">Pendidikan Terakhir/Saat Ini</label>
                        <select id="pendidikan_terakhir" name="pendidikan_terakhir" required class="rounded-md block w-full px-3 py-2 border border-gray-300 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm">
                            <option value="">-- Pilih Pendidikan --</option>
                            <option value="SMA/SMK" {{ old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) == 'SMA/SMK' ? 'selected' : '' }}>SMA/SMK/Sederajat</option>
                            <option value="D3" {{ old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) == 'D3' ? 'selected' : '' }}>D3 (Diploma)</option>
                            <option value="S1" {{ old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) == 'S1' ? 'selected' : '' }}>S1 (Sarjana)</option>
                            <option value="S2" {{ old('pendidikan_terakhir', Auth::user()->pendidikan_terakhir) == 'S2' ? 'selected' : '' }}>S2 (Magister)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="asal_pendidikan" class="block text-sm font-medium text-gray-700 mb-1">Asal Sekolah / Perguruan Tinggi</label>
                    <input type="text" id="asal_pendidikan" name="asal_pendidikan" required placeholder="Contoh: Universitas Indonesia" class="appearance-none rounded-md block w-full px-3 py-2 border border-gray-300 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm" value="{{ old('asal_pendidikan', Auth::user()->asal_pendidikan) }}">
                </div>

                <div>
                    <label for="peminatan" class="block text-sm font-medium text-gray-700 mb-1">Peminatan / Jurusan</label>
                    <input type="text" id="peminatan" name="peminatan" required placeholder="Contoh: Teknik Informatika" class="appearance-none rounded-md block w-full px-3 py-2 border border-gray-300 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm" value="{{ old('peminatan', Auth::user()->peminatan) }}">
                    <p class="mt-1 text-xs text-gray-500">Jurusan yang sedang Anda tempuh atau yang ingin Anda ambil.</p>
                </div>

                <div>
                    <label for="prestasi_diraih" class="block text-sm font-medium text-gray-700 mb-1">Prestasi yang Diraih (Opsional)</label>
                    <textarea id="prestasi_diraih" name="prestasi_diraih" rows="3" placeholder="Sebutkan prestasi akademik maupun non-akademik..." class="appearance-none rounded-md block w-full px-3 py-2 border border-gray-300 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm">{{ old('prestasi_diraih', Auth::user()->prestasi_diraih) }}</textarea>
                </div>

                <div>
                    <label for="pengalaman_organisasi" class="block text-sm font-medium text-gray-700 mb-1">Pengalaman Organisasi (Opsional)</label>
                    <textarea id="pengalaman_organisasi" name="pengalaman_organisasi" rows="3" placeholder="Sebutkan pengalaman organisasi atau kegiatan sosial..." class="appearance-none rounded-md block w-full px-3 py-2 border border-gray-300 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm">{{ old('pengalaman_organisasi', Auth::user()->pengalaman_organisasi) }}</textarea>
                </div>

                <div class="pt-4 border-t border-gray-100 flex justify-end">
                    <button type="submit" class="bg-primary text-white font-medium py-2 px-6 rounded-md hover:bg-opacity-90 transition-all shadow-sm focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                        Simpan & Lihat Rekomendasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
