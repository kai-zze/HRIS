<script>
    (() => {
        const strengthLabels = ['', 'Weak', 'Fair', 'Good', 'Strong'];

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

        const updateStrength = (value) => {
            document.querySelectorAll('[data-km-strength]').forEach((box) => {
                const checks = {
                    length: value.length >= 8,
                    case: /[a-z]/.test(value) && /[A-Z]/.test(value),
                    number: /\d/.test(value),
                    symbol: /[^A-Za-z0-9]/.test(value),
                };
                const level = value.length === 0 ? 0 : Object.values(checks).filter(Boolean).length;

                box.dataset.level = String(level);
                box.querySelectorAll('[data-rule]').forEach((li) => {
                    li.classList.toggle('is-met', Boolean(checks[li.dataset.rule]));
                });

                const label = box.querySelector('[data-km-strength-label]');
                if (label) {
                    label.textContent = level === 0 ? '' : `Password strength: ${strengthLabels[level]}`;
                }
            });
        };

        window.kmAuthEnhance = enhance;
        enhance();

        if (!window.__kmAuthBound) {
            window.__kmAuthBound = true;

            // Sync browser-autofilled inputs with Livewire before form submission.
            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!form || !form.closest('.fi-simple-main')) return;
                form.querySelectorAll('input').forEach((input) => {
                    if (input.value && input.type !== 'checkbox' && input.type !== 'hidden') {
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            }, true);

            document.addEventListener('input', (event) => {
                if (event.target && event.target.id === 'form.password' && document.querySelector('[data-km-strength]')) {
                    updateStrength(event.target.value || '');
                }
            });

            document.addEventListener('livewire:navigated', () => {
                if (window.kmAuthEnhance) window.kmAuthEnhance();
            });

            const bindHook = () => {
                if (!window.Livewire || typeof window.Livewire.hook !== 'function') return;
                window.Livewire.hook('morph.updated', () => {
                    requestAnimationFrame(() => {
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
