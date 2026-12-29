@extends('layouts/default')

{{-- Page title --}}
@section('title')

 {{ $manufacturer->name }}
 {{ trans('general.manufacturer') }}
@parent
@stop

@section('header_right')
    <x-button.info-panel-toggle/>
@endsection

@section('content')
    @php($summaryAssetCount = $manufacturer->assets()->AssetsForShow()->count())
    @php($summaryLicenseCount = $manufacturer->licenses->count())
    <x-record-summary :title="$manufacturer->name" icon="manufacturer">
        <x-slot:subtitle>
            {{ trans('general.manufacturers') }}
        </x-slot:subtitle>
        @can('view', \App\Models\Asset::class)
            <div><small>{{ trans('general.assets') }}</small><strong>{{ number_format($summaryAssetCount) }}</strong></div>
        @endcan
        @can('view', \App\Models\License::class)
            <div><small>{{ trans('general.licenses') }}</small><strong>{{ number_format($summaryLicenseCount) }}</strong></div>
        @endcan
    </x-record-summary>

    <x-container columns="2">
        <x-page-column class="col-md-9 main-panel">
            <x-tabs>
                <x-slot:tabnav>
                    <x-tabs.asset-tab count="{{ $summaryAssetCount }}" />
                    <x-tabs.license-tab count="{{ $summaryLicenseCount }}" />
                    <x-tabs.accessory-tab count="{{ $manufacturer->accessories->count() }}" />
                    <x-tabs.consumable-tab count="{{ $manufacturer->consumables->count() }}" />
                    <x-tabs.component-tab count="{{ $manufacturer->components->count() }}" />
                </x-slot:tabnav>

                <x-slot:tabpanes>

                    <x-tabs.pane name="assets">
                        <x-table.assets :route="route('api.assets.index', ['manufacturer_id' => $manufacturer->id, 'itemtype' => 'assets'])" />
                    </x-tabs.pane>

                    <x-tabs.pane name="licenses">
                        <x-slot:bulkactions>
                            <x-table.bulk-licenses />
                        </x-slot:bulkactions>
                        <x-table.licenses name="licenses" :export_name="$manufacturer->name" :route="route('api.licenses.index', ['manufacturer_id' => $manufacturer->id])" />
                    </x-tabs.pane>

                    <x-tabs.pane name="accessories">
                        <x-table.accessories :name="$manufacturer->name" :route="route('api.accessories.index', ['manufacturer_id' => $manufacturer->id])" />
                    </x-tabs.pane>

                    <x-tabs.pane name="consumables">
                        <x-table.consumables :name="$manufacturer->name" :route="route('api.consumables.index', ['manufacturer_id' => $manufacturer->id])" />
                    </x-tabs.pane>

                    <x-tabs.pane name="components">
                        <x-table.components :name="$manufacturer->name" :route="route('api.components.index', ['manufacturer_id' => $manufacturer->id])" />
                    </x-tabs.pane>

                </x-slot:tabpanes>
            </x-tabs>
        </x-page-column>
        <x-page-column class="col-md-3">

            <x-box class="side-box expanded">
                <x-info-panel :infoPanelObj="$manufacturer" img_path="{{ app('manufacturers_upload_url') }}">

                    <x-slot:buttons>
                        <x-button.edit :item="$manufacturer" :route="route('manufacturers.edit', $manufacturer->id)" />
                        <x-button.delete :item="$manufacturer" />
                    </x-slot:buttons>

                </x-info-panel>
            </x-box>
        </x-page-column>
    </x-container>

@stop


@section('moar_scripts')
@include ('partials.bootstrap-table', ['exportFile' => 'manufacturer' . $manufacturer->name . '-export', 'search' => false])

@stop
