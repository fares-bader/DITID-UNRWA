@extends('layouts/default')
@section('title', trans('cmdb.types'))
@section('content')
<style>
.cm-panel + .cm-panel {margin-top:16px}
.ci-rule {display:flex;gap:12px;align-items:end;flex-wrap:wrap;padding:14px 0;border-top:1px solid var(--line)}
.ci-rule label {flex:1 1 125px;margin:0;font-size:13px}
.ci-rule label input,.ci-rule label select{margin-top:5px}
.ci-rule .ci-swatch{flex:0 1 92px}
.ci-rule .ci-preview {width:90px;text-align:center;padding:8px 0}
</style>
<x-cmdb.workspace :title="trans('cmdb.types')" icon="diagram-project" :subtitle="trans('cmdb.impact_help')">
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <section class="cm-panel">
        <h3>{{ trans('cmdb.new_type') }}</h3>
    @foreach($types->prepend(null) as $type)
        @php
            $key = $type?->id ?? 0;
            $restore = (string)old('row') === (string)$key;
            $value = fn (string $field, string $default = '') => $restore ? old($field) : ($type?->$field ?? $default);
        @endphp
        @if($loop->iteration == 2)
            </section>
            <section class="cm-panel">
            <h3>{{ trans('cmdb.types') }}</h3>
        @endif
        <form class="ci-rule" action="{{ $type ? route('cmdb.relationships.update', $key) : route('cmdb.relationships.store') }}" method="post">
            @csrf
            @if($type) @method('PUT') @endif
            <input type="hidden" name="row" value="{{ $key }}">
            <div class="ci-preview"><div class="ci-sample"></div>@if($type)<small>{{ $counts[$key] ?? 0 }} {{ trans('cmdb.links') }}</small>@endif</div>
            <label>{{ trans('general.name') }}<input class="form-control" dir="auto" name="name" maxlength="191" value="{{ $value('name') }}" required></label>
            <label class="ci-swatch">{{ trans('cmdb.color') }}<input class="form-control" type="color" name="color" value="{{ $value('color', '#317db0') }}" required></label>
            @foreach(['line_style' => ['solid','dashed','dotted'], 'direction' => ['forward','both','none']] as $field => $options)
                <label>{{ trans('cmdb.'.$field) }}<select name="{{ $field }}" class="form-control">
                    @foreach($options as $option)<option value="{{ $option }}" @selected($value($field) === $option)>{{ trans('cmdb.'.$option) }}</option>@endforeach
                </select></label>
            @endforeach
            <label>{{ trans('cmdb.propagation') }}
                <select name="impact" class="form-control">
                    @foreach(['ignore', 'forward', 'reverse', 'both'] as $mode)
                        <option value="{{ $mode }}" @selected($value('impact', 'ignore') === $mode)>{{ trans('cmdb.flow_'.$mode) }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-primary"><i class="fas fa-{{ $type ? 'save' : 'plus' }}"></i> {{ trans('general.save') }}</button>
            @if($type)
                <button aria-label="{{ trans('general.delete') }}" form="delete-{{ $key }}" class="btn btn-default text-danger" @disabled(!empty($counts[$key])) title="{{ trans(!empty($counts[$key]) ? 'cmdb.in_use' : 'general.delete') }}"><i class="fas fa-trash"></i></button>
            @endif
        </form>
        @if($type)
            <form id="delete-{{ $key }}" class="ci-delete" method="post" action="{{ route('cmdb.relationships.destroy', $key) }}">@csrf @method('DELETE')</form>
        @endif
    @endforeach
    </section>
</x-cmdb.workspace>
<script nonce="{{ csrf_token() }}">
document.querySelectorAll('.ci-delete').forEach(form => form.onsubmit = () => confirm(@json(trans('cmdb.confirm_delete'))));
document.querySelectorAll('.ci-rule').forEach(form => {
    const preview = form.querySelector('.ci-sample');
    const update = () => {
        const fields = form.elements;
        preview.style.borderBottom = '3px ' + fields.line_style.value + ' ' + fields.color.value;
        preview.style.color = fields.color.value;
        preview.textContent = {forward:'⟶',both:'⟷',none:''}[fields.direction.value];
    };
    form.addEventListener('input', update);
    update();
});
</script>
@endsection
