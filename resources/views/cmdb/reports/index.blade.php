@extends('layouts/default')

@section('title')
{{ trans('general.cmdb_report_title') }}
@parent
@stop

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h1 class="box-title"><i class="fas fa-file-excel" aria-hidden="true"></i> {{ trans('general.cmdb_report_title') }}</h1>
            </div>
            <div class="box-body">
                <p class="text-muted">{{ trans('general.cmdb_report_help') }}</p>
                <form method="GET" action="{{ route('cmdb.reports') }}" class="cmdb-report-filters">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="cmdb-report-type">{{ trans('general.cmdb_report_type') }}</label>
                            <select class="form-control" id="cmdb-report-type" name="type_id">
                                <option value="">{{ trans('general.cmdb_report_all_types') }}</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}" @selected((string) $filters['type_id'] === (string) $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @include('cmdb.partials.hierarchy-fields', [
                            'idPrefix' => 'report',
                            'namePrefix' => '',
                            'selectedLocation' => $filters['location_id'],
                            'selectedSublocation' => $filters['sublocation_id'],
                            'selectedDepartment' => $filters['department_id'],
                            'selectedSubdepartment' => $filters['subdepartment_id'],
                            'emptyLocationLabel' => trans('general.cmdb_report_all_locations'),
                            'emptySublocationLabel' => trans('general.cmdb_report_all_sublocations'),
                            'emptyDepartmentLabel' => trans('general.cmdb_report_all_departments'),
                            'emptySubdepartmentLabel' => trans('general.cmdb_report_all_subdepartments'),
                        ])
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter" aria-hidden="true"></i> {{ trans('general.cmdb_report_preview') }}</button>
                        <a href="{{ route('cmdb.reports') }}" class="btn btn-default">{{ trans('general.cmdb_report_clear') }}</a>
                        @can('reports.export')
                            <a href="{{ route('cmdb.reports.export', request()->query()) }}" class="btn btn-success"><i class="fas fa-file-excel" aria-hidden="true"></i> {{ trans('general.cmdb_report_download') }}</a>
                        @endcan
                    </div>
                </form>

                <hr>
                <h2 class="h4">{{ trans('general.cmdb_report_preview') }} <small>{{ trans('general.cmdb_report_count') }}: {{ number_format($objects->total()) }}</small></h2>
                @if ($objects->count())
                    <div class="table-responsive" role="region" aria-label="{{ trans('general.cmdb_report_title') }}" tabindex="0">
                        <table class="table table-striped table-hover snipe-table">
                            <thead>
                                <tr>
                                    <th>{{ trans('general.cmdb_report_item_id') }}</th>
                                    <th>{{ trans('general.cmdb_report_item_name') }}</th>
                                    <th>{{ trans('general.cmdb_report_type') }}</th>
                                    <th>{{ trans('general.cmdb_location') }}</th>
                                    <th>{{ trans('general.cmdb_sublocation') }}</th>
                                    <th>{{ trans('general.cmdb_department') }}</th>
                                    <th>{{ trans('general.cmdb_subdepartment') }}</th>
                                    <th>{{ trans('general.cmdb_report_linked_assets') }}</th>
                                    <th>{{ trans('general.cmdb_report_notes') }}</th>
                                    <th>{{ trans('general.cmdb_report_created_by') }}</th>
                                    <th>{{ trans('general.cmdb_report_created_at') }}</th>
                                    @foreach ($fieldNames as $fieldName)
                                        <th>{{ $fieldName }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($objects as $object)
                                    @php
                                        $creator = $object->creator;
                                        $creatorName = $creator?->display_name ?: trim(($creator?->first_name ?? '').' '.($creator?->last_name ?? ''));
                                    @endphp
                                    <tr>
                                        <td>{{ $object->id }}</td>
                                        <td>{{ $object->name }}</td>
                                        <td>{{ $object->type?->name }}</td>
                                        <td>{{ $object->location?->name }}</td>
                                        <td>{{ $object->sublocation?->name }}</td>
                                        <td>{{ $object->department?->name }}</td>
                                        <td>{{ $object->subdepartment?->name }}</td>
                                        <td>{{ $object->assets->map(fn ($asset) => $asset->asset_tag ?: $asset->name)->filter()->implode(', ') }}</td>
                                        <td>{{ $object->notes }}</td>
                                        <td>{{ $creatorName !== '' ? $creatorName : $creator?->username }}</td>
                                        <td>{{ $object->created_at?->format('Y-m-d H:i') }}</td>
                                        @foreach ($fieldNames as $fieldName)
                                            @php($fieldValue = $object->attributes[$fieldName] ?? '')
                                            <td>{{ is_array($fieldValue) ? json_encode($fieldValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (is_bool($fieldValue) ? trans($fieldValue ? 'general.yes' : 'general.no') : $fieldValue) }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center">{{ $objects->links() }}</div>
                @else
                    <div class="alert alert-info" role="status"><i class="fas fa-circle-info" aria-hidden="true"></i> {{ trans('general.cmdb_report_no_results') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('moar_scripts')
<script nonce="{{ csrf_token() }}">
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.cmdb-hierarchy-parent').forEach(function(parent) {
            var child = document.querySelector(parent.dataset.childSelect);
            if (!child) {
                return;
            }

            function filterChildOptions(clearInvalidSelection) {
                child.disabled = !parent.value;
                Array.from(child.options).forEach(function(option) {
                    if (option.dataset.parentId) {
                        option.hidden = !parent.value || option.dataset.parentId !== parent.value;
                    }
                });

                var selectedOption = child.options[child.selectedIndex];
                if (clearInvalidSelection && selectedOption && selectedOption.dataset.parentId !== parent.value) {
                    child.value = '';
                }
            }

            parent.addEventListener('change', function() {
                filterChildOptions(true);
            });
            filterChildOptions(false);
        });
    });
</script>
@endsection
