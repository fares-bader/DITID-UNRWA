@props([
    'item' => null,
    'route' => null,
    'wide' => false,
])

@can('create', $item)
    <x-button.icon icon="clone" :label="trans('general.clone')" :href="$route" data-placement="top"
        class="btn-sm btn-info{{ $wide == 'true' ? ' btn-block btn-social' : '' }}">
        @if ($wide=='true')
            {{ trans('general.clone') }}
        @endif
    </x-button.icon>
@endcan
