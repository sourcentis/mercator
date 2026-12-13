import { renderDsl, renderError } from './cairn/render.js';

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('cairn-app');

        if (!root) {
            return;
        }

        const searchUrl = root.dataset.searchUrl;
        const relatedUrl = root.dataset.relatedUrl;
        const maxItems = parseInt(root.dataset.maxItems, 10) || 50;
        const generateUrl = root.dataset.generateUrl;
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const i18n = {
            noSelection: root.dataset.i18nNoSelection,
            errorGenerate: root.dataset.i18nErrorGenerate,
            maxItems: root.dataset.i18nMaxItems,
        };

        let selection = [];

        try {
            selection = JSON.parse(root.dataset.initialSelection || '[]');
        } catch (e) {
            selection = [];
        }

        const $type = $('#cairn-type');
        const $object = $('#cairn-object');
        const $addButton = $('#cairn-add');
        const $withRelated = $('#cairn-with-related');
        const $maxItems = $('#cairn-max-items');
        const $clearButton = $('#cairn-clear');
        const $selected = $('#cairn-selection');
        const $diagram = $('#cairn-diagram');
        const $prompt = $('#cairn-prompt');
        const $loading = $('#cairn-loading');
        const $diagnostics = $('#cairn-diagnostics');
        // Name field of the enclosing form (admin/cairn/edit), used as the diagram title.
        const $title = $('#name');

        $type.select2({
            placeholder: '...',
            allowClear: false,
            width: '100%',
        });

        $object.select2({
            placeholder: '...',
            allowClear: false,
            width: '100%',
            minimumInputLength: 0,
            ajax: {
                url: searchUrl,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        type: $type.val(),
                        search: params.term || '',
                    };
                },
                processResults: function (data) {
                    return { results: data };
                },
                cache: true,
            },
        });

        $type.on('change', function () {
            $object.val(null).trigger('change');
        });

        // Selected objects are shown as Select2 tags: the dropdown never opens (objects are
        // added through the type/object pickers above), the × of a tag removes the object.
        $selected.select2({
            placeholder: i18n.noSelection,
            width: '100%',
            minimumResultsForSearch: Infinity,
        });

        $selected.on('select2:opening', function (e) {
            e.preventDefault();
        });

        // Keep keyboard focus out of the inline search field, which is useless here.
        $selected.next('.select2-container').find('.select2-search__field').prop('readonly', true);

        $selected.on('select2:unselect', function (e) {
            const key = e.params.data.id;
            selection = selection.filter(function (item) {
                return item.type + '#' + item.id !== key;
            });
            $maxItems.addClass('d-none');
            renderSelectionList();
            regenerate();
        });

        function renderSelectionList() {
            $selected.empty();

            selection.forEach(function (item) {
                const option = new Option('[' + item.typeLabel + '] ' + item.text, item.type + '#' + item.id, true, true);
                $selected.append(option);
            });

            $selected.trigger('change.select2');
            $selected.next('.select2-container').find('.select2-search__field').prop('readonly', true);
        }

        $addButton.on('click', function () {
            const type = $type.val();
            const typeLabel = $type.find('option:selected').text();
            const objectData = $object.select2('data')[0];

            if (!type || !objectData || !objectData.id) {
                return;
            }

            const id = parseInt(objectData.id, 10);
            $maxItems.addClass('d-none');
            const added = addToSelection({ type: type, id: id, text: objectData.text, typeLabel: typeLabel });

            $object.val(null).trigger('change');

            // A flow is only drawn between its two ends: adding a flow always adds its source
            // and its destination, which are its only related objects.
            if (type !== 'flux' && !$withRelated.prop('checked')) {
                if (added) {
                    renderSelectionList();
                    regenerate();
                }

                return;
            }

            // Direct parents and children, already resolved and filtered by the server.
            fetchRelated(type, id)
                .then(function (related) {
                    related.forEach(addToSelection);
                })
                .catch(function () {
                    // The object itself stays added: only its related objects are missing.
                })
                .finally(function () {
                    renderSelectionList();
                    regenerate();
                });
        });

        // Adds an object unless it is already selected or the selection is full; returns
        // whether it was added.
        function addToSelection(item) {
            const exists = selection.some(function (current) {
                return current.type === item.type && current.id === item.id;
            });

            if (exists) {
                return false;
            }

            if (selection.length >= maxItems) {
                $maxItems.text(i18n.maxItems).removeClass('d-none');

                return false;
            }

            selection.push({ type: item.type, id: item.id, text: item.text, typeLabel: item.typeLabel });

            return true;
        }

        function fetchRelated(type, id) {
            const url = relatedUrl + '?' + new URLSearchParams({ type: type, id: String(id) }).toString();

            return fetch(url, { headers: { Accept: 'application/json' } }).then(function (response) {
                if (!response.ok) {
                    throw new Error('http_error');
                }

                return response.json();
            });
        }

        $clearButton.on('click', function () {
            if (selection.length === 0) {
                return;
            }

            selection = [];
            $maxItems.addClass('d-none');
            renderSelectionList();
            regenerate();
        });

        function showPrompt() {
            $diagram.empty();
            $diagnostics.empty().addClass('d-none');
            $prompt.removeClass('d-none');
        }

        function showLoading() {
            $prompt.addClass('d-none');
            $diagnostics.empty().addClass('d-none');
            $loading.removeClass('d-none');
        }

        function regenerate() {
            if (selection.length === 0) {
                showPrompt();

                return;
            }

            // A diagram saved before the limit was lowered: no preview until objects are removed.
            if (selection.length > maxItems) {
                showPrompt();
                $maxItems.text(i18n.maxItems).removeClass('d-none');

                return;
            }

            showLoading();

            fetch(generateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    selection: selection.map(function (item) {
                        return { type: item.type, id: item.id };
                    }),
                    title: $title.length ? $title.val() : null,
                }),
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('http_error');
                    }

                    return response.json();
                })
                .then(function (payload) {
                    $loading.addClass('d-none');

                    if (payload.empty) {
                        showPrompt();

                        return;
                    }

                    return renderDsl(payload.dsl, { diagramEl: $diagram[0], diagnosticsEl: $diagnostics[0] });
                })
                .catch(function () {
                    $loading.addClass('d-none');
                    renderError(i18n.errorGenerate, $diagnostics[0]);
                });
        }

        // Only type and id are posted: labels are resolved again by the server at display time.
        const selectionInput = document.getElementById('selection_json');

        if (selectionInput && selectionInput.form) {
            selectionInput.form.addEventListener('submit', function () {
                selectionInput.value = JSON.stringify(selection.map(function (item) {
                    return { type: item.type, id: item.id };
                }));
            });
        }

        $title.on('change', function () {
            if (selection.length > 0) {
                regenerate();
            }
        });

        renderSelectionList();
        regenerate();
    });
})();
