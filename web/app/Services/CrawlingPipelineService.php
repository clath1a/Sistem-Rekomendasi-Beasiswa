<?php

namespace App\Services;

use App\Models\Beasiswa;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class CrawlingPipelineService
{
    protected string $apiUrl;
    protected string $pythonPath;
    protected string $scriptPath;

    public function __construct()
    {
        $this->apiUrl = config('services.recsys.url', 'http://127.0.0.1:8000');
        $this->pythonPath = $this->resolvePythonPath();
        $this->scriptPath = base_path('../recsys/pipeline_manager.py');
    }

    /**
     * Cari path interpreter Python yang valid di Windows
     */
    protected function resolvePythonPath(): string
    {
        $explicit = 'C:\\Users\\ALETHIA CLARITA\\AppData\\Local\\Programs\\Python\\Python310\\python.exe';
        if (file_exists($explicit)) {
            return $explicit;
        }
        return 'python';
    }

    /**
     * Dapatkan environment variables sistem operasi lengkap untuk subprocess di Windows
     * Mencegah crash _Py_HashRandomization_Init (CryptoAPI Windows butuh SystemRoot & WINDIR)
     */
    protected function getProcessEnv(): array
    {
        $systemRoot = getenv('SystemRoot') ?: getenv('SYSTEMROOT') ?: 'C:\\Windows';
        $windir = getenv('WINDIR') ?: 'C:\\Windows';
        $path = getenv('PATH') ?: 'C:\\Windows\\system32;C:\\Windows;C:\\Windows\\System32\\Wbem';
        $temp = getenv('TEMP') ?: 'C:\\Windows\\Temp';
        $userProfile = getenv('USERPROFILE') ?: 'C:\\Users\\ALETHIA CLARITA';

        return array_merge($_SERVER, [
            'SystemRoot' => $systemRoot,
            'SYSTEMROOT' => $systemRoot,
            'WINDIR' => $windir,
            'windir' => $windir,
            'PATH' => $path,
            'TEMP' => $temp,
            'TMP' => $temp,
            'USERPROFILE' => $userProfile,
            'HOMEPATH' => $userProfile,
            'PYTHONHASHSEED' => '0',
            'PYTHONIOENCODING' => 'utf-8',
            'HF_HUB_DISABLE_SYMLINKS_WARNING' => '1',
            'TOKENIZERS_PARALLELISM' => 'false',
            'TRANSFORMERS_VERBOSITY' => 'error',
        ]);
    }

    /**
     * Mengambil daftar 26 domain/instansi kampus yang didukung
     */
    public function getRegisteredDomains(): array
    {
        // 1. Coba panggil FastAPI
        try {
            $resp = Http::timeout(3)->get("{$this->apiUrl}/domains");
            if ($resp->successful()) {
                return $resp->json();
            }
        } catch (\Exception $e) {
            Log::info("FastAPI /domains tidak merespon, beralih ke script Python: " . $e->getMessage());
        }

        // 2. Fallback CLI Python
        try {
            $process = new Process([$this->pythonPath, $this->scriptPath, 'domains'], base_path('..'), $this->getProcessEnv());
            $process->setTimeout(15);
            $process->run();

            if ($process->isSuccessful()) {
                $rawOutput = trim($process->getOutput());
                $lines = explode("\n", $rawOutput);
                for ($i = count($lines) - 1; $i >= 0; $i--) {
                    $line = trim($lines[$i]);
                    if (str_starts_with($line, '[') && str_ends_with($line, ']')) {
                        $decoded = json_decode($line, true);
                        if (is_array($decoded)) {
                            return $decoded;
                        }
                    }
                }
                $data = json_decode($rawOutput, true);
                if (is_array($data)) {
                    return $data;
                }
            }
        } catch (\Exception $e) {
            Log::error("Gagal menjalankan script Python domains: " . $e->getMessage());
        }

        // 3. Fallback statis jika python tidak merespon
        return [
            ['domain' => 'daftar.ubaya.ac.id', 'nama_kampus' => 'UBAYA'],
            ['domain' => 'petra.ac.id', 'nama_kampus' => 'UK Petra'],
            ['domain' => 'smb.telkomuniversity.ac.id', 'nama_kampus' => 'Telkom University'],
            ['domain' => 'amnsurabaya.id', 'nama_kampus' => 'AMN Surabaya'],
            ['domain' => 'admisi.unesa.ac.id', 'nama_kampus' => 'UNESA'],
            ['domain' => 'binus.ac.id', 'nama_kampus' => 'BINUS University'],
            ['domain' => 'ciputra.ac.id', 'nama_kampus' => 'Universitas Ciputra'],
            ['domain' => 'uph.edu', 'nama_kampus' => 'Universitas Pelita Harapan'],
            ['domain' => 'admisi.umy.ac.id', 'nama_kampus' => 'UMY'],
            ['domain' => 'pmb.dinus.ac.id', 'nama_kampus' => 'Universitas Dian Nuswantoro'],
            ['domain' => 'pmb.uad.ac.id', 'nama_kampus' => 'Universitas Ahmad Dahlan'],
            ['domain' => 'admisi.umsida.ac.id', 'nama_kampus' => 'UMSIDA'],
        ];
    }

    /**
     * Menjalankan Alur Lengkap: Crawling / Manual Input -> Simpan CSV -> Preprocessing -> Ekstraksi Embedding IndoBERT -> Klasifikasi & Validasi
     *
     * @param array $payload
     * @return array
     */
    public function crawlAndProcess(array $payload): array
    {
        $resultData = null;

        // 1. Coba jalankan via FastAPI jika service aktif (timeout 2s agar tidak freeze)
        try {
            $resp = Http::timeout(2)->post("{$this->apiUrl}/crawl", $payload);
            if ($resp->successful()) {
                $resultData = $resp->json();
            }
        } catch (\Exception $e) {
            Log::info("FastAPI /crawl offline atau tidak merespon, beralih ke script Python langsung: " . $e->getMessage());
        }

        // 2. Fallback eksekusi langsung script Python pipeline_manager.py
        if (!$resultData) {
            $jsonString = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $base64Payload = base64_encode($jsonString);

            $process = new Process([
                $this->pythonPath,
                $this->scriptPath,
                'crawl',
                '--json',
                $base64Payload
            ], base_path('..'), $this->getProcessEnv());

            $process->setTimeout(120);
            $process->run();

            $rawOutput = trim($process->getOutput());
            $resultData = null;

            // Ekstraksi baris JSON valid dari output (mengabaikan log/tqdm jika ada)
            $lines = explode("\n", $rawOutput);
            for ($i = count($lines) - 1; $i >= 0; $i--) {
                $line = trim($lines[$i]);
                if (str_starts_with($line, '{') && str_ends_with($line, '}')) {
                    $decoded = json_decode($line, true);
                    if (is_array($decoded) && isset($decoded['status'])) {
                        $resultData = $decoded;
                        break;
                    }
                }
            }

            if (!$resultData) {
                $resultData = json_decode($rawOutput, true);
            }

            if (!$process->isSuccessful() || !$resultData || ($resultData['status'] ?? '') !== 'success') {
                if ($resultData && isset($resultData['message'])) {
                    $errMsg = $resultData['message'];
                } else {
                    $errRaw = $process->getErrorOutput() ?: $rawOutput;
                    // Bersihkan warning umum HF hub dari pesan error agar user-friendly
                    $cleanedLines = array_filter(explode("\n", $errRaw), function ($l) {
                        return !str_contains($l, 'unauthenticated requests') 
                            && !str_contains($l, 'UserWarning') 
                            && !str_contains($l, 'Loading weights')
                            && trim($l) !== '';
                    });
                    $errMsg = !empty($cleanedLines) ? implode(' ', $cleanedLines) : $errRaw;
                }
                Log::error("Error eksekusi pipeline_manager.py: " . $errMsg);
                throw new \RuntimeException($errMsg ?: 'Terjadi kesalahan pada eksekusi pipeline.');
            }
        }

        // 3. Simpan entri baru ke tabel MySQL `beasiswa`
        $item = $resultData['data'];
        $nlp = $resultData['nlp'] ?? [];

        $beasiswa = Beasiswa::updateOrCreate(
            [
                'nama_beasiswa' => $item['judul'],
            ],
            [
                'penyelenggara_beasiswa' => $item['nama_kampus'] ?? $item['domain'],
                'kategori' => $item['kategori'],
                'deskripsi_beasiswa' => $item['detail'],
                'kriteria_persyaratan' => $item['detail'],
                'text_kriteria_combined' => $item['text_clean'] ?? ($item['judul'] . ' ' . $item['detail']),
                'link_pendaftaran' => $item['url'] ?? null,
                'status_aktif' => 1,
            ]
        );

        return [
            'success' => true,
            'beasiswa' => $beasiswa,
            'data' => $item,
            'nlp' => $nlp,
        ];
    }
}
