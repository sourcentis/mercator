@extends('layouts.admin')

@section('title')
    {{ trans('global.edit') }} {{ $vlan->name }}
@endsection

@section('content')
<form method="POST" action="{{ route("admin.vlans.update", [$vlan->id]) }}" enctype="multipart/form-data">
    @method('PUT')
    @csrf
    <div class="card">
        <div class="card-header">
            {{ trans('global.edit') }} {{ trans('cruds.vlan.title_singular') }}
        </div>
        <div class="card-body">
            <div class="row">
                @if (auth()->user()->canChoosePerimeterOf($vlan))
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="perimeter_id">{{ trans('cruds.perimeter.title_short') }}</label>
                        <select class="form-control select2 {{ $errors->has('perimeter_id') ? 'is-invalid' : '' }}"
                                name="perimeter_id" id="perimeter_id">
                            @foreach (\App\Models\Perimeter::whereIn('id', auth()->user()->perimeterIds())->orderBy('name')->get() as $perimeterOption)
                                <option value="{{ $perimeterOption->id }}"
                                        {{ (int) old('perimeter_id', $vlan->perimeter_id) === $perimeterOption->id ? 'selected' : '' }}>
                                    {{ $perimeterOption->name }}
                                </option>
                            @endforeach
                        </select>
                        @if($errors->has('perimeter_id'))
                            <div class="invalid-feedback">{{ $errors->first('perimeter_id') }}</div>
                        @endif
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label class="label-required" for="name">{{ trans('cruds.vlan.fields.name') }}</label>
                        <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text" name="name" id="name" value="{{ old('name', $vlan->name) }}" maxlength="64" required autofocus/>
                        @if($errors->has('name'))
                            <div class="invalid-feedback">
                                {{ $errors->first('name') }}
                            </div>
                        @endif
                        <span class="help-block">{{ trans('cruds.vlan.fields.name_helper') }}</span>
                    </div>
                </div>
            @else
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="label-required" for="name">{{ trans('cruds.vlan.fields.name') }}</label>
                        <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text" name="name" id="name" value="{{ old('name', $vlan->name) }}" maxlength="64" required autofocus/>
                        @if($errors->has('name'))
                            <div class="invalid-feedback">
                                {{ $errors->first('name') }}
                            </div>
                        @endif
                        <span class="help-block">{{ trans('cruds.vlan.fields.name_helper') }}</span>
                    </div>
                </div>
            @endif
                <div class="col-md-2">
                    <div class="form-group">
                        <label class="recommended" for="name">{{ trans('cruds.vlan.fields.vlan_id') }}</label>
                        <input type="number" class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" id="vlan_id" name="vlan_id" min="1" max="4096" value="{{ old('vlan_id', $vlan->vlan_id) }}">
                        @if($errors->has('vlan_id'))
                            <div class="invalid-feedback">
                                {{ $errors->first('vlan_id') }}
                            </div>
                        @endif
                        <span class="help-block">{{ trans('cruds.vlan.fields.vlan_id_helper') }}</span>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="type">{{ trans('cruds.vlan.fields.type') }}</label>
                        <select class="form-control select2-free {{ $errors->has('type') ? 'is-invalid' : '' }}"
                                name="type" id="type">
                            @if (!$type_list->contains(old('type', $vlan->type ?? '')))
                                <option>{{ old('type', $vlan->type ?? '') }}</option>
                            @endif
                            @foreach($type_list as $type)
                                <option {{ old('type', $vlan->type ?? '') == $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                        @if($errors->has('type'))
                            <div class="invalid-feedback">{{ $errors->first('type') }}</div>
                        @endif
                        <span class="help-block">{{ trans('cruds.vlan.fields.type_helper') }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="attributes">{{ trans('cruds.vlan.fields.attributes') }}</label>
                        <select class="form-control select2-free-tags {{ $errors->has('attributes') ? 'is-invalid' : '' }}"
                                name="attributes[]" id="attributes" multiple>
                            @foreach($attributes_list as $a)
                                <option {{ in_array($a, old('attributes', array_filter(explode(' ', (string) $vlan->attributes)))) ? 'selected' : '' }}>{{ $a }}</option>
                            @endforeach
                        </select>
                        @if($errors->has('attributes'))
                            <div class="invalid-feedback">{{ $errors->first('attributes') }}</div>
                        @endif
                        <span class="help-block">{{ trans('cruds.vlan.fields.attributes_helper') }}</span>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label for="description">{{ trans('cruds.vlan.fields.description') }}</label>
                        <textarea class="form-control ckeditor {{ $errors->has('description') ? 'is-invalid' : '' }}" name="description" id="description">{{ old('description', $vlan->description) }}</textarea>
                        @if($errors->has('description'))
                            <div class="invalid-feedback">
                                {{ $errors->first('description') }}
                            </div>
                        @endif
                        <span class="help-block">{{ trans('cruds.vlan.fields.description_helper') }}</span>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="subnetworks">{{ trans('cruds.vlan.fields.subnetworks') }}</label>

                <select class="form-control select2 {{ $errors->has('subnetworks') ? 'is-invalid' : '' }}" name="subnetworks[]" id="subnetworks" multiple>
                    @foreach($subnetworks as $id => $subnetwork)
                        <option value="{{ $id }}" {{ (in_array($id, old('subnetworks', [])) || $vlan->subnetworks->contains($id)) ? 'selected' : '' }}>{{ $subnetwork }}</option>
                    @endforeach
                </select>
                @if($errors->has('subnetworks'))
                    <div class="invalid-feedback">
                        {{ $errors->first('subnetworks') }}
                    </div>
                @endif
                <span class="help-block">{{ trans('cruds.vlan.fields.subnetworks_helper') }}</span>
            </div>
        </div>
        @include('partials.ownership-fields', ['object' => $vlan])
    </div>
    <div class="form-group">
        <a id="btn-cancel" class="btn btn-default" href="{{ route('admin.vlans.index') }}">
            {{ trans('global.back_to_list') }}
        </a>
        <button id="btn-save" class="btn btn-success" type="submit">
            {{ trans('global.save') }}
        </button>
    </div>
</form>
@endsection
