<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Beasiswa;
use App\Services\CrawlingPipelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminCrawlerController extends Controller
{
    protected CrawlingPipelineService $crawlingService;

    public function __construct(CrawlingPipelineService $crawlingService)
    {
        $this->crawlingService = $crawlingService;
    }

    /**
     * Tampilkan Halaman Crawling Beasiswa (2 Opsi: Sesuai Instansi/Domain & Manual)
     */
    public function index()
    {
        $domains = $this->crawlingService->getRegisteredDomains();
        $recentScholarships = Beasiswa::orderBy('idbeasiswa', 'desc')->limit(8)->get();

        return view('admin.crawler.index', compact('domains', 'recentScholarships'));
    }

    /**
     * Eksekusi Proses Crawling / Input Manual dan Pipeline AI Lengkap
     */
    public function crawl(Request $request)
    {
        $mode = $request->input('mode', 'domain');

        if ($mode === 'domain') {
            $request->validate([
                'domain' => 'required|string',
                'url' => 'required|url',
                'kategori' => 'nullable|string',
            ], [
                'domain.required' => 'Silakan pilih kampus/instansi target.',
                'url.required' => 'URL website beasiswa wajib diisi.',
                'url.url' => 'Format URL tidak valid (harus diawali http:// atau https://).',
            ]);

            $payload = [
                'mode' => 'domain',
                'domain' => $request->domain,
                'url' => $request->url,
                'kategori' => $request->kategori ?: 'auto',
            ];
        } else {
            $request->validate([
                'judul' => 'required|string|max:255',
                'nama_kampus' => 'nullable|string|max:255',
                'url' => 'nullable|url',
                'kategori' => 'required|string',
                'detail' => 'required|string|min:15',
            ], [
                'judul.required' => 'Judul beasiswa wajib diisi.',
                'kategori.required' => 'Silakan tentukan kategori beasiswa.',
                'detail.required' => 'Detail rincian atau poin persyaratan beasiswa wajib diisi.',
                'detail.min' => 'Detail informasi beasiswa minimal 15 karakter.',
            ]);

            $payload = [
                'mode' => 'manual',
                'domain' => $request->nama_kampus ?: 'internal',
                'nama_kampus' => $request->nama_kampus ?: '',
                'judul' => $request->judul,
                'url' => $request->url ?: '',
                'kategori' => $request->kategori,
                'detail' => $request->detail,
            ];
        }

        try {
            $result = $this->crawlingService->crawlAndProcess($payload);

            return redirect()->route('admin.crawler.index')
                ->with('success', 'Beasiswa berhasil diambil, disimpan ke CSV, diekstraksi ke vektor IndoBERT (768-D), dan divalidasi oleh model!')
                ->with('pipeline_result', $result);
        } catch (\Exception $e) {
            Log::error("Gagal menjalankan pipeline crawling: " . $e->getMessage());

            return redirect()->route('admin.crawler.index')
                ->withInput()
                ->with('error', 'Gagal memproses crawling beasiswa: ' . $e->getMessage());
        }
    }
}
