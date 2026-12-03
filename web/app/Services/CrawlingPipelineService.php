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
        $this->apiUrl = config('services.recsys.url', 'http://127.0.0.1:8001');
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
        $username = getenv('USERNAME') ?: getenv('USER') ?: 'ALETHIA CLARITA';
        $userProfile = getenv('USERPROFILE') ?: ('C:\\Users\\' . $username);
        $torchCache = database_path('data/torch_cache');
        if (!file_exists($torchCache)) {
            @mkdir($torchCache, 0777, true);
        }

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
            'USERNAME' => $username,
            'USER' => $username,
            'LOGNAME' => $username,
            'TORCHINDUCTOR_CACHE_DIR' => $torchCache,
            'TORCH_EXTENSIONS_DIR' => $torchCache,
            'PYTHONHASHSEED' => '0',
            'PYTHONIOENCODING' => 'utf-8',
            'HF_HUB_DISABLE_SYMLINKS_WARNING' => '1',
            'TOKENIZERS_PARALLELISM' => 'false',
            'TRANSFORMERS_VERBOSITY' => 'error',
            'TORCH_COMPILE_DISABLE' => '1',
            'TORCHINDUCTOR_FX_GRAPH_CACHE' => '0',
            'TORCHINDUCTOR_AUTOTUNE_LOCAL_CACHE' => '0',
        ]);
    }

    public function getCustomDomainsFilePath(): string
    {
        return database_path('data/custom_domains.json');
    }

    /**
     * Mengambil daftar domain/instansi kampus yang didukung (bawaan + custom)
     */
    public function getRegisteredDomains(): array
    {
        // 1. Coba panggil FastAPI jika server aktif (quick socket check 100ms agar tidak freeze jika offline)
        $isFastApiAvailable = false;
        $urlParts = parse_url($this->apiUrl);
        $host = $urlParts['host'] ?? '127.0.0.1';
        $port = (int)($urlParts['port'] ?? 8001);
        $fp = @fsockopen($host, $port, $errno, $errstr, 0.1);
        if ($fp) {
            fclose($fp);
            $isFastApiAvailable = true;
        }

        if ($isFastApiAvailable) {
            try {
                $resp = Http::timeout(3)->get("{$this->apiUrl}/domains");
                if ($resp->successful() && is_array($resp->json())) {
                    return $resp->json();
                }
            } catch (\Exception $e) {
                Log::info("FastAPI /domains tidak merespon, beralih ke script Python: " . $e->getMessage());
            }
        }

        // 2. Fallback CLI Python (sudah menggabungkan KAMPUS_CONFIG + custom_domains.json)
        try {
            $process = new Process([$this->pythonPath, $this->scriptPath, 'domains'], base_path('..'), $this->getProcessEnv());
            $process->setTimeout(10);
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

        // 3. Fallback statis jika python tidak merespon (26 kampus bawaan + file custom)
        $baseDomains = [
            ['domain' => 'daftar.ubaya.ac.id', 'nama_kampus' => 'UBAYA', 'is_custom' => false],
            ['domain' => 'petra.ac.id', 'nama_kampus' => 'UK Petra', 'is_custom' => false],
            ['domain' => 'smb.telkomuniversity.ac.id', 'nama_kampus' => 'Telkom University', 'is_custom' => false],
            ['domain' => 'amnsurabaya.id', 'nama_kampus' => 'AMN Surabaya', 'is_custom' => false],
            ['domain' => 'admisi.unesa.ac.id', 'nama_kampus' => 'UNESA', 'is_custom' => false],
            ['domain' => 'binus.ac.id', 'nama_kampus' => 'BINUS University', 'is_custom' => false],
            ['domain' => 'ciputra.ac.id', 'nama_kampus' => 'Universitas Ciputra', 'is_custom' => false],
            ['domain' => 'uph.edu', 'nama_kampus' => 'Universitas Pelita Harapan', 'is_custom' => false],
            ['domain' => 'admisi.umy.ac.id', 'nama_kampus' => 'UMY', 'is_custom' => false],
            ['domain' => 'pmb.dinus.ac.id', 'nama_kampus' => 'Universitas Dian Nuswantoro', 'is_custom' => false],
            ['domain' => 'pmb.uad.ac.id', 'nama_kampus' => 'Universitas Ahmad Dahlan', 'is_custom' => false],
            ['domain' => 'admisi.umsida.ac.id', 'nama_kampus' => 'UMSIDA', 'is_custom' => false],
        ];

        $customPath = $this->getCustomDomainsFilePath();
        if (file_exists($customPath)) {
            $json = @file_get_contents($customPath);
            $custom = @json_decode($json, true);
            if (is_array($custom)) {
                foreach ($custom as $dom => $item) {
                    $item['is_custom'] = true;
                    $baseDomains[] = $item;
                }
            }
        }

        usort($baseDomains, function ($a, $b) {
            return strcasecmp($a['nama_kampus'] ?? '', $b['nama_kampus'] ?? '');
        });
        return $baseDomains;
    }

    /**
     * Uji coba ekstraksi selektor pada URL target menggunakan Python BeautifulSoup
     */
    public function testDomainSelector(array $payload): array
    {
        $jsonString = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $base64Payload = base64_encode($jsonString);

        $process = new Process([
            $this->pythonPath,
            $this->scriptPath,
            'test_selector',
            '--json',
            $base64Payload
        ], base_path('..'), $this->getProcessEnv());

        $process->setTimeout(15);
        $process->run();

        $rawOutput = trim($process->getOutput());
        $lines = explode("\n", $rawOutput);
        for ($i = count($lines) - 1; $i >= 0; $i--) {
            $line = trim($lines[$i]);
            if (str_starts_with($line, '{') && str_ends_with($line, '}')) {
                $decoded = json_decode($line, true);
                if (is_array($decoded) && isset($decoded['status'])) {
                    return $decoded;
                }
            }
        }

        if (!$process->isSuccessful()) {
            throw new \RuntimeException($process->getErrorOutput() ?: $rawOutput ?: 'Gagal melakukan pengujian selektor.');
        }

        $decoded = json_decode($rawOutput, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        throw new \RuntimeException('Respon dari pengujian selektor tidak valid.');
    }

    /**
     * Daftarkan domain & konfigurasi selektor baru secara permanen
     */
    public function storeRegisteredDomain(array $data): array
    {
        $url = trim($data['url'] ?? $data['sample_url'] ?? '');
        $domain = trim($data['domain'] ?? '');

        if (empty($domain) && !empty($url)) {
            $parsed = parse_url($url);
            $domain = $parsed['host'] ?? '';
        }
        $domain = str_replace('www.', '', strtolower($domain));
        $domain = trim($domain, '/');

        if (empty($domain)) {
            throw new \InvalidArgumentException('Domain website tidak valid.');
        }

        $entry = [
            'domain' => $domain,
            'nama_kampus' => trim($data['nama_kampus'] ?? $domain),
            'title_tag' => trim($data['title_tag'] ?? 'h1'),
            'title_class' => !empty($data['title_class']) ? trim($data['title_class']) : null,
            'content_tag' => trim($data['content_tag'] ?? 'div'),
            'content_class' => !empty($data['content_class']) ? trim($data['content_class']) : null,
            'sample_url' => $url,
            'is_custom' => true,
            'created_at' => now()->toDateTimeString(),
        ];

        // 1. Simpan ke database/data/custom_domains.json
        $customPath = $this->getCustomDomainsFilePath();
        $dir = dirname($customPath);
        if (!file_exists($dir)) {
            @mkdir($dir, 0777, true);
        }

        $domains = [];
        if (file_exists($customPath)) {
            $existing = @json_decode(file_get_contents($customPath), true);
            if (is_array($existing)) {
                $domains = $existing;
            }
        }
        $domains[$domain] = $entry;
        file_put_contents($customPath, json_encode($domains, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        // 2. Simpan juga via CLI python untuk sinkronisasi di recsys
        try {
            $b64 = base64_encode(json_encode($entry, JSON_UNESCAPED_UNICODE));
            $p = new Process([$this->pythonPath, $this->scriptPath, 'save_domain', '--json', $b64], base_path('..'), $this->getProcessEnv());
            $p->setTimeout(5);
            $p->run();
        } catch (\Exception $e) {
            Log::info("Sinkronisasi save_domain python: " . $e->getMessage());
        }

        return $entry;
    }

    /**
     * Hapus domain custom
     */
    public function deleteRegisteredDomain(string $domain): bool
    {
        $domain = str_replace('www.', '', strtolower(trim($domain)));
        $customPath = $this->getCustomDomainsFilePath();
        if (file_exists($customPath)) {
            $domains = @json_decode(file_get_contents($customPath), true);
            if (is_array($domains) && isset($domains[$domain])) {
                unset($domains[$domain]);
                file_put_contents($customPath, json_encode($domains, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            }
        }

        try {
            $p = new Process([$this->pythonPath, $this->scriptPath, 'delete_domain', $domain], base_path('..'), $this->getProcessEnv());
            $p->setTimeout(5);
            $p->run();
        } catch (\Exception $e) {
            Log::info("Sinkronisasi delete_domain python: " . $e->getMessage());
        }

        return true;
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

        // 1. Coba jalankan via FastAPI jika service aktif (quick socket check 100ms agar tidak freeze jika offline)
        $isFastApiAvailable = false;
        $urlParts = parse_url($this->apiUrl);
        $host = $urlParts['host'] ?? '127.0.0.1';
        $port = (int)($urlParts['port'] ?? 8001);
        $fp = @fsockopen($host, $port, $errno, $errstr, 0.1);
        if ($fp) {
            fclose($fp);
            $isFastApiAvailable = true;
        }

        if ($isFastApiAvailable) {
            try {
                $resp = Http::timeout(3)->post("{$this->apiUrl}/crawl", $payload);
                if ($resp->successful()) {
                    $resultData = $resp->json();
                }
            } catch (\Exception $e) {
                Log::info("FastAPI /crawl offline atau tidak merespon, beralih ke script Python langsung: " . $e->getMessage());
            }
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
