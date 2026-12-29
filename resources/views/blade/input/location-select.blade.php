@use('App\Models\Location', 'Location')
@use('Illuminate\Support\Arr', 'Arr')

@props([
    'label',
    'name',
    'selected',
    'required' => false,
    'multiple' => false,
    'helpText' => null,
    'hideNewButton' => false,
    'companyId' => null,
])

@php
    $id = $name . '_location_select';

    // User provided id, overwrite the default
    if ($attributes->has('id')) {
        $id = $attributes->get('id');
    }
@endphp

<div
    @class([
       'form-group',
       'has-error' => $errors->has($name),
    ])
>

    <label for="{{ $id }}" class="col-md-3 control-label">{{ $label }}</label>
    <div class="col-md-7">
        <select
            class="js-data-ajax"
            data-endpoint="locations"
            data-placeholder="{{ trans('general.select_location') }}"
            name="{{ $name }}"
            style="width: 100%"
            id="{{ $id }}"
            aria-label="{{ $name }}"
            @if ($errors->has($name) || $helpText)
                aria-describedby="{{ collect([$errors->has($name) ? $name.'-error' : null, $helpText ? $name.'-help' : null])->filter()->implode(' ') }}"
                @if ($errors->has($name)) aria-invalid="true" @endif
            @endif
            @required($required)
            @if ($multiple)
                multiple
            @endif
            @if ($companyId)
                data-company-id="{{ $companyId }}"
            @endif
        >
            <option value=""></option>
            @if ($selected)
                @foreach(Arr::wrap($selected) as $value)
                    <option value="{{ $value }}" selected="selected" role="option" aria-selected="true"  role="option">
                        {{ Location::find($value)?->name }}
                    </option>
                @endforeach
            @endif
        </select>
    </div>

    <div class="col-md-1 col-sm-1 text-left">
        @unless($hideNewButton)
            @can('create', Location::class)
                <x-button.icon icon="plus" class="btn-sm btn-theme" :href="route('modal.show', 'location')"
                    :label="trans('button.var.create', ['item_type' => trans('general.location')])"
                    data-toggle="modal" data-target="#createModal" data-select="{{ $name }}_location_select" />
            @endcan
        @endunless
    </div>

    <div class="col-md-8 col-md-offset-3"><x-form.error :name="$name" /></div>

    @if ($helpText)
        <div class="col-md-7 col-sm-11 col-md-offset-3">
            <p id="{{ $name }}-help" class="help-block">{{ $helpText }}</p>
        </div>
    @endif

</div>
