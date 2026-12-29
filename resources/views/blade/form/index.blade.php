@props([
    'route' => null,
    'item' => null,
    'class' => 'form-horizontal',
    'id' => 'create-form',
])
@aware(['name', 'footer'])

<form id="{{ $id }}" class="{{ $class }} workspace-form" method="post" action="{{ $route }}" autocomplete="off" role="form" enctype="multipart/form-data" {{ $attributes->merge(['data-loading-state' => 'true', 'data-loading-label' => trans('general.processing')]) }}>

    @csrf

    @if ($item?->id)
        {{ method_field('PUT') }}
    @endif

    {{ $slot }}

</form>
