@props([
    'application',
    'withLink' => false,
    'hasMultiplePerimeters' => null,
])
@php($hasMultiplePerimeters ??= auth()->user()->hasMultiplePerimeters())
<table class="table table-bordered table-striped table-report" id="{{ $application->getUID() }}">
    <tbody>
    <tr>
        <th width="10%">{{ $hasMultiplePerimeters ? trans('cruds.perimeter.title_short').' / ' : '' }}{{ trans('cruds.application.fields.name') }}</th>
        <td width="20%">
                @if ($hasMultiplePerimeters){{ $application->perimeter->name }} / @endif
        @if ($withLink)
            @canShow($application)
            <a href='{{ route("admin.applications.show", $application->id) }}'>{{ $application->name }}</a>
            @elsecanShow
            {{ $application->name }}
            @endcanShow
        @else
        {{ $application->name }}
        @endif
        </td>
        <th width="10%">
            {{ trans('cruds.application.fields.type') }}
        </th>
        <td width="20%">
            {{ $application->type }}
        </td>
        <th width="10%">
            {{ trans('cruds.application.fields.attributes') }}
        </th>
        <td width="30%" colspan="2">
            {{ $application->attributes }}
        </td>
    </tr>
    <tr>
        <th>
            {{ trans('cruds.application.fields.description') }}
        </th>
        <td colspan="5">
            {!! $application->description !!}
        </td>
        <td width="10%" align="center">
            @if ($application->icon_id === null)
                <img src='/images/application.png' width='60' height='60'
                     alt="{{ $application->name }} icon"/>
            @else
                <img src='{{ route('admin.documents.show', $application->icon_id) }}' width='60'
                     height='60' alt="{{ $application->name }} icon"/>
            @endif
        </td>
        </tr>
        @if (config('mercator.parameters.application_documents'))
                <tr>
                    <th>
                        {{ trans('cruds.application.fields.documents') }}
                    </th>
                    <td colspan="5">
                        @foreach($application->documents as $document)
                            <a href="{{ route('admin.documents.show', $document->id) }}">{{ $document->filename }}</a>
                            @if (!$loop->last)
                                ,
                            @endif
                        @endforeach
                    </td>
                </tr>
        @endif
        <tr>
            <th>
                {{ trans('cruds.application.fields.comments') }}
            </th>
            <td colspan="6">
                {!! nl2br(e($application->comments)) !!}
            </td>
        </tr>
        <tr>
            <th width="10%">
                {{ trans('cruds.application.fields.application_block') }}
            </th>
            <td colspan="6">
                @if ($application->applicationBlock!=null)
                    @canShow($application->applicationBlock)
                        <a href='{{ route("admin.application-blocks.show", $application->applicationBlock->id) }}'>{{ $application->applicationBlock->name }}</a>
                    @elsecanShow
                        {{ $application->applicationBlock->name }}
                    @endcanShow
                @endif
            </td>
        </tr>
    </tbody>
</table>
@include('partials.ownership-details', ['object' => $application])
