@props(['icon', 'label', 'href' => null])

@php
    $tag = isset($href) ? 'a' : 'button';
    $iconClass = match ($icon) {
        'back' => Icon::icon(Helper::determineLanguageDirection() === 'rtl' ? 'arrow-right' : 'arrow-left'),
        'view' => 'fa-regular fa-eye',
        'filter' => 'fa-solid fa-filter',
        'reset' => 'fa-solid fa-filter-circle-xmark',
        default => Icon::icon($icon),
    };
@endphp

<{{ $tag }} @isset($href)href="{{ $href }}"@endisset
    {{ $attributes->class(['btn hidden-print', 'workspace-icon' => $slot->isEmpty()])->merge([
        'type' => isset($href) ? null : 'button',
        'aria-label' => $label,
        'title' => $label,
        'data-tooltip' => 'true',
    ]) }}>
    <i class="{{ $iconClass }} fa-fw" aria-hidden="true"></i>{{ $slot }}
</{{ $tag }}>
