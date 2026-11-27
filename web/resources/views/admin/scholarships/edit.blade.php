@extends('layouts.app')

@section('title', 'Edit Beasiswa - Admin Bertsi')

@section('content')
    <div class="page-container-md">
        <x-page-header title="Edit Program Beasiswa"
            subtitle="Perbarui informasi beasiswa. Sistem akan otomatis meregenerasi representasi teks semantik untuk algoritma IndoBERT."
            backUrl="{{ $returnUrl ?? route('admin.scholarships.index') }}" backLabel="Kembali ke Daftar Beasiswa" />

        <x-card padding="lg" class="border-gray-200/90">
            <form action="{{ route('admin.scholarships.update', $beasiswa->idbeasiswa) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="return_url"
                    value="{{ old('return_url', $returnUrl ?? route('admin.scholarships.index')) }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div class="sm:col-span-2">
                        <x-input label="Nama Program Beasiswa" name="nama_beasiswa"
                            value="{{ old('nama_beasiswa', $beasiswa->nama_beasiswa) }}"
                            placeholder="Contoh: Beasiswa Unggulan Prestasi 2026" required />
                    </div>

                    <div>
                        <x-input label="Penyelenggara / Nama Kampus" name="penyelenggara_beasiswa"
                            value="{{ old('penyelenggara_beasiswa', $beasiswa->penyelenggara_beasiswa) }}"
                            placeholder="Contoh: Universitas Airlangga / Djarum Foundation" />
                    </div>

                    <div>
                        <x-select label="Kategori Beasiswa" name="kategori" required>
                            <option value="Beasiswa Prestasi" {{ strtolower(old('kategori', $beasiswa->kategori)) === 'beasiswa prestasi' ? 'selected' : '' }}>Beasiswa Prestasi</option>
                            <option value="Beasiswa Ekonomi" {{ strtolower(old('kategori', $beasiswa->kategori)) === 'beasiswa ekonomi' ? 'selected' : '' }}>Beasiswa Ekonomi</option>
                            <option value="Umum" {{ strtolower(old('kategori', $beasiswa->kategori)) === 'umum' ? 'selected' : '' }}>Umum / Campuran</option>
                        </x-select>
                    </div>

                    <div>
                        <x-input label="Batas Akhir Pendaftaran (Deadline)" name="deadline_pendaftaran" type="date"
                            value="{{ old('deadline_pendaftaran', $beasiswa->deadline_pendaftaran ? date('Y-m-d', strtotime($beasiswa->deadline_pendaftaran)) : '') }}" />
                    </div>

                    <div>
                        <x-select label="Status Aktif" name="status_aktif" required>
                            <option value="1" {{ old('status_aktif', (string) $beasiswa->status_aktif) === '1' ? 'selected' : '' }}>Aktif (Tampil & Direkomendasikan AI)</option>
                            <option value="0" {{ old('status_aktif', (string) $beasiswa->status_aktif) === '0' ? 'selected' : '' }}>Nonaktif (Arsip / Ditutup)</option>
                        </x-select>
                    </div>

                    <div class="sm:col-span-2">
                        <x-input label="Link Pendaftaran / Website Resmi" name="link_pendaftaran" type="url"
                            value="{{ old('link_pendaftaran', $beasiswa->link_pendaftaran) }}" placeholder="https://..." />
                    </div>

                    <div class="sm:col-span-2">
                        <x-input label="URL Poster / Gambar Banner (Opsional)" name="poster_url" type="url"
                            value="{{ old('poster_url', $beasiswa->poster_url) }}"
                            placeholder="https://images.unsplash.com/..." />
                    </div>

                    <div class="sm:col-span-2">
                        <x-textarea label="Deskripsi Program Beasiswa" name="deskripsi_beasiswa"
                            :value="old('deskripsi_beasiswa', $beasiswa->deskripsi_beasiswa)" rows="3"
                            placeholder="Jelaskan mengenai tujuan beasiswa, cakupan bantuan dana/fasilitas...">{{ old('deskripsi_beasiswa', $beasiswa->deskripsi_beasiswa) }}</x-textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <x-textarea label="Kriteria & Persyaratan Lengkap" name="kriteria_persyaratan"
                            :value="old('kriteria_persyaratan', $beasiswa->kriteria_persyaratan)" rows="4"
                            placeholder="Sebutkan syarat IPK, jurusan prioritas, berkas dokumen, prestasi yang disyaratkan..."
                            required>{{ old('kriteria_persyaratan', $beasiswa->kriteria_persyaratan) }}</x-textarea>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <x-button href="{{ $returnUrl ?? route('admin.scholarships.index') }}" variant="outline" size="md">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="primary" size="md" class="font-bold">
                        Simpan &rarr;
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection