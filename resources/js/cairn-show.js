import { downloadSvg, fetchDsl, renderDsl, renderError } from './cairn/render.js';

/*
 * Cairn diagram page: renders the saved diagram (DSL rebuilt by the server) on load.
 */
(function () {
    'use strict';

    async function init() {
        const root = document.getElementById('cairn-show');

        if (!root) {
            return;
        }

        const diagramEl = document.getElementById('cairn-diagram');
        const diagnosticsEl = document.getElementById('cairn-diagnostics');
        const placeholder = document.getElementById('cairn-placeholder');
        const loading = document.getElementById('cairn-loading');
        const btnDownload = document.getElementById('download-btn');

        let svgEl = null;

        if (btnDownload) {
            btnDownload.addEventListener('click', function () {
                downloadSvg(svgEl, root.dataset.name);
            });
        }

        try {
            const payload = await fetchDsl(root.dataset.dslUrl);

            if (payload.empty) {
                placeholder.textContent = root.dataset.i18nEmpty || '';
                placeholder.classList.remove('d-none');

                return;
            }

            svgEl = await renderDsl(payload.dsl, { diagramEl, diagnosticsEl });
        } catch (e) {
            renderError(root.dataset.i18nError || '', diagnosticsEl);
        } finally {
            loading.classList.add('d-none');
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
