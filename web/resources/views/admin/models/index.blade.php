@extends('layouts.app')

@section('title', 'Manajemen Model AI Rekomendasi - Admin Bertsi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    
    <!-- Header Section (Pure text, no icon tile, strong branding) -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <span class="text-xs font-bold tracking-wider uppercase text-primary">Mesin Rekomendasi Bertsi</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                Manajemen Model AI
            </h1>
            <p class="text-sm text-slate-600 mt-1 max-w-2xl">
                Kelola arsitektur model IndoBERT, pilih model aktif yang digunakan untuk menghitung skor rekomendasi siswa, dan tambahkan model baru ke direktori sistem.
            </p>
        </div>

        <!-- Quick Actions Toolbar -->
        <div class="flex items-center gap-3">
            <form action="{{ route('admin.models.scan') }}" method="POST" class="inline">
                @csrf
                <x-button type="submit" variant="outline" size="sm" class="font-semibold text-slate-700 hover:text-primary">
                    Pindai Folder recsys/models
                </x-button>
            </form>
            <x-button type="button" variant="primary" size="sm" class="font-bold" onclick="openUploadModal()">
                Tambah Model Baru
            </x-button>
        </div>
    </div>

    @if(!$recsysStatus['online'])
        <!-- Alert Status RecSys Server Offline -->
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <p class="font-bold">Layanan Python RecSys API (Port 8001) Belum Aktif</p>
                <p class="text-xs text-amber-700 mt-0.5">
                    Model aktif tetap dapat diatur di database, namun inferensi real-time membutuhkan FastAPI berjalan: <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">python recsys/main.py</code>.
                </p>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-amber-200 text-amber-900">
                Mode Fallback Aktif
            </span>
        </div>
    @endif

    <!-- Models List Section -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">
                    Daftar Model Rekomendasi Tersedia
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Model hasil fine-tuning atau evaluasi yang tersimpan di server lokal Bertsi
                </p>
            </div>
            <div class="text-xs text-slate-500 font-medium">
                Penyimpanan: <span class="font-mono text-slate-700 bg-slate-100 px-2 py-1 rounded">recsys/models/</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-600">
                        <th class="py-3.5 px-6">Informasi Model</th>
                        <th class="py-3.5 px-6">Folder Path</th>
                        <th class="py-3.5 px-6">Ukuran</th>
                        <th class="py-3.5 px-6">Status File</th>
                        <th class="py-3.5 px-6">Status Aktif</th>
                        <th class="py-3.5 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($models as $model)
                        <tr class="hover:bg-slate-50/75 transition-colors {{ $model->is_active ? 'bg-primary/5' : '' }}">
                            <td class="py-4 px-6">
                                <div class="font-bold text-slate-900">{{ $model->name }}</div>
                                <div class="text-xs text-slate-500 line-clamp-1 mt-0.5">{{ $model->description }}</div>
                            </td>
                            <td class="py-4 px-6">
                                <code class="font-mono text-xs text-slate-700 bg-slate-100 px-2 py-0.5 rounded">
                                    {{ $model->folder_name }}
                                </code>
                            </td>
                            <td class="py-4 px-6 text-slate-600 font-medium text-xs">
                                {{ $model->size_mb ? $model->size_mb . ' MB' : '-' }}
                            </td>
                            <td class="py-4 px-6">
                                @if($model->is_valid)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800">
                                        Lengkap (Valid)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-rose-100 text-rose-800" title="File config.json atau bobot model tidak ditemukan">
                                        Tidak Lengkap
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6">
                                @if($model->is_active)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-primary text-white">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                        Standby
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if(!$model->is_active)
                                        <form action="{{ route('admin.models.switch', $model->id) }}" method="POST" class="inline" onsubmit="return confirm('Ganti model aktif ke {{ $model->name }}?');">
                                            @csrf
                                            <x-button type="submit" variant="primary" size="sm" class="font-bold text-xs">
                                                Jadikan Aktif
                                            </x-button>
                                        </form>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-primary-dark bg-primary/10 rounded-lg">
                                            Sedang Digunakan
                                        </span>
                                    @endif

                                    <button 
                                        type="button" 
                                        onclick="openEditModal({{ json_encode([
                                            'id' => $model->id,
                                            'name' => $model->name,
                                            'folder_name' => $model->folder_name,
                                            'version' => $model->version,
                                            'description' => $model->description,
                                            'size_mb' => $model->size_mb,
                                            'is_active' => (bool)$model->is_active,
                                        ]) }})"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 transition-colors text-xs font-bold" 
                                        title="Edit & Up Ulang Model"
                                    >
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        Edit
                                    </button>

                                    @if(!$model->is_active)
                                        <form action="{{ route('admin.models.destroy', $model->id) }}" method="POST" onsubmit="return confirm('Hapus model \'{{ $model->name }}\' beserta foldernya di recsys/models?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition-colors cursor-pointer" title="Hapus Model">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500 text-sm">
                                Belum ada model yang terdaftar. Klik tombol <strong>Pindai Folder</strong> untuk mendeteksi model di recsys/models.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal: Uji Inferensi Model (Testing Live Inference) -->
