@extends('layouts/default')

{{-- Page title --}}
@section('title')

{{ $category->name }}

@parent
@stop

@section('header_right')
    <x-button.info-panel-toggle/>
@endsection

{{-- Page content --}}
@section('content')
    <x-record-summary :title="$category->name" icon="category">
        <x-slot:subtitle>
            {{ trans('general.categories') }}
            <bdi>{{ trans('general.'.$category->category_type) }}</bdi>
        </x-slot:subtitle>
    </x-record-summary>

    <x-container columns="2">
        <x-page-column class="col-md-9 main-panel">
            <x-tabs>
                <x-slot:tabnav>
                    @if ($category->children()->exists())
                        <x-tabs.nav-item
                            name="child_categories"
                            icon="fa-solid fa-sitemap fa-fw"
                            label="{{ trans('general.child_categories') }}"
                            count="{{ $category->children()->count() }}"
                            tooltip="{{ trans('general.child_categories') }}"
                        />
                    @endif

                    {{-- Method-style ->blah()->count() so we issue a
                             SELECT count(*) instead of hydrating the full
                             collection just to read its size. --}}

                    @if ($category->category_type=='asset')
                        <x-tabs.asset-tab count="{{ $category->showableAssets()->count() }}"/>
                        <x-tabs.model-tab count="{{ $category->models()->count() }}"/>
                    @elseif ($category->category_type=='accessory')

                    <x-tabs.accessory-tab count="{{ $category->accessories()->count() }}"/>
                    @elseif ($category->category_type=='license')
                        <x-tabs.license-tab count="{{ $category->licenses()->count() }}"/>
                    @elseif ($category->category_type=='consumable')
                        <x-tabs.consumable-tab count="{{ $category->consumables()->count() }}"/>
                    @elseif ($category->category_type=='component')
                        <x-tabs.component-tab count="{{ $category->components()->count() }}"/>
                    @endif

                </x-slot:tabnav>

                <x-slot:tabpanes>
                    @if ($category->children()->exists())
                        <x-tabs.pane name="child_categories">
                            <x-table
                                name="child_categories"
                                :presenter="\App\Presenters\CategoryPresenter::dataTableLayout()"
                                :api_url="route('api.categories.index', ['parent_id' => $category->id])"
                                show_column_search="false"
                            />
                        </x-tabs.pane>
                    @endif

                    <!-- start assets tab pane -->
                    @if ($category->category_type=='asset')
                        @can('view', \App\Models\Asset::class)
                            <x-tabs.pane name="assets">
                                <x-table.assets :route="route('api.assets.index', ['category_id' => $category->id, 'itemtype' => 'assets'])"/>
                            </x-tabs.pane>
                        @endcan

                            @can('view', \App\Models\AssetModel::class)
                            <x-tabs.pane name="models">
                                <x-table.models :route="route('api.models.index', ['status' => e(request('status')), 'category_id' => $category->id])"/>
                            </x-tabs.pane>
                        @endcan

                    @elseif ($category->category_type=='license')
                        @can('view', \App\Models\License::class)
                            <x-tabs.pane name="licenses">
                                <x-slot:bulkactions>
                                    <x-table.bulk-licenses />
                                </x-slot:bulkactions>
                                <x-table.licenses
                                    show_footer="true"
                                    name="licenses"
                                    :export_name="$category->name"
                                    :route="route('api.licenses.index', ['category_id' => $category->id])"/>
                            </x-tabs.pane>
                        @endcan

                    @elseif ($category->category_type=='accessory')
                        @can('view', \App\Models\Accessory::class)
                            <x-tabs.pane name="accessories">
                                <x-table.accessories name="accessories" :route="route('api.accessories.index', ['category_id' => $category->id])"/>
                            </x-tabs.pane>
                        @endcan

                    @elseif ($category->category_type=='consumable')
                        @can('view', \App\Models\Consumable::class)
                            <x-tabs.pane name="consumables">
                                <x-table.consumables :route="route('api.consumables.index', ['category_id' => $category->id])"/>
                            </x-tabs.pane>
                        @endcan

                    @elseif ($category->category_type=='component')
                        @can('view', \App\Models\Component::class)
                            <x-tabs.pane name="components">
                                <x-table.components :route="route('api.components.index', ['category_id' => $category->id])" />
                            </x-tabs.pane>
                        @endcan
                    @endif
                    <!-- end assets tab pane -->

                </x-slot:tabpanes>
            </x-tabs>
        </x-page-column>
    <x-page-column class="col-md-3">

        <x-box class="side-box expanded">
            @if ($category->parent)
                <div style="padding: 15px; border-bottom: 1px solid #f4f4f4; text-align: center;">
                    <span class="text-muted"><i class="fa-solid fa-sitemap"></i> {{ trans('general.parent_category') }}:</span><br>
                    <strong style="font-size: 15px;">
                        <a href="{{ route('categories.show', $category->parent->id) }}">{{ $category->parent->name }}</a>
                    </strong>
                </div>
            @endif

            <x-info-panel :infoPanelObj="$category" img_path="{{ app('categories_upload_url') }}">

                <x-slot:buttons>
                    <x-button.edit :item="$category" :route="route('categories.edit', $category->id)" />
                    <x-button.delete :item="$category" />
                </x-slot:buttons>

            </x-info-panel>
        </x-box>
    </x-page-column>
    </x-container>

@endsection
@section('moar_scripts')
    @include ('partials.bootstrap-table')
@stop
