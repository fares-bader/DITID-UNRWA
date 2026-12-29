@extends('layouts/default')
@section('title', trans($object->exists ? 'cmdb.edit' : 'general.cmdb_new_object'))

@section('content')
<x-cmdb.workspace :title="trans($object->exists ? 'cmdb.edit' : 'general.cmdb_new_object')" icon="server">
    <div class="cm-editor">
        <div class="box">

            <form action="{{ $object->exists ? route('cmdb.objects.update', $object) : route('cmdb.objects.store') }}" method="POST">
                @csrf
                @if($object->exists) @method('PUT') @endif
                <div class="box-body">
                    <h4 class="text-primary"><i class="fas fa-circle-info"></i> {{ trans('cmdb.identity') }}</h4>
                    @if($source)
                        <input type="hidden" name="asset_id" value="{{ $source->id }}">
                        <x-cmdb.asset :asset="$source" />
                    @endif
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
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="object-name">{{ trans('general.cmdb_report_item_name') }} <span class="text-danger">*</span></label>
                            <input id="object-name" type="text" class="form-control" name="name" maxlength="191" value="{{ old('name', $object->name) }}" required>
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="type_id">{{ trans('general.cmdb_report_type') }} <span class="text-danger">*</span></label>
                            <select class="form-control select2" name="type_id" id="type_id" required>
                                <option value="">{{ trans('cmdb.select_type') }}</option>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}" {{ old('type_id', $object->type_id) == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        @foreach(['operational_status' => array_keys(\App\Models\CmdbObject::STATUS_COLORS), 'criticality' => \App\Models\CmdbObject::CRITICALITIES] as $key => $options)
                            @continue($key === 'operational_status' && !auth()->user()->can('cmdb.status'))
                            <div class="col-sm-4 form-group">
                                <label for="{{ $key }}">{{ trans('cmdb.'.$key) }}</label>
                                <select id="{{ $key }}" name="{{ $key }}" class="form-control">
                                    <option value="">{{ trans('cmdb.unknown') }}</option>
                                    @foreach($options as $value)
                                        <option value="{{ $value }}" @selected(old($key, $object->$key) === $value)>{{ trans('cmdb.'.$value) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                        <div class="col-sm-4 form-group">
                            <label for="responsible_id">{{ trans('cmdb.owner') }}</label>
                            <select id="responsible_id" class="form-control select2" name="responsible_id">
                                <option value="">{{ trans('cmdb.unknown') }}</option>
                                @foreach($people as $person)
                                    <option value="{{ $person->id }}" @selected(old('responsible_id', $object->responsible_id) == $person->id)>{{ $person->display_name }} ({{ $person->username }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <hr>
                            <h4 class="text-primary"><i class="fas fa-location-dot" aria-hidden="true"></i> {{ trans('general.cmdb_associations_title') }}</h4>
                            <p class="text-muted">{{ trans('general.cmdb_associations_help') }}</p>
                        </div>
                        @include('cmdb.partials.hierarchy-fields', [
                            'idPrefix' => 'object',
                            'namePrefix' => '',
                            'selectedLocation' => old('location_id', $object->location_id),
                            'selectedSublocation' => old('sublocation_id', $object->sublocation_id),
                            'selectedDepartment' => old('department_id', $object->department_id),
                            'selectedSubdepartment' => old('subdepartment_id', $object->subdepartment_id),
                        ])
                    </div>

                    <hr>
                    <h4 class="text-primary"><i class="fas fa-list"></i> {{ trans('cmdb.fields') }}</h4>
                    <div id="dynamic-fields-wrapper" role="region" aria-label="{{ trans('general.cmdb_properties') }}" aria-live="polite">
                        <p class="text-muted text-center" id="dynamic-placeholder"><i class="fas fa-magic"></i> {{ trans('cmdb.select_type') }}</p>
                    </div>
                    <hr>

                    <div class="row">
                        <div class="form-group col-sm-6">
                            <label for="maintenance_on">{{ trans('cmdb.maintenance_on') }}</label>
                            <input type="date" class="form-control" id="maintenance_on" name="maintenance_on" value="{{ old('maintenance_on', $object->maintenance_on) }}">
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="maintenance_every">{{ trans('cmdb.maintenance_every') }}</label>
                            <input type="number" min="1" max="3650" class="form-control" id="maintenance_every" name="maintenance_every" value="{{ old('maintenance_every', $object->maintenance_every) }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="object-notes">{{ trans('general.notes') }}</label>
                        <textarea id="object-notes" class="form-control" name="notes" rows="3" maxlength="16000">{{ old('notes', $object->notes) }}</textarea>
                    </div>
                </div>

                <div class="box-footer text-right">
                    <a href="{{ route('cmdb.objects.index') }}" class="btn btn-default">{{ trans('general.cancel') }}</a>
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
        var cmdbTypes = @json($types);
        var customLists = {{ Illuminate\Support\Js::from($customLists) }};
        var previousValues = {{ Illuminate\Support\Js::from(old('dynamic_fields', $object->attributes ?? [])) }};
        var previousHierarchyValues = {
            location_id: @json(old('location_id', $object->location_id)),
            sublocation_id: @json(old('sublocation_id', $object->sublocation_id)),
            department_id: @json(old('department_id', $object->department_id)),
            subdepartment_id: @json(old('subdepartment_id', $object->subdepartment_id))
        };
        var restoringSubmittedValues = @json($object->exists || session()->hasOldInput('type_id'));
        var initialTypeChange = true;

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

        function applyTypeDefaults(selectedType, usePreviousValues) {
            [
                ['location_id', 'sublocation_id', 'default_location_id', 'default_sublocation_id', '#object-location', '#object-sublocation'],
                ['department_id', 'subdepartment_id', 'default_department_id', 'default_subdepartment_id', '#object-department', '#object-subdepartment']
            ].forEach(function(fields) {
                if (@json($source !== null) && fields[0] === 'location_id') {
                    return;
                }
                var parentValue = usePreviousValues && restoringSubmittedValues
                    ? (previousHierarchyValues[fields[0]] || '')
                    : (selectedType[fields[2]] || '');
                var childValue = usePreviousValues && restoringSubmittedValues
                    ? (previousHierarchyValues[fields[1]] || '')
                    : (selectedType[fields[3]] || '');
                var parent = document.querySelector(fields[4]);
                var child = document.querySelector(fields[5]);

                parent.value = parentValue;
                parent.dispatchEvent(new Event('change', { bubbles: true }));
                child.value = childValue;
            });
        }

        $('#type_id').on('change', function() {
            var selectedId = $(this).val();
            var $wrapper = $('#dynamic-fields-wrapper');
            var $placeholder = $('<p class="text-muted text-center">').text(@json(trans('cmdb.select_type')));

            $wrapper.empty();

            if(!selectedId) {
                $wrapper.append($placeholder);
                return;
            }

            var selectedType = cmdbTypes.find(t => t.id == selectedId);
            if (selectedType) {
                applyTypeDefaults(selectedType, initialTypeChange);
            }
            initialTypeChange = false;

            if(selectedType && selectedType.schema_definition && selectedType.schema_definition.length > 0) {
                var $row = $('<div class="row">');

                selectedType.schema_definition.forEach(function(field, index) {
                    var id = 'dynamic-field-' + index;
                    var inputName = 'dynamic_fields[' + field.name + ']';
                    var $group = $('<div class="col-md-6 form-group">');
                    var $label = $('<label class="text-primary">').attr('for', id).text(field.name);
                    var required = field.required === true;
                    if (required) {
                        $label.append(' ', $('<span class="text-danger" aria-hidden="true">').text('*'),
                            $('<span class="sr-only">').text(' ' + @json(trans('cmdb.field_required'))));
                    }
                    var $input;

                    if (field.type === 'textarea') {
                        $input = $('<textarea>', { class: 'form-control', name: inputName, rows: 2, id: id });
                    } else if (field.type === 'checkbox') {
                        var checked = [true, 1, '1'].includes(previousValues[field.name]);
                        var $hidden = $('<input>', { type: 'hidden', name: inputName, value: '0' });
                        $input = $('<input>', { type: 'checkbox', name: inputName, value: '1', id: id }).prop('checked', checked);
                        $input.attr('aria-required', required ? 'true' : 'false');
                        if (required) {
                            $input.attr('aria-describedby', id + '-help');
                        }
                        var $state = $('<span>').text(checked ? @json(trans('cmdb.boolean_true')) : @json(trans('cmdb.boolean_false')));
                        $input.on('change', function() {
                            $state.text(this.checked ? @json(trans('cmdb.boolean_true')) : @json(trans('cmdb.boolean_false')));
                        });
                        $group.append($label, $hidden, $('<div class="cm-boolean">').append($('<label>').append($input, ' ', $state)));
                        if (required) {
                            $group.append($('<p class="help-block">', { id: id + '-help' }).text(@json(trans('cmdb.required_boolean_help'))));
                        }
                        $row.append($group);
                        return;
                    } else if (field.type === 'list') {
                        var source = customLists[field.list_id];
                        var choices = source ? source.values.slice() : [];
                        var saved = previousValues[field.name];
                        if (typeof saved === 'string' && saved !== '' && !choices.includes(saved)) { choices.push(saved); }
                        $input = $('<select>', { class: 'form-control', name: inputName, id: id });
                        $input.append($('<option>', { value: '', text: @json(trans('cmdb.select_list_value')) }));
                        choices.forEach(function(value) { $input.append($('<option>', { value: value, text: value })); });
                    } else {
                        var inputType = ['text', 'number', 'date', 'url'].includes(field.type) ? field.type : 'text';
                        $input = $('<input>', { type: inputType, class: 'form-control', name: inputName, id: id });
                    }

                    $input.prop('required', required).attr('aria-required', required ? 'true' : 'false');
                    $input.val(previousValues[field.name] ?? '');
                    $group.append($label, $input);
                    $row.append($group);
                });

                $wrapper.append($row);
            } else {
                $wrapper.append($('<p class="text-warning text-center">').text(@json(trans('general.cmdb_no_values'))));
            }
        });

        if ($('#type_id').val()) {
            $('#type_id').trigger('change');
        }
    });
</script>
@endsection