<div id="testInferenceModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm overflow-y-auto p-4 sm:p-6" onclick="if(event.target === this) closeTestModal()">
    <div class="min-h-full flex items-center justify-center py-6">
        <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col border border-slate-200 shadow-2xl relative" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between p-6 pb-4 border-b border-slate-200 shrink-0">
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900">Uji Coba Inferensi Model AI</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Ukur latency dan verifikasi embedding 768-D model aktif</p>
                </div>
                <button type="button" onclick="closeTestModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center text-lg font-bold transition-colors">&times;</button>
            </div>

            <div class="p-6 overflow-y-auto space-y-4 grow">
                <p class="text-xs text-slate-600 leading-relaxed">
                    Kirimkan teks profil uji coba untuk mengukur waktu inferensi (latency) dan memeriksa ekstraksi vektor representasi 768-D pada model yang sedang aktif di memori.
                </p>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Teks Profil Uji Coba</label>
                    <textarea id="testInputText" rows="3" class="w-full text-xs p-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary focus:border-transparent outline-none">Mahasiswa berprestasi bidang teknologi informasi, meraih juara olimpiade sains dan aktif organisasi riset data.</textarea>
                </div>

                <!-- Result Box -->
                <div id="testResultBox" class="hidden mt-4 p-4 bg-slate-900 text-slate-100 rounded-xl text-xs font-mono space-y-2">
                    <div class="flex justify-between text-slate-400 border-b border-slate-800 pb-1">
                        <span>Model: <strong id="resModelName" class="text-white">-</strong></span>
                        <span>Latency: <strong id="resLatency" class="text-emerald-400">-</strong></span>
                    </div>
                    <div class="text-slate-300">
                        Dimensi: <span id="resDim" class="text-primary-light">768-D</span> | L2 Norm: <span id="resNorm" class="text-slate-100">1.0</span>
                    </div>
                    <div>
                        <p class="text-slate-400 text-[10px]">Preview Nilai Vektor (5 Token Awal):</p>
                        <div id="resVectorValues" class="text-emerald-300 text-[11px] truncate mt-0.5">[]</div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 p-4 sm:px-6 bg-slate-50 border-t border-slate-200 rounded-b-2xl shrink-0">
                <x-button type="button" variant="outline" size="sm" onclick="closeTestModal()">
                    Tutup
                </x-button>
                <x-button type="button" variant="primary" size="sm" id="btnRunTest" onclick="runInferenceTest()">
                    Jalankan Pengujian
                </x-button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Upload Model Baru -->
<div id="uploadModelModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm overflow-y-auto p-4 sm:p-6" onclick="if(event.target === this) closeUploadModal()">
    <div class="min-h-full flex items-center justify-center py-6">
        <div class="bg-white rounded-2xl max-w-xl w-full max-h-[90vh] flex flex-col border border-slate-200 shadow-2xl relative" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between p-6 pb-4 border-b border-slate-200 shrink-0">
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900">Input / Tambah Model Baru</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Daftarkan model baru ke direktori recsys/models</p>
                </div>
                <button type="button" onclick="closeUploadModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center text-lg font-bold transition-colors">&times;</button>
            </div>

            <form action="{{ route('admin.models.upload') }}" method="POST" enctype="multipart/form-data" class="flex flex-col grow overflow-hidden">
                @csrf
                <div class="p-6 overflow-y-auto space-y-4 grow">
                    <!-- Tips Info Box -->
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 text-xs text-slate-700 space-y-2">
                        <p class="font-bold text-slate-900">Petunjuk Input Model AI:</p>
                        <p class="leading-relaxed">
                            <strong>Opsi 1 — Salin Folder Langsung (Rekomendasi bobot besar):</strong> Letakkan folder hasil pelatihan Anda ke dalam direktori <code class="font-mono bg-white px-1.5 py-0.5 rounded border border-slate-200 text-slate-900">recsys/models/&lt;nama_folder&gt;</code>, lalu gunakan tombol <strong>"Pindai Folder"</strong> di halaman utama.
                        </p>
                        <p class="leading-relaxed">
                            <strong>Opsi 2 — Upload Arsip (.ZIP):</strong> Unggah file arsip ZIP berisi file model (<code class="font-mono">config.json</code>, <code class="font-mono">model.safetensors</code> atau file bobot PyTorch, serta file tokenizer).
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Tampilan Model *</label>
                        <input type="text" name="name" required placeholder="Contoh: IndoBERT v2 Beasiswa Khusus Sains" class="w-full text-xs p-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Folder (recsys/models/...) *</label>
                        <input type="text" name="folder_name" required pattern="^[a-zA-Z0-9_\-]+$" placeholder="Contoh: indobert_sains_v2" class="w-full text-xs p-2.5 border border-slate-200 rounded-xl font-mono focus:ring-2 focus:ring-primary outline-none">
                        <span class="text-[11px] text-slate-500 mt-1 block">Gunakan huruf, angka, underscore (_), atau strip (-).</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Versi</label>
                            <input type="text" name="version" placeholder="1.0" class="w-full text-xs p-2.5 border border-slate-200 rounded-xl outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">File Arsip Model (.ZIP) *</label>
                            <input type="file" name="model_file" required accept=".zip" class="w-full text-xs p-1.5 border border-slate-200 rounded-xl outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Singkat</label>
                        <textarea name="description" rows="3" placeholder="Catatan arsitektur, parameter, atau metodologi pelatihan model..." class="w-full text-xs p-2.5 border border-slate-200 rounded-xl outline-none"></textarea>
                    </div>
                </div>

                <!-- Footer Action Buttons (pinned at bottom) -->
                <div class="flex items-center justify-end gap-2.5 p-4 sm:px-6 bg-slate-50 border-t border-slate-200 rounded-b-2xl shrink-0">
                    <x-button type="button" variant="outline" size="sm" onclick="closeUploadModal()">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="primary" size="sm" class="font-bold">
                        Ekstrak & Simpan Model
                    </x-button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit & Up Ulang Model -->
