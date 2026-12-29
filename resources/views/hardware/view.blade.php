@extends('layouts/default')

{{-- Page title --}}
@section('title')
    {{ trans('admin/hardware/general.view') }} {{ $asset->asset_tag }}
    @parent
@stop

@section('header_right')
    <x-button.info-panel-toggle/>
@endsection

{{-- Page content --}}
@section('content')

    <div class="record-page asset-record">
    <x-container columns="2">

        @if (!$asset->model)
            <div class="col-md-12">
                <x-callout type="danger" live="assertive">
                    <strong>{{ trans('admin/models/message.no_association') }}</strong> {{ trans('admin/models/message.no_association_fix') }}
                </x-callout>
            </div>
        @endif

        @if ($asset->checkInvalidNextAuditDate())
            <div class="col-md-12">
                <x-callout type="warning" live="assertive">
                    <strong>{{ trans('general.warning',
                        [
                            'warning' => trans('admin/hardware/message.warning_audit_date_mismatch',
                                    [
                                        'last_audit_date' => Helper::getFormattedDateObject($asset->last_audit_date, 'datetime', false),
                                        'next_audit_date' => Helper::getFormattedDateObject($asset->next_audit_date, 'date', false)
                                    ]
                                    )
                        ]
                        ) }}</strong>
                </x-callout>
            </div>
        @endif

        @if ($asset->deleted_at!='')
            <div class="col-md-12">
                <x-callout type="warning" icon="warning" live="assertive">
                    {{ trans('general.asset_deleted_warning') }}
                </x-callout>
            </div>
        @endif

        <div class="col-md-12">
            <x-record-summary icon="assets" :title="$asset->name ?: ($asset->model?->name ?: $asset->asset_tag)">
                <x-slot:subtitle>
                    <bdi dir="ltr">{{ $asset->asset_tag }}</bdi>
                    @if ($asset->model?->category)
                        <span>{{ $asset->model->category->name }}</span>
                    @endif
                    @if ($asset->name && $asset->model)
                        <span>{{ $asset->model->name }}</span>
                    @endif
                </x-slot:subtitle>
                <div><small>{{ trans('general.serial_number') }}</small><bdi dir="ltr">{{ $asset->serial ?: trans('general.na') }}</bdi></div>
                <div><small>{{ trans('general.location') }}</small>{{ $asset->location?->name ?: trans('general.na') }}</div>
                <div><small>{{ trans('general.status') }}</small><x-info-element.status :infoObject="$asset"/></div>
            </x-record-summary>
        </div>

        <x-page-column class="col-md-9 main-panel">

            @php
                $loadNotes = \App\Models\Actionlog::where('item_id', $asset->id)
                    ->where('item_type', \App\Models\Asset::class)
                    ->where('action_type', 'checkout')
                    ->orderBy('created_at', 'desc')
                    ->get();

                $checkinReceipts = \App\Models\Actionlog::where('item_id', $asset->id)
                    ->where('item_type', \App\Models\Asset::class)
                    ->where('action_type', 'checkin from')
                    ->orderBy('created_at', 'desc')
                    ->get();
            @endphp

            <x-tabs>
                <x-slot:tabnav>
                    <x-tabs.details-tab/>
                    <x-tabs.license-tab count="{{ $asset->licenses->count() }}"/>
                    <x-tabs.component-tab count="{{ $asset->components()->sum('assigned_qty') }}"/>
                    <x-tabs.asset-tab count="{{ $asset->assignedAssets()->AssetsForShow()->count() }}"/>
                    <x-tabs.accessory-tab count="{{ $asset->assignedAccessories()->count() }}"/>
                    <x-tabs.maintenance-tab count="{{ $asset->maintenances->count() }}"/>

                    <x-tabs.nav-item
                        name="audits"
                        icon_type="audit"
                        label="{{ trans('general.audits') }}"
                        count="{{ $asset->audits()->count() }}"
                        tooltip="{{ trans('general.audits') }}"
                    />
                    <x-tabs.note-tab :item="$asset" count="{{ $asset->journal->count() }}"/>
                    <x-tabs.files-tab :item="$asset" count="{{ $asset->uploads()->count() }}"/>
                    <x-tabs.model-files-tab :item="$asset->model" count="{{ $asset->model?->uploads()->count() }}"/>
                    <x-tabs.history-tab count="{{ $asset->history()->count() }}" :model="$asset"/>
                    <x-tabs.upload-tab :item="$asset"/>

