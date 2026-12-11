<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — Panduan Belajar Bertsi</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
    <style>
        :root {
            --primary: #9B8EC7;
            --primary-dark: #7E6EB2;
            --primary-subtle: #F3F1F9;
            --cream: #F8F5F0;
            --surface: #FFFFFF;
            --text: #1F2937;
            --muted: #6B7280;
            --border: #E5E7EB;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', system-ui, -apple-system, Roboto, sans-serif;
            background: var(--cream);
            color: var(--text);
            line-height: 1.7;
        }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
            padding: 12px 20px;
        }
        .topbar-inner {
            max-width: 960px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            color: var(--primary-dark);
            background: var(--primary-subtle);
            padding: 7px 14px;
            border-radius: 10px;
        }
        .back-btn:hover { background: #E9E4F5; }
        .file-badge {
            font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
            font-size: 12px;
            color: var(--muted);
            background: #F3F4F6;
            padding: 4px 10px;
            border-radius: 8px;
        }
        .doc-container {
            max-width: 960px;
            margin: 28px auto 64px;
            padding: 0 20px;
        }
        .doc-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 32px 36px;
            box-shadow: 0 4px 20px rgba(17, 24, 39, 0.04);
        }
        @media (max-width: 640px) {
            .doc-card { padding: 20px 18px; }
        }
        .markdown-body h1 { font-size: 26px; margin-top: 0; padding-bottom: 10px; border-bottom: 2px solid var(--primary-subtle); color: #111827; }
        .markdown-body h2 { font-size: 20px; margin-top: 32px; padding-bottom: 6px; border-bottom: 1px solid var(--border); color: #111827; }
        .markdown-body h3 { font-size: 16px; margin-top: 22px; color: var(--primary-dark); }
        .markdown-body a { color: var(--primary-dark); font-weight: 600; text-decoration: none; }
        .markdown-body a:hover { text-decoration: underline; }
        .markdown-body p { margin: 12px 0; }
        .markdown-body ul, .markdown-body ol { padding-left: 22px; }
        .markdown-body li { margin: 4px 0; }
        .markdown-body code {
            font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
            font-size: 0.88em;
            background: #F3F4F6;
            color: #111827;
            padding: 2px 6px;
            border-radius: 6px;
        }
        .markdown-body pre {
            background: #1E293B;
            color: #F8FAFC;
            padding: 16px 18px;
            border-radius: 12px;
            overflow-x: auto;
            font-size: 13px;
            line-height: 1.55;
        }
        .markdown-body pre code {
            background: transparent;
            color: inherit;
            padding: 0;
        }
        .markdown-body table {
            width: 100%;
            border-collapse: collapse;
            margin: 16px 0;
            font-size: 13.5px;
            display: block;
            overflow-x: auto;
        }
        .markdown-body th, .markdown-body td {
            border: 1px solid var(--border);
            padding: 9px 12px;
            text-align: left;
            vertical-align: top;
        }
        .markdown-body th {
            background: var(--primary-subtle);
            color: #111827;
            font-weight: 700;
        }
        .markdown-body tr:nth-child(even) td { background: #FAFAFA; }
        .markdown-body blockquote {
            margin: 16px 0;
            padding: 12px 16px;
            border-left: 4px solid var(--primary);
            background: var(--primary-subtle);
            border-radius: 0 10px 10px 0;
            color: #374151;
        }
        .markdown-body details {
            margin: 16px 0;
            padding: 12px 16px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: #F9FAFB;
        }
        .markdown-body summary {
            cursor: pointer;
            font-weight: 700;
            color: var(--primary-dark);
        }
        .markdown-body hr {
            border: 0;
            border-top: 1px solid var(--border);
            margin: 26px 0;
        }
        .mermaid {
            margin: 18px 0;
            padding: 16px;
            background: #FFFFFF;
            border: 1px solid var(--border);
            border-radius: 12px;
            text-align: center;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="back-btn" href="{{ route('docs.index') }}">&larr; Dashboard Panduan Belajar</a>
            <span class="file-badge">docs/panduan-belajar/{{ $filePath }}</span>
        </div>
    </header>

    <main class="doc-container">
        <article class="doc-card markdown-body">
            {!! $htmlContent !!}
        </article>
    </main>

    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"
        onload="renderMathInElement(document.querySelector('.markdown-body'), { delimiters: [{left: '$$', right: '$$', display: true}, {left: '$', right: '$', display: false}], throwOnError: false });"></script>
    <script type="module">
        // Ubah blok kode ```mermaid menjadi elemen diagram yang dirender otomatis
        const mermaidBlocks = document.querySelectorAll('pre > code.language-mermaid');
        if (mermaidBlocks.length > 0) {
            mermaidBlocks.forEach((codeEl) => {
                const div = document.createElement('div');
                div.className = 'mermaid';
                div.textContent = codeEl.textContent;
                codeEl.parentElement.replaceWith(div);
            });
            try {
                const { default: mermaid } = await import('https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.esm.min.mjs');
                mermaid.initialize({ startOnLoad: false, theme: 'neutral' });
                await mermaid.run({ querySelector: '.mermaid' });
            } catch (e) {
                console.warn('Mermaid gagal dimuat (offline):', e);
            }
        }
    </script>
</body>
</html>
