@props([
    'item' => null,
    'route' => null,
    'wide' => false,
    'count' => 0,
    'tooltip' => trans('admin/users/general.print_assigned'),
])

@can('view', $item)
    @if ($count > 0)
        <x-button.icon icon="print" :label="$tooltip" :href="$route" class="btn-sm btn-primary">
            @if ($wide == 'true')
                {{ trans('general.print') }}
            @endif
        </x-button.icon>
    @endif
@endcan
