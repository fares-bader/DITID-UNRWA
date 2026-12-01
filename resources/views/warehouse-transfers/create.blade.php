@extends('layouts/default')

@section('title'){{ trans('general.warehouse_transfer_new') }} @parent @stop

@push('css')
<style nonce="{{ csrf_token() }}">
    .transfer-create .transfer-toolbar { display:flex; align-items:center; justify-content:space-between; gap:15px; flex-wrap:wrap; margin:20px 0; }
    .transfer-create .transfer-toolbar h3 { margin:0 0 5px; }
    .transfer-create .transfer-toolbar p { margin:0; }
    .transfer-create .transfer-selected-table { margin-bottom:0; }
    .transfer-create .transfer-selected-table td { vertical-align:middle; }
    .transfer-create .transfer-selected-table th { white-space:nowrap; }
    .transfer-create .transfer-item-details { display:flex; flex-wrap:wrap; gap:5px 18px; margin-top:5px; font-size:12px; }
    .transfer-create .transfer-empty { padding:18px; margin:0; }
    .transfer-create .transfer-quantity { min-width:90px; max-width:130px; }
    #transfer-item-modal .select2-container { width:100% !important; }
    #transfer-item-modal .transfer-picker-details { padding:15px; border:1px solid #ddd; border-radius:4px; margin-bottom:15px; }
    #transfer-item-modal dl { margin:0; display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    #transfer-item-modal dd { overflow-wrap:anywhere; }
</style>
@endpush

@section('content')
@php
    $types = ['assets' => trans('general.assets'), 'accessories' => trans('general.accessories'), 'consumables' => trans('general.consumables'), 'components' => trans('general.components'), 'licenses' => trans('general.licenses')];
    $pickerLabels = [
        'placeholder' => trans('general.warehouse_transfer_search_items'),
        'empty' => trans('general.warehouse_transfer_no_category_items'),
        'error' => trans('general.warehouse_transfer_search_error'),
        'choose' => trans('general.warehouse_transfer_choose_item'),
        'quantity' => trans('general.warehouse_transfer_invalid_quantity'),
        'quantityLabel' => trans('general.warehouse_transfer_quantity'),
        'duplicate' => trans('general.warehouse_transfer_duplicate_item'),
        'changeSource' => trans('general.warehouse_transfer_change_source'),
        'noItems' => trans('general.warehouse_transfer_no_items'),
        'remove' => trans('general.warehouse_transfer_remove_item'),
        'asset_tag' => trans('general.asset_tag'),
        'model' => trans('general.asset_model'),
        'category' => trans('general.category'),
        'locator' => trans('general.asset_locator'),
        'serial' => trans('general.serial_number'),
        'available' => trans('general.warehouse_transfer_available_quantity'),
        'na' => trans('general.na'),
    ];
