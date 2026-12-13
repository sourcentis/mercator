@extends('layouts.admin')

@section('title')
    {{ trans('cruds.cairn.index') }}
@endsection

@section('content')
@can('graph_create')
    <div style="margin-bottom: 10px;" class="row">
        <div class="col-lg-12">
            <a id="btn-new" class="btn btn-success" href="{{ route('admin.cairn.create') }}">
                {{ trans('global.add') }} {{ trans('cruds.cairn.title_singular') }}
            </a>
        </div>
    </div>
@endcan

<div class="row g-3" style="height: calc(100vh - 180px);">

    {{-- Left column: list --}}
    <div class="col-md-5 d-flex flex-column" style="height: 100%;">
        <div class="card flex-grow-1" style="overflow: hidden; display: flex; flex-direction: column;">
            <div class="card-header py-2 px-3">
                {{ trans('cruds.cairn.index') }}
            </div>
            <div class="card-body p-2" style="overflow-y: auto; flex: 1;">
                <table id="dataTable" class="table table-bordered table-striped table-hover datatable w-100">
                    <thead>
                        <tr>
                            <th width="10"></th>
                            <th>{{ trans('cruds.graph.fields.name') }}</th>
                            <th>{{ trans('cruds.graph.fields.type') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($graphs as $graph)
                        <tr data-entry-id="{{ $graph->id }}"
                            data-name="{{ $graph->name }}"
                            data-dsl-url="{{ route('admin.cairn.dsl', $graph->id) }}"
                            data-url-clone="{{ route('admin.cairn.clone', $graph->id) }}">
                            <td></td>
                            <td>
                                <a href="{{ route('admin.cairn.show', $graph->id) }}">{{ $graph->name }}</a>
                            </td>
                            <td>{{ $graph->type ?? '' }}</td>
                            <td class="text-end" nowrap>
                                @canEdit($graph)
                                    <a class="btn btn-xs btn-info" href="{{ route('admin.cairn.edit', $graph->id) }}">
                                        {{ trans('global.edit') }}
                                    </a>
                                @endcanEdit

                                @can('graph_delete')
                                    <form action="{{ route('admin.cairn.destroy', $graph->id) }}" method="POST" data-confirm="{{ trans('global.areYouSure') }}" style="display: inline-block;">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                        <input type="submit" class="btn btn-xs btn-danger" value="{{ trans('global.delete') }}">
                                    </form>
                                @endcan
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Right column: preview --}}
    <div class="col-md-7 d-flex flex-column" style="height: 100%;">
        <div id="cairn-preview"
             class="card flex-grow-1"
             style="display: flex; flex-direction: column; overflow: hidden;"
             data-i18n-empty="{{ trans('cruds.cairn.empty_diagram') }}"
             data-i18n-error="{{ trans('cruds.cairn.fields.error_generate') }}"
             data-i18n-hidden="{{ trans('cruds.cairn.hidden_objects') }}">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <span id="panel-title" class="text-muted small">
                    {{ trans('cruds.cairn.title_singular') }}
                </span>
                <div id="panel-actions" class="d-none gap-1 align-items-center">
                    @can('graph_create')
                        <a id="btn-clone" href="#" class="btn btn-xs btn-warning">
                            {{ trans('global.clone') }}
                        </a>
                    @endcan
                    <button id="download-btn" type="button" class="btn btn-xs btn-secondary" title="{{ trans('cruds.cairn.download') }}">
                        <i class="bi bi-download"></i>
                    </button>
                </div>
            </div>

            <div class="card-body" style="overflow: auto; flex: 1;">
                <div id="cairn-hidden" class="alert alert-warning py-1 px-2 mb-2 small d-none"></div>
                <div id="cairn-diagnostics" class="d-none mb-2"></div>
                <div id="cairn-loading" class="d-none text-center text-muted py-3">
                    <span class="spinner-border spinner-border-sm me-1"></span> {{ trans('cruds.cairn.fields.loading') }}
                </div>
                <div id="cairn-placeholder" class="text-center text-muted py-5">
                    <i class="bi bi-hand-index fs-2"></i>
                </div>
                {{-- contain: inline-size keeps the natural-size SVG from widening the page: it scrolls here instead. --}}
                <div id="cairn-diagram" style="overflow: auto; contain: inline-size;"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
#dataTable tbody tr.selected {
    background-color: var(--bs-primary) !important;
    color: #fff;
}
#dataTable tbody tr {
    cursor: pointer;
}
#panel-actions.show {
    display: flex !important;
}
</style>
@endsection

@section('scripts')
    @parent
    <script @nonce>
    @include('partials.datatable', [
        'id'         => '#dataTable',
        'title'      => trans('cruds.cairn.title_singular'),
        'URL'        => route('admin.cairn.massDestroy'),
        'canDelete'  => auth()->user()->can('graph_delete'),
        'hasButtons' => false,
    ])
    </script>
    @vite(['resources/js/cairn-index.js'])
@endsection
