@props([
    'item' => null,
    'permission' => null,
    'route',
])

@can($permission, $item)
    <x-button.icon :icon="$permission" :label="trans('general.'.$permission)" :href="$route"
        data-placement="top" {{ $attributes->class(['btn-sm']) }} />
@endcan
