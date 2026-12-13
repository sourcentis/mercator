import { downloadSvg, fetchDsl, renderDsl, renderError } from './cairn/render.js';

/*
 * Cairn diagram list: clicking a row renders a preview of the diagram in the right panel.
 * The DSL is fetched on demand from the row's data-dsl-url and cached per diagram.
 */
(function () {
    'use strict';

    function init() {
        const root = document.getElementById('cairn-preview');
        const table = document.getElementById('dataTable');

        if (!root || !table) {
            return;
        }

        const i18n = {
            empty: root.dataset.i18nEmpty || '',
            error: root.dataset.i18nError || '',
            hidden: root.dataset.i18nHidden || '',
        };

        const panelTitle = document.getElementById('panel-title');
        const panelActions = document.getElementById('panel-actions');
        const btnClone = document.getElementById('btn-clone');
        const btnDownload = document.getElementById('download-btn');
        const placeholder = document.getElementById('cairn-placeholder');
        const loading = document.getElementById('cairn-loading');
        const hiddenNotice = document.getElementById('cairn-hidden');
        const diagnosticsEl = document.getElementById('cairn-diagnostics');
        const diagramEl = document.getElementById('cairn-diagram');

        const cache = new Map();
        let currentId = null;
        let currentName = '';
        let currentSvg = null;

        function showHidden(count) {
            if (!hiddenNotice) {
                return;
            }

            hiddenNotice.textContent = count > 0 ? i18n.hidden.replace(':count', String(count)) : '';
            hiddenNotice.classList.toggle('d-none', !(count > 0));
        }

        function showMessage(message) {
            diagramEl.replaceChildren();
            placeholder.textContent = message;
            placeholder.classList.remove('d-none');
        }

        async function load(row) {
            const id = row.dataset.entryId;
            currentId = id;
            currentSvg = null;

            placeholder.classList.add('d-none');
            diagnosticsEl.replaceChildren();
            diagnosticsEl.classList.add('d-none');
            diagramEl.replaceChildren();
            showHidden(0);
            loading.classList.remove('d-none');

            try {
                if (!cache.has(id)) {
                    cache.set(id, await fetchDsl(row.dataset.dslUrl));
                }

                const payload = cache.get(id);

                // Another row was selected meanwhile.
                if (currentId !== id) {
                    return;
                }

                showHidden(payload.hidden || 0);

                if (payload.empty) {
                    showMessage(i18n.empty);

                    return;
                }

                const svgEl = await renderDsl(payload.dsl, { diagramEl, diagnosticsEl });

                if (currentId === id) {
                    currentSvg = svgEl;
                }
            } catch (e) {
                cache.delete(id);

                if (currentId === id) {
                    renderError(i18n.error, diagnosticsEl);
                }
            } finally {
                if (currentId === id) {
                    loading.classList.add('d-none');
                }
            }
        }

        table.addEventListener('click', function (e) {
            const row = e.target.closest('tbody tr[data-entry-id]');

            if (!row) {
                return;
            }

            // Do not interfere with links, buttons and checkboxes.
            if (e.target.closest('a, button, input')) {
                return;
            }

            if (row.dataset.entryId === currentId) {
                return;
            }

            table.querySelectorAll('tbody tr.selected').forEach((r) => r.classList.remove('selected'));
            row.classList.add('selected');

            currentName = row.dataset.name || '';
            panelTitle.textContent = currentName;
            panelTitle.classList.remove('text-muted');

            if (btnClone) {
                btnClone.href = row.dataset.urlClone;
            }

            panelActions.classList.remove('d-none');
            panelActions.classList.add('show');

            load(row);
        });

        if (btnDownload) {
            btnDownload.addEventListener('click', function () {
                downloadSvg(currentSvg, currentName);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
