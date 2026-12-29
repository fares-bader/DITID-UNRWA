@extends('layouts/default')
@section('title'){{ trans('stocktakes.new') }} @parent @stop
@section('header_right')
    <x-button.icon icon="back" :label="trans('general.back')" :href="route('warehouse-stocktakes.index')" class="btn-default" />
@endsection
@section('content')
<x-container>
        <x-box header="{{ trans('stocktakes.new') }}">
            <p class="text-muted">{{ trans('stocktakes.scope_help') }}</p>
            <div class="alert alert-info">{{ trans('stocktakes.snapshot_help') }}</div>
            <form method="POST" action="{{ route('warehouse-stocktakes.store') }}">
                @csrf
                <div class="form-group"><label for="location_id">{{ trans('stocktakes.warehouse') }}</label><select class="form-control select2" id="location_id" name="location_id" required><option value="">{{ trans('general.select') }}</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((string) old('location_id') === (string) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select>@error('location_id')<span class="text-danger">{{ $message }}</span>@enderror</div>
                <div class="form-group"><label for="title">{{ trans('general.title') }}</label><input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="191" required>@error('title')<span class="text-danger">{{ $message }}</span>@enderror</div>
                <div class="form-group"><label for="note">{{ trans('stocktakes.note') }}</label><textarea class="form-control" id="note" name="note" rows="3" maxlength="2000">{{ old('note') }}</textarea>@error('note')<span class="text-danger">{{ $message }}</span>@enderror</div>
                <button class="btn btn-primary" type="submit"><i class="fas fa-clipboard-check" aria-hidden="true"></i> {{ trans('stocktakes.create') }}</button>
            </form>
        </x-box>
</x-container>
@endsection
