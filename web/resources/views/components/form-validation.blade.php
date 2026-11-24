{{--
    Mengganti tooltip validasi bawaan browser ("Please fill out this field.")
    dengan pesan warning inline Bahasa Indonesia yang sesuai dengan CSS komponen input/select/textarea Bertsi.
--}}
<script>
    (function () {
        const ERROR_BORDER = ['border-rose-300', 'focus:border-rose-500', 'focus:ring-rose-200'];
        const NORMAL_BORDER = ['border-gray-200', 'hover:border-primary/50', 'focus:border-primary', 'focus:ring-primary/20'];

        function getFieldLabel(el) {
            const container = el.closest('.space-y-1\\.5, .space-y-1') || el.parentElement;
            const labelEl = container?.querySelector('label');
            if (!labelEl) return 'Kolom ini';
            return labelEl.textContent.replace(/\*/g, '').trim() || 'Kolom ini';
        }

        function getIndonesianMessage(el) {
            const v = el.validity;
            const label = getFieldLabel(el);
            if (v.valueMissing) {
                return `${label} wajib diisi.`;
            }
            if (v.typeMismatch) {
                if (el.type === 'email') return 'Format alamat email tidak valid.';
                if (el.type === 'url') return 'Format URL harus valid (contoh: https://...).';
                return `Format ${label.toLowerCase()} tidak valid.`;
            }
            if (v.tooShort) {
                return `${label} minimal harus ${el.minLength} karakter.`;
            }
            if (v.tooLong) {
                return `${label} maksimal ${el.maxLength} karakter.`;
            }
            if (v.patternMismatch) {
                return `Format ${label.toLowerCase()} tidak sesuai.`;
            }
            return `${label} belum valid.`;
        }

        function showFieldError(el, message) {
            el.classList.remove(...NORMAL_BORDER);
            el.classList.add(...ERROR_BORDER);

            const wrapper = el.closest('.relative') || el;
            const parent = wrapper.parentElement;
            if (!parent) return;

            // Sembunyikan helper text sementara jika ada
            const helper = parent.querySelector('p.text-gray-500:not([data-js-error])');
            if (helper) {
                helper.dataset.wasHelper = '1';
                helper.classList.add('hidden');
            }

            let errEl = parent.querySelector('p[data-js-error]');
            if (!errEl) {
                errEl = document.createElement('p');
                errEl.dataset.jsError = '1';
                errEl.className = 'text-xs font-medium text-rose-600 mt-1 flex items-center gap-1';
                errEl.innerHTML = `
                    <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <span class="js-err-text"></span>
                `;
                wrapper.insertAdjacentElement('afterend', errEl);
            }
            errEl.querySelector('.js-err-text').textContent = message;
        }

        function clearFieldError(el) {
            el.classList.remove(...ERROR_BORDER);
            el.classList.add(...NORMAL_BORDER);

            const wrapper = el.closest('.relative') || el;
            const parent = wrapper.parentElement;
            if (!parent) return;

            const errEl = parent.querySelector('p[data-js-error]');
            if (errEl) errEl.remove();

            const helper = parent.querySelector('p[data-was-helper="1"]');
            if (helper) {
                helper.classList.remove('hidden');
                delete helper.dataset.wasHelper;
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('form').forEach((form) => {
                form.noValidate = true;
            });
        });

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            form.noValidate = true;

            if (form.checkValidity()) return;

            e.preventDefault();
            e.stopImmediatePropagation();

            let firstInvalid = null;
            form.querySelectorAll('input, select, textarea').forEach((el) => {
                if (el.disabled || el.type === 'hidden') return;
                if (!el.validity.valid) {
                    showFieldError(el, getIndonesianMessage(el));
                    if (!firstInvalid && el.offsetParent !== null) {
                        firstInvalid = el;
                    }
                } else {
                    clearFieldError(el);
                }
            });

            if (firstInvalid) {
                firstInvalid.focus();
            }
        }, true);

        ['input', 'change'].forEach((evt) => {
            document.addEventListener(evt, function (e) {
                const el = e.target;
                if (!(el instanceof HTMLInputElement || el instanceof HTMLSelectElement || el instanceof HTMLTextAreaElement)) return;
                const wrapper = el.closest('.relative') || el;
                if (wrapper.parentElement?.querySelector('p[data-js-error]')) {
                    if (el.validity.valid) {
                        clearFieldError(el);
                    } else {
                        showFieldError(el, getIndonesianMessage(el));
                    }
                }
            });
        });
    })();
</script>
