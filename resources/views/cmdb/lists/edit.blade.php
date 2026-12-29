@extends('layouts/default')
@section('title', trans($list->exists ? 'cmdb.list_edit' : 'cmdb.list_create'))
@section('content')
<x-cmdb.workspace :title="trans($list->exists ? 'cmdb.list_edit' : 'cmdb.list_create')" icon="list-ul" :subtitle="trans('cmdb.custom_lists_help')">
    <div class="cm-editor"><div class="box">
        <form method="post" action="{{ $list->exists ? route('cmdb.lists.update', $list) : route('cmdb.lists.store') }}">
            @csrf
            @if($list->exists) @method('PUT') @endif
            <div class="box-body">
                @if($errors->any())
                    <div class="alert alert-danger" role="alert"><p>{{ trans('cmdb.errors') }}</p><ul>
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul></div>
                @endif
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="list-name">{{ trans('general.name') }}</label>
                        <input class="form-control" id="list-name" name="name" value="{{ old('name', $list->name) }}" maxlength="191" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="list-description">{{ trans('cmdb.description') }}</label>
                        <textarea class="form-control" id="list-description" name="description" maxlength="3000" rows="2">{{ old('description', $list->description) }}</textarea>
                    </div>
                </div>
                <div class="form-group">
                    <label for="list-entries">{{ trans('cmdb.list_values') }}</label>
                    <textarea class="form-control" id="list-entries" name="entries" rows="10" maxlength="100000" required aria-describedby="list-values-help">{{ old('entries', implode("\n", $list->values ?? [])) }}</textarea>
                    <p class="help-block" id="list-values-help">{{ trans('cmdb.list_values_help') }}</p>
                    @if($list->exists)<p class="text-muted">{{ trans('cmdb.list_existing_values') }}</p>@endif
                </div>
            </div>
            <div class="box-footer text-right">
                <a class="btn btn-default" href="{{ route('cmdb.lists.index') }}">{{ trans('general.cancel') }}</a>
                <button class="btn btn-primary" type="submit"><i class="fas fa-save" aria-hidden="true"></i> {{ trans('general.save') }}</button>
            </div>
        </form>
    </div></div>
</x-cmdb.workspace>
@endsection
