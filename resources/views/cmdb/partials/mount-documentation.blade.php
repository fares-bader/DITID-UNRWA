@foreach(['custom_name'=>150, 'manifest'=>5000, 'notes'=>3000] as $field=>$limit)
    <div class="form-group" style="width:100%;margin-top:10px">
        <label for="{{ $prefix }}-{{ $field }}">{{ trans('cmdb.'.$field) }}</label>
        @if($field === 'custom_name')
            <input id="{{ $prefix }}-{{ $field }}" class="form-control" name="{{ $field }}" maxlength="{{ $limit }}" value="{{ $entry?->$field }}">
        @else
            <textarea id="{{ $prefix }}-{{ $field }}" class="form-control" name="{{ $field }}" maxlength="{{ $limit }}" rows="3">{{ $entry?->$field }}</textarea>
        @endif
    </div>
@endforeach