<div id="editModelModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm overflow-y-auto p-4 sm:p-6" onclick="if(event.target === this) closeEditModal()">
    <div class="min-h-full flex items-center justify-center py-6">
        <div class="bg-white rounded-2xl max-w-xl w-full max-h-[90vh] flex flex-col border border-slate-200 shadow-2xl relative" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between p-6 pb-4 border-b border-slate-200 shrink-0">
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900">Edit & Up Ulang Model AI</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Ubah nama, versi, deskripsi, atau unggah ulang file bobot model (.zip)</p>
                </div>
                <button type="button" onclick="closeEditModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center text-lg font-bold transition-colors">&times;</button>
            </div>

            <form id="editModelForm" method="POST" enctype="multipart/form-data" class="flex flex-col grow overflow-hidden">
                @csrf
                @method('PUT')
                <div class="p-6 overflow-y-auto space-y-4 grow">
                    <!-- Alert Notice jika model sedang aktif -->
                    <div id="editActiveBadgeNotice" class="hidden bg-primary/10 border border-primary/20 text-primary-dark p-3 rounded-xl text-xs items-center gap-2">
                        <svg class="w-4 h-4 shrink-0 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Model ini sedang <strong>Aktif</strong>. Perubahan nama folder atau up ulang file bobot akan otomatis langsung dimuat ulang ke memori RecSys.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Tampilan Model *</label>
                        <input type="text" id="editName" name="name" required placeholder="Contoh: IndoBERT v2 Beasiswa Khusus Sains" class="w-full text-xs p-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Folder (recsys/models/...) *</label>
                        <input type="text" id="editFolderName" name="folder_name" required pattern="^[a-zA-Z0-9_\-]+$" placeholder="Contoh: indobert_sains_v2" class="w-full text-xs p-2.5 border border-slate-200 rounded-xl font-mono focus:ring-2 focus:ring-primary outline-none">
                        <span class="text-[11px] text-slate-500 mt-1 block">Jika nama folder diubah, folder di sistem recsys/models akan otomatis di-rename.</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Versi Model</label>
                            <input type="text" id="editVersion" name="version" placeholder="1.0" class="w-full text-xs p-2.5 border border-slate-200 rounded-xl outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Up Ulang File (.ZIP)
                                <span class="text-slate-400 font-normal">(Opsional)</span>
                            </label>
                            <input type="file" name="model_file" accept=".zip" class="w-full text-xs p-1.5 border border-slate-200 rounded-xl outline-none">
                        </div>
                    </div>
                    <div class="text-[11px] text-slate-600 bg-slate-50 p-2.5 rounded-lg border border-slate-200 space-y-1">
                        <p class="font-bold text-slate-800">Petunjuk Up Ulang Bobot:</p>
                        <p>Kosongkan input file .ZIP jika hanya ingin rename nama/deskripsi. Unggah file .ZIP baru jika ingin menimpa bobot model lama dengan hasil training baru.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Singkat</label>
                        <textarea id="editDescription" name="description" rows="3" placeholder="Catatan arsitektur, parameter, atau metodologi pelatihan model..." class="w-full text-xs p-2.5 border border-slate-200 rounded-xl outline-none"></textarea>
                    </div>
                </div>

                <!-- Footer Action Buttons (pinned at bottom) -->
                <div class="flex items-center justify-end gap-2.5 p-4 sm:px-6 bg-slate-50 border-t border-slate-200 rounded-b-2xl shrink-0">
                    <x-button type="button" variant="outline" size="sm" onclick="closeEditModal()">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="primary" size="sm" class="font-bold">
                        Simpan
                    </x-button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function testActiveModel() {
    const modal = document.getElementById('testInferenceModal');
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    document.getElementById('testResultBox').classList.add('hidden');
}

function closeTestModal() {
    const modal = document.getElementById('testInferenceModal');
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

function openUploadModal() {
    const modal = document.getElementById('uploadModelModal');
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeUploadModal() {
    const modal = document.getElementById('uploadModelModal');
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

function openEditModal(model) {
    const modal = document.getElementById('editModelModal');
    const form = document.getElementById('editModelForm');
    form.action = "{{ url('admin/models') }}/" + model.id;

    document.getElementById('editName').value = model.name || '';
    document.getElementById('editFolderName').value = model.folder_name || '';
    document.getElementById('editVersion').value = model.version || '';
    document.getElementById('editDescription').value = model.description || '';

    const activeNotice = document.getElementById('editActiveBadgeNotice');
    if (model.is_active) {
        activeNotice.classList.remove('hidden');
        activeNotice.classList.add('flex');
    } else {
        activeNotice.classList.add('hidden');
        activeNotice.classList.remove('flex');
    }

    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeEditModal() {
    const modal = document.getElementById('editModelModal');
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

// Support Escape key to close modals
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeTestModal();
        closeUploadModal();
        closeEditModal();
    }
});

function runInferenceTest() {
    const text = document.getElementById('testInputText').value;
    const btn = document.getElementById('btnRunTest');
    const resultBox = document.getElementById('testResultBox');

    btn.disabled = true;
    btn.textContent = 'Memproses...';

    fetch("{{ route('admin.models.test') }}", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": "{{ csrf_token() }}"
        },
        body: JSON.stringify({ text: text })
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.textContent = 'Jalankan Pengujian';
        
        if (data.success && data.data) {
            resultBox.classList.remove('hidden');
            document.getElementById('resModelName').textContent = data.data.model_name || 'Active';
            document.getElementById('resLatency').textContent = data.data.latency_ms + ' ms';
            document.getElementById('resDim').textContent = data.data.vector_dimension + '-D';
            document.getElementById('resNorm').textContent = data.data.vector_norm.toFixed(4);
            document.getElementById('resVectorValues').textContent = JSON.stringify(data.data.sample_values);
        } else {
            alert('Pengujian gagal: ' + (data.message || 'Layanan RecSys tidak merespon'));
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.textContent = 'Jalankan Pengujian';
        alert('Terjadi kesalahan koneksi ke server.');
    });
}
</script>
@endsection
