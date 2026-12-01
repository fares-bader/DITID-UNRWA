@extends('layouts/default')

@section('title'){{ trans('general.warehouse_transfer_new') }} @parent @stop

@section('content')
<x-container>
    <x-box>
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="list-unstyled">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form method="POST" action="{{ route('warehouse-transfers.store') }}">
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

            @foreach($sourceWarehouses as $warehouse)
                <div class="warehouse-inventory" data-warehouse="{{ $warehouse->id }}" style="display:none">
                    <h4>{{ $warehouse->name }}</h4>
                    @foreach(['assets' => trans('general.assets'), 'accessories' => trans('general.accessories'), 'consumables' => trans('general.consumables'), 'components' => trans('general.components')] as $type => $label)
                        @php
                            $items = $inventory[$warehouse->id][$type];
                        @endphp
                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>{{ $label }}</strong></div>
                            <div class="panel-body">
                                @if($items->isEmpty())
                                    <p class="text-muted">{{ trans('general.warehouse_transfer_no_category_items') }}</p>
                                @elseif($type === 'assets')
                                    <div class="table-responsive">
                                        <table class="table table-condensed table-striped">
                                            <thead><tr><th>{{ trans('general.asset_tag') }}</th><th>{{ trans('general.name') }}</th><th>{{ trans('general.asset_model') }}</th><th>{{ trans('general.category') }}</th><th>{{ trans('general.asset_locator') }}</th><th>{{ trans('general.serial') }}</th><th></th></tr></thead>
                                            <tbody>
                                            @foreach($items as $asset)
                                                @php
                                                    $newLocator = null;
                                                    $oldLocator = null;
                                                    foreach ($asset->model?->fieldset?->fields ?? [] as $field) {
                                                        $fieldName = strtolower(trim($field->name));
                                                        if (str_contains($fieldName, 'new locator')) { $newLocator = $asset->{$field->db_column}; }
                                                        if (str_contains($fieldName, 'old locator')) { $oldLocator = $asset->{$field->db_column}; }
                                                    }
                                                @endphp
                                                <tr>
                                                    <td>{{ $asset->asset_tag }}</td>
                                                    <td>{{ $asset->name ?: $asset->present()->name() }}</td>
                                                    <td>{{ $asset->model?->name ?: trans('general.na') }}</td>
                                                    <td>{{ $asset->model?->category?->name ?: trans('general.na') }}</td>
                                                    <td>{{ $newLocator ?: ($oldLocator ?: trans('general.na')) }}</td>
                                                    <td>{{ $asset->serial ?: trans('general.na') }}</td>
                                                    <td><input type="checkbox" name="asset_ids[]" value="{{ $asset->id }}" @checked(in_array($asset->id, old('asset_ids', [])))></td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    @php
                                        $quantityField = ['accessories' => 'accessory_quantities', 'consumables' => 'consumable_quantities', 'components' => 'component_quantities'][$type];
                                    @endphp
                                    @foreach($items as $item)
                                        <div class="row form-group">
                                            <div class="col-sm-8"><label for="{{ $quantityField }}_{{ $item->id }}">{{ $item->name }}</label></div>
                                            <div class="col-sm-4"><div class="input-group"><span class="input-group-addon">{{ trans('general.warehouse_transfer_available_quantity') }}: {{ $item->available_transfer_quantity }}</span><input type="number" min="0" max="{{ $item->available_transfer_quantity }}" class="form-control" id="{{ $quantityField }}_{{ $item->id }}" name="{{ $quantityField }}[{{ $item->id }}]" value="{{ old($quantityField.'.'.$item->id, 0) }}"></div></div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    @endforeach
                    @php
                        $licenses = $inventory[$warehouse->id]['licenses'];
                    @endphp
                    <div class="panel panel-default">
                        <div class="panel-heading"><strong>{{ trans('general.licenses') }}</strong></div>
                        <div class="panel-body">
                            @if($licenses->isEmpty())
                                <p class="text-muted">{{ trans('general.warehouse_transfer_no_category_items') }}</p>
                            @else
                                @foreach($licenses as $license)
                                    <div class="row form-group">
                                        <div class="col-sm-8"><label for="license_quantities_{{ $license->id }}">{{ $license->name }}</label></div>
                                        <div class="col-sm-4"><div class="input-group"><span class="input-group-addon">{{ trans('general.warehouse_transfer_available_quantity') }}: {{ $license->available_seats_count }}</span><input type="number" min="0" max="{{ $license->available_seats_count }}" class="form-control" id="license_quantities_{{ $license->id }}" name="license_quantities[{{ $license->id }}]" value="{{ old('license_quantities.'.$license->id, 0) }}"></div></div>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="form-group"><label for="note">{{ trans('general.warehouse_transfer_note') }}</label><textarea name="note" id="note" class="form-control" rows="3">{{ old('note') }}</textarea></div>
            <button class="btn btn-primary" type="submit"><i class="fas fa-truck"></i> {{ trans('general.warehouse_transfer_submit') }}</button>
        </form>
    </x-box>
</x-container>
@endsection

@push('js')
<script nonce="{{ csrf_token() }}">
$(function(){
    $('#source_location_id').on('change', function () {
        $('.warehouse-inventory').hide().find(':input').prop('disabled', true);
        $('.warehouse-inventory[data-warehouse="' + $(this).val() + '"]').show().find(':input').prop('disabled', false);
    });
    $('#source_location_id').trigger('change');
});
</script>
@endpush
