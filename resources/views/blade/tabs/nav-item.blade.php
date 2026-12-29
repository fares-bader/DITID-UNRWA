@props([
    'name' => null,
    'label' => null,
    'count' => 0,
    'icon' => null,
    'tooltip' => null,
    'icon_type' => null,
])

@php($iconClass = $icon ?: Icon::icon($icon_type))

<li {{ $attributes->merge(['class' => 'snipetab']) }} role="presentation">
    <a href="#{{ $name ?? 'details' }}" aria-controls="{{ $name ?? 'details' }}" data-toggle="tab" data-tooltip="true" title="{{ $tooltip ?? $label }}">
        @if ($iconClass)
            <i class="{{ $iconClass }}" style="font-size: 16px" aria-hidden="true"></i>
        @endif
        <span @class(['sr-only' => $iconClass])>{{ $label ?? $tooltip }}</span>
        @if ($count > 0)
            <span class="badge">{{ number_format($count) }}</span>
        @endif
    </a>
</li>
