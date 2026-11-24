{{--
    Pop-up modal global untuk menggantikan alert() dan confirm() bawaan browser ("localhost says...").
    Menggunakan gaya kartu, warna, dan tombol yang sama dengan UI Bertsi (alert.blade.php & button.blade.php).
--}}
<div id="globalPopupModal" class="fixed inset-0 z-100 hidden items-center justify-center p-4" role="dialog"
    aria-modal="true" aria-labelledby="globalPopupTitle">
    <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-xs" data-popup-backdrop></div>

    <div id="globalPopupPanel"
        class="relative w-full max-w-md bg-white rounded-2xl border border-gray-200 shadow-xl overflow-hidden opacity-0 translate-y-4 scale-95 transition-all duration-200">
        <div class="p-6">
            <div class="flex items-start gap-3.5">
                <div id="globalPopupIconBox"
                    class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 mt-0.5 bg-amber-50/90 border-amber-200/80 text-amber-500">
                    <svg id="globalPopupIconSvg" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>

                <div class="flex-1 min-w-0">
                    <h3 id="globalPopupTitle" class="font-heading text-base sm:text-lg font-extrabold text-gray-900 leading-snug">
                        Peringatan
                    </h3>
                    <p id="globalPopupMessage" class="mt-1.5 text-xs sm:text-sm text-gray-600 leading-relaxed whitespace-pre-line"></p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button type="button" id="globalPopupCancelBtn"
                    class="hidden inline-flex items-center justify-center font-semibold rounded-xl text-sm px-4 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 shadow-xs transition-all cursor-pointer">
                    Batal
                </button>
                <button type="button" id="globalPopupConfirmBtn"
                    class="inline-flex items-center justify-center font-bold rounded-xl text-sm px-4 py-2 bg-primary hover:bg-primary-dark text-white shadow-xs transition-all cursor-pointer">
                    Mengerti
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('globalPopupModal');
        const panel = document.getElementById('globalPopupPanel');
        const backdrop = modal?.querySelector('[data-popup-backdrop]');
        const iconBox = document.getElementById('globalPopupIconBox');
        const iconSvg = document.getElementById('globalPopupIconSvg');
        const titleEl = document.getElementById('globalPopupTitle');
        const msgEl = document.getElementById('globalPopupMessage');
        const cancelBtn = document.getElementById('globalPopupCancelBtn');
        const confirmBtn = document.getElementById('globalPopupConfirmBtn');

        if (!modal) return;

        const TYPE_STYLES = {
            warning: {
                box: 'w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 mt-0.5 bg-amber-50/90 border-amber-200/80 text-amber-500',
                btn: 'inline-flex items-center justify-center font-bold rounded-xl text-sm px-4 py-2 bg-primary hover:bg-primary-dark text-white shadow-xs transition-all cursor-pointer',
                path: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                defaultTitle: 'Peringatan',
            },
            danger: {
                box: 'w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 mt-0.5 bg-rose-50/90 border-rose-200/80 text-rose-500',
                btn: 'inline-flex items-center justify-center font-bold rounded-xl text-sm px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white shadow-xs transition-all cursor-pointer',
                path: 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
                defaultTitle: 'Konfirmasi Hapus',
            },
            success: {
                box: 'w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 mt-0.5 bg-emerald-50/90 border-emerald-200/80 text-emerald-500',
                btn: 'inline-flex items-center justify-center font-bold rounded-xl text-sm px-4 py-2 bg-primary hover:bg-primary-dark text-white shadow-xs transition-all cursor-pointer',
                path: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                defaultTitle: 'Berhasil',
            },
            info: {
                box: 'w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 mt-0.5 bg-primary-subtle border-primary/20 text-primary',
                btn: 'inline-flex items-center justify-center font-bold rounded-xl text-sm px-4 py-2 bg-primary hover:bg-primary-dark text-white shadow-xs transition-all cursor-pointer',
                path: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                defaultTitle: 'Konfirmasi',
            },
        };

        let activeResolve = null;

        function closePopup(result) {
            panel.classList.add('opacity-0', 'translate-y-4', 'scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                if (activeResolve) {
                    const resolve = activeResolve;
                    activeResolve = null;
                    resolve(result);
                }
            }, 180);
        }

        function openPopup(message, { title, type = 'warning', isConfirm = false, confirmText, cancelText } = {}) {
            const style = TYPE_STYLES[type] || TYPE_STYLES.warning;

            iconBox.className = style.box;
            iconSvg.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="${style.path}" />`;
            titleEl.textContent = title || style.defaultTitle;
            msgEl.textContent = message;

            confirmBtn.className = style.btn;
            confirmBtn.textContent = confirmText || (isConfirm ? 'Ya, Lanjutkan' : 'Mengerti');

            if (isConfirm) {
                cancelBtn.classList.remove('hidden');
                cancelBtn.textContent = cancelText || 'Batal';
            } else {
                cancelBtn.classList.add('hidden');
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            requestAnimationFrame(() => {
                panel.classList.remove('opacity-0', 'translate-y-4', 'scale-95');
                confirmBtn.focus();
            });

            return new Promise((resolve) => {
                activeResolve = resolve;
            });
        }

        confirmBtn.addEventListener('click', () => closePopup(true));
        cancelBtn.addEventListener('click', () => closePopup(false));
        backdrop?.addEventListener('click', () => closePopup(false));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closePopup(false);
            }
        });

        window.showWarningPopup = function (message, options = {}) {
            return openPopup(message, { type: 'warning', ...options, isConfirm: false });
        };

        window.showConfirmPopup = function (message, options = {}) {
            return openPopup(message, { type: 'info', ...options, isConfirm: true });
        };

        // Tangani form yang memakai atribut data-confirm="..."
        document.addEventListener('submit', async function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            const message = form.dataset.confirm;
            if (!message) return;

            e.preventDefault();
            const ok = await window.showConfirmPopup(message, {
                title: form.dataset.confirmTitle || 'Konfirmasi',
                type: form.dataset.confirmType || 'warning',
                confirmText: form.dataset.confirmText || 'Ya, Lanjutkan',
            });
            if (ok) {
                delete form.dataset.confirm;
                form.submit();
            }
        });

        // Tangani tautan yang memakai atribut data-confirm-link="..."
        document.addEventListener('click', async function (e) {
            const link = e.target.closest('a[data-confirm-link]');
            if (!link) return;

            e.preventDefault();
            const ok = await window.showConfirmPopup(link.dataset.confirmLink, {
                title: link.dataset.confirmTitle || 'Meninggalkan Aplikasi',
                type: link.dataset.confirmType || 'warning',
                confirmText: link.dataset.confirmText || 'Ya, Lanjutkan',
                cancelText: link.dataset.cancelText || 'Batal',
            });
            if (ok) {
                if (link.target === '_blank') {
                    window.open(link.href, '_blank', 'noopener,noreferrer');
                } else {
                    window.location.href = link.href;
                }
            }
        });
    })();
</script>
