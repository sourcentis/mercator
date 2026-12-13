@extends('layouts.admin')

@section('title')
    {{ trans('cruds.cairn.title_singular') }} {{ $graph->name }}
@endsection

@section('content')
<div class="form-group">
    <a class="btn btn-default" href="{{ route('admin.cairn.index') }}">
        {{ trans('global.back_to_list') }}
    </a>

    @canEdit($graph)
        <a class="btn btn-info" href="{{ route('admin.cairn.edit', $graph->id) }}">
            {{ trans('global.edit') }}
        </a>
    @endcanEdit

    @can('graph_create')
        <a class="btn btn-warning" href="{{ route('admin.cairn.clone', $graph->id) }}">
            {{ trans('global.clone') }}
        </a>
    @endcan

    @can('graph_delete')
        <form action="{{ route('admin.cairn.destroy', $graph->id) }}" method="POST" data-confirm="{{ trans('global.areYouSure') }}" style="display: inline-block;">
            <input type="hidden" name="_method" value="DELETE">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="submit" class="btn btn-danger" value="{{ trans('global.delete') }}">
        </form>
    @endcan
</div>

@if($hiddenCount > 0)
    <div class="alert alert-warning">
        {{ trans('cruds.cairn.hidden_objects', ['count' => $hiddenCount]) }}
    </div>
@endif

<div id="cairn-show"
     class="card mb-3"
     data-dsl-url="{{ route('admin.cairn.dsl', $graph->id) }}"
     data-name="{{ $graph->name }}"
     data-i18n-empty="{{ trans('cruds.cairn.empty_diagram') }}"
     data-i18n-error="{{ trans('cruds.cairn.fields.error_generate') }}">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>
            {{ trans('cruds.cairn.title_singular') }} - {{ $graph->name }}
            @if($graph->type)
                <span class="badge bg-secondary ms-1">{{ $graph->type }}</span>
            @endif
        </span>
        <button id="download-btn" type="button" class="btn btn-sm btn-secondary" title="{{ trans('cruds.cairn.download') }}">
            <i class="bi bi-download"></i>
        </button>
    </div>
    <div class="card-body">
        <div id="cairn-diagnostics" class="d-none mb-2"></div>
        <div id="cairn-loading" class="text-center text-muted py-3">
            <span class="spinner-border spinner-border-sm me-1"></span> {{ trans('cruds.cairn.fields.loading') }}
        </div>
        <div id="cairn-placeholder" class="d-none text-center text-muted py-5"></div>
        {{-- contain: inline-size keeps the natural-size SVG from widening the page: it scrolls here instead. --}}
        <div id="cairn-diagram" style="overflow: auto; contain: inline-size;"></div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">
        {{ trans('cruds.cairn.objects') }}
    </div>
    <ul class="list-group list-group-flush">
        @forelse($objects as $object)
            <li class="list-group-item">
                <span class="text-muted">[{{ $object['typeLabel'] }}]</span>
                <a href="{{ $object['url'] }}">{{ $object['text'] }}</a>
            </li>
        @empty
            <li class="list-group-item text-muted">{{ trans('cruds.cairn.fields.no_selection') }}</li>
        @endforelse
    </ul>
</div>

<div class="form-group">
    <a id="btn-cancel" class="btn btn-default" href="{{ route('admin.cairn.index') }}">
        {{ trans('global.back_to_list') }}
    </a>
</div>
@endsection

@section('scripts')
    @parent
    @vite(['resources/js/cairn-show.js'])
@endsection
