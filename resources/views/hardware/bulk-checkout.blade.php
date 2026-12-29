@extends('layouts/default')

{{-- Page title --}}
@section('title')
    {{ trans('admin/hardware/general.bulk_checkout') }}
    @parent
@stop

{{-- Page content --}}
@section('content')

    <x-container columns="2">
        <x-page-column class="col-md-7">

            <x-form id="checkout_form" route="{{ url()->current() }}" data-disable-empty-on-submit data-autofocus-select2-search>
                
                <!-- Hidden Fields for Automation & Logic -->
                <input type="hidden" name="checkout_to_type" value="user">

                <x-box header="{{ trans('admin/hardware/general.bulk_checkout') }}">

                    <!-- ============================================== -->
                    <!-- SECTION 1: ASSETS INFO -->
                    <!-- ============================================== -->
                    <x-selection-count />
                    <fieldset class="unrwa-fieldset">
                        <legend class="unrwa-legend"><i class="fas fa-boxes text-primary"></i> {{ trans('general.assets') }}</legend>

                        @include ('partials.forms.edit.asset-select', [
                            'translated_name' => trans('general.assets'),
                            'fieldname' => 'selected_assets[]',
                            'multiple' => true,
                            'required' => true,
                            'asset_status_type' => 'RTD',
                            'select_id' => 'assigned_assets_select',
                            'asset_selector_div_id' => 'assets_to_checkout_div',
                            'asset_ids' => old('selected_assets'),
                        ])

                        <x-form.row :label="trans('admin/hardware/form.status')" name="status_id">
                            <x-slot:input>
                                <x-input.select name="status_id" :options="$statusLabel_list" :selected="old('status_id', $status_id ?? null)" style="width: 100%;" aria-label="status_id" />
                            </x-slot:input>
                        </x-form.row>

                        <x-form.checkbox-row name="requestable" :label="trans('admin/hardware/general.requestable')" data-user-preference-key="snipeit.checkout.requestable_default.{{ auth()->id() ?? 'guest' }}" data-had-old-input="{{ ((bool) old('requestable', false)) || session()->has('_old_input.requestable') ? '1' : '0' }}" />
                    </fieldset>


                    <!-- ============================================== -->
                    <!-- SECTION 1B: OTHER CHECKOUT ITEMS -->
                    <!-- ============================================== -->
                    <fieldset class="unrwa-fieldset">
                        <legend class="unrwa-legend"><i class="fas fa-cubes text-primary"></i> {{ trans('general.workspace_other') }}</legend>

                        @foreach (['accessories', 'consumables', 'components', 'licenses'] as $itemType)
                            <div class="form-group">
                                <label class="col-md-3 control-label" for="selected_{{ $itemType }}">{{ trans('general.'.$itemType) }}</label>
                                <div class="col-md-7">
                                    <select
                                        class="js-data-ajax select2 bulk-mixed-item"
                                        data-endpoint="{{ $itemType }}"
                                        data-placeholder="{{ trans('general.'.$itemType) }}"
                                        data-item-type="{{ $itemType }}"
                                        name="selected_{{ $itemType }}[]"
                                        id="selected_{{ $itemType }}"
                                        multiple
                                        style="width: 100%"
                                    ></select>
                                    <div id="{{ $itemType }}_quantities" class="bulk-item-quantities" style="margin-top: 8px;"></div>
                                </div>
                            </div>
                        @endforeach
                    </fieldset>


                    <!-- ============================================== -->
                    <!-- SECTION 2: ASSIGNMENT DETAILS -->
                    <!-- ============================================== -->
                    <fieldset class="unrwa-fieldset">
                        <legend class="unrwa-legend"><i class="fas fa-users text-primary"></i> {{ trans('general.workspace_assignment') }}</legend>

                        <x-input.user-select :label="trans('general.user')" name="assigned_user" :selected="old('assigned_user')" />
                        
                        <div class="unrwa-highlight">
                            @include ('partials.forms.edit.location-select', [
                                'translated_name' => trans('general.workspace_destination'),
                                'fieldname' => 'destination_location', 
                                'required' => true,
                                'style' => ''
                            ])
                            <div class="form-group">
                                <div class="col-md-9 col-md-offset-3">
                                    <p class="help-block text-warning" style="margin-top: -5px;"><i class="fas fa-exclamation-circle"></i> {{ trans('general.workspace_destination_help') }}</p>
                                </div>
                            </div>
                        </div>
                    </fieldset>


                    <!-- ============================================== -->
                    <!-- SECTION 3: LOGISTICS & DISPATCH -->
                    <!-- ============================================== -->
                    <fieldset class="unrwa-fieldset">
                        <legend class="unrwa-legend"><i class="fas fa-truck-loading text-primary"></i> {{ trans('general.workspace_dispatch') }}</legend>

                        <x-form.row :label="trans('admin/hardware/form.checkout_date')" name="checkout_at" type="datetimepicker" input_div_class="col-md-5" />

                        <x-form.row :label="trans('admin/hardware/form.expected_checkin')" name="expected_checkin" type="datetimepicker" :default_now="false" input_div_class="col-md-5" />

                        <x-form.row :label="trans('general.workspace_po')" name="contract_po_number">
                            <x-slot:input>
                                <div class="input-group col-md-8">
                                    <span class="input-group-addon"><i class="fas fa-file-invoice"></i></span>
                                    <x-input.text class="form-control" name="contract_po_number" id="contract_po_number" :value="old('contract_po_number')" />
                                </div>
                            </x-slot:input>
                        </x-form.row>

                        <x-form.row :label="trans('general.workspace_driver')" name="driver_name">
                            <x-slot:input>
                                <div class="input-group col-md-8">
                                    <span class="input-group-addon"><i class="fas fa-id-card"></i></span>
                                    <x-input.text class="form-control" name="driver_name" id="driver_name" :value="old('driver_name')" />
                                </div>
                            </x-slot:input>
                        </x-form.row>

                        <x-form.row :label="trans('general.workspace_vehicle')" name="vehicle_number">
                            <x-slot:input>
                                <div class="input-group col-md-8">
                                    <span class="input-group-addon"><i class="fas fa-car"></i></span>
                                    <x-input.text class="form-control" name="vehicle_number" id="vehicle_number" :value="old('vehicle_number')" />
                                </div>
                            </x-slot:input>
                        </x-form.row>
                        <x-input.user-select :label="trans('general.agency_representative')" name="agency_representative_user_id" wrapperId="agency_representative_user" id="agency_representative_user_select" :selected="old('agency_representative_user_id')" />
                        <x-form.row :label="trans('general.agency_representative_manual')" name="agency_representative_name">
                            <x-slot:input><x-input.text class="form-control" name="agency_representative_name" :value="old('agency_representative_name')" maxlength="191" /></x-slot:input>
                        </x-form.row>
                    </fieldset>


                    <!-- ============================================== -->
                    <!-- SECTION 4: AUTOMATION & NOTES -->
                    <!-- ============================================== -->
                    <fieldset class="unrwa-fieldset" style="margin-bottom: 0;">
                        <legend class="unrwa-legend"><i class="fas fa-mail-bulk text-primary"></i> {{ trans('general.workspace_delivery') }}</legend>

                        <div class="unrwa-automation">
                            <div class="form-group">
                                <label class="col-md-3 control-label" for="send_pdf_email">{{ trans('general.workspace_mail') }}</label>
                                <div class="col-md-9">
                                    <label style="cursor: pointer; font-weight: 600; margin-top: 5px;">
                                        <input type="checkbox" value="1" name="send_pdf_email" id="send_pdf_email" {{ old('send_pdf_email') ? 'checked' : '' }} class="minimal">
                                        {{ trans('general.workspace_send') }}
                                    </label>
                                </div>
                            </div>

                            <div class="form-group {{ $errors->has('cc_email') ? 'has-error' : '' }}">
                                <label for="cc_email" class="col-md-3 control-label">{{ trans('general.workspace_copy') }}</label>
                                <div class="col-md-8">
                                    <div class="input-group">
                                        <span class="input-group-addon"><i class="fas fa-envelope"></i></span>
                                        <input class="form-control" type="email" name="cc_email" id="cc_email" value="{{ old('cc_email') }}" placeholder="security@unrwa.org">
                                    </div>
                                    <p class="help-block" style="font-size: 11.5px; margin-top: 5px;">{{ trans('general.workspace_copy_help') }}</p>
                                </div>
                            </div>
                        </div>

                        <x-form.row :label="trans('general.notes')" name="note">
                            <x-slot:input>
                                <textarea class="form-control col-md-9" id="note" name="note" rows="3">{{ old('note') }}</textarea>
                            </x-slot:input>
                        </x-form.row>
                    </fieldset>

                    <x-slot:customfooter>
                        <x-redirect_submit_options
                            index_route="hardware.index"
                            :button_label="trans('general.checkout')"
                            :options="[
                                'bulk_checkout' => trans('admin/hardware/form.redirect_to_bulk_checkout'),
                                'index' => trans('admin/hardware/form.redirect_to_all', ['type' => trans('general.assets')]),
                            ]"
                        />
                    </x-slot:customfooter>

                </x-box>

            </x-form>

        </x-page-column>

        <x-page-column class="col-md-5">
            <x-side-panel.removed-assets
                :items="$removed_assets"
                :message="trans('general.assigned_assets_removed')"
            />
            <livewire:checkout-target-panel type="assets" />
        </x-page-column>

    </x-container>
