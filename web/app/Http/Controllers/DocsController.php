<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DocsController extends Controller
{
    /**
     * Tampilkan dashboard utama panduan belajar (index.html).
     */
    public function index()
    {
        $indexPath = base_path('../docs/panduan-belajar/index.html');

        if (!File::exists($indexPath)) {
            abort(404, 'File index.html panduan belajar tidak ditemukan.');
        }

        $html = File::get($indexPath);
        $baseTag = '<base href="' . e(url('/docs/panduan-belajar')) . '/">';
        $html = str_replace('<head>', "<head>\n  {$baseTag}", $html);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    /**
     * Tampilkan file Markdown (.md) atau HTML di dalam docs/panduan-belajar/ secara rapi di browser.
     */
    public function show(string $path)
    {
        $baseDir = realpath(base_path('../docs/panduan-belajar'));
        if ($baseDir === false) {
            abort(404, 'Direktori panduan belajar tidak ditemukan.');
        }

        $targetPath = realpath($baseDir . DIRECTORY_SEPARATOR . $path);

        // Cegah directory traversal keluar dari folder docs/panduan-belajar
        if ($targetPath === false || !str_starts_with($targetPath, $baseDir . DIRECTORY_SEPARATOR) || !File::isFile($targetPath)) {
            abort(404, 'Halaman dokumentasi tidak ditemukan.');
        }

        if (str_ends_with(strtolower($targetPath), '.html')) {
            return response(File::get($targetPath), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        }

        if (!str_ends_with(strtolower($targetPath), '.md')) {
            abort(404);
        }

        $rawMarkdown = File::get($targetPath);
        $htmlContent = Str::markdown($rawMarkdown);

        // Ambil judul dari heading H1 pertama jika ada
        $title = basename($targetPath, '.md');
        if (preg_match('/^#\s+(.+)$/m', $rawMarkdown, $matches)) {
            $title = trim($matches[1]);
        }

        return view('docs.show', [
            'title' => $title,
            'filePath' => str_replace('\\', '/', $path),
            'htmlContent' => $htmlContent,
        ]);
    }
}