<!-- ====== UNRWA Custom Tabs ====== -->
                    <x-tabs.nav-item
                        name="load-notes-tab"
                        icon="fas fa-file-export text-info"
                        :label="trans('general.load_notes')"
                        :count="$loadNotes->count()"
                        :tooltip="trans('general.load_notes')"
                    />
                    <x-tabs.nav-item
                        name="checkin-receipts-tab"
                        icon="fas fa-file-import text-success"
                        :label="trans('general.checkin_receipts')"
                        :count="$checkinReceipts->count()"
                        :tooltip="trans('general.checkin_receipts')"
                    />
                    @can('cmdb.use_asset', $asset)
                    <li>
                        <a href="#cmdb" data-toggle="tab" data-tooltip="true" title="{{ trans('general.cmdb_nav') }}" aria-label="{{ trans('general.cmdb_nav') }}" aria-controls="cmdb">
                            <i class="fas fa-project-diagram fa-lg text-purple" aria-hidden="true"></i>
                            <span class="badge bg-purple">{{ $asset->cmdbObjects->count() ?? 0 }}</span>
                        </a>
                    </li>
                    @endcan
                </x-slot:tabnav>

                <x-slot:tabpanes>

                    <!-- start details tab content -->
                    <x-tabs.pane name="details">

                        <div class="record-dates">
                            <x-well>
                                <x-icon type="audit" class="fa-fw"/>
                                <strong>{{ trans('general.next_audit_date') }}</strong><br>
                                @if ($asset->next_audit_date)
                                    <span @class(['text-danger' => Carbon::parse($asset->next_audit_date)->isBefore(today())])>
                                        {{ Helper::getFormattedDateObject($asset->next_audit_date, 'date', false) }}
                                    </span>
                                @else
                                    {{ trans('general.na') }}
                                @endif
                            </x-well>
                            <x-well>
                                <x-icon type="calendar" class="fa-fw"/>
                                <strong>{{ trans('general.last_checkout') }}</strong><br>
                                @if ($asset->last_checkout != '')
                                    {{ Helper::getFormattedDateObject($asset->last_checkout, 'date', false) }}
                                    <span class="text-muted">{{ Carbon::parse($asset->last_checkout)->diffForHumans(['parts' => 2]) }}</span>
                                @else
                                    {{ trans('general.na') }}
                                @endif
                            </x-well>
                            <x-well>
                                <x-icon type="expected_checkin" class="fa-fw"/>
                                <strong @class(['text-danger' => $asset->assigned_to && $asset->expected_checkin && Carbon::parse($asset->expected_checkin)->isBefore(today())])>{{ trans('general.expected_checkin') }}</strong><br>
                                @if ($asset->expected_checkin!='')
                                    {{ Helper::getFormattedDateObject($asset->expected_checkin, 'datetime', false) }}
                                    <span class="text-muted hidden-sm hidden-md">{{ Carbon::parse($asset->expected_checkin)->diffForHumans(['parts' => 2]) }}</span>
                                @else
                                    {{ trans('general.na') }}
                                @endif
                            </x-well>
                        </div>

                        <!--  definition list column -->
                        <x-page-column class="col-md-8">

                            <!-- definition list content -->
                            <x-page-data>

                                <dt class="record-heading" role="heading" aria-level="3">{{ trans('general.asset_identification') }}</dt>
                                <dd class="record-spacer" aria-hidden="true"></dd>

                                <x-data-row :label="trans('admin/hardware/form.tag')" copy_what="asset_tag">
                                    <bdi dir="ltr">{{ $asset->asset_tag }}</bdi>
                                </x-data-row>

                                <x-data-row :label="trans('admin/hardware/form.name')" copy_what="asset_name">
                                    {{ $asset->name }}
                                </x-data-row>

                                @if ($asset->model)
                                    <x-data-row :label="trans('admin/hardware/form.model')" copy_what="asset_model">
                                        {!! $asset->model->present()->formattedNameLink !!}
                                    </x-data-row>
                                @endif

                                @if (($asset->model) && ($asset->model->fieldset))
                                    @foreach($asset->model->fieldset->fields as $field)
                                        <x-data-row :label="$field->name">
                                            <x-info-element.customfield :item="$asset" :field="$field"/>
                                        </x-data-row>
                                    @endforeach
                                @endif

                                <dt class="record-heading" role="heading" aria-level="3">{{ trans('general.asset_value') }}</dt>
                                <dd class="record-spacer" aria-hidden="true"></dd>

                                <x-data-row :label="trans('admin/hardware/table.current_value')" copy_what="current_value">
                                    {{ (($asset->id) && ($asset->location) ? $asset->location->currency : $snipeSettings->default_currency) }}
                                    {{ Helper::formatCurrencyOutput($asset->getDepreciatedValue() )}}
                                </x-data-row>

                                <dt class="record-heading" role="heading" aria-level="3">{{ trans('general.asset_status_location') }}</dt>
                                <dd class="record-spacer" aria-hidden="true"></dd>

                                <x-data-row :label="trans('general.location')" copy_what="location">
                                    {!! $asset->location?->present()->formattedNameLink !!}
                                </x-data-row>

                                <x-data-row :label="trans('admin/hardware/form.default_location')" copy_what="default_location">
                                    {!! $asset->defaultLoc?->present()->formattedNameLink !!}
                                </x-data-row>

                                <x-data-row :label="trans('general.last_audit')" copy_what="audit_date">
                                    @if ((isset($audit_log)) && ($audit_log->created_at))
                                        {!! $asset->checkInvalidNextAuditDate() ? '<i class="fas fa-exclamation-triangle text-orange" aria-hidden="true"></i>' : '' !!}
                                        {{ Helper::getFormattedDateObject($audit_log->created_at, 'datetime', false) }}
                                        <span class="text-muted">{{ Carbon::parse($audit_log->created_at)->diffForHumans(['parts' => 2]) }}</span>
                                        @if ($audit_log->user)
                                            -
                                            <a href="{{ route('users.show', $audit_log->user->id) }}">{{ $audit_log->user->display_name }}</a>
                                        @endif
                                    @endif
                                </x-data-row>

                                <x-data-row :label="trans('general.next_audit_date')" copy_what="next_audit_date">
                                    {!! $asset->checkInvalidNextAuditDate() ? '<i class="fas fa-exclamation-triangle text-orange" aria-hidden="true"></i>' : '' !!}
                                    {{ Helper::getFormattedDateObject($asset->next_audit_date, 'date', false) }}

                                    @if ($asset->next_audit_date)
                                        <span class="text-muted">{{ Carbon::parse($asset->next_audit_date)->diffForHumans(['parts' => 2]) }}</span>
                                    @endif
                                </x-data-row>

                                @if ($asset->asset_eol_date)
                                    <x-data-row :label="trans('general.device_eol')" copy_what="eol_date">
                                        @if ($asset->asset_eol_date)
                                            {{ Helper::getFormattedDateObject($asset->asset_eol_date, 'date', false) }}
                                            -
                                            <span class="text-muted">{{ Carbon::parse($asset->asset_eol_date)->locale(app()->getLocale())->diffForHumans(['parts' => 3]) }}</span>
                                        @else
                                            {{ trans('general.na_no_purchase_date') }}
                                        @endif
                                        @if ($asset->eol_explicit =='1')
                                            <span data-tooltip="true" data-placement="top" data-title="Explicit EOL" title="Explicit EOL">
                                                <x-icon type="warning" class="text-primary"/>
                                            </span>
                                        @endif
                                    </x-data-row>
                                @endif


                                {{-- journal() chains off assetlog() which orders created_at DESC,
                                     so ->first() is the newest note. Template used to call
                                     ->last() which returned the oldest note (the Collection
                                     tail on a DESC ordering) — that was the "Last Note showing
                                     the first-created note" bug. --}}
                                @if ($asset->journal->first())
                                    <dt class="record-heading" role="heading" aria-level="3">{{ trans('general.asset_activity') }}</dt>
                                    <dd class="record-spacer" aria-hidden="true"></dd>
                                    <x-data-row :label="trans('general.last_note')" copy_what="last_note">
                                        <i class="fa-solid fa-quote-left"></i>
                                        {{ $asset->journal->first()->note }}
                                        <i class="fa-solid fa-quote-right"></i>
                                        <span class="text-muted">
                                            - {!! $asset->journal->first()->adminuser?->present()->formattedNameLink !!}
                                            ({{ Helper::getFormattedDateObject($asset->journal->first()->created_at, 'datetime', false) }})
                                        </span>
                                    </x-data-row>
                                @endif

                            </x-page-data>
                            <!-- ./ definition list content -->

                        </x-page-column>
                        <!-- ./ definition list column -->

                        <!-- start side stats column -->
                        <x-page-column class="col-md-4 col-sm-12">

                            @if ($asset->hasOrphanedAssignment())
                                <x-well class="well-sm">
                                    <p class="text-danger" style="line-height: 20px;">
                                        <x-icon type="warning" class="text-danger"/> {{ trans('general.warning', ['warning' => trans('general.item_target_not_found_hard', ['item_type' => $asset->assignedType(), 'id' => $asset->assigned_to])]) }}
                                    </p>

                                </x-well>
                            @endif


                            @if(($asset->purchase_date && $asset->asset_eol_date) || $asset->depreciated_date() || $asset->warranty_expires)
                                <x-well class="well-sm">
                                    @if($asset->purchase_date && $asset->asset_eol_date)
                                        <x-progressbar use_well="false" columns="12" text="{{ trans('general.device_eol') }}" :percent="$asset->eolProgressPercent()">
                                            (<strong>{{ (int) Carbon::now()->diffInMonths($asset->asset_eol_date, true) }}</strong>/{{ $asset->model?->eol }} {{ trans('general.months') }})
                                        </x-progressbar>
                                    @endif

                                    @if($asset->depreciated_date())
                                        <x-progressbar use_well="false" columns="12" :text="trans('admin/hardware/form.fully_depreciated')" :percent="$asset->depreciationProgressPercent()">
                                            {{ Helper::getFormattedDateObject($asset->depreciated_date()->format('Y-m-d'), 'date', false) }}
                                        </x-progressbar>
                                    @endif

                                    @if($asset->warranty_expires)
                                        <x-progressbar use_well="false" columns="12" :text="trans('admin/hardware/form.warranty_expires')" :percent="$asset->warrantyProgressPercent()">
                                        {{ Helper::getFormattedDateObject($asset->warranty_expires, 'date', false) }}
                                        </x-progressbar>
                                    @endif

                                </x-well>
                            @endif

                            <x-well class="well-sm">
                                <div class="well-display">
                                    <x-data-row icon_type="money" :label="trans('general.purchase_cost')" align="right">
                                        {{ Helper::formatCurrencyOutput($asset->purchase_cost) }}
                                    </x-data-row>

                                    <x-data-row icon_type="maintenances" :label="trans('general.maintenances')" align="right">
                                        {{ Helper::formatCurrencyOutput($total_maintenance_cost) }}
                                    </x-data-row>

                                    <x-data-row icon_type="accessories" :label="trans('general.accessories')" align="right">
                                        {{ Helper::formatCurrencyOutput($total_accessory_cost) }}
                                    </x-data-row>

                                    <x-data-row icon_type="licenses" :label="trans('general.licenses')" align="right">
                                        {{ Helper::formatCurrencyOutput($total_license_cost) }}
                                    </x-data-row>

                                    <x-data-row icon_type="components" :label="trans('general.components')" align="right">
                                        {{ Helper::formatCurrencyOutput($total_component_cost) }}
                                    </x-data-row>

                                    <x-data-row icon_type="assets" :label="trans('general.assets')" align="right">
                                        {{ Helper::formatCurrencyOutput($total_asset_cost) }}
                                    </x-data-row>

                                    <x-data-row :label="trans('general.total_cost')" align="right" style="border-top: 1px solid var(--box-header-top-border-color) !important;">
                                        {{ Helper::formatCurrencyOutput($total_cost_for_asset) }}
                                    </x-data-row>

                                </div>
                            </x-well>

                            <x-well class="well-sm">
                                <div class="well-display">
                                    <x-data-row icon_type="maintenances" label="Active Maintenances" align="right">
                                        {{ $asset->maintenances()->active()->count() }}
                                    </x-data-row>

                                    <x-data-row icon_type="checkout" :label="trans('general.checkouts_count')" align="right">
                                        {{ ($asset->checkouts) ? (int) $asset->checkouts->count() : '0' }}
                                    </x-data-row>

                                    <x-data-row icon_type="checkin" :label="trans('general.checkins_count')" align="right">
                                        {{ ($asset->checkins) ? (int) $asset->checkins->count() : '0' }}
                                    </x-data-row>

                                    <x-data-row icon_type="request" :label="trans('general.user_requests_count')" align="right">
                                        {{ ($asset->userRequests) ? (int) $asset->userRequests->count() : '0' }}
                                    </x-data-row>
                                </div>
                            </x-well>



                            @if ($snipeSettings->isQrEnabled())
                                <div class="col-md-12 text-center asset-qr-img" style="padding-top: 15px;">
                                    <img src="{{ route('qr_code/common', ['object_type' => 'hardware', 'id' => $asset->id]) }}" class="img-thumbnail" style="height: 150px; width: 150px; margin-right: 10px;" alt="QR code for {{ $asset->getDisplayNameAttribute() }}">
                                </div>
                            @endif


                        </x-page-column>
                        <!-- end side stats  column -->

                    </x-tabs.pane>

                    <x-tabs.pane name="licenses" :count="$asset->licenses->count()">
                        @can('view', \App\Models\License::class)
                        <x-slot:table_header>{{ trans('general.licenses') }}</x-slot:table_header>
                        @endcan

                        @can('checkin', \App\Models\License::class)
                        <x-slot:bulkactions>
                            <x-table.bulk-actions
                                action_route="{{ route('licenses.bulkcheckin.selected') }}"
                                model_name="seat"
                            >
                                <option value="checkin">{{ trans('general.checkin') }}</option>
                            </x-table.bulk-actions>
                        </x-slot:bulkactions>
                        @endcan

                        @can('view', \App\Models\License::class)
                        <x-table
                            show_search="false"
                            api_url="{{ route('api.assets.licenselist', $asset) }}"
                            :presenter="\App\Presenters\LicensePresenter::dataTableLayoutSeatsCheckedOutToAssets()"
                            export_filename="export-licenses-{{ str_slug($asset->asset_tag) }}-{{ date('Y-m-d') }}"
                        />
                        @endcan
                    </x-tabs.pane>

                    <x-tabs.pane name="components" :count="$asset->components->sum('assigned_qty')">
                        <x-table.components :table_header="trans('general.components')" :presenter="\App\Presenters\ComponentPresenter::checkedOut()" :route="route('api.assets.assigned_components', $asset)"/>
                    </x-tabs.pane>

                    <x-tabs.pane name="assets" :count="$asset->assignedAssets()->AssetsForShow()->count()">
                        <x-table.assets :route="route('api.assets.index',['assigned_to' => $asset->id, 'assigned_type' => 'App\Models\Asset'])"/>
                    </x-tabs.pane>

                    <x-tabs.pane name="accessories" :count="$asset->assignedAccessories->count()">
                        <x-slot:table_header>
                            {{ trans('general.accessories_assigned') }}
                        </x-slot:table_header>

                        <x-table
                            name="assetAccessories"
                            buttons="accessoryButtons"
                            api_url="{{ route('api.assets.assigned_accessories', ['asset' => $asset]) }}"
                            :presenter="\App\Presenters\AssetPresenter::assignedAccessoriesDataTableLayout()"
                            export_filename="export-accessories-{{ str_slug($asset->name) }}-{{ date('Y-m-d') }}"
                        />
                    </x-tabs.pane>


                    <!-- start maintenances tab pane -->
                    <x-tabs.pane name="maintenances">
                        <x-slot:bulkactions>
                            <x-table.bulk-maintenances name="assetMaintenance" />
                        </x-slot:bulkactions>
                        <x-table.maintenances
                            name="assetMaintenance"
                            :route="route('api.maintenances.index', ['asset_id' => $asset->id])"
                            export_filename="export-maintenances-{{ str_slug($asset->name) }}-{{ date('Y-m-d') }}"
                        />
                    </x-tabs.pane>
                    <!-- end maintenances tab pane -->

                    <!-- start audits tab pane -->
                    <x-tabs.pane name="audits">
                        <x-table.history
                            :table_header="trans('general.audits')"
                            :model="$asset"
                            :route="route('api.activity.index', ['item_id' => $asset->id, 'item_type' => 'asset', 'action_type' => 'audit'])"
                            :hide_fields="['id','action_type', 'item', 'changed', 'target','quantity','changed','serial','signature_file','log_meta','order_number']"
                            :extra_columns="$audit_custom_field_columns"
                        />
                    </x-tabs.pane>
                    <!-- end audits tab pane -->

                    <!-- start notes tab pane -->
                    <x-tabs.pane name="notes">
                        <x-table.history
                            :table_header="trans('general.notes')"
                            :model="$asset" :route="route('api.activity.index', ['item_id' => $asset->id, 'item_type' => 'asset', 'action_type' => 'note added'])"
                            :hide_fields="['id','action_type', 'item', 'changed', 'target','file','file_download','quantity','changed','serial','signature_file','log_meta','order_number']"
                        />
                    </x-tabs.pane>
                    <!-- end audits tab pane -->


                    <x-tabs.pane name="files">
                        <x-table.files object_type="assets" :object="$asset"/>
                    </x-tabs.pane>

                    <x-tabs.pane name="model-files">
                        <x-table.files :table_header="trans('general.additional_files')" object_type="models" :object="$asset->model"/>
                    </x-tabs.pane>

                    <!-- start history tab pane -->
                    <x-tabs.pane name="history">
                        <x-table.history
                            :model="$asset"
                            :route="route('api.assets.history', $asset)"
                            :hide_fields="['order_number']"
                        />
                    </x-tabs.pane>
                    <!-- end history tab pane -->

                    @can('cmdb.use_asset', $asset)
                    <x-tabs.pane name="cmdb">
                        @if(auth()->user()->can('cmdb.create') && auth()->user()->can('cmdb.relationships'))
                            <p><a class="btn btn-primary btn-sm" href="{{ route('cmdb.objects.create', ['asset_id' => $asset->id]) }}"><i class="fas fa-plus"></i> {{ trans('cmdb.from_asset') }}</a></p>
                        @endif
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>{{ trans('general.cmdb_report_type') }}</th>
                                        <th>{{ trans('general.cmdb_report_item_name') }}</th>
                                        <th>{{ trans('general.cmdb_properties') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($asset->cmdbObjects as $cmdb)
                                        <tr>
                                            <td><span class="label label-info"><i class="{{ $cmdb->type?->icon }}"></i> {{ $cmdb->type?->name }}</span></td>
                                            <td style="font-weight: bold; font-size: 15px;"><a href="{{ route('cmdb.objects.show', $cmdb) }}">{{ $cmdb->name }}</a><br><x-cmdb.state :item="$cmdb" /> <a class="btn btn-xs btn-default" href="{{ route('cmdb.objects.incidents', $cmdb) }}">{{ trans('cmdb.incidents') }}</a></td>
                                            <td>
                                                <table class="table table-bordered table-condensed" style="background-color: var(--ui-table-head-bg); margin-bottom: 0;">
                                                    @foreach($cmdb->attributes ?? [] as $key => $val)
                                                        <tr>
                                                            <td style="width: 30%;"><strong>{{ $key }}</strong></td>
                                                            <td>{{ $val }}</td>
                                                        </tr>
                                                    @endforeach
                                                </table>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted" style="padding: 30px;">
                                                <i class="fas fa-info-circle fa-2x"></i><br><br>
                                                {{ trans('general.delivery_no_config') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-tabs.pane>
                    @endcan
                    <!-- ========================================= -->
                    <!-- ====== UNRWA Load Notes Tab Pane ====== -->
                    <x-tabs.pane name="load-notes-tab">
                        <div class="table-responsive">
                            <table class="table table-striped snipe-table">
                                <thead>
                                    <tr>
                                        <th>{{ trans('general.date') }}</th>
                                        <th>{{ trans('general.delivery_admin') }}</th>
                                        <th>{{ trans('general.load_note_recipient') }}</th>
                                        <th>{{ trans('general.load_note_action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($loadNotes as $log)
                                        <tr>
                                            <td>{{ $log->created_at }}</td>
                                            <td>{{ $log->user ? $log->user->display_name : 'System' }}</td>
                                            <td>{{ $log->target ? $log->target->display_name : 'N/A' }}</td>
                                            <td>
                                                @can('load_notes.print')
                                                    <x-button.icon icon="print" :label="trans('general.note_print_original')" :href="route('hardware.loadnote', $log->id)" target="_blank" rel="noopener" class="btn-sm btn-info" />
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">{{ trans('general.delivery_no_load') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-tabs.pane>

                    <!-- ====== UNRWA Checkin Receipts Tab Pane ====== -->
                    <x-tabs.pane name="checkin-receipts-tab">
                        <div class="table-responsive">
                            <table class="table table-striped snipe-table">
                                <thead>
                                    <tr>
                                        <th>{{ trans('general.date') }}</th>
                                        <th>{{ trans('general.delivery_admin') }}</th>
                                        <th>{{ trans('general.delivery_from') }}</th>
                                        <th>{{ trans('general.load_note_action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($checkinReceipts as $log)
                                        <tr>
                                            <td>{{ $log->created_at }}</td>
                                            <td>{{ $log->user ? $log->user->display_name : 'System' }}</td>
                                            <td>{{ $log->target ? $log->target->display_name : 'N/A' }}</td>
                                            <td>
                                                @can('checkin_receipts.print')
                                                    <x-button.icon icon="print" :label="trans('general.note_print_return')" :href="route('hardware.checkin_receipt', $log->id)" target="_blank" rel="noopener" class="btn-sm btn-info" />
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">{{ trans('general.delivery_no_return') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-tabs.pane>

                </x-slot:tabpanes>

            </x-tabs>

        </x-page-column>

        <x-page-column class="col-md-3">
            <x-box class="side-box expanded">
                <x-info-panel :infoPanelObj="$asset" img_path="{{ app('assets_upload_url') }}">
                    <x-slot:buttons>
                        @if ($asset->hasOrphanedAssignment())
                            @can('checkin', $asset)
                                <form class="asset-force-checkin-form" action="{{ route('asset.checkin.force', $asset) }}" method="POST" data-confirm="{{ trans('general.force_checkin_confirm') }}">
                                    @csrf
                                    <button class="btn btn-sm btn-danger hidden-print" type="submit" data-tooltip="true" data-placement="top" title="{{ trans('general.force_checkin') }}" aria-label="{{ trans('general.force_checkin') }}">
                                        <x-icon type="checkin" class="fa-fw"/>
                                    </button>
                                </form>
                            @endcan
                        @elseif ($asset->assignedTo)
                            <x-button.checkin permission="checkin" :item="$asset" :route="route('hardware.checkin.create', $asset->id)"/>
                        @else
                            <x-button.checkout permission="checkout" :item="$asset" :route="route('hardware.checkout.create', $asset->id)"/>
                        @endif

                        <x-button.edit :item="$asset" :route="route('hardware.edit', $asset->id)"/>
                        <x-button.clone :item="$asset" :route="route('clone/hardware', $asset->id)"/>
                        <x-button.note :item="$asset" :route="route('clone/hardware', $asset->id)"/>
                        <x-button.audit :item="$asset" :route="route('asset.audit.create', $asset->id)"/>
                        <x-button.label :item="$asset" :route="route('hardware.bulkedit.show')"/>
                        <x-button.delete :item="$asset"/>
                        <x-button.restore :item="$asset" :route="route('restore/hardware', ['asset' => $asset->id])"/>
                    </x-slot:buttons>
                </x-info-panel>
            </x-box>

        </x-page-column>

    </x-container>
    </div>


@push('css')
<style>
.asset-force-checkin-form { display: inline-block; margin: 0; }
</style>
@endpush

@section('moar_scripts')
        @can('files', $asset)
            @include ('modals.upload-file', ['item_type' => 'asset', 'item_id' => $asset->id])
        @endcan
        @can('update', $asset)
        @include ('modals.add-note', ['type' => 'asset', 'id' => $asset->id])
    @endcan
        @include ('partials.bootstrap-table')
        <x-modals.maintenance-complete />

        <script>
            $(document).on('submit', 'form[data-confirm]', function (event) {
                if (!window.confirm(this.dataset.confirm)) {
                    event.preventDefault();
                }
            });

            function loadNoteFormatter(value, row) {
                @can('load_notes.print')
                    if (row.action_type && row.action_type.includes('checkout')) {
                        const url = {{ Illuminate\Support\Js::from(route('hardware.loadnote', '__LOG__')) }};
                        return tableDocumentLink('print-note', url.replace('__LOG__', value));
                    }
                @endcan
                return '-';
            }
        </script>
    @endsection

@stop
