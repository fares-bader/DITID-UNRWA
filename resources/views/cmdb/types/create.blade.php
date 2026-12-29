@extends('layouts/default')
@section('title', trans(isset($type) ? 'cmdb.type_edit' : 'cmdb.type_create'))

@section('content')
@push('css')
<style>
    .cmdb-icon-dropdown { position:relative; max-width:420px; }
    .cmdb-icon-trigger { display:flex; align-items:center; width:100%; min-height:38px; gap:9px; padding:7px 11px; color:inherit; background:var(--paper); border:1px solid #cbd5df; border-radius:5px; text-align:start; }
    .cmdb-icon-trigger:hover,.cmdb-icon-trigger[aria-expanded="true"] { border-color:#2585ad; }
    .cmdb-icon-trigger:focus-visible { outline:3px solid #54a9d5; outline-offset:2px; }
    .cmdb-icon-trigger-preview { width:18px; color:#176b91; text-align:center; }
    .cmdb-icon-trigger-name { flex:1; font-weight:600; }
    .cmdb-icon-trigger-caret { color:#718096; font-size:11px; transition:transform .15s ease; }
    .cmdb-icon-trigger[aria-expanded="true"] .cmdb-icon-trigger-caret { transform:rotate(180deg); }
    .cmdb-icon-menu { position:absolute; z-index:1050; top:calc(100% + 4px); left:0; right:0; max-height:250px; overflow-y:auto; padding:4px; background:var(--paper); border:1px solid #d6e0e8; border-radius:6px; box-shadow:0 8px 20px rgba(32,54,75,.16); opacity:0; visibility:hidden; transform:translateY(-4px); transition:opacity .14s ease,transform .14s ease,visibility .14s ease; }
    .cmdb-icon-menu.is-open { opacity:1; visibility:visible; transform:translateY(0); }
    .cmdb-icon-option { display:flex; align-items:center; width:100%; gap:10px; padding:7px 9px; color:inherit; background:transparent; border:0; border-radius:4px; text-align:start; }
    .cmdb-icon-option:hover,.cmdb-icon-option:focus-visible { color:#124f7c; background:#eef7fb; outline:0; }
    .cmdb-icon-option[aria-selected="true"] { color:#124f7c; background:#e6f3f8; font-weight:600; }
    .cmdb-icon-option > i:first-child { width:18px; color:#176b91; text-align:center; }
    .cmdb-icon-option-check { margin-inline-start:auto; color:#16804a; visibility:hidden; }
    .cmdb-icon-option[aria-selected="true"] .cmdb-icon-option-check { visibility:visible; }
    @media (prefers-reduced-motion: reduce) { .cmdb-icon-trigger-caret,.cmdb-icon-menu { transition:none; } }
</style>
@endpush

<x-cmdb.workspace :title="trans(isset($type) ? 'cmdb.type_edit' : 'cmdb.type_create')" icon="sitemap">
    <div class="cm-editor">
        <div class="box">

            <form action="{{ isset($type) ? route('cmdb.types.update', $type->id) : route('cmdb.types.store') }}" method="POST">
                @csrf
                <div class="box-body">
                    <h4 class="text-primary"><i class="fas fa-circle-info"></i> {{ trans('cmdb.identity_type') }}</h4>
                    @if($errors->any())
                        <div class="alert alert-danger" role="alert" aria-live="assertive">
                            <p>{{ trans('cmdb.errors') }}</p>
                            <ul>
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Basic Info -->
                    <div class="row">
                        <div class="col-md-6 form-group {{ $errors->has('name') ? 'has-error' : '' }}">
                            <label>{{ trans('cmdb.type_name') }}<span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" placeholder="{{ trans('cmdb.type_example') }}" required value="{{ old('name', $type->name ?? '') }}">
                            {!! $errors->first('name', '<span class="help-block">:message</span>') !!}
                        </div>
                        <div class="col-md-6 form-group {{ $errors->has('icon') ? 'has-error' : '' }}">
                            @php
                                $iconOptions = [
                                    'fas fa-server' => trans('general.cmdb_icon_server'),
                                    'fas fa-network-wired' => trans('general.cmdb_icon_network'),
                                    'fas fa-diagram-project' => trans('general.cmdb_icon_diagram'),
                                    'fas fa-database' => trans('general.cmdb_icon_database'),
                                    'fas fa-cloud' => trans('general.cmdb_icon_cloud'),
                                    'fas fa-desktop' => trans('general.cmdb_icon_desktop'),
                                    'fas fa-laptop' => trans('general.cmdb_icon_laptop'),
                                    'fas fa-microchip' => trans('general.cmdb_icon_microchip'),
                                    'fas fa-wifi' => trans('general.cmdb_icon_wifi'),
                                    'fas fa-shield-halved' => trans('general.cmdb_icon_shield'),
                                    'fas fa-lock' => trans('general.cmdb_icon_lock'),
                                    'fas fa-globe' => trans('general.cmdb_icon_globe'),
                                    'fas fa-phone' => trans('general.cmdb_icon_phone'),
                                    'fas fa-print' => trans('general.cmdb_icon_printer'),
                                    'fas fa-hard-drive' => trans('general.cmdb_icon_drive'),
                                    'fas fa-cube' => trans('general.cmdb_icon_cube'),
                                    'fas fa-building' => trans('general.cmdb_icon_building'),
                                    'fas fa-camera' => trans('general.cmdb_icon_camera'),
                                    'fas fa-plug' => trans('general.cmdb_icon_plug'),
                                    'fas fa-tower-broadcast' => trans('general.cmdb_icon_broadcast'),
                                ];
                                $selectedIcon = old('icon', $type->icon ?? 'fas fa-server') ?: 'fas fa-server';
                                if (! array_key_exists($selectedIcon, $iconOptions)) {
                                    $iconOptions = [$selectedIcon => trans('general.cmdb_icon_current')] + $iconOptions;
                                }
                            @endphp
                            <label id="cmdb-icon-picker-label" for="cmdb-icon-trigger">{{ trans('general.cmdb_icon_picker') }}</label>
                            <div class="cmdb-icon-dropdown" id="cmdb-icon-dropdown">
                                <input type="hidden" name="icon" id="cmdb-icon-value" value="{{ $selectedIcon }}">
                                <button type="button" class="cmdb-icon-trigger" id="cmdb-icon-trigger" role="combobox" aria-haspopup="listbox" aria-expanded="false" aria-controls="cmdb-icon-options" aria-labelledby="cmdb-icon-picker-label cmdb-icon-selected-name">
                                    <i class="cmdb-icon-trigger-preview {{ $selectedIcon }}" id="cmdb-icon-selected-preview" aria-hidden="true"></i>
                                    <span class="cmdb-icon-trigger-name" id="cmdb-icon-selected-name">{{ $iconOptions[$selectedIcon] }}</span>
                                    <i class="fas fa-chevron-down cmdb-icon-trigger-caret" aria-hidden="true"></i>
                                </button>
                                <div class="cmdb-icon-menu" id="cmdb-icon-options" role="listbox" aria-labelledby="cmdb-icon-picker-label" aria-hidden="true">
                                @foreach ($iconOptions as $iconClass => $iconLabel)
                                    <button type="button" class="cmdb-icon-option" role="option" data-icon="{{ $iconClass }}" data-label="{{ $iconLabel }}" aria-selected="{{ $selectedIcon === $iconClass ? 'true' : 'false' }}">
                                        <i class="{{ $iconClass }}" aria-hidden="true"></i>
                                        <span>{{ $iconLabel }}</span>
                                        <i class="fas fa-check cmdb-icon-option-check" aria-hidden="true"></i>
                                    </button>
                                @endforeach
                                </div>
                            </div>
                            {!! $errors->first('icon', '<span class="help-block">:message</span>') !!}
                        </div>
                        <div class="col-md-12">
                            <hr>
                            <h4 class="text-primary"><i class="fas fa-location-dot" aria-hidden="true"></i> {{ trans('general.cmdb_default_associations') }}</h4>
                            <p class="text-muted">{{ trans('general.cmdb_associations_help') }}</p>
                        </div>
                        @include('cmdb.partials.hierarchy-fields', [
                            'idPrefix' => 'type-default',
                            'namePrefix' => 'default_',
                            'selectedLocation' => old('default_location_id', $type->default_location_id ?? ''),
                            'selectedSublocation' => old('default_sublocation_id', $type->default_sublocation_id ?? ''),
                            'selectedDepartment' => old('default_department_id', $type->default_department_id ?? ''),
                            'selectedSubdepartment' => old('default_subdepartment_id', $type->default_subdepartment_id ?? ''),
                        ])
                        <div class="col-md-12 form-group">
                            @can('cmdb.services')<div class="cm-boolean"><label><input type="checkbox" name="is_service" value="1" @checked(old('is_service', $type->is_service ?? false))> {{ trans('cmdb.is_service') }}</label></div>@endcan
                            <br><label>{{ trans('cmdb.description') }}</label>
                            <textarea class="form-control" name="description" rows="2" placeholder="{{ trans('cmdb.description_help') }}">{{ old('description', $type->description ?? '') }}</textarea>
                        </div>
                    </div>

                    <hr>
                    <h4 class="text-primary"><i class="fas fa-list"></i> {{ trans('cmdb.fields') }}</h4>
                    <p class="text-muted">{{ trans('cmdb.fields_help') }}</p>
                    <p><a href="{{ route('cmdb.lists.index') }}" target="_blank" rel="noopener"><i class="fas fa-list-ul" aria-hidden="true"></i> {{ trans('cmdb.manage_lists') }}</a></p>

                    <!-- Dynamic Fields Container -->
                    <div id="dynamic-fields-container">
                        @php
                            $fields = old('field_name', isset($type) ? ($type->schema_definition ?? []) : [ ['name' => '', 'type' => 'text'] ]);
                            // If schema is completely empty but form loads, ensure at least one blank row exists
                            if (count($fields) == 0) {
                                $fields = [ ['name' => '', 'type' => 'text'] ];
                            }
                        @endphp

                        @foreach($fields as $index => $field)
                            @php
                                $fName = is_array($field) ? $field['name'] : $field;
                                $fType = is_array($field) ? ($field['type'] ?? 'text') : (old('field_type')[$index] ?? 'text');
                                $fList = is_array($field) ? ($field['list_id'] ?? '') : (old('field_list_id')[$index] ?? '');
                                $fRequired = is_array($field) ? ($field['required'] ?? false) : (old('field_required')[$index] ?? false);
                            @endphp
                            <div class="row field-row">
                                <div class="col-sm-4 form-group">
                            <label for="field-name-{{ $index }}">{{ trans('cmdb.field_name') }}</label>
                            <input id="field-name-{{ $index }}" type="text" class="form-control" name="field_name[]" placeholder="{{ trans('cmdb.field_example') }}" value="{{ $fName }}" maxlength="191">
                                </div>
                                <div class="col-sm-3 form-group">
                            <label for="field-type-{{ $index }}">{{ trans('cmdb.field_type') }}</label>
                            <select id="field-type-{{ $index }}" class="form-control" name="field_type[]" required>
                                        <option value="text" {{ $fType == 'text' ? 'selected' : '' }}>{{ trans('cmdb.text') }}</option>
                                        <option value="textarea" {{ $fType == 'textarea' ? 'selected' : '' }}>{{ trans('cmdb.textarea') }}</option>
                                        <option value="number" {{ $fType == 'number' ? 'selected' : '' }}>{{ trans('cmdb.number') }}</option>
                                        <option value="date" {{ $fType == 'date' ? 'selected' : '' }}>{{ trans('cmdb.date') }}</option>
                                        <option value="url" {{ $fType == 'url' ? 'selected' : '' }}>{{ trans('cmdb.url') }}</option>
                                        <option value="checkbox" @selected($fType === 'checkbox')>{{ trans('cmdb.checkbox') }}</option>
                                        <option value="list" @selected($fType === 'list')>{{ trans('cmdb.list') }}</option>
                                    </select>
                                    <div class="cm-boolean" style="margin-top:8px">
                                        <input type="hidden" name="field_required[]" value="{{ $fRequired ? '1' : '0' }}">
                                        <label for="field-required-{{ $index }}">
                                            <input type="checkbox" id="field-required-{{ $index }}" class="field-required-toggle" @checked($fRequired)>
                                            <span>{{ trans('cmdb.field_required') }}</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-sm-4 form-group field-list-source" @if($fType !== 'list') hidden @endif>
                                    <label for="field-list-{{ $index }}">{{ trans('cmdb.list_source') }}</label>
                                    <select id="field-list-{{ $index }}" class="form-control" name="field_list_id[]" @required($fType === 'list')>
                                        <option value="">{{ trans('cmdb.select_list') }}</option>
                                        @foreach($customLists as $customList)
                                            <option value="{{ $customList->id }}" @selected($fList == $customList->id)>{{ $customList->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-1 text-center" style="margin-top: 25px;">
                                    <button type="button" class="btn btn-danger btn-sm remove-field-btn" style="{{ $loop->first && count($fields) == 1 ? 'display:none;' : '' }}" title="{{ trans('cmdb.remove_field') }}" aria-label="{{ trans('cmdb.remove_field') }} {{ $index + 1 }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" id="add-field-btn" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> {{ trans('cmdb.add_field') }}</button>

                </div>

                <div class="box-footer text-right">
                    <a href="{{ route('cmdb.types.index') }}" class="btn btn-default">{{ trans('general.cancel') }}</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> {{ trans('general.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-cmdb.workspace>
@endsection

@section('moar_scripts')
<script nonce="{{ csrf_token() }}">
    $(document).ready(function() {
        function syncHierarchyChild(parent, clearInvalidSelection) {
            var child = document.querySelector(parent.dataset.childSelect);
            if (!child) {
                return;
            }

            child.disabled = !parent.value;
            Array.from(child.options).forEach(function(option) {
                if (!option.dataset.parentId) {
                    return;
                }
                option.hidden = !parent.value || option.dataset.parentId !== parent.value;
            });

            var selectedOption = child.options[child.selectedIndex];
            if (clearInvalidSelection && selectedOption && selectedOption.dataset.parentId !== parent.value) {
                child.value = '';
            }
        }

        document.querySelectorAll('.cmdb-hierarchy-parent').forEach(function(parent) {
            parent.addEventListener('change', function() {
                syncHierarchyChild(parent, true);
            });
            syncHierarchyChild(parent, false);
        });

        // Toggle removal button visibility logic
        function updateRemoveButtons() {
            var rowCount = $('.field-row').length;
            if (rowCount > 1) {
                $('.remove-field-btn').show();
            } else {
                $('.remove-field-btn').hide();
            }
        }

        var iconDropdown = document.getElementById('cmdb-icon-dropdown');
        if (iconDropdown) {
            var iconTrigger = document.getElementById('cmdb-icon-trigger');
            var iconMenu = document.getElementById('cmdb-icon-options');
            var iconValue = document.getElementById('cmdb-icon-value');
            var selectedIconPreview = document.getElementById('cmdb-icon-selected-preview');
            var selectedIconName = document.getElementById('cmdb-icon-selected-name');

            function closeIconMenu(restoreFocus) {
                iconTrigger.setAttribute('aria-expanded', 'false');
                iconMenu.setAttribute('aria-hidden', 'true');
                iconMenu.classList.remove('is-open');
                if (restoreFocus) {
                    iconTrigger.focus();
                }
            }

            function openIconMenu(focusSelected) {
                iconTrigger.setAttribute('aria-expanded', 'true');
                iconMenu.setAttribute('aria-hidden', 'false');
                iconMenu.classList.add('is-open');
                if (focusSelected) {
                    var selectedOption = iconMenu.querySelector('[aria-selected="true"]');
                    if (selectedOption) {
                        selectedOption.focus();
                    }
                }
            }

            iconTrigger.addEventListener('click', function() {
                if (iconTrigger.getAttribute('aria-expanded') === 'true') {
                    closeIconMenu(false);
                } else {
                    openIconMenu(false);
                }
            });

            iconTrigger.addEventListener('keydown', function(event) {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    openIconMenu(true);
                }
            });

            iconMenu.addEventListener('click', function(event) {
                var option = event.target.closest('.cmdb-icon-option');
                if (!option) {
                    return;
                }

                iconValue.value = option.dataset.icon;
                selectedIconPreview.className = 'cmdb-icon-trigger-preview ' + option.dataset.icon;
                selectedIconName.textContent = option.dataset.label;
                iconMenu.querySelectorAll('.cmdb-icon-option').forEach(function(item) {
                    item.setAttribute('aria-selected', item === option ? 'true' : 'false');
                });
                closeIconMenu(true);
            });

            iconMenu.addEventListener('keydown', function(event) {
                var options = Array.from(iconMenu.querySelectorAll('.cmdb-icon-option'));
                var activeIndex = options.indexOf(document.activeElement);
                var nextIndex = activeIndex;

                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeIconMenu(true);
                } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    nextIndex = (activeIndex + (event.key === 'ArrowDown' ? 1 : options.length - 1)) % options.length;
                    options[nextIndex].focus();
                } else if (event.key === 'Home' || event.key === 'End') {
                    event.preventDefault();
                    options[event.key === 'Home' ? 0 : options.length - 1].focus();
                }
            });

            document.addEventListener('click', function(event) {
                if (!iconDropdown.contains(event.target)) {
                    closeIconMenu(false);
                }
            });
        }

        var nextFieldIndex = $('.field-row').length;
        $('#add-field-btn').click(function() {
            var $firstRow = $('.field-row').first();
            var $clone = $firstRow.clone();
            var newIndex = nextFieldIndex++;

            $clone.find('input[name="field_name[]"]').attr('id', 'field-name-' + newIndex).prev('label').attr('for', 'field-name-' + newIndex);
            $clone.find('select[name="field_type[]"]').attr('id', 'field-type-' + newIndex).prev('label').attr('for', 'field-type-' + newIndex);
            $clone.find('.field-required-toggle').prop('checked', false).attr('id', 'field-required-' + newIndex);
            $clone.find('label[for^="field-required-"]').attr('for', 'field-required-' + newIndex);
            $clone.find('[name="field_required[]"]').val('0');
            $clone.find('.remove-field-btn').attr('aria-label', @json(trans('cmdb.remove_field')) + ' ' + (newIndex + 1));

            $clone.find('input[type="text"]').val('');
            $clone.find('select[name="field_type[]"]').val('text');
            $clone.find('select[name="field_list_id[]"]').val('').attr('id', 'field-list-' + newIndex).prev('label').attr('for', 'field-list-' + newIndex);
            syncListSource($clone[0]);

            $('#dynamic-fields-container').append($clone);
            updateRemoveButtons();
        });

        $(document).on('click', '.remove-field-btn', function() {
            if ($('.field-row').length > 1) {
                $(this).closest('.field-row').remove();
                updateRemoveButtons();
            }
        });

        function syncListSource(row) {
            var isList = row.querySelector('[name="field_type[]"]').value === 'list';
            var source = row.querySelector('.field-list-source');
            source.hidden = !isList;
            source.querySelector('select').required = isList;
            if (!isList) { source.querySelector('select').value = ''; }
        }
        document.getElementById('dynamic-fields-container').addEventListener('change', function(event) {
            if (event.target.name === 'field_type[]') { syncListSource(event.target.closest('.field-row')); }
            if (event.target.classList.contains('field-required-toggle')) {
                event.target.closest('.field-row').querySelector('[name="field_required[]"]').value = event.target.checked ? '1' : '0';
            }
        });
        document.querySelectorAll('.field-row').forEach(syncListSource);
        updateRemoveButtons();
    });
</script>
@endsection
