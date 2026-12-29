@extends('layouts/default')

@section('title'){{ trans('general.warehouse_transfer_details') }} #{{ $warehouseTransfer->id }} @parent @stop
@section('header_right')
    <x-button.icon icon="back" :label="trans('general.back')" :href="route('warehouse-transfers.index')" class="btn-default" />
@endsection

@push('css')
<style nonce="{{ csrf_token() }}">
    .transfer-detail .transfer-heading { display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:20px; }
    .transfer-detail .transfer-heading h2 { margin:0 0 6px; font-size:24px; font-weight:600; }
    .transfer-detail .transfer-heading p { margin:0; }
    .transfer-detail .transfer-status { padding:8px 12px; font-size:13px; border-radius:4px; }
    .transfer-detail .transfer-route { display:grid; grid-template-columns:1fr auto 1fr; align-items:center; gap:20px; margin-bottom:20px; }
    .transfer-detail .transfer-location { border:1px solid #ddd; border-top:3px solid #3c8dbc; border-radius:5px; padding:18px; min-width:0; }
    .transfer-detail .transfer-location.destination { border-top-color:#00a65a; }
    .transfer-detail .transfer-location h3 { font-size:19px; margin:10px 0; overflow-wrap:anywhere; }
    .transfer-detail .transfer-location p { margin:0; }
    .transfer-detail .transfer-route-arrow { color:#888; font-size:22px; text-align:center; }
    .transfer-detail .transfer-summary { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:12px; }
    .transfer-detail .transfer-summary a { display:block; color:inherit; padding:15px; border:1px solid #ddd; border-radius:5px; background:rgba(128,128,128,.04); }
    .transfer-detail .transfer-summary a:hover, .transfer-detail .transfer-summary a:focus { border-color:#3c8dbc; text-decoration:none; }
    .transfer-detail .transfer-summary strong { display:block; font-size:26px; margin-top:8px; }
    .transfer-detail .transfer-meta { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px 28px; margin:0; }
    .transfer-detail dt { color:#777; font-weight:400; margin-bottom:4px; }
    .transfer-detail dd { margin:0; font-weight:600; overflow-wrap:anywhere; }
    .transfer-detail .transfer-event { border-inline-start:3px solid #ddd; padding-inline-start:14px; margin-bottom:20px; }
    .transfer-detail .transfer-event:last-child { margin-bottom:0; }
    .transfer-detail .transfer-event time { display:block; margin-top:5px; font-size:12px; }
    .transfer-detail .transfer-note { white-space:pre-wrap; overflow-wrap:anywhere; margin:0; }
    .transfer-detail .transfer-group { scroll-margin-top:20px; }
    .transfer-detail .transfer-group .box-title small { margin-inline-start:10px; }
    .transfer-detail .transfer-group .table { margin-bottom:0; }
    .transfer-detail .transfer-group th { white-space:nowrap; }
    .transfer-detail .transfer-group td { vertical-align:middle; }
    .transfer-detail .transfer-quantity { font-weight:600; text-align:center; white-space:nowrap; }
    .transfer-detail .transfer-empty { padding:25px; text-align:center; color:#777; }
    .transfer-detail .transfer-empty p { margin:8px 0 0; }
    .transfer-detail .transfer-review-actions { display:flex; flex-wrap:wrap; gap:20px; align-items:end; }
    .transfer-detail .transfer-review-actions form { margin:0; }
    .transfer-detail .transfer-reject-form { flex:1; min-width:220px; }
    @media(max-width:991px) { .transfer-detail .transfer-summary { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    @media(max-width:600px) {
        .transfer-detail .transfer-route { grid-template-columns:1fr; gap:10px; }
        .transfer-detail .transfer-summary { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .transfer-detail .transfer-meta { grid-template-columns:1fr; }
    }
</style>
@endpush

@section('content')
@php
    $statusClass = match ($warehouseTransfer->status) { 'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'default', default => 'warning' };
    $statusIcon = match ($warehouseTransfer->status) { 'approved' => 'fa-check-circle', 'rejected' => 'fa-times-circle', 'cancelled' => 'fa-ban', default => 'fa-clock' };
    $personName = fn ($person) => $person?->display_name ?: (trim(($person?->first_name ?? '').' '.($person?->last_name ?? '')) ?: trans('general.na'));
@endphp
<x-container class="col-md-12 transfer-detail">
    <div class="box box-default"><div class="box-body">
        <div class="transfer-heading">
            <div>
                <h2>{{ trans('general.warehouse_transfer_details') }} <bdi dir="ltr">#{{ $warehouseTransfer->id }}</bdi></h2>
                <p class="text-muted">{{ trans('general.warehouse_transfer_created_at') }}: <bdi dir="ltr">{{ $warehouseTransfer->created_at?->format('Y-m-d H:i') ?? trans('general.na') }}</bdi></p>
            </div>
            <span class="label label-{{ $statusClass }} transfer-status"><i class="fas {{ $statusIcon }}" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_'.$warehouseTransfer->status) }}</span>
        </div>
        <div class="transfer-route">
            <div class="transfer-location">
                <span class="text-muted"><i class="fas fa-warehouse" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_source') }}</span>
                <h3>{{ $warehouseTransfer->sourceLocation?->name ?? trans('general.na') }}</h3>
                <p>{{ trans('general.warehouse_transfer_sent_by') }}: <strong>{{ $personName($warehouseTransfer->requester) }}</strong></p>
            </div>
            <div class="transfer-route-arrow"><i class="fas fa-exchange-alt" aria-hidden="true"></i></div>
            <div class="transfer-location destination">
                <span class="text-muted"><i class="fas fa-warehouse" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_destination') }}</span>
                <h3>{{ $warehouseTransfer->destinationLocation?->name ?? trans('general.na') }}</h3>
                <p>{{ trans('general.warehouse_transfer_approved_by') }}: <strong>{{ $personName($warehouseTransfer->approver) }}</strong></p>
            </div>
        </div>
        <div class="transfer-summary" aria-label="{{ trans('general.warehouse_transfer_summary') }}">
            @foreach($itemGroups as $group)
                <a href="#transfer-items-{{ $loop->index }}"><span>{{ $group['label'] }}</span><strong><bdi dir="ltr">{{ $itemsByType->get($group['type'], collect())->sum('quantity') }}</bdi></strong><small class="text-muted">{{ trans('general.quantity') }}</small></a>
            @endforeach
        </div>
    </div></div>
    <div class="row">
        <div class="col-md-8">
            <x-box header="{{ trans('general.warehouse_transfer_information') }}">
                <dl class="transfer-meta">
                    <div><dt>{{ trans('general.warehouse_transfer_sent_by') }}</dt><dd>{{ $personName($warehouseTransfer->requester) }}</dd></div>
                    <div><dt>{{ trans('general.warehouse_transfer_approved_by') }}</dt><dd>{{ $personName($warehouseTransfer->approver) }}</dd></div>
                    <div><dt>{{ trans('general.warehouse_transfer_created_at') }}</dt><dd><bdi dir="ltr">{{ $warehouseTransfer->created_at?->format('Y-m-d H:i') ?? trans('general.na') }}</bdi></dd></div>
                    <div><dt>{{ trans('general.warehouse_transfer_approved_at') }}</dt><dd><bdi dir="ltr">{{ $warehouseTransfer->approved_at?->format('Y-m-d H:i') ?? trans('general.na') }}</bdi></dd></div>
                    @if($warehouseTransfer->status === 'rejected')
                        <div><dt>{{ trans('general.warehouse_transfer_rejected_by') }}</dt><dd>{{ $personName($warehouseTransfer->rejecter) }}</dd></div>
                        <div><dt>{{ trans('general.warehouse_transfer_rejected_at') }}</dt><dd><bdi dir="ltr">{{ $warehouseTransfer->rejected_at?->format('Y-m-d H:i') ?? trans('general.na') }}</bdi></dd></div>
                    @endif
                    @if($warehouseTransfer->status === 'cancelled')
                        <div><dt>{{ trans('general.warehouse_transfer_cancelled_by') }}</dt><dd>{{ $personName($warehouseTransfer->canceller) }}</dd></div>
                        <div><dt>{{ trans('general.warehouse_transfer_cancelled_at') }}</dt><dd><bdi dir="ltr">{{ $warehouseTransfer->cancelled_at?->format('Y-m-d H:i') ?? trans('general.na') }}</bdi></dd></div>
                    @endif
                </dl>
            </x-box>
            <x-box header="{{ trans('general.warehouse_transfer_note') }}">
                <p class="transfer-note">{{ $warehouseTransfer->note ?: trans('general.inventory_not_set') }}</p>
                @if($warehouseTransfer->cancellation_note)
                    <hr><h4>{{ trans('general.warehouse_transfer_cancellation_note') }}</h4>
                    <p class="transfer-note">{{ $warehouseTransfer->cancellation_note }}</p>
                @endif
                @if($warehouseTransfer->review_note)
                    <hr><h4>{{ trans('general.warehouse_transfer_review_note') }}</h4>
                    <p class="transfer-note">{{ $warehouseTransfer->review_note }}</p>
                @endif
            </x-box>
        </div>
        <div class="col-md-4">
            <x-box header="{{ trans('general.warehouse_transfer_activity') }}">
                <div class="transfer-event">
                    <p><i class="fas fa-paper-plane" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_sent_by') }}</p>
                    <strong>{{ $personName($warehouseTransfer->requester) }}</strong>
                    <time class="text-muted"><bdi dir="ltr">{{ $warehouseTransfer->created_at?->format('Y-m-d H:i') }}</bdi></time>
                </div>
                <div class="transfer-event">
                    <p><i class="fas {{ $statusIcon }}" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_'.$warehouseTransfer->status) }}</p>
                    @if($warehouseTransfer->status === 'approved')
                        <strong>{{ $personName($warehouseTransfer->approver) }}</strong>
                        <time class="text-muted"><bdi dir="ltr">{{ $warehouseTransfer->approved_at?->format('Y-m-d H:i') }}</bdi></time>
                    @elseif($warehouseTransfer->status === 'cancelled')
                        <strong>{{ $personName($warehouseTransfer->canceller) }}</strong>
                        <time class="text-muted"><bdi dir="ltr">{{ $warehouseTransfer->cancelled_at?->format('Y-m-d H:i') }}</bdi></time>
                    @elseif($warehouseTransfer->status === 'rejected')
                        <strong>{{ $personName($warehouseTransfer->rejecter) }}</strong>
                        <time class="text-muted"><bdi dir="ltr">{{ $warehouseTransfer->rejected_at?->format('Y-m-d H:i') }}</bdi></time>
                    @else
                        <p class="text-muted">{{ trans('general.warehouse_transfer_awaiting_review') }}</p>
                    @endif
                </div>
            </x-box>
        </div>
    </div>
    @foreach($itemGroups as $group)
        @php
            $transferItems = $itemsByType->get($group['type'], collect());
            $isAsset = $group['type'] === \App\Models\Asset::class;
            $isLicense = $group['type'] === \App\Models\LicenseSeat::class;
        @endphp
        <section class="box box-default transfer-group" id="transfer-items-{{ $loop->index }}" aria-labelledby="transfer-group-title-{{ $loop->index }}">
            <div class="box-header with-border"><h2 class="box-title" id="transfer-group-title-{{ $loop->index }}">{{ $group['label'] }} <small>{{ trans('general.quantity') }}: <bdi dir="ltr">{{ $transferItems->sum('quantity') }}</bdi></small></h2></div>
            @if($transferItems->isEmpty())
                <div class="box-body transfer-empty"><i class="fas fa-box-open" aria-hidden="true"></i><p>{{ trans('general.warehouse_transfer_no_category_items') }}</p></div>
            @else
                <div class="box-body"><div class="table-responsive" tabindex="0" role="region" aria-label="{{ $group['label'] }}">
                    <table class="table table-striped table-hover">
                        <thead><tr>
                            <th scope="col">{{ trans('general.name') }}</th>
                            @if($isAsset)
                                <th scope="col">{{ trans('general.asset_tag') }}</th><th scope="col">{{ trans('general.asset_model') }}</th>
                            @elseif(! $isLicense)
                                <th scope="col">{{ trans('general.warehouse_transfer_model_number') }}</th>
                            @endif
                            <th scope="col">{{ trans('general.category') }}</th>
                            @if($isAsset)
                                <th scope="col">{{ trans('general.serial_number') }}</th><th scope="col">{{ trans('general.asset_locator') }}</th>
                            @endif
                            <th scope="col" class="transfer-quantity">{{ trans('general.quantity') }}</th>
                        </tr></thead>
                        <tbody>
                            @if($isLicense)
                                @foreach($transferItems->groupBy(fn ($line) => $line->item?->license?->id ?? 'deleted-'.$line->id) as $licenseSeats)
                                    @php
                                        $license = $licenseSeats->first()->item?->license;
                                    @endphp
                                    <tr><td><strong>{{ $license?->name ?? trans('general.na') }}</strong></td><td>{{ $license?->category?->name ?? trans('general.na') }}</td><td class="transfer-quantity"><bdi dir="ltr">{{ $licenseSeats->sum('quantity') }}</bdi></td></tr>
                                @endforeach
                            @else
                                @foreach($transferItems as $transferItem)
                                    @php
                                        $item = $transferItem->item;
                                        $newLocator = null;
                                        $oldLocator = null;
                                        if ($isAsset) {
                                            foreach ($item?->model?->fieldset?->fields ?? [] as $field) {
                                                $fieldName = strtolower(trim($field->name));
                                                if (str_contains($fieldName, 'new locator')) {
                                                    $newLocator = $item->{$field->db_column};
                                                }
                                                if (str_contains($fieldName, 'old locator')) {
                                                    $oldLocator = $item->{$field->db_column};
                                                }
                                            }
                                        }
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $item?->name ?: (($isAsset ? $item?->model?->name : null) ?? trans('general.na')) }}</strong></td>
                                        @if($isAsset)
                                            <td><bdi dir="ltr">{{ $item?->asset_tag ?? trans('general.na') }}</bdi></td><td>{{ $item?->model?->name ?? trans('general.na') }}</td>
                                        @else
                                            <td>{{ $item?->model_number ?: trans('general.na') }}</td>
                                        @endif
                                        <td>{{ ($isAsset ? $item?->model?->category?->name : $item?->category?->name) ?? trans('general.na') }}</td>
                                        @if($isAsset)
                                            <td><bdi dir="ltr">{{ $item?->serial ?: trans('general.na') }}</bdi></td><td><bdi>{{ $newLocator ?: ($oldLocator ?: trans('general.na')) }}</bdi></td>
                                        @endif
                                        <td class="transfer-quantity"><bdi dir="ltr">{{ $transferItem->quantity }}</bdi></td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div></div>
            @endif
        </section>
    @endforeach
    @if($warehouseTransfer->status === 'pending')
        @can('warehouse_transfers.cancel', $warehouseTransfer)
            <x-box header="{{ trans('general.warehouse_transfer_cancel') }}">
                <p class="text-muted">{{ trans('general.warehouse_transfer_cancel_help') }}</p>
                <form method="POST" action="{{ route('warehouse-transfers.cancel', $warehouseTransfer) }}">
                    @csrf
                    <div class="form-group">
                        <label for="cancellation_note">{{ trans('general.warehouse_transfer_cancellation_note') }}</label>
                        <textarea class="form-control" name="cancellation_note" id="cancellation_note" rows="2" maxlength="1000" required>{{ old('cancellation_note') }}</textarea>
                        @error('cancellation_note')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>
                    <button type="submit" class="btn btn-warning"><i class="fas fa-ban" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_cancel') }}</button>
                </form>
            </x-box>
        @endcan
        @if(auth()->user()->can('warehouse_transfers.approve', $warehouseTransfer) || auth()->user()->can('warehouse_transfers.reject', $warehouseTransfer))
            <x-box header="{{ trans('general.warehouse_transfer_review') }}">
                <p class="text-muted">{{ trans('general.warehouse_transfer_review_help') }}</p>
                <div class="transfer-review-actions">
                    @can('warehouse_transfers.approve', $warehouseTransfer)
                    <form method="POST" action="{{ route('warehouse-transfers.approve', $warehouseTransfer) }}">
                        @csrf
                        <button class="btn btn-success" type="submit"><i class="fas fa-check" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_approve') }}</button>
                    </form>
                    @endcan
                    @can('warehouse_transfers.reject', $warehouseTransfer)
                    <form method="POST" action="{{ route('warehouse-transfers.reject', $warehouseTransfer) }}" class="transfer-reject-form">
                        @csrf
                        <div class="form-group"><label for="review_note">{{ trans('general.warehouse_transfer_review_note') }}</label><textarea name="review_note" id="review_note" class="form-control" rows="2" maxlength="1000">{{ old('review_note') }}</textarea>
                            @error('review_note')<span class="text-danger">{{ $message }}</span>@enderror
                        </div>
                        <button class="btn btn-danger" type="submit"><i class="fas fa-times" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_reject') }}</button>
                    </form>
                    @endcan
                </div>
            </x-box>
        @endif
    @endif
</x-container>
@endsection
