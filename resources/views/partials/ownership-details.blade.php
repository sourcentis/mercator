{{--
    Owner / responsible entity of an object, as a small table appended to its _details view
    (show pages and cartography views).

    @param \Illuminate\Database\Eloquent\Model $object  model using HasOwnerAndResponsible
--}}
<table class="table table-bordered table-striped table-report">
    <tbody>
    <tr>
        <th width="10%">{{ trans('cruds.ownership.fields.owner') }}</th>
        <td width="40%">
            @if($object->owner !== null)
                <x-show-link :model="$object->owner" />
            @endif
        </td>
        <th width="10%">{{ trans('cruds.ownership.fields.responsible') }}</th>
        <td width="40%">
            @if($object->responsibleEntity !== null)
                <x-show-link :model="$object->responsibleEntity" />
            @endif
        </td>
    </tr>
    </tbody>
</table>
