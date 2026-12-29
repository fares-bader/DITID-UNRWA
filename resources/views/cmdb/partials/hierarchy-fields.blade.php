@php
    $namePrefix = $namePrefix ?? '';
    $idPrefix = $idPrefix ?? 'cmdb';
    $selectedLocation = (string) ($selectedLocation ?? '');
    $selectedSublocation = (string) ($selectedSublocation ?? '');
    $selectedDepartment = (string) ($selectedDepartment ?? '');
    $selectedSubdepartment = (string) ($selectedSubdepartment ?? '');
    $emptyLocationLabel = $emptyLocationLabel ?? trans('general.cmdb_select_location');
    $emptySublocationLabel = $emptySublocationLabel ?? trans('general.cmdb_select_sublocation');
    $emptyDepartmentLabel = $emptyDepartmentLabel ?? trans('general.cmdb_select_department');
    $emptySubdepartmentLabel = $emptySubdepartmentLabel ?? trans('general.cmdb_select_subdepartment');
@endphp

<div class="col-md-6 form-group">
    <label for="{{ $idPrefix }}-location">{{ trans('general.cmdb_location') }}</label>
    <select class="form-control cmdb-hierarchy-parent" id="{{ $idPrefix }}-location" name="{{ $namePrefix }}location_id" data-child-select="#{{ $idPrefix }}-sublocation">
        <option value="">{{ $emptyLocationLabel }}</option>
        @foreach ($locations as $location)
            @continue($location->parent_id && !$locations->contains('parent_id', $location->id) && $selectedLocation !== (string) $location->id)
            <option value="{{ $location->id }}" @selected($selectedLocation === (string) $location->id)>{{ $location->name }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-6 form-group">
    <label for="{{ $idPrefix }}-sublocation">{{ trans('general.cmdb_sublocation') }}</label>
    <select class="form-control cmdb-hierarchy-child" id="{{ $idPrefix }}-sublocation" name="{{ $namePrefix }}sublocation_id" data-parent-select="#{{ $idPrefix }}-location" @disabled($selectedLocation === '')>
        <option value="">{{ $emptySublocationLabel }}</option>
        @foreach ($locations->whereNotNull('parent_id') as $location)
            <option value="{{ $location->id }}" data-parent-id="{{ $location->parent_id }}" @selected($selectedSublocation === (string) $location->id)>{{ $location->name }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-6 form-group">
    <label for="{{ $idPrefix }}-department">{{ trans('general.cmdb_department') }}</label>
    <select class="form-control cmdb-hierarchy-parent" id="{{ $idPrefix }}-department" name="{{ $namePrefix }}department_id" data-child-select="#{{ $idPrefix }}-subdepartment">
        <option value="">{{ $emptyDepartmentLabel }}</option>
        @foreach ($departments->whereNull('parent_id') as $department)
            <option value="{{ $department->id }}" @selected($selectedDepartment === (string) $department->id)>{{ $department->name }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-6 form-group">
    <label for="{{ $idPrefix }}-subdepartment">{{ trans('general.cmdb_subdepartment') }}</label>
    <select class="form-control cmdb-hierarchy-child" id="{{ $idPrefix }}-subdepartment" name="{{ $namePrefix }}subdepartment_id" data-parent-select="#{{ $idPrefix }}-department" @disabled($selectedDepartment === '')>
        <option value="">{{ $emptySubdepartmentLabel }}</option>
        @foreach ($departments->whereNotNull('parent_id') as $department)
            <option value="{{ $department->id }}" data-parent-id="{{ $department->parent_id }}" @selected($selectedSubdepartment === (string) $department->id)>{{ $department->name }}</option>
        @endforeach
    </select>
</div>
