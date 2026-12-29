@props([
    'item' => null,
    'route' => null,
    'wide' => false,
    'tooltip' => trans('general.create'),
])

@can('create', $item)
    <x-button.icon icon="create" :label="$tooltip" :href="$route" data-placement="top"
        class="btn-sm btn-info{{ $wide == 'true' ? ' btn-block btn-social' : '' }}">
        @if ($wide=='true')
            {{ trans('general.create') }}
        @endif
    </x-button.icon>
@endcan
