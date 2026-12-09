{{--
    Owner / responsible entity block shared by the create/edit forms of the objects carrying
    owner_id and responsible_id (trait HasOwnerAndResponsible).

    @param \Illuminate\Database\Eloquent\Model|null $object  edited object (null on create / clone)
    @param array<string, string> $maturity                   optional label class per field,
                                                             e.g. ['responsible_id' => 'label-maturity-1']
    $ownershipEntities (entities visible to the user) is provided by a view composer.
--}}
@php
    $ownershipObject = $object ?? null;
    $ownershipMaturity = $maturity ?? [];
    $ownershipFields = ['owner_id' => 'owner', 'responsible_id' => 'responsible'];
@endphp
<!---------------------------------------------------------------------------------------------------->
<div class="card-header">
    {{ trans('cruds.ownership.title') }}
</div>
<!---------------------------------------------------------------------------------------------------->
<div class="card-body">
    <div class="row">
        @foreach($ownershipFields as $field => $label)
            @php($current = old($field, $ownershipObject?->{$field}))
            <div class="col-md-6">
                <div class="form-group">
                    <label class="{{ $ownershipMaturity[$field] ?? '' }}" for="{{ $field }}">{{ trans('cruds.ownership.fields.'.$label) }}</label>
                    <select class="form-control select2 {{ $errors->has($field) ? 'is-invalid' : '' }}"
                            name="{{ $field }}" id="{{ $field }}">
                        <option value="">{{ trans('global.pleaseSelect') }}</option>
                        @foreach($ownershipEntities as $id => $name)
                            <option value="{{ $id }}" {{ (string) $current === (string) $id ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                    @if($errors->has($field))
                        <div class="invalid-feedback">{{ $errors->first($field) }}</div>
                    @endif
                    <span class="help-block">{{ trans('cruds.ownership.fields.'.$label.'_helper') }}</span>
                </div>
            </div>
        @endforeach
    </div>
</div>
