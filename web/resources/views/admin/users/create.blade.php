@extends('layouts.app')

@section('title', 'Tambah Akun Pengguna - Admin Bertsi')

@section('content')
    <div class="page-container-md">
        <x-page-header
            title="Tambah Akun Pengguna Baru"
            subtitle="Buat akun baru untuk siswa (pencari beasiswa) atau administrator sistem."
            backUrl="{{ route('admin.users.index') }}"
            backLabel="Kembali ke Daftar Akun"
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

            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-6">
                @csrf

                <input type="hidden" name="role" id="role_input" value="{{ old('role', 'siswa') }}">
                <input type="hidden" name="pendidikan_terakhir" value="SMA/SMK">

                <!-- Role Selector Cards -->
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-gray-700 mb-2.5">Pilih Tipe / Role Akun *</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div id="card_siswa" onclick="selectRole('siswa')" class="option-card-active">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-primary/15 text-primary-dark flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                    </svg>
                                </div>
                                <div>
                                    <span class="block text-sm font-bold text-gray-900">Siswa / User</span>
                                    <span class="block text-xs text-gray-500">Pencari beasiswa & rekomendasi AI</span>
                                </div>
                            </div>
                            <div id="check_siswa" class="option-radio-active">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        </div>

                        <div id="card_admin" onclick="selectRole('admin')" class="option-card">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-secondary/15 text-secondary-dark flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 text-secondary-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </div>
                                <div>
                                    <span class="block text-sm font-bold text-gray-900">Administrator</span>
                                    <span class="block text-xs text-gray-500">Akses penuh kelola data & sistem</span>
                                </div>
                            </div>
                            <div id="check_admin" class="option-radio">
                                <svg class="w-3 h-3 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fields for Admin Section -->
                <div id="section_admin" class="space-y-4 pt-2 hidden">
                    <div class="p-3 bg-purple-50 rounded-xl text-xs text-purple-800 font-medium border border-purple-100 flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Akun Administrator memiliki hak akses penuh ke dashboard dan manajemen data.</span>
                    </div>
                    <x-input label="Nama Lengkap Administrator *" name="nama" value="{{ old('nama') }}" placeholder="Contoh: Administrator Utama" />
                    <x-input label="Email Administrator *" name="email" type="email" value="{{ old('email') }}" placeholder="admin@beasiswa.id" />
                    <x-input label="Password *" name="password" type="password" placeholder="Minimal 6 karakter" />
                </div>

                <!-- Fields for Siswa / User Section -->
                <div id="section_siswa" class="space-y-5 pt-2">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input label="Nama Lengkap Siswa *" name="nama_lengkap" value="{{ old('nama_lengkap') }}" placeholder="Contoh: Budi Santoso" />
                        <x-input label="Email Siswa *" name="email" type="email" value="{{ old('email') }}" placeholder="budi@example.com" />
                        <x-input label="Password *" name="password" type="password" placeholder="Minimal 6 karakter" />
                        <x-input label="Nama Asal Sekolah (SMA/SMK/MA)" name="asal_pendidikan" value="{{ old('asal_pendidikan') }}" placeholder="Contoh: SMAN 1 Surabaya" />
                        <x-input label="Kota Asal Kelahiran / Domisili" name="kota_asal" value="{{ old('kota_asal') }}" placeholder="Contoh: Surabaya / Kediri" />
                        <x-input label="Kota Tujuan Kuliah" name="kota_tujuan_studi" value="{{ old('kota_tujuan_studi') }}" placeholder="Contoh: Bandung / Yogyakarta" />
                        <x-input label="Kampus Tujuan" name="kampus_tujuan" value="{{ old('kampus_tujuan') }}" placeholder="Contoh: ITB / UNAIR" />

                        <x-select label="Ada Keluarga di Kota Tujuan?" name="ada_keluarga_di_tujuan">
                            <option value="tidak" {{ old('ada_keluarga_di_tujuan', 'tidak') === 'tidak' ? 'selected' : '' }}>Tidak (Merantau Mandiri)</option>
                            <option value="ya" {{ old('ada_keluarga_di_tujuan') === 'ya' ? 'selected' : '' }}>Ya (Ada Keluarga)</option>
                        </x-select>

                        <x-select label="Kekurangan Ekonomi?" name="kekurangan_ekonomi">
                            <option value="tidak" {{ old('kekurangan_ekonomi', 'tidak') === 'tidak' ? 'selected' : '' }}>Tidak (Mampu / Mandiri)</option>
                            <option value="ya" {{ old('kekurangan_ekonomi') === 'ya' ? 'selected' : '' }}>Ya (Mengalami Kendala Ekonomi)</option>
                        </x-select>

                        <x-select label="Penyebab Kendala Ekonomi" name="penyebab_ekonomi">
                            <option value="tidak_ada" {{ old('penyebab_ekonomi', 'tidak_ada') === 'tidak_ada' ? 'selected' : '' }}>Tidak Ada / Umum</option>
                            <option value="kurang_mampu" {{ old('penyebab_ekonomi') === 'kurang_mampu' ? 'selected' : '' }}>Keluarga Kurang Mampu / Prasejahtera</option>
                            <option value="bencana_alam" {{ old('penyebab_ekonomi') === 'bencana_alam' ? 'selected' : '' }}>Terdampak Bencana Alam</option>
                        </x-select>

                        <div class="sm:col-span-2">
                            <x-input label="Bidang Peminatan / Jurusan" name="peminatan" value="{{ old('peminatan') }}" placeholder="Contoh: Teknik Informatika / Sains" />
                        </div>
                    </div>

                    <x-textarea label="Prestasi yang Pernah Diraih" name="prestasi_diraih" rows="2" placeholder="Contoh: Juara 1 Olimpiade Matematika Nasional...">{{ old('prestasi_diraih') }}</x-textarea>
                    <x-textarea label="Pengalaman Organisasi / Kepanitiaan" name="pengalaman_organisasi" rows="2" placeholder="Contoh: Ketua OSIS SMA, Anggota Relawan...">{{ old('pengalaman_organisasi') }}</x-textarea>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <x-button href="{{ route('admin.users.index') }}" variant="outline" size="md">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="primary" size="md" class="font-bold">
                        Buat Akun &rarr;
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>

    <script>
        function selectRole(selected) {
            document.getElementById('role_input').value = selected;
            const isAdmin = (selected === 'admin');

            const secSiswa = document.getElementById('section_siswa');
            const secAdmin = document.getElementById('section_admin');

            secAdmin.classList.toggle('hidden', !isAdmin);
            secSiswa.classList.toggle('hidden', isAdmin);

            secAdmin.querySelectorAll('input, select, textarea').forEach(el => el.disabled = !isAdmin);
            secSiswa.querySelectorAll('input, select, textarea').forEach(el => el.disabled = isAdmin);

            document.getElementById('card_admin').className = isAdmin ? 'option-card-active' : 'option-card';
            document.getElementById('card_siswa').className = !isAdmin ? 'option-card-active' : 'option-card';

            const checkAdmin = document.getElementById('check_admin');
            const checkSiswa = document.getElementById('check_siswa');
            checkAdmin.className = isAdmin ? 'option-radio-active' : 'option-radio';
            checkSiswa.className = !isAdmin ? 'option-radio-active' : 'option-radio';
            checkAdmin.querySelector('svg').classList.toggle('hidden', !isAdmin);
            checkSiswa.querySelector('svg').classList.toggle('hidden', isAdmin);
        }

        document.addEventListener('DOMContentLoaded', function() {
            selectRole(document.getElementById('role_input').value || 'siswa');
        });
    </script>
@endsection