@stop

@section('moar_scripts')
<script nonce="{{ csrf_token() }}">
(function () {
    'use strict';

    function remainingFromText(text) {
        var match = String(text || '').match(/Remaining:\s*(\d+)/i);
        return match ? parseInt(match[1], 10) : null;
    }

    $('.bulk-mixed-item').on('select2:select select2:unselect change', function () {
        var $select = $(this);
        var itemType = $select.data('item-type');
        var $container = $('#' + itemType + '_quantities');
        var selected = $select.select2('data') || [];

        const quantities = new Map();
        $container.find('input').each(function () {
            quantities.set(this.name, this.value);
        });
        $container.empty();

        selected.forEach(function (item) {
            if (!item.id) {
                return;
            }

            var remaining = remainingFromText(item.text);
            var min = 1;
            var max = remaining !== null ? remaining : 999999;

            const name = 'mixed_quantities[' + itemType + '][' + item.id + ']';
            const row = $('<div>', {class: 'input-group workspace-quantity'}).appendTo($container);
            $('<span>', {class: 'input-group-addon', text: item.text}).appendTo(row);
            $('<input>', {
                type: 'number', class: 'form-control', name, min, max, required: true,
                value: quantities.get(name) ?? 1,
                'aria-label': @json(trans('general.quantity')) + ' ' + item.text
            }).appendTo(row);
        });
    });
})();
</script>
@stop
