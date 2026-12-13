@extends('layouts.admin')

@section('title')
    {{ trans('cruds.cairn.title_singular') }} {{ old('name', $graph->name) }}
@endsection

@section('content')
    <form method="POST"
          action="{{ $graph->exists ? route('admin.cairn.update', $graph->id) : route('admin.cairn.store') }}"
          id="cairnForm">
        @if($graph->exists)
            @method('PUT')
        @endif
        @csrf
        <input type="hidden" name="selection_json" id="selection_json" value="">

        <div class="card mb-3">
            <div class="card-header">
                {{ trans('cruds.cairn.title_singular') }}
            </div>
            <div class="card-body">
                @if($hiddenCount > 0)
                    <div class="alert alert-warning">
                        {{ trans('cruds.cairn.hidden_objects', ['count' => $hiddenCount]) }}
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label class="label-required" for="name">{{ trans('cruds.graph.fields.name') }}</label>
                            <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text"
                                   name="name" id="name" value="{{ old('name', $graph->name) }}" required
                                   maxlength="64"/>
                            @if($errors->has('name'))
                                <div class="invalid-feedback">
                                    {{ $errors->first('name') }}
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="type">{{ trans('cruds.graph.fields.type') }}</label>
                            <select class="form-control select2-free {{ $errors->has('type') ? 'is-invalid' : '' }}"
                                    name="type" id="type">
                                @if (!$type_list->contains(old('type')))
                                    <option> {{ old('type') }}</option>
                                @endif
                                @foreach($type_list as $t)
                                    <option {{ (old('type') ? old('type') : $graph->type) == $t ? 'selected' : '' }}>{{ $t }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('type'))
                                <div class="invalid-feedback">
                                    {{ $errors->first('type') }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($errors->has('selection') || $errors->has('selection.*'))
            <div class="alert alert-danger">
                {{ $errors->first('selection') ?: $errors->first('selection.*') }}
            </div>
        @endif

        @include('admin.cairn.applications', ['initialSelection' => $initialSelection])

        <div class="form-group mt-3">
            <a id="btn-cancel" class="btn btn-default"
               href="{{ $graph->exists ? route('admin.cairn.show', $graph->id) : route('admin.cairn.index') }}">
                {{ trans('global.cancel') }}
            </a>
            <button id="btn-save" class="btn btn-danger" type="submit">
                {{ trans('cruds.cairn.save') }}
            </button>
        </div>
    </form>
@endsection

@section('scripts')
    @parent
    @vite(['resources/js/cairn.js'])
@endsection
