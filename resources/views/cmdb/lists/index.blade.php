@extends('layouts/default')
@section('title', trans('cmdb.custom_lists'))
@section('content')
<x-cmdb.workspace :title="trans('cmdb.custom_lists')" icon="list-ul" :subtitle="trans('cmdb.custom_lists_help')">
    <x-slot:actions>
        <x-button.icon icon="create" :label="trans('cmdb.list_create')" :href="route('cmdb.lists.create')" class="btn-primary" />
    </x-slot:actions>
    <div class="cm-types">
        @forelse($lists as $list)
            <article class="cm-panel">
                <h3><a href="{{ route('cmdb.lists.edit', $list) }}">{{ $list->name }}</a></h3>
                @if($list->description)<p class="text-muted">{{ $list->description }}</p>@endif
                <p>{{ $list->present()->valuesPreview() }}@if(count($list->values) > 5) … @endif</p>
                <div class="cm-row">
                    <span>{{ trans('cmdb.list_value_count', ['count' => count($list->values)]) }}</span>
                    <div class="cm-actions">
                        <x-button.icon icon="edit" :label="trans('cmdb.list_edit').' · '.$list->name" :href="route('cmdb.lists.edit', $list)" class="btn-default btn-sm" />
                        <form method="post" action="{{ route('cmdb.lists.destroy', $list) }}" class="cm-list-delete">
                            @csrf @method('DELETE')
                            <x-button.icon icon="delete" :label="trans('general.delete').' · '.$list->name" type="submit" class="btn-default btn-sm text-danger" />
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <p class="cm-empty">{{ trans('cmdb.no_lists') }}</p>
        @endforelse
    </div>
    {{ $lists->links() }}
</x-cmdb.workspace>
@endsection
@section('moar_scripts')
<script nonce="{{ csrf_token() }}">
    document.querySelectorAll('.cm-list-delete').forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!confirm(@json(trans('cmdb.list_delete_confirm')))) { event.preventDefault(); }
        });
    });
</script>
@endsection
