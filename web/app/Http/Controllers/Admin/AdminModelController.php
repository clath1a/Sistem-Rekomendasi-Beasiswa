<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class AdminModelController extends Controller
{
    protected string $recsysUrl;

    public function __construct()
    {
        $this->recsysUrl = config('services.recsys.url', env('RECSYS_API_URL', 'http://127.0.0.1:8001'));
    }

    /**
     * Tampilkan Halaman Manajemen Model AI
     */
    public function index()
    {
        // 1. Auto-scan sinkronisasi folder jika tabel masih kosong
        if (AiModel::count() === 0) {
            $this->performFolderScan();
        }

        // 2. Cek koneksi ke RecSys API
        $recsysStatus = [
            'online' => false,
            'active_model' => null,
            'device' => 'unknown',
            'loaded_at' => null,
            'message' => 'Layanan RecSys API tidak dapat dijangkau.',
        ];

        try {
            $response = Http::timeout(3)->get("{$this->recsysUrl}/models");
            if ($response->successful()) {
                $data = $response->json();
                $recsysStatus['online'] = true;
                $recsysStatus['active_model'] = $data['active_model'] ?? null;
                $recsysStatus['device'] = $data['device'] ?? 'cpu';
                $recsysStatus['message'] = 'Layanan RecSys AI online dan siap melayani inferensi.';

                // Sinkronkan status aktif DB dengan state FastAPI jika berbeda
                if (!empty($recsysStatus['active_model'])) {
                    $activeInDb = AiModel::where('folder_name', $recsysStatus['active_model'])->first();
                    if ($activeInDb && !$activeInDb->is_active) {
                        AiModel::query()->update(['is_active' => false]);
                        $activeInDb->update(['is_active' => true, 'last_used_at' => now()]);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::warning("Gagal menghubungi RecSys API pada {$this->recsysUrl}: " . $e->getMessage());
        }

        // 3. Ambil seluruh model terdaftar
        $models = AiModel::orderBy('is_active', 'desc')->orderBy('created_at', 'asc')->get();
        $activeModel = $models->firstWhere('is_active', true) ?? $models->first();

        // 4. Periksa folder fisik recsys/models untuk ringkasan disk
        $modelsBasePath = base_path('../recsys/models');
        $unregisteredFolders = [];
        if (File::exists($modelsBasePath)) {
            $dirs = File::directories($modelsBasePath);
            $registeredFolderNames = $models->pluck('folder_name')->toArray();
            foreach ($dirs as $dir) {
                $dirName = basename($dir);
                if (!in_array($dirName, $registeredFolderNames)) {
                    $unregisteredFolders[] = $dirName;
                }
            }
        }

        return view('admin.models.index', compact(
            'models',
            'activeModel',
            'recsysStatus',
            'unregisteredFolders'
        ));
    }

    /**
     * Ganti Model Aktif yang Digunakan untuk Rekomendasi
     */
    public function switchModel(Request $request, $id)
    {
        $targetModel = AiModel::findOrFail($id);

        // 1. Selalu perbarui active_model.json di folder recsys agar persisten dan otomatis dibaca saat FastAPI start/restart
        $activeConfigFile = base_path('../recsys/active_model.json');
        try {
            File::put($activeConfigFile, json_encode([
                'active_model' => $targetModel->folder_name,
                'updated_at' => now()->toIso8601String(),
            ], JSON_PRETTY_PRINT));
        } catch (\Exception $e) {
            Log::warning("Gagal menulis active_model.json: " . $e->getMessage());
        }

        // 2. Perbarui status aktif di database MySQL
        AiModel::query()->update(['is_active' => false]);
        $targetModel->update([
            'is_active' => true,
            'last_used_at' => now(),
        ]);

        // 3. Jika FastAPI sedang berjalan, kirim sinyal hot-switching untuk muat ulang memori
        $apiSwitched = false;
        $serverOffline = false;
        $apiMessage = '';

        try {
            $response = Http::timeout(25)->post("{$this->recsysUrl}/models/switch", [
                'model_name' => $targetModel->folder_name,
            ]);

            if ($response->successful()) {
                $apiSwitched = true;
                $apiMessage = $response->json('message') ?? "Model {$targetModel->name} berhasil dimuat di memori.";
            } else {
                $apiMessage = "FastAPI merespon ({$response->status()}): " . ($response->json('detail') ?? 'Gagal memuat bobot model');
            }
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $serverOffline = true;
            $apiMessage = "Server Python RecSys (Port 8001) sedang tidak aktif.";
        } catch (\Exception $e) {
            $apiMessage = "Kendala koneksi: " . $e->getMessage();
        }

        if ($apiSwitched) {
            return redirect()->route('admin.models.index')
                ->with('success', "Berhasil! Model '{$targetModel->name}' telah diaktifkan dan dimuat ke memori RecSys.");
        } elseif ($serverOffline) {
            return redirect()->route('admin.models.index')
                ->with('warning', "Model '{$targetModel->name}' telah disimpan sebagai model aktif. Namun server Python RecSys (Port 8001) saat ini sedang offline. Model ini akan otomatis digunakan segera setelah service Python dijalankan.");
        } else {
            return redirect()->route('admin.models.index')
                ->with('warning', "Model '{$targetModel->name}' telah disimpan di database, catatan API: {$apiMessage}");
        }
    }

    /**
     * Pindai folder recsys/models dan daftarkan model baru
     */
    public function scan(Request $request)
    {
        $count = $this->performFolderScan();

        return redirect()->route('admin.models.index')
            ->with('success', "Pemindaian selesai. Berhasil menyinkronkan {$count} model dari direktori recsys/models.");
    }

    /**
     * Upload File Model Baru berupa Arsip ZIP
     */
    public function upload(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:120',
            'folder_name' => 'required|string|max:80|regex:/^[a-zA-Z0-9_\-]+$/|unique:ai_models,folder_name',
            'version' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:500',
            'model_file' => 'required|file|mimes:zip|max:614400', // Maksimal 600MB
        ], [
            'folder_name.regex' => 'Nama folder hanya boleh berisi huruf, angka, underscore (_), atau strip (-).',
            'folder_name.unique' => 'Folder model dengan nama tersebut sudah terdaftar.',
            'model_file.mimes' => 'File model harus dalam format arsip .ZIP.',
            'model_file.max' => 'Ukuran file ZIP maksimal 600MB.',
        ]);

        $folderName = trim($request->input('folder_name'));
        $targetDir = base_path('../recsys/models/' . $folderName);

        if (File::exists($targetDir)) {
            return redirect()->back()->with('error', "Direktori '{$folderName}' sudah ada di dalam recsys/models. Silakan gunakan tombol Pindai Folder.");
        }

        // Simpan sementara dan ekstrak
        $file = $request->file('model_file');
        $zipPath = $file->getRealPath();

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return redirect()->back()->with('error', 'Gagal membuka file arsip ZIP. Pastikan file tidak rusak.');
        }

        File::makeDirectory($targetDir, 0755, true);
        $zip->extractTo($targetDir);
        $zip->close();

        // Validasi kelengkapan file setelah ekstrak
        $files = File::files($targetDir);
        $hasConfig = false;
        $hasWeights = false;
        $totalBytes = 0;

        foreach ($files as $f) {
            $fname = $f->getFilename();
            $totalBytes += $f->getSize();
            if ($fname === 'config.json') {
                $hasConfig = true;
            }
            if (str_ends_with($fname, '.safetensors') || str_ends_with($fname, '.bin')) {
                $hasWeights = true;
            }
        }

        $sizeMb = round($totalBytes / (1024 * 1024), 2);

        // Jika file diekstrak ke dalam subfolder dalam ZIP, pindahkan ke root folder target
        if (!$hasConfig) {
            $subdirs = File::directories($targetDir);
            if (count($subdirs) === 1) {
                $nestedDir = $subdirs[0];
                $nestedFiles = File::files($nestedDir);
                foreach ($nestedFiles as $nf) {
                    File::move($nf->getPathname(), $targetDir . '/' . $nf->getFilename());
                    if ($nf->getFilename() === 'config.json') $hasConfig = true;
                    if (str_ends_with($nf->getFilename(), '.safetensors') || str_ends_with($nf->getFilename(), '.bin')) $hasWeights = true;
                }
                File::deleteDirectory($nestedDir);
            }
        }

        $isValid = $hasConfig && $hasWeights;

        // Baca hidden_size dari config.json jika ada
        $hiddenSize = 768;
        $configPath = $targetDir . '/config.json';
        if (File::exists($configPath)) {
            try {
                $configJson = json_decode(File::get($configPath), true);
                if (isset($configJson['hidden_size'])) {
                    $hiddenSize = (int)$configJson['hidden_size'];
                }
            } catch (\Exception $e) {
                // Gunakan default
            }
        }

        // Daftarkan ke database
        $model = AiModel::create([
            'name' => $request->input('name'),
            'folder_name' => $folderName,
            'description' => $request->input('description') ?: 'Model rekomendasi yang diunggah via Admin Panel Bertsi.',
            'version' => $request->input('version') ?: '1.0',
            'hidden_size' => $hiddenSize,
            'size_mb' => $sizeMb,
            'is_active' => false,
            'is_valid' => $isValid,
        ]);

        if (!$isValid) {
            return redirect()->route('admin.models.index')
                ->with('warning', "Model '{$model->name}' berhasil diekstrak ({$sizeMb} MB), namun file 'config.json' atau bobot model (.safetensors/.bin) belum lengkap. Pastikan file model valid sebelum diaktifkan.");
        }

        return redirect()->route('admin.models.index')
            ->with('success', "Model '{$model->name}' berhasil diunggah dan disimpan ke folder recsys/models/{$folderName} ({$sizeMb} MB).");
    }

    /**
     * Edit / Update Model AI (Rename informasi & Up ulang file bobot model)
     */
    public function update(Request $request, $id)
    {
        $model = AiModel::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:120',
            'folder_name' => 'required|string|max:80|regex:/^[a-zA-Z0-9_\-]+$/|unique:ai_models,folder_name,' . $model->id,
            'version' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:500',
            'model_file' => 'nullable|file|mimes:zip|max:614400', // Opsional, maks 600MB
        ], [
            'folder_name.regex' => 'Nama folder hanya boleh berisi huruf, angka, underscore (_), atau strip (-).',
            'folder_name.unique' => 'Folder model dengan nama tersebut sudah digunakan oleh model lain.',
            'model_file.mimes' => 'File model harus dalam format arsip .ZIP.',
            'model_file.max' => 'Ukuran file ZIP maksimal 600MB.',
        ]);

        $oldFolderName = $model->folder_name;
        $newFolderName = trim($request->input('folder_name'));
        $modelsBasePath = base_path('../recsys/models');
        $oldPath = $modelsBasePath . '/' . $oldFolderName;
        $newPath = $modelsBasePath . '/' . $newFolderName;

        // 1. Rename folder fisik jika nama folder diubah
        if ($oldFolderName !== $newFolderName) {
            if (File::exists($newPath) && strtolower($oldFolderName) !== strtolower($newFolderName)) {
                return redirect()->back()->with('error', "Folder '{$newFolderName}' sudah ada di direktori recsys/models. Gunakan nama folder lain.");
            }

            if (File::exists($oldPath)) {
                File::moveDirectory($oldPath, $newPath);
            } else {
                File::makeDirectory($newPath, 0755, true);
            }

            // Jika model ini sedang aktif, perbarui active_model.json
            if ($model->is_active) {
                $activeConfigFile = base_path('../recsys/active_model.json');
                try {
                    File::put($activeConfigFile, json_encode([
                        'active_model' => $newFolderName,
                        'updated_at' => now()->toIso8601String(),
                    ], JSON_PRETTY_PRINT));
                } catch (\Exception $e) {
                    Log::warning("Gagal menulis active_model.json saat rename folder: " . $e->getMessage());
                }
            }
        }

        $targetDir = $newPath;
        if (!File::exists($targetDir)) {
            File::makeDirectory($targetDir, 0755, true);
        }

        $fileUploaded = false;

        // 2. Up Ulang File Model (.ZIP) jika ada file baru diunggah
        if ($request->hasFile('model_file')) {
            $file = $request->file('model_file');
            $zipPath = $file->getRealPath();

            $zip = new ZipArchive();
            if ($zip->open($zipPath) !== true) {
                return redirect()->back()->with('error', 'Gagal membuka file arsip ZIP. Pastikan file tidak rusak.');
            }

            // Ekstrak ke folder target (menimpa file lama)
            $zip->extractTo($targetDir);
            $zip->close();
            $fileUploaded = true;
        }

        // 3. Hitung ulang ukuran dan periksa validitas file di folder
        $files = File::files($targetDir);
        $hasConfig = false;
        $hasWeights = false;
        $totalBytes = 0;

        foreach ($files as $f) {
            $fname = $f->getFilename();
            $totalBytes += $f->getSize();
            if ($fname === 'config.json') $hasConfig = true;
            if (str_ends_with($fname, '.safetensors') || str_ends_with($fname, '.bin')) $hasWeights = true;
        }

        // Cek jika terekstrak dalam nested single directory
        if (!$hasConfig) {
            $subdirs = File::directories($targetDir);
            if (count($subdirs) === 1) {
                $nestedDir = $subdirs[0];
                $nestedFiles = File::files($nestedDir);
                foreach ($nestedFiles as $nf) {
                    File::move($nf->getPathname(), $targetDir . '/' . $nf->getFilename());
                    if ($nf->getFilename() === 'config.json') $hasConfig = true;
                    if (str_ends_with($nf->getFilename(), '.safetensors') || str_ends_with($nf->getFilename(), '.bin')) $hasWeights = true;
                }
                File::deleteDirectory($nestedDir);
            }
        }

        $sizeMb = round($totalBytes / (1024 * 1024), 2);
        $isValid = $hasConfig && $hasWeights;

        $hiddenSize = $model->hidden_size ?: 768;
        $configPath = $targetDir . '/config.json';
        if (File::exists($configPath)) {
            try {
                $cJson = json_decode(File::get($configPath), true);
                if (isset($cJson['hidden_size'])) {
                    $hiddenSize = (int)$cJson['hidden_size'];
                }
            } catch (\Exception $e) {
                // Gunakan default
            }
        }

        // 4. Update data di database
        $model->update([
            'name' => $request->input('name'),
            'folder_name' => $newFolderName,
            'description' => $request->input('description') ?? $model->description,
            'version' => $request->input('version') ?? $model->version,
            'hidden_size' => $hiddenSize,
            'size_mb' => $sizeMb > 0 ? $sizeMb : $model->size_mb,
            'is_valid' => $isValid,
        ]);

        // 5. Jika model yang diedit adalah model aktif dan ada file baru atau folder ganti nama, reload FastAPI jika online
        if ($model->is_active && ($fileUploaded || $oldFolderName !== $newFolderName)) {
            try {
                Http::timeout(20)->post("{$this->recsysUrl}/models/switch", [
                    'model_name' => $newFolderName,
                ]);
            } catch (\Exception $e) {
                Log::info("Gagal reload FastAPI saat update model: " . $e->getMessage());
            }
        }

        $msg = "Model '{$model->name}' berhasil diperbarui.";
        if ($fileUploaded) {
            $msg .= " File model berhasil diunggah ulang dan diekstrak ({$sizeMb} MB).";
        }

        return redirect()->route('admin.models.index')->with('success', $msg);
    }

    /**
     * Hapus Model dari Database dan Folder Fisik
     */
    public function destroy($id)
    {
        $model = AiModel::findOrFail($id);

        if ($model->is_active) {
            return redirect()->back()->with('error', 'Model yang sedang aktif tidak dapat dihapus. Silakan jadikan model lain sebagai model aktif terlebih dahulu.');
        }

        // Hapus folder fisik jika ada
        $folderPath = base_path('../recsys/models/' . $model->folder_name);
        if (File::exists($folderPath)) {
            File::deleteDirectory($folderPath);
        }

        $modelName = $model->name;
        $model->delete();

        return redirect()->route('admin.models.index')
            ->with('success', "Model '{$modelName}' dan foldernya berhasil dihapus.");
    }

    /**
     * Endpoint Pengujian Inferensi Singkat Model (Test Endpoint)
     */
    public function testInference(Request $request)
    {
        $text = $request->input('text', 'Mahasiswa berprestasi bidang teknologi dan sains komputer dengan IPK tinggi');

        try {
            $response = Http::timeout(10)->post("{$this->recsysUrl}/models/test", [
                'text' => $text,
            ]);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'data' => $response->json(),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Layanan RecSys merespon error: ' . ($response->json('detail') ?? $response->body()),
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi RecSys API: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Logika internal untuk memindai folder recsys/models
     */
    protected function performFolderScan(): int
    {
        $modelsBasePath = base_path('../recsys/models');
        if (!File::exists($modelsBasePath)) {
            File::makeDirectory($modelsBasePath, 0755, true);
            return 0;
        }

        $dirs = File::directories($modelsBasePath);
        $scannedCount = 0;

        foreach ($dirs as $dir) {
            $folderName = basename($dir);
            $files = File::files($dir);

            $hasConfig = false;
            $hasWeights = false;
            $totalBytes = 0;

            foreach ($files as $f) {
                $fname = $f->getFilename();
                $totalBytes += $f->getSize();
                if ($fname === 'config.json') $hasConfig = true;
                if (str_ends_with($fname, '.safetensors') || str_ends_with($fname, '.bin')) $hasWeights = true;
            }

            $sizeMb = round($totalBytes / (1024 * 1024), 2);
            $isValid = $hasConfig && $hasWeights;

            $hiddenSize = 768;
            $configPath = $dir . '/config.json';
            if ($hasConfig && File::exists($configPath)) {
                try {
                    $cJson = json_decode(File::get($configPath), true);
                    if (isset($cJson['hidden_size'])) {
                        $hiddenSize = (int)$cJson['hidden_size'];
                    }
                } catch (\Exception $e) {
                    // Ignore
                }
            }

            // Nama manusiawi jika baru
            $humanName = ucwords(str_replace(['_', '-'], ' ', $folderName));
            if (str_contains(strtolower($folderName), 'best_indobert_scholarship')) {
                $humanName = 'IndoBERT Scholarship Fine-Tuned (Default)';
            } elseif (str_contains(strtolower($folderName), 'best_indobert_base_96_gridsearch')) {
                $humanName = 'IndoBERT Base 96 GridSearch';
            }

            // Cek apakah sudah ada di DB
            $existing = AiModel::where('folder_name', $folderName)->first();
            if ($existing) {
                $existing->update([
                    'size_mb' => $sizeMb,
                    'is_valid' => $isValid,
                    'hidden_size' => $hiddenSize,
                ]);
            } else {
                $hasActive = AiModel::where('is_active', true)->exists();
                AiModel::create([
                    'name' => $humanName,
                    'folder_name' => $folderName,
                    'description' => "Model terdeteksi dari folder recsys/models/{$folderName}.",
                    'version' => '1.0',
                    'hidden_size' => $hiddenSize,
                    'size_mb' => $sizeMb,
                    'is_active' => !$hasActive, // jadikan aktif jika belum ada yang aktif
                    'is_valid' => $isValid,
                ]);
            }
            $scannedCount++;
        }

        return $scannedCount;
    }
}
