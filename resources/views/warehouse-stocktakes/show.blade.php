@extends('layouts/default')
@section('title'){{ trans('stocktakes.details') }} #{{ $stocktake->id }} @parent @stop
@section('header_right')
    @can('warehouse_stocktakes.count', $stocktake)
        <a class="btn btn-default" href="{{ route('warehouse-stocktakes.mobile', $stocktake) }}"><i class="fas fa-mobile-alt" aria-hidden="true"></i> {{ trans('field.title') }}</a>
    @endcan
    @if($stocktake->status === 'approved')
        @can('warehouse_stocktakes.reconcile', $stocktake)
            <a class="btn btn-primary" href="{{ route('warehouse-stocktakes.reconciliation', $stocktake) }}"><i class="fas fa-balance-scale" aria-hidden="true"></i> {{ trans('stocktakes.reconcile') }}</a>
        @endcan
    @endif
    <x-button.icon icon="download" :label="trans('stocktakes.export')" :href="route('warehouse-stocktakes.export', $stocktake)" class="btn-default" />
    <x-button.icon icon="back" :label="trans('general.back')" :href="route('warehouse-stocktakes.index')" class="btn-default" />
@endsection
@push('css')
<style nonce="{{ csrf_token() }}">
    .stocktake-page .stocktake-hero { display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; }
    .stocktake-page .stocktake-hero h2 { margin:0 0 8px; }
    .stocktake-page .stocktake-metrics { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin:18px 0; }
    .stocktake-page .stocktake-metric { padding:15px; border:1px solid #ddd; border-radius:5px; }
    .stocktake-page .stocktake-metric strong { display:block; font-size:24px; }
    .stocktake-page .stocktake-filters { display:flex; flex-wrap:wrap; gap:12px; align-items:end; margin-bottom:15px; }
    .stocktake-page .stocktake-filters .form-group { margin:0; flex:1 0 150px; }
    .stocktake-page .batch-bar { position:sticky; bottom:0; z-index:5; padding:12px; background:#f5f5f5; color:#333; border-top:2px solid #3c8dbc; display:flex; align-items:center; flex-wrap:wrap; gap:12px; }
    .stocktake-page .batch-bar button { margin-inline-start:auto; }
    .stocktake-page .stocktake-count.dirty { border-inline-start:3px solid #e08e0b; padding-inline-start:8px; }
    .stocktake-page .stocktake-count:not(.dirty) .undo-row { display:none; }
    .stocktake-page .stocktake-count { min-width:185px; }
    .stocktake-page .stocktake-count .count-note { margin-top:6px; }
    .stocktake-page .stocktake-actions { display:flex; flex-wrap:wrap; gap:10px; }
    .stocktake-page .stocktake-actions form { margin:0; }
    .stocktake-page .stocktake-note { white-space:pre-wrap; overflow-wrap:anywhere; }
    @media(max-width:600px) { .stocktake-page .stocktake-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); } }
</style>
@endpush
@section('content')
@php
    $canCount = $stocktake->status === 'open' && auth()->user()->can('warehouse_stocktakes.count', $stocktake);
    $allCounted = $summary['counted'] === $summary['total'];
    $canApprove = auth()->user()->can('warehouse_stocktakes.approve', $stocktake);
    $statusClass = match($stocktake->status) { 'approved' => 'success', 'submitted' => 'info', 'cancelled' => 'default', default => 'warning' };
@endphp
<x-container class="col-md-12 stocktake-page">
    <div class="box box-default"><div class="box-body">
        <div class="stocktake-hero"><div><h2>{{ $stocktake->title }} <small>#{{ $stocktake->id }}</small></h2><p><i class="fas fa-warehouse" aria-hidden="true"></i> {{ $stocktake->warehouse_name }} · {{ trans('stocktakes.created_by') }}: {{ $stocktake->creator?->display_name ?? trans('general.na') }} · <bdi>{{ $stocktake->created_at->format('Y-m-d H:i') }}</bdi></p></div><span class="label label-{{ $statusClass }}">{{ trans('stocktakes.'.$stocktake->status) }}</span></div>
        <div class="stocktake-metrics">
            <div class="stocktake-metric">{{ trans('stocktakes.total_lines') }}<strong class="stocktake-total">{{ $summary['total'] }}</strong></div>
            <div class="stocktake-metric">{{ trans('stocktakes.progress') }}<strong><span id="counted-lines">{{ $summary['counted'] }}</span> / <span class="stocktake-total">{{ $summary['total'] }}</span></strong></div>
            <div class="stocktake-metric">{{ trans('stocktakes.differences') }}<strong class="text-danger" id="difference-lines">{{ $summary['differences'] }}</strong></div>
            <div class="stocktake-metric">{{ trans('stocktakes.changed') }}<strong class="text-warning">{{ $summary['changed'] }}</strong></div>
        </div>
        <p class="text-muted">{{ trans('stocktakes.snapshot_help') }}</p>
        @if($stocktake->note)<p class="stocktake-note">{{ $stocktake->note }}</p>@endif
        @if($stocktake->submitted_at)<p>{{ trans('stocktakes.submitted_by') }}: <strong>{{ $stocktake->submitter?->display_name }}</strong> · <bdi>{{ $stocktake->submitted_at->format('Y-m-d H:i') }}</bdi></p>@endif
        @if($stocktake->approved_at)<p>{{ trans('stocktakes.approved_by') }}: <strong>{{ $stocktake->approver?->display_name }}</strong> · <bdi>{{ $stocktake->approved_at->format('Y-m-d H:i') }}</bdi></p>@endif
        @if($stocktake->cancelled_at)<p>{{ trans('stocktakes.cancelled_by') }}: <strong>{{ $stocktake->canceller?->display_name }}</strong> · <bdi>{{ $stocktake->cancelled_at->format('Y-m-d H:i') }}</bdi></p><p class="stocktake-note">{{ $stocktake->cancellation_note }}</p>@endif
    </div></div>
    @if($canCount)
        <x-box header="{{ trans('stocktakes.scan') }}">
            <p class="text-muted">{{ trans('stocktakes.scan_help') }}</p>
            <form id="stocktake-scan-form" class="stocktake-filters" action="{{ route('warehouse-stocktakes.scan', $stocktake) }}" method="POST">
                @csrf
                <div class="form-group"><label for="scan-field">{{ trans('stocktakes.scan_field') }}</label><select class="form-control" id="scan-field" name="field"><option value="asset_tag">{{ trans('stocktakes.asset_tag') }}</option><option value="serial">{{ trans('stocktakes.serial') }}</option></select></div>
                <div class="form-group"><label for="scan-key">{{ trans('stocktakes.scan_key') }}</label><input class="form-control" id="scan-key" name="key" maxlength="191" autocomplete="off" autofocus required></div>
                <button class="btn btn-primary" type="submit"><i class="fas fa-barcode" aria-hidden="true"></i> {{ trans('stocktakes.scan') }}</button>
            </form>
            <div id="stocktake-scan-result" role="status" aria-live="polite"></div>
        </x-box>
    @endif
    <x-box header="{{ trans('stocktakes.details') }}">
        <form method="GET" action="{{ route('warehouse-stocktakes.show', $stocktake) }}" class="stocktake-filters">
            <div class="form-group"><label for="filter-type">{{ trans('stocktakes.type') }}</label><select class="form-control" id="filter-type" name="type"><option value="">{{ trans('stocktakes.all') }}</option>@foreach(\App\Models\WarehouseStocktake::TYPES as $itemType)<option value="{{ $itemType }}" @selected($type === $itemType)>{{ trans('stocktakes.'.$itemType) }}</option>@endforeach</select></div>
            <div class="form-group"><label for="filter-status">{{ trans('stocktakes.status') }}</label><select class="form-control" id="filter-status" name="filter">@foreach(['all','uncounted','differences','changed'] as $filterKey)<option value="{{ $filterKey }}" @selected($filter === $filterKey)>{{ trans('stocktakes.'.$filterKey) }}</option>@endforeach</select></div>
            <div class="form-group"><label for="filter-search">{{ trans('general.search') }}</label><input class="form-control" id="filter-search" name="q" value="{{ $search }}" maxlength="191" placeholder="{{ trans('stocktakes.search') }}"></div>
            <x-button.icon icon="search" :label="trans('general.search')" type="submit" class="btn-primary" />
        </form>
        @if($canCount)
            <p class="text-muted">{{ trans('stocktakes.batch_help') }}</p>
            <form id="stocktake-batch" method="POST" action="{{ route('warehouse-stocktakes.bulk-count', $stocktake) }}">
                @csrf
        @endif
        <div class="table-responsive"><table class="table table-striped table-hover">
            <thead><tr><th>{{ trans('stocktakes.type') }}</th><th>{{ trans('stocktakes.name') }}</th><th>{{ trans('stocktakes.expected') }}</th><th>{{ trans('stocktakes.current') }}</th><th>{{ trans('stocktakes.counted') }}</th><th>{{ trans('stocktakes.difference') }}</th><th>{{ trans('general.actions') }}</th></tr></thead>
            <tbody>@forelse($items as $item)
                <tr data-stocktake-item="{{ $item->id }}" class="{{ $item->stock_changed ? 'warning' : '' }}">
                    <td>{{ trans('stocktakes.'.$item->item_type) }}@if($item->item_id === null)<br><span class="label label-info">{{ trans('stocktakes.unknown') }}</span>@endif</td>
                    <td><strong>{{ $item->name }}</strong>@if($item->asset_tag)<br><bdi>{{ $item->asset_tag }}</bdi>@endif @if($item->serial)<br>{{ trans('stocktakes.serial') }}: <bdi>{{ $item->serial }}</bdi>@endif
                        @if($item->snapshot['model'] ?? null)<br>{{ $item->snapshot['model'] }}@endif @if($item->snapshot['category'] ?? null)<br><small class="text-muted">{{ $item->snapshot['category'] }}</small>@endif
                        @foreach(($item->snapshot['locators'] ?? []) as $locatorName => $locatorValue)@if($locatorValue)<br><small>{{ $locatorName }}: <bdi>{{ $locatorValue }}</bdi></small>@endif @endforeach
                        @if($item->snapshot['status'] ?? null)<br><small>{{ $item->snapshot['status'] }}</small>@endif
                        @if($item->stock_changed)<br><span class="text-warning"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> {{ trans('stocktakes.changed_warning') }}</span>@endif
                        @if($item->note)<p class="small stocktake-note">{{ $item->note }}</p>@endif
                        @if($photos->has($item->id))
                            <details>
                                <summary><i class="fas fa-camera" aria-hidden="true"></i> {{ trans('field.photos') }} ({{ $photos[$item->id]->count() }})</summary>
                                @foreach($photos[$item->id] as $photo)
                                    <div><a href="{{ route('warehouse-stocktakes.photo', [$stocktake, $photo]) }}" target="_blank" rel="noopener">{{ trans('field.photo') }} #{{ $photo->id }} · <bdi>{{ $photo->created_at->format('Y-m-d H:i') }}</bdi></a></div>
                                @endforeach
                            </details>
                        @endif
                    </td>
                    <td>{{ $item->expected_quantity }}</td><td>{{ $item->current_quantity ?? trans('general.na') }}</td>
                    <td class="stocktake-count-value">{{ $item->counted_quantity ?? trans('stocktakes.not_set') }}@if($item->counted_at)<br><small>{{ $item->counter?->display_name }}<br><bdi>{{ $item->counted_at->format('Y-m-d H:i') }}</bdi></small>@endif</td>
                    <td class="stocktake-difference">{{ $item->counted_quantity === null ? trans('general.na') : $item->counted_quantity - $item->expected_quantity }}</td>
                    <td>@if($canCount && $item->countable)
                        <div class="stocktake-count" data-id="{{ $item->id }}">
                            <input type="hidden" name="version" value="{{ $item->version }}">
                            <label class="sr-only" for="count-{{ $item->id }}">{{ trans('stocktakes.count') }} {{ $item->name }}</label>
                            <input class="form-control" type="number" id="count-{{ $item->id }}" name="quantity" value="{{ $item->counted_quantity }}" placeholder="{{ trans('stocktakes.not_set') }}" min="0" max="{{ $item->item_type === 'assets' ? 1 : 10000000 }}">
                            <label class="sr-only" for="note-{{ $item->id }}">{{ trans('stocktakes.note') }}</label><input class="form-control input-sm count-note" id="note-{{ $item->id }}" name="note" value="{{ $item->note }}" maxlength="1000" placeholder="{{ trans('stocktakes.note') }}">
                            <button type="button" class="btn btn-link btn-sm undo-row">{{ trans('stocktakes.undo_row') }}</button>
                        </div>
                    @endif</td>
                </tr>
            @empty<tr><td colspan="7">{{ trans('stocktakes.no_lines') }}</td></tr>@endforelse</tbody>
        </table></div>
        @if($canCount)
                <div class="batch-bar">
                    <span aria-live="polite">{{ trans('stocktakes.edited') }} <strong id="edited-count">0</strong></span>
                    <span class="text-danger" id="batch-error" role="alert"></span>
                    <button class="btn btn-primary" type="submit" disabled><i class="fas fa-save" aria-hidden="true"></i> {{ trans('stocktakes.save_page') }}</button>
                </div>
            </form>
        @endif
        {{ $items->links() }}
    </x-box>
    @if($canCount)
        <x-box header="{{ trans('stocktakes.extra') }}">
            <p class="text-muted">{{ trans('stocktakes.extra_help') }}</p>
            <form method="POST" action="{{ route('warehouse-stocktakes.extra', $stocktake) }}">
                @csrf
                <div class="row"><div class="col-sm-3 form-group"><label for="extra-type">{{ trans('stocktakes.type') }}</label><select class="form-control" id="extra-type" name="type">@foreach(\App\Models\WarehouseStocktake::TYPES as $itemType)<option value="{{ $itemType }}">{{ trans('stocktakes.'.$itemType) }}</option>@endforeach</select></div><div class="col-sm-6 form-group"><label for="extra-name">{{ trans('stocktakes.name') }}</label><input class="form-control" id="extra-name" name="name" maxlength="191" required></div><div class="col-sm-3 form-group"><label for="extra-quantity">{{ trans('stocktakes.quantity') }}</label><input class="form-control" type="number" id="extra-quantity" name="quantity" min="1" max="10000000" value="1" required></div></div>
                <div class="row"><div class="col-sm-6 form-group"><label for="extra-tag">{{ trans('stocktakes.asset_tag') }}</label><input class="form-control" id="extra-tag" name="asset_tag" maxlength="191"></div><div class="col-sm-6 form-group"><label for="extra-serial">{{ trans('stocktakes.serial') }}</label><input class="form-control" id="extra-serial" name="serial" maxlength="191"></div></div>
                <div class="form-group"><label for="extra-note">{{ trans('stocktakes.note') }}</label><input class="form-control" id="extra-note" name="note" maxlength="1000" required></div>
                <button type="submit" class="btn btn-default"><i class="fas fa-plus" aria-hidden="true"></i> {{ trans('stocktakes.extra') }}</button>
            </form>
        </x-box>
    @endif
    @if(in_array($stocktake->status, ['open', 'submitted'], true))
        <x-box header="{{ trans('stocktakes.review') }}">
            <p>{{ trans('stocktakes.movement_help') }}</p><p class="text-muted">{{ trans('stocktakes.approval_help') }}</p>
            <div class="stocktake-actions">
                @if($canCount || ($stocktake->status === 'submitted' && $canApprove))<form method="POST" action="{{ route('warehouse-stocktakes.refresh', $stocktake) }}">@csrf<button type="submit" class="btn btn-default">{{ trans('stocktakes.refresh') }}</button></form>@endif
                @if($canCount)
                    <form method="POST" action="{{ route('warehouse-stocktakes.submit', $stocktake) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary" id="stocktake-submit" @disabled(! $allCounted) aria-describedby="stocktake-submit-help">{{ trans('stocktakes.submit') }}</button>
                        <span id="stocktake-submit-help" class="help-block {{ $allCounted ? 'hidden' : '' }}" aria-live="polite">{{ trans('stocktakes.submit_help', ['save' => trans('stocktakes.save_page')]) }}</span>
                    </form>
                @endif
                @if($stocktake->status === 'submitted' && $canApprove)
                    <form method="POST" action="{{ route('warehouse-stocktakes.reopen', $stocktake) }}">@csrf<button type="submit" class="btn btn-default">{{ trans('stocktakes.reopen') }}</button></form>
                    <form method="POST" action="{{ route('warehouse-stocktakes.approve', $stocktake) }}">@csrf<button type="submit" class="btn btn-success">{{ trans('stocktakes.approve') }}</button></form>
                @endif
            </div>
            @can('warehouse_stocktakes.cancel', $stocktake)<hr><form method="POST" action="{{ route('warehouse-stocktakes.cancel', $stocktake) }}">@csrf<div class="form-group"><label for="cancel-reason">{{ trans('stocktakes.reason') }}</label><textarea class="form-control" id="cancel-reason" name="reason" rows="2" maxlength="1000" required></textarea></div><button type="submit" class="btn btn-warning">{{ trans('stocktakes.cancel') }}</button></form>@endcan
        </x-box>
    @endif
    <x-box header="{{ trans('stocktakes.activity') }}"><div class="table-responsive"><table class="table table-condensed"><tbody>@foreach($events as $event)<tr><td>{{ trans('stocktakes.event_'.$event->event_type) }}</td><td>{{ $event->actor?->display_name ?? trans('general.na') }}</td><td>{{ $event->item?->name }}</td><td>@if($event->event_type !== 'note_updated' && $event->new_quantity !== null){{ $event->old_quantity ?? '—' }} → {{ $event->new_quantity }}@endif</td><td class="stocktake-note">{{ $event->note }}</td><td><bdi>{{ $event->created_at->format('Y-m-d H:i:s') }}</bdi></td></tr>@endforeach</tbody></table></div></x-box>
</x-container>
@endsection
@push('js')
<script nonce="{{ csrf_token() }}">
$(function () {
    var batch = $('#stocktake-batch');
    var rows = batch.find('.stocktake-count');
    var busy = false;
    var allCounted = @json($allCounted);
    var error = $('#batch-error');
    function edited() {
        return rows.filter('.dirty');
    }
    function updateBatch() {
        rows.each(function () {
            var changed = $(this).find('input').toArray().some(function (input) {
                return input.value !== input.defaultValue || input.validity.badInput;
            });
            $(this).toggleClass('dirty', changed);
        });
        var editedCount = edited().length;
        $('#edited-count').text(editedCount);
        batch.find('[type=submit]').prop('disabled', busy || !editedCount);
        $('#stocktake-submit').prop('disabled', busy || !allCounted || editedCount > 0);
        $('#stocktake-submit-help').toggleClass('hidden', allCounted && !editedCount);
        rows.find('.undo-row').prop('disabled', busy);
    }
    function setBusy(value) {
        busy = value;
        rows.find('input').prop('disabled', value);
        updateBatch();
    }
    batch.on('change', '[name=quantity]', function () {
        if (this.value === '' && !this.validity.badInput) {
            this.value = this.defaultValue;
        }
    });
    batch.on('input change', 'input', updateBatch);
    batch.on('click', '.undo-row', function () {
        $(this).closest('.stocktake-count').removeClass('has-error').find('input').each(function () {
            this.value = this.defaultValue;
        });
        error.empty();
        updateBatch();
    });
    updateBatch();
    $(window).on('beforeunload.stocktake', function (event) {
        if (edited().length) {
            event.preventDefault();
            event.originalEvent.returnValue = '';
        }
    });
    function showFailure(response) {
        var messages = response && response.messages;
        if (messages && typeof messages === 'object') {
            Object.keys(messages).forEach(function (key) {
                var match = /^conflict\.(\d+)$/.exec(key);
                if (match) {
                    rows.filter('[data-id="' + match[1] + '"]').addClass('has-error').find('[name=quantity]').trigger('focus');
                }
            });
        }
        var message = typeof messages === 'object' && messages ? Object.values(messages).flat().join(' ') : messages;
        error.text(typeof message === 'string' ? message : @json(trans('stocktakes.batch_failed')));
        setBusy(false);
    }
    batch.on('submit', function (event) {
        event.preventDefault();
        if (busy || !edited().length) { return; }
        var lines = edited().map(function () {
            var row = $(this);
            return {id: row.data('id'), version: row.find('[name=version]').val(),
                quantity: row.find('[name=quantity]').val(), note: row.find('[name=note]').val()};
        }).get();
        setBusy(true);
        error.empty();
        $.ajax({url: batch.attr('action'), type: 'POST', contentType: 'application/json', dataType: 'json',
            data: JSON.stringify({_token: batch.find('[name=_token]').val(), lines: lines})})
            .done(function (response) {
                if (response.status !== 'success') { showFailure(response); return; }
                $(window).off('beforeunload.stocktake');
                window.location.reload();
            }).fail(function (xhr) { showFailure(xhr.responseJSON); });
    });
    var form = $('#stocktake-scan-form');
    form.on('submit', function (event) {
        event.preventDefault();
        var button = form.find('button[type=submit]');
        if (button.prop('disabled')) { return; }
        if (edited().length || busy) {
            $('#stocktake-scan-result').removeClass('text-success').addClass('text-danger').text(@json(trans('stocktakes.save_first')));
            return;
        }
        setBusy(true);
        button.prop('disabled', true);
        $.ajax({url: form.attr('action'), type: 'POST', data: form.serialize(), dataType: 'json'})
            .done(function (response) {
                if (response.status !== 'success') {
                    $('#stocktake-scan-result').removeClass('text-success').addClass('text-danger').text(@json(trans('stocktakes.scan_failed')));
                    return;
                }
                var row = rows.filter('[data-id="' + response.id + '"]');
                row.find('[name=version]').val(response.version).prop('defaultValue', response.version);
                row.find('[name=quantity]').val(1).prop('defaultValue', '1');
                row.find('[name=note]').val(response.note || '').prop('defaultValue', response.note || '');
                row.closest('tr').find('.stocktake-count-value').text(1);
                row.closest('tr').find('.stocktake-difference').text(response.difference);
                $('#counted-lines').text(response.counted);
                $('.stocktake-total').text(response.total);
                allCounted = response.counted === response.total;
                $('#difference-lines').text(response.differences);
                $('#stocktake-scan-result').removeClass('text-danger').addClass('text-success').text(response.messages);
                $('#scan-key').val('');
            })
            .fail(function (xhr) {
                var response = xhr.responseJSON || {};
                var message = typeof response.message === 'string' ? response.message : @json(trans('stocktakes.scan_failed'));
                $('#stocktake-scan-result').removeClass('text-success').addClass('text-danger').text(message);
            })
            .always(function () { setBusy(false); button.prop('disabled', false); $('#scan-key').trigger('focus'); });
    });
});
</script>
@endpush
