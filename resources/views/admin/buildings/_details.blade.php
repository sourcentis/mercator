@props([
    'building',
    'withLink' => false
])
<table class="table table-bordered table-striped table-report" id="{{ $building->getUID() }}">
    <tbody>
    <tr>
        <th width="10%">
            {{ ($hasMultiplePerimeters ?? auth()->user()->hasMultiplePerimeters()) ? trans('cruds.perimeter.title_short').' / ' : '' }}{{ trans('cruds.building.fields.name') }}
        </th>
        <td width="20%">
                @if (($hasMultiplePerimeters ?? auth()->user()->hasMultiplePerimeters())){{ $building->perimeter->name }} / @endif
        @if($withLink)
        @canShow($building)
        <a href="{{ route('admin.buildings.show', $building->id) }}">{{ $building->name }}</a>
        @elsecanShow
        {{ $building->name }}
        @endcanShow
        @else
        {{ $building->name }}
        @endif
        </td>
        <th width="10%">
            {{ trans('cruds.building.fields.type') }}
        </th>
        <td width="20%">
            {{ $building->type }}
        </td>
        <th width="10%">
            {{ trans('cruds.building.fields.attributes') }}
        </th>
        <td width="30%" colspan="2">
            @foreach(explode(" ",$building->attributes) as $attribute)
                <span class="badge badge-info">{{ $attribute }}</span>
            @endforeach
        </td>
    </tr>
    <tr>
        <th>
            {{ trans('cruds.building.fields.description') }}
        </th>
        <td colspan="5">
            {!! $building->description !!}
        </td>
        <td width="10%" align="center">
            @if ($building->icon_id === null)
                <img src='/images/building.png' width='60' height='60'>
            @else
                <img src='{{ route('admin.documents.show', $building->icon_id) }}' width='60' height='60'>
            @endif
        </td>
    </tr>
    <tr>
        <th>
            {{ trans('cruds.building.fields.site') }}
        </th>
        <td>
            @if ($building->site!=null)
                @canShow($building->site)
                    <a href="{{ route('admin.sites.show', $building->site->id) }}">
                        {{ $building->site->name ?? '' }}
                    </a>
                @elsecanShow
                    {{ $building->site->name ?? '' }}
                @endcanShow
            @endif
        </td>
        <th>
            {{ trans('cruds.building.fields.parent') }}
        </th>
        <td colspan="4">
            @if ($building->building!=null)
                @canShow($building->building)
                    <a href="{{ route('admin.buildings.show', $building->building->id) }}">
                        {{ $building->building->name ?? '' }}
                    </a>
                @elsecanShow
                    {{ $building->building->name ?? '' }}
                @endcanShow
            @endif
        </td>
    </tr>
    <tr>
        <th>
            {{ trans('cruds.building.fields.children') }}
        </th>
        <td colspan="6">
            @foreach($building->buildings as $b)
                @canShow($b)
                    <a href="{{ route('admin.buildings.show', $b->id) }}">
                        {{ $b->name ?? '' }}
                    </a>
                @elsecanShow
                    {{ $b->name ?? '' }}
                @endcanShow
                @if (!$loop->last)
                    ,
                @endif
            @endforeach
        </td>
    </tr>
    <tr>
        <th>
            {{ trans('cruds.building.fields.bays') }}
        </th>
        <td colspan="6">
            @foreach($building->bays as $bay)
                @canShow($bay)
                    <a href="{{ route('admin.bays.show', $bay->id) }}">
                        {{ $bay->name ?? '' }}
                    </a>
                @elsecanShow
                    {{ $bay->name ?? '' }}
                @endcanShow
                @if ($building->bays->last()!=$bay)
                    ,
                @endif
            @endforeach
        </td>
    </tr>
    </tbody>
</table>
@include('partials.ownership-details', ['object' => $building])
