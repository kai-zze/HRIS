<script>
    (() => {
        const enhance = () => {
            document.querySelectorAll('.fi-simple-main .fi-input-wrp-actions button').forEach((btn) => {
                const input = btn.closest('.fi-input-wrp')?.querySelector('input');
                if (!input) return;

                const syncLabel = () => {
                    const isHidden = input.getAttribute('type') === 'password';
                    btn.setAttribute('aria-label', isHidden ? 'Show password' : 'Hide password');
                };

                syncLabel();

                if (!btn.dataset.kmBound) {
                    btn.dataset.kmBound = '1';
                    btn.addEventListener('click', () => requestAnimationFrame(syncLabel));
                }
            });

            document.querySelectorAll('.fi-simple-main .fi-fo-field-wrp-error-message').forEach((err, index) => {
                err.setAttribute('role', 'alert');
                if (!err.id) {
                    err.id = `km-field-error-${index + 1}`;
                }
                const field = err.closest('.fi-fo-field-wrp')?.querySelector('input, select');
                if (field) {
                    field.setAttribute('aria-describedby', err.id);
                    field.setAttribute('aria-invalid', 'true');
                }
            });
        };

        window.kmAuthEnhance = enhance;
        enhance();

        if (!window.__kmAuthBound) {
            window.__kmAuthBound = true;

            // Sync browser-autofilled inputs with Livewire and show loading label on Sign In submit.
            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!form || !form.closest('.fi-simple-main')) return;
                form.querySelectorAll('input').forEach((input) => {
                    if (input.value && input.type !== 'checkbox' && input.type !== 'hidden') {
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                const submitBtn = form.querySelector('button[type="submit"]');
                const label = submitBtn?.querySelector('.fi-btn-label');
                if (label && label.textContent.trim() === 'Sign in to workspace') {
                    label.dataset.kmOriginal = label.textContent;
                    label.textContent = 'Signing in...';
                }
            }, true);

            document.addEventListener('livewire:navigated', () => {
                if (window.kmAuthEnhance) window.kmAuthEnhance();
            });

            const bindHook = () => {
                if (!window.Livewire || typeof window.Livewire.hook !== 'function') return;
                window.Livewire.hook('morph.updated', () => {
                    requestAnimationFrame(() => {
                        document.querySelectorAll('.fi-simple-main button[type="submit"] .fi-btn-label[data-km-original]').forEach((label) => {
                            label.textContent = label.dataset.kmOriginal;
                            delete label.dataset.kmOriginal;
                        });
                        if (window.kmAuthEnhance) window.kmAuthEnhance();
                    });
                });
            };

            if (window.Livewire) {
                bindHook();
            } else {
                document.addEventListener('livewire:init', bindHook, { once: true });
            }
        }
    })();
</script>
