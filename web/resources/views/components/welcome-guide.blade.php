{{--
    Pop-up selamat datang untuk siswa.
    - Muncul otomatis saat siswa login (sekali per sesi browser).
    - Jika dicentang "Jangan tampilkan lagi", pop-up tidak akan muncul lagi di browser ini.
--}}
@php
    $welcomeKey = 'bertsi_welcome_hidden_' . Auth::id();
    $welcomeSteps = [
        ['title' => 'Lengkapi Profil Diri', 'desc' => 'Jawab 6 pertanyaan singkat tentang dirimu.'],
        ['title' => 'Lihat Rekomendasi', 'desc' => 'Beasiswa diurutkan dari yang paling sesuai.'],
        ['title' => 'Buka Detail', 'desc' => 'Baca persyaratan & batas waktu pendaftaran.'],
        ['title' => 'Daftar di Situs Resmi', 'desc' => 'Klik "Link Beasiswa" untuk mendaftar.'],
    ];
@endphp

<div id="welcomeGuideModal" class="fixed inset-0 z-100 hidden items-center justify-center p-4" role="dialog"
    aria-modal="true" aria-labelledby="welcomeGuideTitle">
    <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-xs" data-welcome-close></div>

    <div id="welcomeGuidePanel"
        class="relative w-full max-w-lg bg-white rounded-2xl border border-gray-200 shadow-xl overflow-hidden opacity-0 translate-y-4 scale-95 transition-all duration-300">
        <button type="button" data-welcome-close id="welcomeGuideCloseBtn"
            class="absolute top-3 right-3 p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-colors"
            aria-label="Tutup">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div class="p-6 sm:p-8">
            <div class="flex items-center gap-4 mb-5">
                <img src="{{ asset('images/mascot/Happy.png') }}" alt="Maskot Bertsi"
                    class="h-16 w-auto object-contain select-none">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-primary-dark">Selamat datang</span>
                    <h2 id="welcomeGuideTitle" class="font-heading text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                        Halo, {{ Str::of(Auth::user()->nama_lengkap ?: 'Siswa')->explode(' ')->first() }}!
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-500">Begini cara menemukan beasiswa yang cocok untukmu:</p>
                </div>
            </div>

            <ol class="space-y-2.5 mb-6">
                @foreach ($welcomeSteps as $i => $s)
                    <li class="flex items-start gap-3 p-3 rounded-xl bg-gray-50/70 border border-gray-100">
                        <span
                            class="w-7 h-7 rounded-lg bg-primary text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                            {{ $i + 1 }}
                        </span>
                        <div>
                            <p class="text-sm font-bold text-gray-900 leading-tight">{{ $s['title'] }}</p>
                            <p class="text-xs text-gray-600">{{ $s['desc'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <label for="welcomeGuideDontShow" class="inline-flex items-center gap-2 text-xs text-gray-600 cursor-pointer select-none">
                    <input type="checkbox" id="welcomeGuideDontShow"
                        class="w-4 h-4 rounded border-gray-300 text-primary accent-primary">
                    Jangan tampilkan lagi
                </label>
                <div class="flex items-center gap-2">
                    <a href="{{ route('guide.index') }}" id="welcomeGuideFullLink" data-welcome-close
                        class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-primary-dark hover:bg-primary-subtle transition-colors">
                        Panduan Lengkap
                    </a>
                    <button type="button" data-welcome-close id="welcomeGuideStartBtn"
                        class="px-4 py-2 rounded-xl bg-primary text-white text-xs sm:text-sm font-bold hover:bg-primary-dark transition-colors">
                        Mengerti, Mulai!
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const STORAGE_KEY = @json($welcomeKey);
        const modal = document.getElementById('welcomeGuideModal');
        const panel = document.getElementById('welcomeGuidePanel');
        const dontShow = document.getElementById('welcomeGuideDontShow');
        if (!modal) return;

        let hidden = false;
        try {
            hidden = localStorage.getItem(STORAGE_KEY) === '1' || sessionStorage.getItem(STORAGE_KEY) === '1';
        } catch (e) { }
        if (hidden) return;

        function open() {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            requestAnimationFrame(() => {
                panel.classList.remove('opacity-0', 'translate-y-4', 'scale-95');
            });
        }

        function close() {
            try {
                sessionStorage.setItem(STORAGE_KEY, '1');
                if (dontShow.checked) localStorage.setItem(STORAGE_KEY, '1');
            } catch (e) { }
            panel.classList.add('opacity-0', 'translate-y-4', 'scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 250);
        }

        modal.querySelectorAll('[data-welcome-close]').forEach(el => el.addEventListener('click', close));
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) close();
        });

        setTimeout(open, 400);
    })();
</script>
