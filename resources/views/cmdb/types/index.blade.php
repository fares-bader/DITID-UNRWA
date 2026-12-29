@extends('layouts/default')
@section('title', trans('general.cmdb_types_nav'))
@section('content')
<x-cmdb.workspace :title="trans('general.cmdb_types_nav')" icon="sitemap">
    <x-slot:actions>
        <a class="btn btn-default" href="{{ route('cmdb.objects.index') }}">{{ trans('general.cmdb_items') }}</a>
        @can('cmdb.types')
            <x-button.icon icon="create" :label="trans('cmdb.type_create')" :href="route('cmdb.types.create')" class="btn-primary" />
        @endcan
    </x-slot:actions>
    <div class="cm-types">
        @forelse($types as $type)
            <article class="cm-panel">
                <div class="cm-actions">
                    <i class="cm-type-icon {{ $type->icon ?: 'fas fa-server' }}"></i>
                    <a href="{{ route('cmdb.types.show', $type) }}"><strong>{{ $type->name }}</strong></a>
                    @if($type->is_service)<span class="label label-info">{{ trans('cmdb.service') }}</span>@endif
                </div>
                @if($type->description)<p class="text-muted">{{ $type->description }}</p>@endif
                <div class="cm-row">
                    <div><a href="{{ route('cmdb.objects.index',['type'=>$type->id]) }}">{{ $type->objects_count }} {{ trans('cmdb.items') }}</a><br>
                        <small>{{ count($type->schema_definition ?? []) }} {{ trans('cmdb.fields') }}</small></div>
                    @can('cmdb.types')
                        <div class="cm-actions">
                            <x-button.icon icon="edit" :label="trans('cmdb.type_edit').' #'.$type->id" :href="route('cmdb.types.edit', $type)" class="btn-default btn-sm" />
                            <form method="POST" action="{{ route('cmdb.types.destroy', $type) }}" class="cm-delete">
                                @csrf @method('DELETE')
                                <x-button.icon icon="delete" :label="trans('general.delete').' #'.$type->id" type="submit" class="btn-default btn-sm text-danger" :disabled="$type->objects_count > 0" />
                            </form>
                        </div>
                    @endcan
                </div>
            </article>
        @empty <div class="cm-empty">{{ trans('cmdb.no_types') }}</div> @endforelse
    </div>
</x-cmdb.workspace>
<script nonce="{{ csrf_token() }}">
document.querySelectorAll('.cm-delete').forEach(form => form.onsubmit = () => confirm(@json(trans('cmdb.delete_type'))));
</script>
@endsection
