<div
    id="km-doc-lightbox"
    style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(9, 9, 11, 0.82); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: max(0.75rem, env(safe-area-inset-top, 0px)) max(0.75rem, env(safe-area-inset-right, 0px)) max(0.75rem, env(safe-area-inset-bottom, 0px)) max(0.75rem, env(safe-area-inset-left, 0px));"
    role="dialog"
    aria-modal="true"
    aria-labelledby="km-doc-lightbox-title"
>
    <div
        id="km-doc-lightbox-card"
        style="width: fit-content; min-width: min(320px, 100%); max-width: 100%; max-height: calc(100dvh - 1.5rem); display: flex; flex-direction: column; overflow: hidden; border-radius: 0.75rem; border: 1px solid var(--km-border); background: var(--km-surface); box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);"
    >
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.625rem 0.75rem; border-bottom: 1px solid var(--km-border); background: var(--km-surface);">
            <span id="km-doc-lightbox-title" style="flex: 1 1 auto; min-width: 0; color: var(--km-ink); font-size: 0.875rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></span>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0;">
                <button
                    type="button"
                    id="km-doc-lightbox-zoom"
                    class="km-touch-target km-focus-ring"
                    style="display: none; align-items: center; gap: 0.375rem; min-height: 2.25rem; padding: 0 0.625rem; border-radius: 0.5rem; border: 1px solid var(--km-border); background: var(--km-sidebar); color: var(--km-ink-strong); font-size: 0.75rem; font-weight: 600; cursor: pointer;"
                >Zoom 1.5×</button>
                <a
                    id="km-doc-lightbox-download"
                    href="#"
                    class="km-touch-target km-focus-ring"
                    style="display: none; align-items: center; gap: 0.375rem; min-height: 2.25rem; padding: 0 0.625rem; border-radius: 0.5rem; border: 1px solid var(--km-border); background: var(--km-sidebar); color: var(--km-ink-strong); font-size: 0.75rem; font-weight: 600; text-decoration: none; cursor: pointer;"
                >Download</a>
                <button
                    type="button"
                    id="km-doc-lightbox-close"
                    class="km-touch-target km-focus-ring"
                    aria-label="Close preview"
                    style="display: inline-flex; align-items: center; justify-content: center; min-width: 2.25rem; min-height: 2.25rem; border-radius: 0.5rem; border: 1px solid var(--km-border); background: var(--km-sidebar); color: var(--km-ink); font-size: 1.125rem; line-height: 1; cursor: pointer;"
                >&times;</button>
            </div>
        </div>

        <div
            id="km-doc-lightbox-stage"
            style="position: relative; flex: 1 1 auto; max-height: calc(90dvh - 3.25rem); overflow: auto; display: flex; align-items: center; justify-content: center; padding: 0; background: transparent;"
        >
            <div
                id="km-doc-lightbox-loading"
                style="display: none; align-items: center; justify-content: center; gap: 0.5rem; padding: 1.5rem 2.5rem; color: var(--km-ink-muted); font-size: 0.875rem; font-weight: 500;"
            >
                Loading document…
            </div>
            <div
                id="km-doc-lightbox-error"
                style="display: none; flex-direction: column; align-items: center; justify-content: center; gap: 0.75rem; padding: 1.5rem 2.5rem; color: var(--km-ink-muted); font-size: 0.875rem; font-weight: 500; text-align: center;"
            >
                <span>Preview unavailable for this file.</span>
                <a
                    id="km-doc-lightbox-error-link"
                    href="#"
                    target="_blank"
                    rel="noopener"
                    class="km-focus-ring"
                    style="display: inline-flex; align-items: center; min-height: 2.25rem; padding: 0 0.75rem; border-radius: 0.5rem; border: 1px solid var(--km-border); background: var(--km-sidebar); color: var(--km-ink-strong); font-size: 0.75rem; font-weight: 600; text-decoration: none;"
                >Open in new tab</a>
            </div>
            <img
                id="km-doc-lightbox-img"
                src=""
                alt="Document preview"
                decoding="async"
                style="display: none; width: auto; height: auto; max-width: 100%; max-height: calc(90dvh - 3.25rem); object-fit: contain;"
            />
            <iframe
                id="km-doc-lightbox-frame"
                src=""
                title="Document preview"
                style="display: none; width: min(900px, calc(100vw - 2rem)); max-width: 100%; height: calc(90dvh - 3.25rem); min-height: min(480px, 60dvh); border: none; background: #ffffff;"
            ></iframe>
        </div>
    </div>
