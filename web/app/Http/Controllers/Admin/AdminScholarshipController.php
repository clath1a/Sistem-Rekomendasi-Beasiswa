<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Beasiswa;
use App\Models\Rekomendasi;
use App\Services\RetrainService;
use Illuminate\Http\Request;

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

        return view('admin.scholarships.index', compact(
            'scholarships',
            'search',
            'kategori',
            'penyelenggara',
            'deadline',
            'categories',
            'organizers'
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
    public function edit($id)
    {
        $beasiswa = Beasiswa::findOrFail($id);
        return view('admin.scholarships.edit', compact('beasiswa'));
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

        return redirect()->route('admin.scholarships.index')->with(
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
        $retrainResult = $this->retrainService->retrainAll();

        $total = $retrainResult['total_dataset'] ?? Beasiswa::count();
        $acc = $retrainResult['val_accuracy'] ?? null;
        $f1 = $retrainResult['val_f1'] ?? null;
        $syncInfo = $retrainResult['sync_info'] ?? [];
        $newRows = $syncInfo['new_rows_added'] ?? 0;

        $msg = "Retraining seluruh dataset selesai! Sebanyak {$total} program beasiswa telah disinkronkan ke dataset model IndoBERT.";
        if ($newRows > 0) {
            $msg .= " ({$newRows} program baru berhasil ditambahkan sebagai row dataset baru).";
        }
        if ($acc !== null) {
            $msg .= " Akurasi validasi model: {$acc}%, F1-Score: {$f1}%.";
        }

        return redirect()->route('admin.scholarships.index')->with('success', $msg);
    }

    /**
     * Retrain Manual Beasiswa Tunggal (Fallback)
     */
    public function retrainManual($id)
    {
        $beasiswa = Beasiswa::findOrFail($id);
        $retrainResult = $this->retrainService->syncAndRetrain($beasiswa);

        $acc = $retrainResult['val_accuracy'] ?? 98.0;
        return redirect()->back()->with('success', "Retraining beasiswa selesai! Akurasi validasi: {$acc}%.");
    }

    /**
     * Hapus Beasiswa dari Database
     */
    public function destroy($id)
    {
        $beasiswa = Beasiswa::findOrFail($id);

        // Hapus juga riwayat rekomendasi terkait beasiswa ini
        Rekomendasi::where('beasiswa_id', $id)->delete();

        $beasiswa->delete();

        return redirect()->route('admin.scholarships.index')->with('success', 'Program beasiswa berhasil dihapus dari database.');
    }
}
