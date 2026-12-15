<div
    id="km-doc-lightbox"
    style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(2px); align-items: center; justify-content: center; padding: 1.5rem;"
    role="dialog"
    aria-modal="true"
    aria-label="Document Preview"
>
    <div style="position: relative; max-width: 92vw; max-height: 90vh; display: flex; flex-direction: column; align-items: center; gap: 0.75rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; width: 100%; gap: 1rem;">
            <span id="km-doc-lightbox-title" style="color: #f8fafc; font-size: 0.875rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></span>
            <button
                type="button"
                id="km-doc-lightbox-close"
                aria-label="Close preview"
                style="display: inline-flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: 9999px; border: 1px solid rgba(255,255,255,0.25); background: rgba(15,23,42,0.7); color: #ffffff; font-size: 1.125rem; line-height: 1; cursor: pointer;"
            >&times;</button>
        </div>
        <img
            id="km-doc-lightbox-img"
            src=""
            alt="Document preview"
            style="display: none; max-width: 90vw; max-height: 82vh; width: auto; height: auto; object-fit: contain; border-radius: 0.5rem; background: #ffffff; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);"
        />
        <iframe
            id="km-doc-lightbox-frame"
            src=""
            title="Document preview"
            style="display: none; width: min(860px, 90vw); height: 82vh; border: none; border-radius: 0.5rem; background: #ffffff; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);"
        ></iframe>
    </div>
</div>

<script>
    (() => {
        if (window.__kmDocLightboxBound) return;
        window.__kmDocLightboxBound = true;

        const close = () => {
            const modal = document.getElementById('km-doc-lightbox');
            const img = document.getElementById('km-doc-lightbox-img');
            const frame = document.getElementById('km-doc-lightbox-frame');
            if (!modal) return;
            modal.style.display = 'none';
            if (img) img.src = '';
            if (frame) frame.src = '';
        };

        const open = (url, title) => {
            const modal = document.getElementById('km-doc-lightbox');
            const titleEl = document.getElementById('km-doc-lightbox-title');
            const img = document.getElementById('km-doc-lightbox-img');
            const frame = document.getElementById('km-doc-lightbox-frame');
            if (!modal || !url) return;

            if (titleEl) titleEl.textContent = title || 'Document Preview';

            const cleanPath = url.split('?')[0].toLowerCase();
            if (cleanPath.endsWith('.pdf')) {
                if (img) img.style.display = 'none';
                if (frame) {
                    frame.src = url;
                    frame.style.display = 'block';
                }
            } else {
                if (frame) frame.style.display = 'none';
                if (img) {
                    img.src = url;
                    img.style.display = 'block';
                }
            }

            modal.style.display = 'flex';
        };

        document.addEventListener('click', (event) => {
            const modal = document.getElementById('km-doc-lightbox');
            if (modal && modal.style.display === 'flex') {
                if (event.target === modal || event.target.closest('#km-doc-lightbox-close')) {
                    close();
                    return;
                }
            }

            const item = event.target.closest('.km-doc-upload .filepond--item');
            if (!item) return;

            if (event.target.closest('button, .filepond--action-remove-item')) {
                return;
            }

            const downloadLink = item.querySelector('a.filepond--download-icon');
            const url = downloadLink?.getAttribute('href');
            if (!url) return;

            event.preventDefault();
            event.stopPropagation();

            const title = item.querySelector('.filepond--file-info-main')?.textContent?.trim() || 'Document Preview';
            open(url, title);
        }, true);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') close();
        });
    })();
</script>