</div>

<script>
    (() => {
        if (window.__kmDocLightboxBound) return;
        window.__kmDocLightboxBound = true;

        const prefetched = new Set();
        let zoomed = false;
        let lastFocused = null;

        const getFocusable = (modal) => Array.from(
            modal.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])')
        ).filter((el) => el.offsetParent !== null);

        const setZoom = (next) => {
            zoomed = next;
            const img = document.getElementById('km-doc-lightbox-img');
            const stage = document.getElementById('km-doc-lightbox-stage');
            const zoomBtn = document.getElementById('km-doc-lightbox-zoom');
            if (!img) return;
            if (zoomed) {
                const targetWidth = img.naturalWidth ? Math.round(img.naturalWidth * 1.5) : null;
                img.style.width = targetWidth ? `${targetWidth}px` : '150%';
                img.style.height = 'auto';
                img.style.maxWidth = 'none';
                img.style.maxHeight = 'none';
                img.style.transform = 'none';
                if (stage) stage.style.alignItems = img.offsetHeight > stage.clientHeight ? 'flex-start' : 'center';
                if (zoomBtn) zoomBtn.textContent = 'Fit';
            } else {
                img.style.width = 'auto';
                img.style.height = (img.naturalHeight && img.naturalHeight < 520) ? 'min(72vh, 560px)' : 'auto';
                img.style.maxWidth = '100%';
                img.style.maxHeight = 'calc(90dvh - 3.25rem)';
                img.style.transform = 'none';
                if (stage) stage.style.alignItems = 'center';
                if (zoomBtn) zoomBtn.textContent = 'Zoom 1.5×';
            }
        };

        const close = async () => {
            const modal = document.getElementById('km-doc-lightbox');
            const img = document.getElementById('km-doc-lightbox-img');
            const frame = document.getElementById('km-doc-lightbox-frame');
            const loading = document.getElementById('km-doc-lightbox-loading');
            const error = document.getElementById('km-doc-lightbox-error');
            if (!modal || modal.style.display === 'none') return;

            modal.setAttribute('data-closing', '');
            const animations = typeof modal.getAnimations === 'function' ? modal.getAnimations({ subtree: true }) : [];
            if (animations.length > 0) {
                await Promise.race([
                    Promise.allSettled(animations.map((a) => a.finished)),
                    new Promise((r) => setTimeout(r, 250)),
                ]);
            }

            if (modal.hasAttribute('data-closing')) {
                modal.removeAttribute('data-closing');
                modal.style.display = 'none';
                setZoom(false);
                if (loading) loading.style.display = 'none';
                if (error) error.style.display = 'none';
                if (img) img.src = '';
                if (frame) frame.src = '';
                if (lastFocused && typeof lastFocused.focus === 'function') {
                    lastFocused.focus();
                }
                lastFocused = null;
            }
        };

        const open = (url, title, isPdf = null, downloadUrl = null) => {
            const modal = document.getElementById('km-doc-lightbox');
            const titleEl = document.getElementById('km-doc-lightbox-title');
            const img = document.getElementById('km-doc-lightbox-img');
            const frame = document.getElementById('km-doc-lightbox-frame');
            const loading = document.getElementById('km-doc-lightbox-loading');
            const error = document.getElementById('km-doc-lightbox-error');
            const errorLink = document.getElementById('km-doc-lightbox-error-link');
            const zoomBtn = document.getElementById('km-doc-lightbox-zoom');
            const downloadEl = document.getElementById('km-doc-lightbox-download');
            if (!modal || !url) return;

            modal.removeAttribute('data-closing');

            setZoom(false);
            if (titleEl) titleEl.textContent = title || 'Document Preview';

            if (downloadEl) {
                if (downloadUrl) {
                    downloadEl.href = downloadUrl;
                    downloadEl.style.display = 'inline-flex';
                } else {
                    downloadEl.style.display = 'none';
                }
            }

            if (error) error.style.display = 'none';
            if (errorLink) errorLink.href = url;

            const showError = () => {
                if (loading) loading.style.display = 'none';
                if (error) error.style.display = 'flex';
            };

            // Never leave the spinner up forever if the browser silently stalls.
            if (window.__kmDocLightboxTimer) clearTimeout(window.__kmDocLightboxTimer);
            window.__kmDocLightboxTimer = setTimeout(showError, 15000);

            const done = () => {
                if (window.__kmDocLightboxTimer) {
                    clearTimeout(window.__kmDocLightboxTimer);
                    window.__kmDocLightboxTimer = null;
                }
                if (loading) loading.style.display = 'none';
            };

            const cleanPath = url.split('?')[0].toLowerCase();
            const renderAsPdf = isPdf !== null ? Boolean(isPdf) : cleanPath.endsWith('.pdf');

            if (loading) loading.style.display = 'flex';

            if (renderAsPdf) {
                if (zoomBtn) zoomBtn.style.display = 'none';
                if (img) img.style.display = 'none';
                if (frame) {
                    frame.style.display = 'none';
                    frame.onload = () => {
                        done();
                        frame.style.display = 'block';
                    };
                    frame.onerror = showError;
                    frame.src = url;
                }
            } else {
                if (zoomBtn) zoomBtn.style.display = 'inline-flex';
                if (frame) frame.style.display = 'none';
                if (img) {
                    img.style.display = 'none';
                    img.onload = () => {
                        done();
                        if (img.naturalHeight && img.naturalHeight < 520) {
                            img.style.height = 'min(72vh, 560px)';
                            img.style.width = 'auto';
                        } else {
                            img.style.height = 'auto';
                            img.style.width = 'auto';
                        }
                        if (titleEl && img.naturalWidth && img.naturalWidth < 400) {
                            titleEl.textContent = `${title || 'Document Preview'} (${img.naturalWidth}×${img.naturalHeight} — low-res source)`;
                        }
                        img.style.display = 'block';
                    };
                    img.onerror = showError;
                    img.src = url;
                    if (img.complete && img.naturalWidth > 0) {
                        done();
                        img.style.display = 'block';
                    }
                }
            }

            modal.style.display = 'flex';
            lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            requestAnimationFrame(() => {
                document.getElementById('km-doc-lightbox-close')?.focus();
            });
        };

        document.addEventListener('pointerenter', (event) => {
            const btn = event.target.closest?.('[data-km-doc-url]');
            if (!btn || btn.getAttribute('data-km-doc-pdf') === '1') return;
            const url = btn.getAttribute('data-km-doc-url');
            if (!url || prefetched.has(url)) return;
            prefetched.add(url);
            const pre = new Image();
            pre.src = url;
        }, true);

        document.addEventListener('click', (event) => {
            const modal = document.getElementById('km-doc-lightbox');
            if (modal && modal.style.display === 'flex') {
                if (event.target === modal || event.target.closest('#km-doc-lightbox-close')) {
                    close();
                    return;
                }
                if (event.target.closest('#km-doc-lightbox-zoom')) {
                    setZoom(!zoomed);
                    return;
                }
            }

            const previewBtn = event.target.closest('[data-km-doc-url], a.km-doc-view-link, a[href*="/portal/my-documents/"]:not([href*="download=1"])');
            if (previewBtn) {
                const url = previewBtn.getAttribute('data-km-doc-url') || previewBtn.getAttribute('href');
                if (url) {
                    event.preventDefault();
                    const title = previewBtn.getAttribute('data-km-doc-title') || previewBtn.getAttribute('title') || 'Document Preview';
                    const isPdf = previewBtn.getAttribute('data-km-doc-pdf') === '1' || url.includes('pdf=1');
                    const downloadUrl = previewBtn.getAttribute('data-km-doc-download') || (url + (url.includes('?') ? '&' : '?') + 'download=1');
                    open(url, title, isPdf, downloadUrl);
                    return;
                }
            }

            const item = event.target.closest('.km-doc-upload .filepond--item');
            if (!item) return;

            if (event.target.closest('button, .filepond--action-remove-item')) {
                return;
            }

            const downloadLink = item.querySelector('a.filepond--download-icon');
            const downloadUrl = downloadLink?.getAttribute('href') || null;
            const previewImg = item.querySelector('.filepond--image-preview img, img');
            const canvas = item.querySelector('.filepond--image-preview canvas, canvas');
            const url = downloadUrl || previewImg?.getAttribute('src') || (canvas ? canvas.toDataURL() : null);
            if (!url) return;

            event.preventDefault();
            event.stopPropagation();

            const title = item.querySelector('.filepond--file-info-main')?.textContent?.trim() || 'Photo Preview';
            open(url, title, null, downloadUrl);
        }, true);

        document.addEventListener('keydown', (event) => {
            const modal = document.getElementById('km-doc-lightbox');
            if (!modal || modal.style.display !== 'flex') return;

            if (event.key === 'Escape') {
                close();
                return;
            }

            if (event.key === 'Tab') {
                const focusable = getFocusable(modal);
                if (focusable.length === 0) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    })();
</script>