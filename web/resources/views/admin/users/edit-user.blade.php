@extends('layouts.app')

@section('title', 'Edit Akun Siswa - Admin Bertsi')

@section('content')
    <div class="page-container-md">
        <x-page-header
            title="Edit Profil Siswa"
            subtitle="Perbarui identitas, kredensial, dan data kuesioner siswa: {{ $account->nama_lengkap }}."
            backUrl="{{ route('admin.users.index', ['role' => 'siswa']) }}"
            backLabel="Kembali ke Daftar Akun Siswa"
        />

        <x-card padding="lg" class="border-gray-200/90">
            @if ($errors->any())
                <x-alert type="danger" class="mb-6">
                    <ul class="list-disc pl-4 space-y-1 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <form action="{{ route('admin.users.update-student', $account->idusers) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <input type="hidden" name="pendidikan_terakhir" value="{{ old('pendidikan_terakhir', $account->pendidikan_terakhir ?? 'SMA/SMK') }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-input label="Nama Lengkap Siswa *" name="nama_lengkap" value="{{ old('nama_lengkap', $account->nama_lengkap) }}" required />
                    <x-input label="Email Siswa *" name="email" type="email" value="{{ old('email', $account->email) }}" required />
                    <x-input label="Password Baru (Kosongkan jika tidak diubah)" name="password" type="password" placeholder="Minimal 6 karakter" />
                    <x-input label="Nama Asal Sekolah (SMA/SMK/MA)" name="asal_pendidikan" value="{{ old('asal_pendidikan', $account->asal_pendidikan) }}" />
                    <x-input label="Kota / Asal Kelahiran" name="kota_asal" value="{{ old('kota_asal', $account->kota_asal) }}" placeholder="Contoh: Surabaya / Malang" />
                    <x-input label="Kota Tujuan Studi Lanjut" name="kota_tujuan_studi" value="{{ old('kota_tujuan_studi', $account->kota_tujuan_studi) }}" placeholder="Contoh: Bandung / Yogyakarta" />
                    <x-input label="Kampus / Perguruan Tinggi Tujuan" name="kampus_tujuan" value="{{ old('kampus_tujuan', $account->kampus_tujuan) }}" placeholder="Contoh: ITB / UNAIR" />

                    <x-select label="Ada Keluarga di Kota Tujuan?" name="ada_keluarga_di_tujuan">
                        <option value="tidak" {{ old('ada_keluarga_di_tujuan', $account->ada_keluarga_di_tujuan) === 'tidak' ? 'selected' : '' }}>Tidak (Merantau Mandiri)</option>
                        <option value="ya" {{ old('ada_keluarga_di_tujuan', $account->ada_keluarga_di_tujuan) === 'ya' ? 'selected' : '' }}>Ya (Ada Keluarga)</option>
                    </x-select>

                    <x-select label="Kekurangan Ekonomi?" name="kekurangan_ekonomi">
                        <option value="tidak" {{ old('kekurangan_ekonomi', $account->kekurangan_ekonomi) === 'tidak' ? 'selected' : '' }}>Tidak (Mampu / Mandiri)</option>
                        <option value="ya" {{ old('kekurangan_ekonomi', $account->kekurangan_ekonomi) === 'ya' ? 'selected' : '' }}>Ya (Mengalami Kendala Ekonomi)</option>
                    </x-select>

                    <x-select label="Penyebab Kendala Ekonomi" name="penyebab_ekonomi">
                        <option value="tidak_ada" {{ old('penyebab_ekonomi', $account->penyebab_ekonomi) === 'tidak_ada' ? 'selected' : '' }}>Tidak Ada / Umum</option>
                        <option value="kurang_mampu" {{ old('penyebab_ekonomi', $account->penyebab_ekonomi) === 'kurang_mampu' ? 'selected' : '' }}>Keluarga Kurang Mampu / Prasejahtera</option>
                        <option value="bencana_alam" {{ old('penyebab_ekonomi', $account->penyebab_ekonomi) === 'bencana_alam' ? 'selected' : '' }}>Terdampak Bencana Alam</option>
                    </x-select>

                    <div class="sm:col-span-2">
                        <x-input label="Bidang Peminatan / Jurusan" name="peminatan" value="{{ old('peminatan', $account->peminatan) }}" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-textarea label="Prestasi yang Pernah Diraih" name="prestasi_diraih" rows="3">{{ old('prestasi_diraih', $account->prestasi_diraih) }}</x-textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <x-textarea label="Pengalaman Organisasi / Kepanitiaan" name="pengalaman_organisasi" rows="3">{{ old('pengalaman_organisasi', $account->pengalaman_organisasi) }}</x-textarea>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <x-button href="{{ route('admin.users.index', ['role' => 'siswa']) }}" variant="outline" size="md">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="primary" size="md" class="font-bold">
                        Perbarui Akun Siswa &rarr;
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
