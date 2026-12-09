{{--
    "Owned objects" / "Administered objects" sections of an entity show page, grouped by type.

    @param \App\Models\Entity $entity
--}}
@foreach(['owned_objects' => $entity->ownedObjects(), 'administered_objects' => $entity->administeredObjects()] as $title => $groups)
    <!---------------------------------------------------------------------------------------------------->
    <div class="card-header">
        {{ trans('cruds.ownership.'.$title) }}
    </div>
    <!---------------------------------------------------------------------------------------------------->
    <div class="card-body">
        @if($groups === [])
            {{ trans('cruds.ownership.none') }}
        @else
            <table class="table table-bordered table-striped table-report">
                <tbody>
                @foreach($groups as $modelClass => $items)
                    <tr>
                        <th width="20%">{{ \App\Support\ModelRegistry::title($modelClass) }}</th>
                        <td>
                            @foreach($items as $item)
                                <x-show-link :model="$item" :label="$item->name ?? ('#'.$item->getKey())" />@if(! $loop->last), @endif
                            @endforeach
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endforeach
