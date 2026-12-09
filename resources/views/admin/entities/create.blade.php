@extends('layouts.admin')

@section('title')
    {{ trans('global.create') }} {{ trans('cruds.entity.title_singular') }}
@endsection

@section('content')

    <form method="POST" action="{{ route("admin.entities.store") }}" enctype="multipart/form-data">
        @csrf
        <div class="card">
            <div class="card-header">
                {{ trans('global.create') }} {{ trans('cruds.entity.title_singular') }}
            </div>

            <div class="card-body">
                <div class="row">
                    @if (auth()->user()->hasMultiplePerimeters())
                <div class="col-2">
                    <div class="form-group">
                        <label for="perimeter_id">{{ trans('cruds.perimeter.title_short') }}</label>
                        <select class="form-control select2 {{ $errors->has('perimeter_id') ? 'is-invalid' : '' }}"
                                name="perimeter_id" id="perimeter_id">
                            @foreach (\App\Models\Perimeter::whereIn('id', auth()->user()->perimeterIds())->orderBy('name')->get() as $perimeterOption)
                                <option value="{{ $perimeterOption->id }}"
                                        {{ (int) old('perimeter_id', auth()->user()->activeOrDefaultPerimeterId()) === $perimeterOption->id ? 'selected' : '' }}>
                                    {{ $perimeterOption->name }}
                                </option>
                            @endforeach
                        </select>
                        @if($errors->has('perimeter_id'))
                            <div class="invalid-feedback">{{ $errors->first('perimeter_id') }}</div>
                        @endif
                    </div>
                </div>
                <div class="col-3">
                        <div class="form-group">
                            <label class="label-required" for="name">{{ trans('cruds.entity.fields.name') }}</label>
                            <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text"
                                   name="name" id="name" value="{{ old('name', '') }}" required maxlength="64"
                                   autofocus/>
                            @if($errors->has('name'))
                                <div class="invalid-feedback">
                                    {{ $errors->first('name') }}
                                </div>
                            @endif
                            <span class="help-block">{{ trans('cruds.entity.fields.name_helper') }}</span>
                        </div>
                    </div>
            @else
                <div class="col-5">
                        <div class="form-group">
                            <label class="label-required" for="name">{{ trans('cruds.entity.fields.name') }}</label>
                            <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text"
                                   name="name" id="name" value="{{ old('name', '') }}" required maxlength="64"
                                   autofocus/>
                            @if($errors->has('name'))
                                <div class="invalid-feedback">
                                    {{ $errors->first('name') }}
                                </div>
                            @endif
                            <span class="help-block">{{ trans('cruds.entity.fields.name_helper') }}</span>
                        </div>
                    </div>
            @endif

                    <div class="col-2">
                        <div class="form-group">
                            <label for="type">{{ trans('cruds.entity.fields.type') }}</label>
                            <select class="form-control select2-free {{ $errors->has('type') ? 'is-invalid' : '' }}"
                                    name="type" id="type">
                                <option></option>
                                @foreach($entityTypes as $t)
                                    <option {{ old('type') == $t ? 'selected' : '' }}>{{$t}}</option>
                                @endforeach
                                @if (!$entityTypes->contains(old('type')))
                                    <option {{ old('type') ? 'selected' : ''}}> {{ old('type') }}</option>
                                    '
                                @endif
                            </select>
                            @if($errors->has('type'))
                                <div class="invalid-feedback">
                                    {{ $errors->first('type') }}
                                </div>
                            @endif
                            <span class="help-block">{{ trans('cruds.entity.fields.type_helper') }}</span>
                        </div>
                    </div>
                    <div class="col-5">
                        <div class="form-group">
                            <label for="attributes">{{ trans('cruds.entity.fields.attributes') }}</label>
                            <select class="form-control select2-free-tags {{ $errors->has('attributes') ? 'is-invalid' : '' }}"
                                    name="attributes[]" id="attributes" multiple>
                                @foreach($attributes_list as $a)
                                    <option {{ in_array($a, old('attributes', [])) ? 'selected' : '' }}>{{ $a }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('attributes'))
                                <div class="invalid-feedback">{{ $errors->first('attributes') }}</div>
                            @endif
                            <span class="help-block">{{ trans('cruds.entity.fields.attributes_helper') }}</span>
                        </div>
                    </div>

                </div>

                <div class="row">
                    <div class="col-md-9">
                        <div class="form-group">
                            <label class="label-maturity-1"
                                   for="description">{{ trans('cruds.entity.fields.description') }}</label>
                            <textarea
                                    class="form-control ckeditor {{ $errors->has('description') ? 'is-invalid' : '' }}"
                                    name="description" id="description">{{ old('description') }}</textarea>
                            @if($errors->has('description'))
                                <div class="invalid-feedback">
                                    {{ $errors->first('description') }}
                                </div>
                            @endif
                            <span class="help-block">{{ trans('cruds.entity.fields.description_helper') }}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="iconSelect">{{ trans('global.icon_select') }}</label>
                            <select id="iconSelect"
                                    name="iconSelect"
                                    class="form-control js-icon-picker"
                                    data-icons='@json($icons)'
                                    data-selected="-1"
                                    data-default-img="{{ asset('images/entity.png') }}"
                                    data-url-template="{{ route('admin.documents.show', ':id') }}"
                                    data-upload="#iconFile">
                            </select>
                        </div>
                        <div class="form-group">
                            <input type="file" id="iconFile" name="iconFile" accept="image/png"/>
                        </div>
                    </div>
                </div>

                @canAccess(App\Models\Entity::class)
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="processes">{{ trans('cruds.entity.fields.parent_entity') }}</label>
                            <select class="form-control select2 {{ $errors->has('processes') ? 'is-invalid' : '' }}"
                                    name="parent_entity_id" id="parent_entity_id">
                                <option></option>
                                @foreach($entities as $id => $name)
                                    <option value="{{ $id }}" {{ old('entity')==$id ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('processes'))
                                <span class="text-danger">{{ $errors->first('parent_entity') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.entity.fields.parent_entity_helper') }}</span>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="childEntities">{{ trans('cruds.entity.fields.subsidiaries') }}</label>
                            <select class="form-control select2 {{ $errors->has('childEntities') ? 'is-invalid' : '' }}"
                                    name="childEntities[]" id="childEntities" multiple>
                                @foreach($entities as $id => $name)
                                    <option value="{{ $id }}" {{ in_array($id, old('childEntities', [])) ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('childEntities'))
                                <div class="invalid-feedback">{{ $errors->first('childEntities') }}</div>
                            @endif
                            <span class="help-block">{{ trans('cruds.entity.fields.subsidiaries_helper') }}</span>
                        </div>
                    </div>
                </div>
                @endcanAccess


                <div class="form-group">
                    <label class="label-maturity-1"
                           for="contact_point">{{ trans('cruds.entity.fields.contact_point') }}</label>
                    <textarea class="form-control ckeditor {{ $errors->has('contact_point') ? 'is-invalid' : '' }}"
                              name="contact_point" id="contact_point">{{ old('contact_point') }}</textarea>
                    @if($errors->has('contact_point'))
                        <div class="invalid-feedback">
                            {{ $errors->first('contact_point') }}
                        </div>
                    @endif
                    <span class="help-block">{{ trans('cruds.entity.fields.contact_point_helper') }}</span>
                </div>
                <div class="form-group">
                    <label class="label-maturity-1"
                           for="seurity_level">{{ trans('cruds.entity.fields.security_level') }}</label>
                    <textarea class="form-control ckeditor {{ $errors->has('security_level') ? 'is-invalid' : '' }}"
                              name="security_level" id="security_level">{{ old('security_level') }}</textarea>
                    @if($errors->has('security_level'))
                        <div class="invalid-feedback">
                            {{ $errors->first('security_level') }}
                        </div>
                    @endif
                    <span class="help-block">{{ trans('cruds.entity.fields.security_level_helper') }}</span>
                </div>


                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="applications">{{ trans('cruds.entity.fields.applications_resp') }}</label>
                            <select class="form-control select2 {{ $errors->has('responsibleApplications') ? 'is-invalid' : '' }}"
                                    name="responsibleApplications[]" id="responsibleApplications" multiple>
                                @foreach($applications as $id => $name)
                                    <option value="{{ $id }}" {{ in_array($id, old('responsibleApplications', [])) ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('responsibleApplications'))
                                <div class="invalid-feedback">
                                    {{ $errors->first('responsibleApplications') }}
                                </div>
                            @endif
                            <span class="help-block">{{ trans('cruds.entity.fields.applications_resp_helper') }}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="responsibleDatabases">{{ trans('cruds.entity.fields.databases_resp') }}</label>
                            <select class="form-control select2 {{ $errors->has('responsibleDatabases') ? 'is-invalid' : '' }}"
                                    name="responsibleDatabases[]" id="responsibleDatabases" multiple>
                                @foreach($databases as $id => $name)
                                    <option value="{{ $id }}" {{ in_array($id, old('responsibleDatabases', [])) ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('responsibleDatabases'))
                                <div class="invalid-feedback">
                                    {{ $errors->first('responsibleDatabases') }}
                                </div>
                            @endif
                            <span class="help-block">{{ trans('cruds.entity.fields.databases_resp_helper') }}</span>
                        </div>
                    </div>
                </div>


                <div class="form-group">
                    <label class="recommended" for="processes">{{ trans('cruds.entity.fields.processes') }}</label>
                    <div style="padding-bottom: 4px">
                        <span class="btn btn-info btn-xs select-all"
                              style="border-radius: 0">{{ trans('global.select_all') }}</span>
                        <span class="btn btn-info btn-xs deselect-all"
                              style="border-radius: 0">{{ trans('global.deselect_all') }}</span>
                    </div>
                    <select class="form-control select2 {{ $errors->has('processes') ? 'is-invalid' : '' }}"
                            name="processes[]" id="activities" multiple>
                        @foreach($processes as $id => $name)
                            <option value="{{ $id }}" {{ in_array($id, old('processes', [])) ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                    @if($errors->has('processes'))
                        <div class="invalid-feedback">
                            {{ $errors->first('processes') }}
                        </div>
                    @endif
                    <span class="help-block">{{ trans('cruds.entity.fields.processes_helper') }}</span>
                </div>
            </div>
        </div>
        <div class="form-group">
            <a id="btn-cancel" class="btn btn-default" href="{{ route('admin.entities.index') }}">
                {{ trans('global.back_to_list') }}
            </a>
            <button id="btn-save" class="btn btn-success" type="submit">
                {{ trans('global.save') }}
            </button>
        </div>
    </form>
@endsection

