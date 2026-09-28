<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Beasiswa;
use App\Models\Rekomendasi;
use Illuminate\Http\Request;

class AdminScholarshipController extends Controller
{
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
     * Formulir Tambah Beasiswa Baru
     */
    public function create()
    {
        return view('admin.scholarships.create');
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

        Beasiswa::create($validated);

        return redirect()->route('admin.scholarships.index')->with('success', 'Program beasiswa baru berhasil ditambahkan!');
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

        return redirect()->route('admin.scholarships.index')->with('success', 'Data beasiswa berhasil diperbarui!');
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
