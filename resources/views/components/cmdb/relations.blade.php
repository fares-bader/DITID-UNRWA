@props(['item', 'types'])
@can('cmdb.relationships')
    <form action="{{ route('cmdb.objects.link-object') }}" method="post" class="workflow-filters">
        @csrf
        <input type="hidden" name="parent_id" value="{{ $item->id }}">
        <div class="form-group">
            <label for="ci-target-{{ $item->id }}">{{ trans('general.cmdb_select_objects') }}</label>
            <select class="form-control cmdb-lookup" id="ci-target-{{ $item->id }}" name="child_ids[]" multiple required data-url="{{ route('api.cmdb.selectlist', ['type' => 'objects', 'exclude' => $item->id]) }}" data-placeholder="{{ trans('general.cmdb_select_objects') }}"></select>
        </div>
        <div class="form-group">
            <label for="ci-type-{{ $item->id }}">{{ trans('general.cmdb_relation_type') }}</label>
            <select class="form-control" id="ci-type-{{ $item->id }}" name="relationship_type_id" required>
                @foreach($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach
            </select>
        </div>
        <button class="btn btn-primary"><i class="fas fa-link"></i> {{ trans('general.cmdb_link_objects') }}</button>
    </form>
@endcan
@if($item->relatedObjects->isEmpty() && $item->incomingRelations->isEmpty())
    <p class="text-muted text-center">{{ trans('general.cmdb_no_relations') }}</p>
@else
<div class="table-responsive">
<table class="table table-striped">
    <thead><tr><th>{{ trans('cmdb.source') }}</th><th>{{ trans('general.cmdb_relation_type') }}</th><th>{{ trans('cmdb.target') }}</th><th>{{ trans('general.actions') }}</th></tr></thead>
    <tbody>
    @foreach($item->relatedObjects->concat($item->incomingRelations) as $other)
        @php
            $link = $other->pivot;
            $type = $types->get($link->relationship_type_id);
            [$source, $target] = $link->parent_id == $item->id ? [$item, $other] : [$other, $item];
        @endphp
        <tr>
            <td><a href="{{ route('cmdb.objects.show', $source) }}">{{ $source->name }}</a></td>
            <td>
                <i style="color:{{ $type?->color ?? '#758093' }}" class="fas fa-{{ match($type?->direction) { 'both' => 'arrows-alt-h', 'none' => 'minus', default => 'long-arrow-alt-right' } }}"></i>
                {{ $type?->name ?? ($link->relation_type ?: trans('general.cmdb_related')) }}
                @can('cmdb.relationships')
                <details>
                    <summary class="text-primary" style="cursor:pointer">{{ trans('cmdb.classify') }}</summary>
                    <form action="{{ route('cmdb.objects.link-object') }}" method="post" class="form-inline">
                        @csrf
                        <input type="hidden" name="parent_id" value="{{ $source->id }}">
                        <input type="hidden" name="child_ids[]" value="{{ $target->id }}">
                        <select name="relationship_type_id" class="form-control input-sm" required aria-label="{{ trans('general.cmdb_relation_type') }}">
                            @foreach($types as $choice)<option value="{{ $choice->id }}" @selected($choice->id == $type?->id)>{{ $choice->name }}</option>@endforeach
                        </select>
                        <button class="btn btn-sm btn-primary">{{ trans('general.save') }}</button>
                    </form>
                </details>
                @endcan
            </td>
            <td><a href="{{ route('cmdb.objects.show', $target) }}">{{ $target->name }}</a></td>
            <td>@can('cmdb.relationships')
                <form action="{{ route('cmdb.objects.unlink-object') }}" method="post" data-confirm="{{ trans('general.cmdb_remove_confirm') }}">
                    @csrf
                    <input type="hidden" name="parent_id" value="{{ $source->id }}">
                    <input type="hidden" name="child_id" value="{{ $target->id }}">
                    <button class="btn btn-xs btn-danger" title="{{ trans('general.cmdb_unlink') }}"><i class="fas fa-unlink"></i></button>
                </form>
            @endcan</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
@endif
