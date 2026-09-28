@extends('layouts.app')

@section('title', 'Edit Beasiswa - Admin Bertsi')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <div class="flex items-center gap-2 mb-1">
            <a href="{{ route('admin.scholarships.index') }}" class="text-xs font-semibold text-gray-500 hover:text-primary">&larr; Kembali ke Daftar Beasiswa</a>
        </div>
        <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
            Edit Program Beasiswa
        </h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">
            Perbarui informasi beasiswa. Sistem akan otomatis meregenerasi representasi teks semantik untuk algoritma IndoBERT.
        </p>
    </div>

    <x-card padding="lg" class="border-gray-100 shadow-xs">
        @if ($errors->any())
            <x-alert type="danger" class="mb-6">
                <ul class="list-disc pl-4 space-y-1 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form action="{{ route('admin.scholarships.update', $beasiswa->idbeasiswa) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="sm:col-span-2">
                    <x-input 
                        label="Nama Program Beasiswa *" 
                        name="nama_beasiswa" 
                        value="{{ old('nama_beasiswa', $beasiswa->nama_beasiswa) }}" 
                        placeholder="Contoh: Beasiswa Unggulan Prestasi 2026" 
                        required 
                    />
                </div>

                <div>
                    <x-input 
                        label="Penyelenggara / Nama Kampus" 
                        name="penyelenggara_beasiswa" 
                        value="{{ old('penyelenggara_beasiswa', $beasiswa->penyelenggara_beasiswa) }}" 
                        placeholder="Contoh: Universitas Airlangga / Djarum Foundation" 
                    />
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5">Kategori Beasiswa *</label>
                    <select name="kategori" required class="w-full px-4 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white">
                        <option value="Beasiswa Prestasi" {{ old('kategori', $beasiswa->kategori) == 'Beasiswa Prestasi' ? 'selected' : '' }}>Beasiswa Prestasi</option>
                        <option value="Beasiswa Ekonomi" {{ old('kategori', $beasiswa->kategori) == 'Beasiswa Ekonomi' ? 'selected' : '' }}>Beasiswa Ekonomi</option>
                        <option value="Umum" {{ old('kategori', $beasiswa->kategori) == 'Umum' ? 'selected' : '' }}>Umum / Campuran</option>
                    </select>
                </div>

                <div>
                    <x-input 
                        label="Batas Akhir Pendaftaran (Deadline)" 
                        name="deadline_pendaftaran" 
                        type="date" 
                        value="{{ old('deadline_pendaftaran', $beasiswa->deadline_pendaftaran ? date('Y-m-d', strtotime($beasiswa->deadline_pendaftaran)) : '') }}" 
                    />
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5">Status Aktif *</label>
                    <select name="status_aktif" required class="w-full px-4 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white">
                        <option value="1" {{ old('status_aktif', (string)$beasiswa->status_aktif) === '1' ? 'selected' : '' }}>Aktif (Tampil & Direkomendasikan AI)</option>
                        <option value="0" {{ old('status_aktif', (string)$beasiswa->status_aktif) === '0' ? 'selected' : '' }}>Nonaktif (Arsip / Ditutup)</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <x-input 
                        label="Link Pendaftaran / Website Resmi" 
                        name="link_pendaftaran" 
                        type="url" 
                        value="{{ old('link_pendaftaran', $beasiswa->link_pendaftaran) }}" 
                        placeholder="https://..." 
                    />
                </div>

                <div class="sm:col-span-2">
                    <x-input 
                        label="URL Poster / Gambar Banner (Opsional)" 
                        name="poster_url" 
                        type="url" 
                        value="{{ old('poster_url', $beasiswa->poster_url) }}" 
                        placeholder="https://images.unsplash.com/..." 
                    />
                </div>

                <div class="sm:col-span-2">
                    <x-textarea 
                        label="Deskripsi Program Beasiswa" 
                        name="deskripsi_beasiswa" 
                        rows="3" 
                        placeholder="Jelaskan mengenai tujuan beasiswa, cakupan bantuan dana/fasilitas..."
                    >{{ old('deskripsi_beasiswa', $beasiswa->deskripsi_beasiswa) }}</x-textarea>
                </div>

                <div class="sm:col-span-2">
                    <x-textarea 
                        label="Kriteria & Persyaratan Lengkap *" 
                        name="kriteria_persyaratan" 
                        rows="4" 
                        placeholder="Sebutkan syarat IPK, jurusan prioritas, berkas dokumen, prestasi yang disyaratkan..."
                        required
                    >{{ old('kriteria_persyaratan', $beasiswa->kriteria_persyaratan) }}</x-textarea>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.scholarships.index') }}" class="px-5 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-semibold text-xs sm:text-sm hover:bg-gray-200 transition-colors">
                    Batal
                </a>
                <x-button type="submit" variant="primary" size="md" class="font-bold">
                    Perbarui Beasiswa &rarr;
                </x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
