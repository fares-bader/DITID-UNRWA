@props(['item', 'kind'])
@php
    $license = $kind === 'licenses';
    $total = $license ? $item->seats : $item->qty;
    $assigned = $license ? $item->assignedCount()->count() : $item->numCheckedOut();
    $remaining = $item->numRemaining();
@endphp
<div class="record-page inventory-record" data-inventory-summary="{{ $kind }}">
    <x-record-summary :title="$item->name" :icon="$kind">
        <x-slot:subtitle>
            <span>{{ trans('general.'.$kind) }}</span>
            @if($item->model_number)<bdi>{{ $item->model_number }}</bdi>@endif
            @if(!$license && $item->serial)<bdi>{{ $item->serial }}</bdi>@endif
        </x-slot:subtitle>
        <div><small>{{ trans('general.quantity') }}</small><strong>{{ number_format($total) }}</strong></div>
        <div><small>{{ trans('general.checked_out') }}</small><strong>{{ number_format($assigned) }}</strong></div>
        <div><small>{{ trans('general.available') }}</small><strong>{{ number_format($remaining) }}</strong></div>
        @if ($total > $assigned + $remaining)
            <div><small>{{ trans('general.workspace_unavailable') }}</small><strong>{{ number_format($total - $assigned - $remaining) }}</strong></div>
        @endif
    </x-record-summary>
</div>
