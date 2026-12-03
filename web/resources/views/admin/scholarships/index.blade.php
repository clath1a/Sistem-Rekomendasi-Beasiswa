@extends('layouts.app')

@section('title', 'Manajemen Beasiswa - Admin Bertsi')

@section('content')
    <div class="page-container">
        <!-- Header -->
        <x-page-header
            title="Manajemen Data Beasiswa"
            subtitle="Kelola seluruh program beasiswa yang tersimpan dalam sistem."
        />

        <!-- Filter & Search Section -->
        <div class="surface-card mb-8 space-y-5">
            <form id="filterForm" action="{{ route('admin.scholarships.index') }}" method="GET" class="space-y-5">
                <input type="hidden" name="kategori" id="inputKategori" value="{{ request('kategori') }}">
                <input type="hidden" name="deadline" id="inputDeadline" value="{{ request('deadline') }}">

                <!-- Row 1: Penyelenggara Dropdown -->
                <div class="flex flex-col md:flex-row gap-3 items-stretch">
                    <div class="w-full md:w-72">
                        <select
                            name="penyelenggara"
                            onchange="document.getElementById('filterForm').submit()"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-primary/20 focus:border-primary bg-gray-50/50 cursor-pointer font-medium text-gray-700"
                        >
                            <option value="">Semua Penyelenggara / Kampus</option>
                            @foreach($organizers as $org)
                                <option value="{{ $org }}" {{ request('penyelenggara') === $org ? 'selected' : '' }}>
                                    {{ $org }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <x-button type="submit" variant="primary" size="md" class="whitespace-nowrap">
                        Cari Beasiswa
                    </x-button>
                </div>

                <!-- Row 2: Kategori Button Pills -->
                <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider shrink-0">Kategori:</span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" onclick="setKategori('')"
                            class="{{ !request('kategori') ? 'filter-pill-active' : 'filter-pill' }}">
                            Semua Kategori
                        </button>
                        @foreach($categories as $cat)
                            <button type="button" onclick="setKategori('{{ $cat }}')"
                                class="{{ request('kategori') === $cat ? 'filter-pill-active' : 'filter-pill' }}">
                                {{ $cat }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Row 3: Deadline Status Button Pills -->
                <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider shrink-0">Status Deadline:</span>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" onclick="setDeadline('')"
                                class="{{ !request('deadline') ? 'filter-pill-active' : 'filter-pill' }}">
                                Semua
                            </button>
                            <button type="button" onclick="setDeadline('open')"
                                class="{{ request('deadline') === 'open' ? 'filter-pill-active bg-emerald-700' : 'filter-pill' }}">
                                Masih Dibuka
                            </button>
                            <button type="button" onclick="setDeadline('upcoming')"
                                class="{{ request('deadline') === 'upcoming' ? 'filter-pill-active bg-amber-600' : 'filter-pill' }}">
                                Deadline Terdekat
                            </button>
                            <button type="button" onclick="setDeadline('closed')"
                                class="{{ request('deadline') === 'closed' ? 'filter-pill-active bg-rose-700' : 'filter-pill' }}">
                                Sudah Ditutup
                            </button>
                        </div>
                    </div>

                    @if(request('search') || request('kategori') || request('penyelenggara') || request('deadline'))
                        <a href="{{ route('admin.scholarships.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-rose-600 hover:text-rose-700 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Reset Semua Filter
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Table Card -->
        <div class="surface-card-flush shadow-xs">
            <div class="p-4 sm:px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white">
                <div class="flex items-center gap-3">
                    <h2 class="font-heading font-extrabold text-sm sm:text-base text-gray-900">
                        Daftar Program Beasiswa
                    </h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-primary/10 text-primary-dark">
                        {{ $scholarships->total() }} Total Beasiswa
                    </span>
                </div>

                <form action="{{ route('admin.scholarships.retrain-all') }}" method="POST"
                    data-confirm="Mulai proses sinkronisasi seluruh dataset beasiswa dari database ke CSV dan jalankan retraining model AI IndoBERT?"
                    data-confirm-title="Retrain Model AI"
                    data-confirm-type="info"
                    data-confirm-text="Ya, Mulai Retrain"
                    class="inline">
                    @csrf
                    <input type="hidden" name="return_url" value="{{ request()->fullUrl() }}">
                    <button
                        type="submit"
                        id="btnRetrainAll"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm shadow-xs transition-all active:scale-[0.98] cursor-pointer disabled:opacity-60 disabled:cursor-wait"
                        title="Sinkronkan seluruh beasiswa baru/edit ke CSV dan jalankan retraining model IndoBERT"
                    >
                        <svg id="retrainBtnIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span id="retrainBtnText">Retrain Model AI (Semua Dataset)</span>
                    </button>
                </form>
            </div>

            <!-- Penanda Status Retraining Background -->
            @php
                $rStatus = $retrainStatus['status'] ?? 'idle';
                if (session('retrain_started') && $rStatus === 'idle') {
                    $rStatus = 'running';
                }
            @endphp
            <div id="retrainStatusBanner" class="{{ $rStatus === 'idle' ? 'hidden' : '' }} px-4 sm:px-6 py-3 border-b border-gray-100 text-xs sm:text-sm">
                <div id="retrainStatusBox" class="flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl border {{ $rStatus === 'running' ? 'bg-amber-50/90 border-amber-200 text-amber-800' : ($rStatus === 'completed' ? 'bg-emerald-50/90 border-emerald-200 text-emerald-800' : 'bg-rose-50/90 border-rose-200 text-rose-800') }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg id="retrainStatusSpinner" class="w-4 h-4 shrink-0 {{ $rStatus === 'running' ? 'animate-spin text-amber-600' : 'hidden' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span id="retrainStatusText" class="font-semibold">
                            @if($rStatus === 'running')
                                {{ !empty($retrainStatus['message']) ? $retrainStatus['message'] : 'Pelatihan ulang model sedang berjalan di latar belakang...' }}
                                {{ !empty($retrainStatus['started_at']) ? '(Dimulai: ' . $retrainStatus['started_at'] . ')' : '' }}
                            @elseif($rStatus === 'completed')
                                Pelatihan ulang model selesai{{ !empty($retrainStatus['finished_at']) ? ' pada ' . $retrainStatus['finished_at'] : '' }}!
                                @if(isset($retrainStatus['val_accuracy']))
                                    (Akurasi: {{ $retrainStatus['val_accuracy'] }}%, F1-Score: {{ $retrainStatus['val_f1'] }}%)
                                @endif
                            @elseif($rStatus === 'failed')
                                Pelatihan ulang model gagal: {{ $retrainStatus['error'] ?? 'Terjadi kesalahan.' }}
                            @endif
                        </span>
                    </div>
                    <button type="button" id="btnDismissRetrainStatus"
                        class="{{ $rStatus === 'running' ? 'hidden' : '' }} p-1 rounded-lg hover:bg-black/5 transition-colors shrink-0 cursor-pointer"
                        title="Tutup notifikasi status">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto lg:overflow-x-visible">
                <table class="w-full table-fixed text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="table-head">
                            <th class="table-cell w-[4%] !px-2 text-center">No</th>
                            <th class="table-cell w-[17%] !px-3">Judul Beasiswa</th>
                            <th class="table-cell w-[13%] !px-3">Institusi / Kampus</th>
                            <th class="table-cell w-[19%] !px-3">Deskripsi</th>
                            <th class="table-cell w-[18%] !px-3">Kriteria / Syarat</th>
                            <th class="table-cell w-[10%] !px-2">Kategori</th>
                            <th class="table-cell w-[8%] !px-2">Status</th>
                            <th class="table-cell w-[11%] !px-2 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($scholarships as $index => $b)
                            <tr class="table-row">
                                <td class="table-cell !px-2 font-medium text-gray-500 text-center align-top">
                                    {{ $scholarships->firstItem() + $index }}
                                </td>
                                <td class="table-cell !px-3 align-top">
                                    <span class="font-extrabold text-gray-900 block leading-snug break-words" title="{{ $b->nama_beasiswa }}">
                                        {{ $b->nama_beasiswa }}
                                    </span>
                                    @if($b->link_pendaftaran)
                                        <a href="{{ $b->link_pendaftaran }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] text-primary hover:underline max-w-full truncate mt-0.5">
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                            <span class="truncate">Link Pendaftaran Resmi</span>
                                        </a>
                                    @endif
                                </td>
                                <td class="table-cell !px-3 align-top">
                                    <span class="font-bold text-gray-900 block break-words">
                                        {{ $b->penyelenggara_beasiswa ?? 'Umum' }}
                                    </span>
                                </td>
                                <td class="table-cell !px-3 align-top">
                                    @if(!empty($b->deskripsi_beasiswa))
                                        <p class="text-xs text-gray-600 line-clamp-2 leading-relaxed break-words" title="{{ $b->deskripsi_beasiswa }}">
                                            {{ \Illuminate\Support\Str::limit($b->deskripsi_beasiswa, 100) }}
                                        </p>
                                    @else
                                        <span class="text-gray-400 italic text-xs">Belum diisi</span>
                                    @endif
                                </td>
                                <td class="table-cell !px-3 align-top">
                                    @php
                                        $descTrim = trim((string) $b->deskripsi_beasiswa);
                                        $critTrim = trim((string) $b->kriteria_persyaratan);
                                        $isDuplicate = $descTrim !== '' && $critTrim === $descTrim;
                                    @endphp
                                    @if($isDuplicate)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200/80" title="{{ $b->kriteria_persyaratan }}">
                                            Sama dengan deskripsi
                                        </span>
                                    @elseif($critTrim !== '')
                                        <p class="text-xs text-gray-600 line-clamp-2 leading-relaxed break-words" title="{{ $b->kriteria_persyaratan }}">
                                            {{ \Illuminate\Support\Str::limit($b->kriteria_persyaratan, 100) }}
                                        </p>
                                    @else
                                        <span class="text-gray-400 italic text-xs">Belum diisi</span>
                                    @endif
                                </td>
                                <td class="table-cell !px-2 align-top">
                                    <x-category-badge :category="$b->kategori" size="sm" />
                                </td>
                                <td class="table-cell !px-2 align-top">
                                    <x-status-badge :active="(bool)$b->status_aktif" />
                                    @if($b->deadline_pendaftaran)
                                        <span class="block text-[10px] text-gray-500 mt-1">
                                            {{ date('d M Y', strtotime($b->deadline_pendaftaran)) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="table-cell !px-2 text-center align-top">
                                    <div class="inline-flex flex-wrap items-center justify-center gap-1">
                                        <a href="{{ route('admin.scholarships.edit', ['scholarship' => $b->idbeasiswa, 'return_url' => request()->fullUrl()]) }}" class="btn-edit-sm" title="Edit Beasiswa">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                            Edit
                                        </a>

                                        <form action="{{ route('admin.scholarships.destroy', $b->idbeasiswa) }}" method="POST"
                                            data-confirm="Apakah Anda yakin ingin menghapus beasiswa ini?"
                                            data-confirm-title="Hapus Beasiswa"
                                            data-confirm-type="danger"
                                            data-confirm-text="Ya, Hapus"
                                            class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="return_url" value="{{ request()->fullUrl() }}">
                                            <button type="submit" class="btn-delete-sm" title="Hapus Beasiswa">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-gray-500">
                                    <p class="text-sm font-medium">Tidak ditemukan data beasiswa yang sesuai dengan filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($scholarships->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $scholarships->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        function setKategori(value) {
            document.getElementById('inputKategori').value = value;
            document.getElementById('filterForm').submit();
        }

        function setDeadline(value) {
            document.getElementById('inputDeadline').value = value;
            document.getElementById('filterForm').submit();
        }

        (function () {
            const initialStatus = @json($rStatus);
            const statusUrl = @json(route('admin.scholarships.retrain-status'));
            const dismissUrl = @json(route('admin.scholarships.retrain-dismiss'));
            const csrfToken = @json(csrf_token());
            const banner = document.getElementById('retrainStatusBanner');
            const box = document.getElementById('retrainStatusBox');
            const spinner = document.getElementById('retrainStatusSpinner');
            const textEl = document.getElementById('retrainStatusText');
            const dismissBtn = document.getElementById('btnDismissRetrainStatus');
            const btn = document.getElementById('btnRetrainAll');
            const btnIcon = document.getElementById('retrainBtnIcon');
            const btnText = document.getElementById('retrainBtnText');

            function renderStatus(data) {
                const st = data?.status || 'idle';
                if (st === 'idle') {
                    banner?.classList.add('hidden');
                    if (btn) btn.disabled = false;
                    btnIcon?.classList.remove('animate-spin');
                    if (btnText) btnText.textContent = 'Retrain Model AI (Semua Dataset)';
                    return;
                }

                banner?.classList.remove('hidden');
                if (st === 'running') {
                    box.className = 'flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl border bg-amber-50/90 border-amber-200 text-amber-800';
                    spinner?.classList.remove('hidden');
                    dismissBtn?.classList.add('hidden');
                    const stageMsg = data.message || 'Pelatihan ulang model sedang berjalan di latar belakang...';
                    textEl.textContent = `${stageMsg}${data.started_at ? ' (Dimulai: ' + data.started_at + ')' : ''}`;
                    if (btn) btn.disabled = true;
                    btnIcon?.classList.add('animate-spin');
                    if (btnText) btnText.textContent = 'Sedang Melatih Model...';
                    setTimeout(pollStatus, 3000);
                } else if (st === 'completed') {
                    box.className = 'flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl border bg-emerald-50/90 border-emerald-200 text-emerald-800';
                    spinner?.classList.add('hidden');
                    dismissBtn?.classList.remove('hidden');
                    const metrics = data.val_accuracy != null ? ` (Akurasi: ${data.val_accuracy}%, F1-Score: ${data.val_f1}%)` : '';
                    textEl.textContent = `Pelatihan ulang model selesai${data.finished_at ? ' pada ' + data.finished_at : ''}!${metrics}`;
                    if (btn) btn.disabled = false;
                    btnIcon?.classList.remove('animate-spin');
                    if (btnText) btnText.textContent = 'Retrain Model AI (Semua Dataset)';
                } else if (st === 'failed') {
                    box.className = 'flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl border bg-rose-50/90 border-rose-200 text-rose-800';
                    spinner?.classList.add('hidden');
                    dismissBtn?.classList.remove('hidden');
                    textEl.textContent = `Pelatihan ulang model gagal: ${data.error || 'Terjadi kesalahan.'}`;
                    if (btn) btn.disabled = false;
                    btnIcon?.classList.remove('animate-spin');
                    if (btnText) btnText.textContent = 'Retrain Model AI (Semua Dataset)';
                }
            }

            async function pollStatus() {
                try {
                    const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                    if (res.ok) {
                        const data = await res.json();
                        renderStatus(data);
                        return;
                    }
                } catch (e) {}
                setTimeout(pollStatus, 3000);
            }

            dismissBtn?.addEventListener('click', async () => {
                banner?.classList.add('hidden');
                try {
                    await fetch(dismissUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                    });
                } catch (e) {}
            });

            if (initialStatus === 'running') {
                if (btn) btn.disabled = true;
                btnIcon?.classList.add('animate-spin');
                if (btnText) btnText.textContent = 'Sedang Melatih Model...';
                setTimeout(pollStatus, 2000);
            }
        })();
    </script>
@endsection