@endphp
<x-container class="col-md-12 transfer-create">
    <x-box header="{{ trans('general.warehouse_transfer_new') }}">
        @if($errors->any())
            <div class="alert alert-danger" role="alert"><ul class="list-unstyled">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul></div>
        @endif
        <form method="POST" action="{{ route('warehouse-transfers.store') }}" id="warehouse-transfer-form">
            @csrf
            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="source_location_id">{{ trans('general.warehouse_transfer_source') }}</label>
                    <select class="form-control" name="source_location_id" id="source_location_id" required>
                        <option value="">{{ trans('general.select_location') }}</option>
                        @foreach($sourceWarehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected(old('source_location_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 form-group">
                    <label for="destination_location_id">{{ trans('general.warehouse_transfer_destination') }}</label>
                    <select class="form-control" name="destination_location_id" id="destination_location_id" required>
                        <option value="">{{ trans('general.select_location') }}</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected(old('destination_location_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="transfer-toolbar">
                <div><h3>{{ trans('general.warehouse_transfer_items') }} <span class="badge" id="selected-item-count" aria-live="polite">0</span></h3><p class="text-muted">{{ trans('general.warehouse_transfer_add_help') }}</p></div>
                <button class="btn btn-primary" id="open-item-picker" type="button" disabled><i class="fas fa-plus" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_add_item') }}</button>
            </div>
            <div id="transfer-form-error" class="alert alert-danger" role="alert" hidden></div>
            @foreach($types as $type => $label)
                <section class="panel panel-default transfer-selected-group" data-type="{{ $type }}" aria-label="{{ $label }}">
                    <div class="panel-heading"><strong>{{ $label }}</strong> <span class="badge transfer-group-count">0</span></div>
                    <p class="text-muted transfer-empty">{{ trans('general.warehouse_transfer_no_category_items') }}</p>
                    <div class="table-responsive" hidden>
                        <table class="table table-striped transfer-selected-table">
                            <thead><tr><th>{{ trans('general.name') }}</th><th>{{ trans('general.warehouse_transfer_available_quantity') }}</th><th>{{ trans('general.warehouse_transfer_quantity') }}</th><th>{{ trans('general.actions') }}</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </section>
            @endforeach
            <div class="form-group"><label for="note">{{ trans('general.warehouse_transfer_note') }}</label><textarea name="note" id="note" class="form-control" rows="3" maxlength="1000">{{ old('note') }}</textarea></div>
            <div class="box-footer text-right">
                <a class="btn btn-default" href="{{ route('warehouse-transfers.index') }}">{{ trans('general.cancel') }}</a>
                <button class="btn btn-success" type="submit" id="save-transfer" disabled><i class="fas fa-save" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_submit') }}</button>
            </div>
        </form>
    </x-box>
</x-container>

<div class="modal fade" id="transfer-item-modal" tabindex="-1" role="dialog" aria-labelledby="transfer-item-title">
    <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
        <form id="transfer-item-picker-form">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('general.close') }}"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="transfer-item-title"><i class="fas fa-plus" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_add_item') }}</h4>
            </div>
            <div class="modal-body">
                <div id="transfer-picker-error" class="alert alert-danger" role="alert" hidden></div>
                <div class="form-group">
                    <label for="transfer-item-type">{{ trans('general.warehouse_transfer_item_type') }}</label>
                    <select id="transfer-item-type" class="form-control">
                        @foreach($types as $type => $label)<option value="{{ $type }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="transfer-item-select">{{ trans('general.warehouse_transfer_choose_item') }}</label>
                    <select id="transfer-item-select" class="form-control"><option></option></select>
                    <p class="help-block">{{ trans('general.warehouse_transfer_search_help') }}</p>
                </div>
                <div class="transfer-picker-details" id="transfer-picker-details" aria-live="polite" hidden><dl></dl></div>
                <div class="form-group" id="transfer-picker-quantity-group" hidden>
                    <label for="transfer-picker-quantity">{{ trans('general.warehouse_transfer_quantity') }}</label>
                    <input type="number" id="transfer-picker-quantity" class="form-control" min="1" step="1" value="1" disabled>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-default" type="button" data-dismiss="modal">{{ trans('general.cancel') }}</button>
                <button class="btn btn-primary" id="add-transfer-item" type="submit" disabled><i class="fas fa-plus" aria-hidden="true"></i> {{ trans('general.warehouse_transfer_add_item') }}</button>
            </div>
        </form>
    </div></div>
</div>
@endsection

@push('js')
<script nonce="{{ csrf_token() }}">
$(function () {
    var labels = @json($pickerLabels);
    var initialItems = @json($selectedItems);
    var selected = new Map();
    var fieldNames = {assets: 'asset_ids', accessories: 'accessory_quantities', consumables: 'consumable_quantities', components: 'component_quantities', licenses: 'license_quantities'};
    var source = $('#source_location_id');
    var previousSource = source.val();
    var modal = $('#transfer-item-modal');
    var itemSelect = $('#transfer-item-select');
    var typeSelect = $('#transfer-item-type');
    var quantity = $('#transfer-picker-quantity');
    var choice = null;
    var activeRequest = null;

    function showError(target, message) {
        $(target).text(message || '').prop('hidden', !message);
    }
    function itemKey(item) { return item.type + ':' + item.id; }
    function detailFields(item) {
        return item.type === 'assets' ? ['asset_tag', 'model', 'category', 'locator', 'serial'] : ['model', 'category'];
    }
    function appendRow(item) {
        var group = $('.transfer-selected-group[data-type="' + item.type + '"]');
        var row = $('<tr>').attr('data-key', itemKey(item));
        var name = $('<td>').append($('<strong>').text(item.name || labels.na));
        var details = $('<div>').addClass('transfer-item-details');
        detailFields(item).forEach(function (key) {
            details.append($('<span>').append($('<span>').addClass('text-muted').text(labels[key] + ': ')).append($('<bdi>').text(item[key] || labels.na)));
        });
        name.append(details);
        row.append(name, $('<td>').text(item.available));
        var quantityCell = $('<td>');
        var inputName = item.type === 'assets' ? 'asset_ids[]' : fieldNames[item.type] + '[' + item.id + ']';
        if (item.type === 'assets') {
            quantityCell.text('1').append($('<input>', {type: 'hidden', name: inputName, value: item.id}));
        } else {
            quantityCell.append($('<input>', {type: 'number', name: inputName, min: 1, max: item.available, step: 1, value: item.quantity, required: true, 'aria-label': labels.quantityLabel + ' - ' + item.name})
                .addClass('form-control transfer-quantity').on('input', function () { item.quantity = Number(this.value); }));
        }
        var removeButton = $('<button>', {type: 'button', 'aria-label': labels.remove + ' - ' + item.name, title: labels.remove})
            .addClass('btn btn-sm btn-danger').append($('<i>').addClass('fas fa-trash').attr('aria-hidden', 'true'));
        removeButton.on('click', function () {
            selected.delete(itemKey(item));
            row.remove();
            updateCounts();
        });
        row.append(quantityCell, $('<td>').append(removeButton));
        group.find('tbody').append(row);
    }
    function updateCounts() {
        $('.transfer-selected-group').each(function () {
            var count = $(this).find('tbody tr').length;
            $(this).find('.transfer-group-count').text(count);
            $(this).find('.transfer-empty').prop('hidden', count > 0);
            $(this).find('.table-responsive').prop('hidden', count === 0);
        });
        $('#selected-item-count').text(selected.size);
        $('#save-transfer').prop('disabled', selected.size === 0);
        if (selected.size) { showError('#transfer-form-error', null); }
    }
    function resetPicker() {
        if (activeRequest) { activeRequest.abort(); activeRequest = null; }
        choice = null;
        itemSelect.val(null).empty().append($('<option>')).trigger('change');
        $('#transfer-picker-details, #transfer-picker-quantity-group').prop('hidden', true);
        quantity.val(1).prop('disabled', true).prop('required', false);
        $('#add-transfer-item').prop('disabled', true);
        showError('#transfer-picker-error', null);
    }
    function updateSource() {
        $('#open-item-picker').prop('disabled', !source.val());
        $('#destination_location_id option').each(function () { $(this).prop('disabled', !!source.val() && this.value === source.val()); });
        if ($('#destination_location_id').val() === source.val()) { $('#destination_location_id').val(''); }
    }
    itemSelect.select2({
        dropdownParent: modal,
        width: '100%',
        placeholder: labels.placeholder,
        allowClear: true,
        language: {noResults: function () { return labels.empty; }, errorLoading: function () { return labels.error; }},
        ajax: {
            url: @json(route('warehouse-transfers.inventory')),
            dataType: 'json',
            delay: 300,
            data: function (params) { return {source_location_id: source.val(), type: typeSelect.val(), q: params.term || '', page: params.page || 1}; },
            transport: function (params, success, failure) {
                activeRequest = $.ajax(params);
                activeRequest.then(function (data) {
                    if (String(params.data.source_location_id) === source.val() && params.data.type === typeSelect.val()) {
                        showError('#transfer-picker-error', null);
                        success(data);
                    }
                }, function (xhr) {
                    if (xhr.statusText !== 'abort') { failure(xhr); showError('#transfer-picker-error', labels.error); }
                });
                return activeRequest;
            },
            processResults: function (data) {
                data.results.forEach(function (item) { item.disabled = selected.has(itemKey(item)); });
                return data;
            }
        },
        templateResult: function (item) {
            if (!item.id) { return item.text; }
            var result = $('<div>').append($('<strong>').text(item.text));
            var metadata = detailFields(item).map(function (key) { return labels[key] + ': ' + (item[key] || labels.na); });
            metadata.push(labels.available + ': ' + item.available);
            return result.append($('<div>').addClass('small text-muted').text(metadata.join(' | ')));
        }
    });
    itemSelect.on('change', function () {
        choice = itemSelect.select2('data')[0] || null;
        var hasChoice = !!(choice && choice.id);
        var isQuantity = hasChoice && choice.type !== 'assets';
        $('#add-transfer-item').prop('disabled', !hasChoice);
        $('#transfer-picker-details').prop('hidden', !hasChoice);
        $('#transfer-picker-quantity-group').prop('hidden', !isQuantity);
        quantity.prop('disabled', !isQuantity).prop('required', isQuantity).attr('max', hasChoice ? choice.available : 1).val(1);
        var details = $('#transfer-picker-details dl').empty();
        if (hasChoice) {
            detailFields(choice).concat(['available']).forEach(function (key) {
                details.append($('<div>').append($('<dt>').text(labels[key])).append($('<dd>').text(choice[key] || labels.na)));
            });
        }
        showError('#transfer-picker-error', null);
    });
    typeSelect.on('change', resetPicker);
    $('#open-item-picker').on('click', function () { if (source.val()) { resetPicker(); modal.modal('show'); } });
    modal.on('hidden.bs.modal', function () { itemSelect.select2('close'); resetPicker(); });
    $('#transfer-item-picker-form').on('submit', function (event) {
        event.preventDefault();
        if (!choice || !choice.id) { showError('#transfer-picker-error', labels.choose); return; }
        if (selected.has(itemKey(choice))) { showError('#transfer-picker-error', labels.duplicate); return; }
        var amount = choice.type === 'assets' ? 1 : Number(quantity.val());
        if (!Number.isInteger(amount) || amount < 1 || amount > choice.available) { showError('#transfer-picker-error', labels.quantity); return; }
        var item = $.extend({}, choice, {quantity: amount});
        selected.set(itemKey(item), item);
        appendRow(item);
        updateCounts();
        modal.modal('hide');
    });
    source.on('change', function () {
        if (selected.size && !window.confirm(labels.changeSource)) { source.val(previousSource); return; }
        previousSource = source.val();
        selected.clear();
        $('.transfer-selected-group tbody').empty();
        resetPicker();
        updateCounts();
        updateSource();
    });
    $('#warehouse-transfer-form').on('submit', function (event) {
        if (!selected.size) { event.preventDefault(); showError('#transfer-form-error', labels.noItems); }
    });
    initialItems.forEach(function (item) { selected.set(itemKey(item), item); appendRow(item); });
    updateCounts();
    updateSource();
});
</script>
@endpush
