@extends('layouts/default')

{{-- Page title --}}
@section('title')

    {{ $department->name }}
    {{ trans('general.department') }}
    @parent
@stop

@section('header_right')
    <x-button.info-panel-toggle/>
@endsection

{{-- Page content --}}
@section('content')
    @php($summaryUserCount = $department->users->count())
    <x-record-summary :title="$department->name" icon="department">
        <x-slot:subtitle>
            {{ trans('general.departments') }}
        </x-slot:subtitle>
        @can('view', \App\Models\User::class)
            <div><small>{{ trans('general.users') }}</small><strong>{{ number_format($summaryUserCount) }}</strong></div>
        @endcan
    </x-record-summary>

    <x-container columns="2">
        <x-page-column class="col-md-9 main-panel">
            <x-tabs>
                <x-slot:tabnav>
                    @if ($department->children()->exists())
                        <x-tabs.nav-item
                            name="child_departments"
                            icon="fa-solid fa-sitemap fa-fw"
                            label="{{ trans('general.child_departments') }}"
                            count="{{ $department->children()->count() }}"
                            tooltip="{{ trans('general.child_departments') }}"
                        />
                    @endif
                    <x-tabs.user-tab count="{{ $summaryUserCount }}"/>
                    <x-tabs.files-tab :item="$department" count="{{ $department->uploads()->count() }}"/>
                    <x-tabs.upload-tab :item="$department"/>
                </x-slot:tabnav>

                <x-slot:tabpanes>
                    <!-- start users tab pane -->
                    <x-tabs.pane name="users">
                        <x-table.users name="users" :route="route('api.users.index', ['department_id' => $department->id])"/>
                    </x-tabs.pane>
                    <!-- end users tab pane -->

                    <!-- start files tab pane -->
                    <x-tabs.pane name="files">
                        <x-table.files object_type="departments" :object="$department"/>
                    </x-tabs.pane>
                    <!-- end files tab pane -->

                    <!-- start child departments tab pane -->
                    @if ($department->children()->exists())
                        <x-tabs.pane name="child_departments">
                            <x-table
                                name="child_departments"
                                :presenter="\App\Presenters\DepartmentPresenter::dataTableLayout()"
                                :api_url="route('api.departments.index', ['parent_id' => $department->id])"
                                show_column_search="false"
                            />
                        </x-tabs.pane>
                    @endif
                    <!-- end child departments tab pane -->

                </x-slot:tabpanes>

            </x-tabs>

        </x-page-column>
<x-page-column class="col-md-3">
            <x-box class="side-box expanded">
                
                @if($department->parent)
                    <div style="padding: 15px; border-bottom: 1px solid #f4f4f4; text-align: center;">
                        <span class="text-muted"><i class="fa-solid fa-sitemap"></i> Parent Department:</span><br>
                        <strong style="font-size: 15px;">
                            <a href="{{ route('departments.show', $department->parent->id) }}">{{ $department->parent->name }}</a>
                        </strong>
                    </div>
                @endif
                <!-- ===================================== -->

                <x-info-panel :infoPanelObj="$department" img_path="{{ app('departments_upload_url') }}">
                    <x-slot:buttons>
                        <x-button.edit :item="$department" :route="route('departments.edit', $department->id)"/>
                        <x-button.delete :item="$department"/>
                    </x-slot:buttons>

                </x-info-panel>
            </x-box>
        </x-page-column>
    </x-container>

@endsection

@section('moar_scripts')
    @can('files', $department)
        @include ('modals.upload-file', ['item_type' => 'departments', 'item_id' => $department->id])
    @endcan

    @include ('partials.bootstrap-table', ['exportFile' => 'department-' . $department->name . '-export', 'search' => false])
@endsection

