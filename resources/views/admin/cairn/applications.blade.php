{{--
    Cairn canvas (application view): object selection and client-side rendering. Included by
    admin/cairn/edit (create, edit and clone), which loads resources/js/cairn.js:

        @include('admin.cairn.applications', ['initialSelection' => $initialSelection])
--}}
<div id="cairn-app"
     data-search-url="{{ route('admin.cairn.search') }}"
     data-related-url="{{ route('admin.cairn.related') }}"
     data-max-items="{{ \App\Services\Cairn\CairnSelection::MAX_ITEMS }}"
     data-i18n-max-items="{{ trans('cruds.cairn.fields.max_items', ['max' => \App\Services\Cairn\CairnSelection::MAX_ITEMS]) }}"
     data-generate-url="{{ route('admin.cairn.generate') }}"
     data-initial-selection="{{ json_encode($initialSelection ?? []) }}"
     data-i18n-no-selection="{{ trans('cruds.cairn.fields.no_selection') }}"
     data-i18n-error-generate="{{ trans('cruds.cairn.fields.error_generate') }}">

    <div class="card mb-3">
        <div class="card-header">
            {{ trans('cruds.cairn.fields.selection') }}
        </div>
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="cairn-type" class="form-label">{{ trans('cruds.cairn.fields.type') }}</label>
                    <select id="cairn-type" class="form-control">
                        <option value="entity">{{ trans('cruds.entity.title') }}</option>
                        <option value="application" selected>{{ trans('cruds.application.title') }}</option>
                        <option value="service">{{ trans('cruds.applicationService.title') }}</option>
                        <option value="module">{{ trans('cruds.applicationModule.title') }}</option>
                        <option value="database">{{ trans('cruds.database.title') }}</option>
                        <option value="flux">{{ trans('cruds.applicationFlow.title') }}</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="cairn-object" class="form-label">{{ trans('cruds.cairn.fields.object') }}</label>
                    <select id="cairn-object" class="form-control"></select>
                </div>
                <div class="col-md-auto">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="cairn-with-related">
                        <label class="form-check-label" for="cairn-with-related">{{ trans('cruds.cairn.fields.with_related') }}</label>
                    </div>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="button" id="cairn-add" class="btn btn-primary flex-fill">{{ trans('cruds.cairn.fields.add') }}</button>
                    <button type="button" id="cairn-clear" class="btn btn-danger flex-fill">{{ trans('cruds.cairn.fields.clear') }}</button>
                </div>
            </div>
            <div class="mt-3">
                <label for="cairn-selection" class="form-label">{{ trans('cruds.cairn.fields.selection') }}</label>
                {{-- Display only (no name attribute): the selection is posted through selection_json. --}}
                <select id="cairn-selection" class="form-control" multiple></select>
                <div id="cairn-max-items" class="form-text text-danger d-none"></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            {{ trans('cruds.cairn.fields.diagram') }}
            <a href="{{ str_starts_with(app()->getLocale(), 'fr') ? 'https://sourcentis.github.io/mercator/fr/cairn/' : 'https://sourcentis.github.io/mercator/cairn/' }}" target="_blank" rel="noopener noreferrer" class="small">
                <i class="bi bi-box-arrow-up-right"></i> {{ trans('cruds.cairn.fields.documentation') }}
            </a>
        </div>
        <div class="card-body">
            <div id="cairn-diagnostics" class="d-none mb-2"></div>
            <div id="cairn-loading" class="d-none text-center text-muted py-3">
                <span class="spinner-border spinner-border-sm me-1"></span> {{ trans('cruds.cairn.fields.loading') }}
            </div>
            <div id="cairn-prompt" class="text-center text-muted py-5">
                {{ trans('cruds.cairn.fields.prompt_empty') }}
            </div>
            {{-- contain: inline-size keeps the natural-size SVG from widening the page: it scrolls here instead. --}}
            <div id="cairn-diagram" style="overflow: auto; contain: inline-size;"></div>
        </div>
    </div>
</div>
