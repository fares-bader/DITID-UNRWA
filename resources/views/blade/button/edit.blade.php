@props([
    'item' => null,
    'route' => null,
    'wide' => false,
])

@can('update', $item)
    @if ($item->deleted_at == '')
        <x-button.icon icon="edit" :label="trans('general.update')" :href="$route" data-placement="top"
            class="btn-sm btn-warning{{ $wide == 'true' ? ' btn-block btn-social' : '' }}">
            @if ($wide == 'true')
                {{ trans('general.update') }}
            @endif
        </x-button.icon>
    @endif
@endcan
