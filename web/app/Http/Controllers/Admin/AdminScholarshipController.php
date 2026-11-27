<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Beasiswa;
use App\Models\Rekomendasi;
use App\Services\RetrainService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AdminScholarshipController extends Controller
{
    protected RetrainService $retrainService;

    public function __construct(RetrainService $retrainService)
    {
        $this->retrainService = $retrainService;
    }

    /**
     * Tampilkan daftar beasiswa dengan fitur pencarian & paginasi
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $kategori = $request->input('kategori');
        $penyelenggara = $request->input('penyelenggara');
        $deadline = $request->input('deadline'); // 'open', 'closed', 'upcoming'

        $query = Beasiswa::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_beasiswa', 'like', "%{$search}%")
                    ->orWhere('penyelenggara_beasiswa', 'like', "%{$search}%")
                    ->orWhere('deskripsi_beasiswa', 'like', "%{$search}%")
                    ->orWhere('kriteria_persyaratan', 'like', "%{$search}%");
            });
        }

        if ($kategori) {
            $query->where('kategori', $kategori);
        }

        if ($penyelenggara) {
            $query->where('penyelenggara_beasiswa', 'like', "%{$penyelenggara}%");
        }

        $today = date('Y-m-d');
        if ($deadline === 'open') {
            $query->where(function ($q) use ($today) {
                $q->whereNull('deadline_pendaftaran')
                    ->orWhere('deadline_pendaftaran', '>=', $today);
            });
        } elseif ($deadline === 'closed') {
            $query->whereNotNull('deadline_pendaftaran')
                ->where('deadline_pendaftaran', '<', $today);
        } elseif ($deadline === 'upcoming') {
            $query->whereNotNull('deadline_pendaftaran')
                ->where('deadline_pendaftaran', '>=', $today)
                ->orderBy('deadline_pendaftaran', 'asc');
        }

        if ($deadline !== 'upcoming') {
            $query->orderBy('idbeasiswa', 'desc');
        }
        $scholarships = $query->paginate(15)->withQueryString();
        $categories = Beasiswa::select('kategori')->whereNotNull('kategori')->distinct()->orderBy('kategori', 'asc')->pluck('kategori');
        $organizers = Beasiswa::select('penyelenggara_beasiswa')
            ->whereNotNull('penyelenggara_beasiswa')
            ->where('penyelenggara_beasiswa', '!=', '')
            ->distinct()
            ->orderBy('penyelenggara_beasiswa', 'asc')
            ->pluck('penyelenggara_beasiswa');

        $request->session()->put('admin_scholarships_return_url', $request->fullUrl());

        $retrainStatus = $this->fetchRetrainStatus();

        return view('admin.scholarships.index', compact(
            'scholarships',
            'search',
            'kategori',
            'penyelenggara',
            'deadline',
            'categories',
            'organizers',
            'retrainStatus'
        ));
    }

    /**
     * Formulir Tambah Beasiswa Baru dialihkan ke Crawling Beasiswa (Pipeline AI & Scraper)
     */
    public function create()
    {
        return redirect()->route('admin.crawler.index');
    }

    /**
     * Simpan Beasiswa Baru ke Database
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_beasiswa' => 'required|string|max:255',
            'penyelenggara_beasiswa' => 'nullable|string|max:255',
            'kategori' => 'required|string|max:100',
            'deskripsi_beasiswa' => 'nullable|string',
            'kriteria_persyaratan' => 'nullable|string',
            'deadline_pendaftaran' => 'nullable|date',
            'link_pendaftaran' => 'nullable|url|max:500',
            'poster_url' => 'nullable|url|max:500',
            'status_aktif' => 'required|boolean',
        ]);

        // Gabungkan teks untuk representasi semantik model IndoBERT
        $combinedText = trim(implode(' ', array_filter([
            $validated['nama_beasiswa'],
            $validated['penyelenggara_beasiswa'] ?? '',
            $validated['kategori'],
            $validated['deskripsi_beasiswa'] ?? '',
            $validated['kriteria_persyaratan'] ?? '',
        ])));

        $validated['text_kriteria_combined'] = $combinedText;

        $beasiswa = Beasiswa::create($validated);

        // Pastikan langsung dicatat menjadi row dataset baru secara backend di CSV
        $this->retrainService->syncBeasiswaToCsv($beasiswa);

        return redirect()->route('admin.scholarships.index')->with('success', 'Program beasiswa baru berhasil ditambahkan dan dicatat ke row dataset CSV! Silakan klik tombol "Retrain Model AI" di pojok kanan atas tabel jika seluruh dataset telah siap.');
    }

    /**
     * Formulir Edit Beasiswa
     */
    public function edit(Request $request, $id)
    {
        $beasiswa = Beasiswa::findOrFail($id);
        $returnUrl = $this->getReturnUrl($request);
        return view('admin.scholarships.edit', compact('beasiswa', 'returnUrl'));
    }

    /**
     * Update Data Beasiswa di Database
     */
    public function update(Request $request, $id)
    {
        $beasiswa = Beasiswa::findOrFail($id);

        $validated = $request->validate([
            'nama_beasiswa' => 'required|string|max:255',
            'penyelenggara_beasiswa' => 'nullable|string|max:255',
            'kategori' => 'required|string|max:100',
            'deskripsi_beasiswa' => 'nullable|string',
            'kriteria_persyaratan' => 'nullable|string',
            'deadline_pendaftaran' => 'nullable|date',
            'link_pendaftaran' => 'nullable|url|max:500',
            'poster_url' => 'nullable|url|max:500',
            'status_aktif' => 'required|boolean',
        ]);

        // Rekonstruksi teks kriteria gabungan untuk model Deep Learning
        $combinedText = trim(implode(' ', array_filter([
            $validated['nama_beasiswa'],
            $validated['penyelenggara_beasiswa'] ?? '',
            $validated['kategori'],
            $validated['deskripsi_beasiswa'] ?? '',
            $validated['kriteria_persyaratan'] ?? '',
        ])));

        $validated['text_kriteria_combined'] = $combinedText;

        $beasiswa->update($validated);

        // Sinkronisasikan pembaruan ke row dataset CSV (tanpa auto-retrain berat per-item)
        $this->retrainService->syncBeasiswaToCsv($beasiswa);

        return redirect($this->getReturnUrl($request))->with(
            'success', 
            "Data beasiswa '{$beasiswa->nama_beasiswa}' berhasil diperbarui di database dan disinkronkan ke dataset CSV! Jika seluruh dataset yang ingin diedit telah selesai, silakan klik tombol 'Retrain Model AI' di pojok kanan atas tabel."
        );
    }

    /**
     * Retrain Seluruh Dataset Beasiswa
     * Memastikan seluruh data baru dari database masuk sebagai row CSV dan di-retrain
     */
    public function retrainAll(Request $request)
    {
        $retrainResult = $this->retrainService->retrainAll(true);

        $total = $retrainResult['total_dataset'] ?? Beasiswa::count();
        $status = $retrainResult['status'] ?? null;
        $acc = $retrainResult['val_accuracy'] ?? null;
        $f1 = $retrainResult['val_f1'] ?? null;
        $syncInfo = $retrainResult['sync_info'] ?? [];
        $newRows = $syncInfo['new_rows_added'] ?? 0;

        if ($status === 'already_running') {
            return redirect($this->getReturnUrl($request))
                ->with('retrain_started', true)
                ->with('warning', 'Proses pelatihan ulang model sebelumnya masih berjalan di latar belakang. Mohon tunggu hingga selesai sebelum memulai ulang.');
        }

        if ($status === 'background_started') {
            $msg = "Dataset CSV telah disinkronkan ({$total} program beasiswa). Proses pelatihan ulang model sedang berjalan di latar belakang, Anda tetap dapat menggunakan aplikasi seperti biasa.";
            if ($newRows > 0) {
                $msg .= " ({$newRows} program baru berhasil ditambahkan sebagai baris dataset baru).";
            }
            return redirect($this->getReturnUrl($request))
                ->with('retrain_started', true)
                ->with('success', $msg);
        }

        $msg = "Retraining seluruh dataset selesai! Sebanyak {$total} program beasiswa telah disinkronkan.";
        if ($acc !== null) {
            $msg .= " Akurasi validasi model: {$acc}%, F1-Score: {$f1}%.";
        }
        if ($newRows > 0) {
            $msg .= " ({$newRows} program baru berhasil ditambahkan sebagai baris dataset baru).";
        }

        return redirect($this->getReturnUrl($request))->with('success', $msg);
    }

    /**
     * Endpoint JSON untuk memantau status pelatihan ulang model di latar belakang.
     */
    public function retrainStatus()
    {
        return response()->json($this->fetchRetrainStatus());
    }

    /**
     * Tutup / reset penanda status retraining setelah selesai atau gagal.
     */
    public function dismissRetrainStatus()
    {
        $statusFile = base_path('../recsys/retrain_status.json');
        if (file_exists($statusFile)) {
            $data = json_decode((string) @file_get_contents($statusFile), true);
            if (is_array($data) && ($data['status'] ?? '') !== 'running') {
                $data['status'] = 'idle';
                $data['message'] = '';
                @file_put_contents($statusFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }

        return response()->json(['status' => 'idle']);
    }

    /**
     * Ambil status retraining langsung dari file recsys/retrain_status.json agar instan
     * dan tidak pernah timeout meski CPU sedang sibuk melatih model.
     */
    private function fetchRetrainStatus(): array
    {
        $statusFile = base_path('../recsys/retrain_status.json');
        if (file_exists($statusFile)) {
            $raw = @file_get_contents($statusFile);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded) && !empty($decoded['status'])) {
                return $decoded;
            }
        }

        $apiUrl = config('services.recsys.url', env('RECSYS_API_URL', 'http://127.0.0.1:8001'));
        try {
            $resp = Http::timeout(2)->get("{$apiUrl}/retrain/status");
            if ($resp->successful()) {
                return $resp->json() ?? ['status' => 'idle'];
            }
        } catch (\Throwable $e) {
            // FastAPI offline atau sibuk
        }

        return ['status' => 'idle'];
    }

    /**
     * Hapus Beasiswa dari Database
     */
    public function destroy(Request $request, $id)
    {
        $beasiswa = Beasiswa::findOrFail($id);

        // Hapus juga riwayat rekomendasi terkait beasiswa ini
        Rekomendasi::where('beasiswa_id', $id)->delete();

        $beasiswa->delete();

        return redirect($this->getReturnUrl($request))->with('success', 'Program beasiswa berhasil dihapus dari database.');
    }

    /**
     * Ambil URL daftar beasiswa sebelumnya (termasuk halaman paginasi & filter) secara aman.
     */
    private function getReturnUrl(Request $request): string
    {
        $defaultUrl = route('admin.scholarships.index');
        $candidate = $request->input('return_url') ?: $request->session()->get('admin_scholarships_return_url');

        if (is_string($candidate) && str_starts_with($candidate, $defaultUrl)) {
            return $candidate;
        }

        return $defaultUrl;
    }
}
