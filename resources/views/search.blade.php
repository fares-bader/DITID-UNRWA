@extends('layouts/default')

@section('title', trans('general.global_search'))

@section('content')
    <form action="{{ route('global.search') }}" method="get" class="workflow-filters">
        <div class="form-group">
            <label for="search-term">{{ trans('general.search') }}</label>
            <input type="search" class="form-control" id="search-term" name="q" required maxlength="191" value="{{ $term }}">
        </div>
        <div class="form-group">
            <label for="search-type">{{ trans('general.search_scope') }}</label>
            <select class="form-control" id="search-type" name="type">
                <option value="">{{ trans('general.all') }}</option>
                @foreach(array_keys($sources) as $key)
                    <option value="{{ $key }}" @selected($key === $type)>{{ trans('general.'.$key) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><x-icon type="search" /> {{ trans('general.search') }}</button>
    </form>
    <h2 class="h4" style="overflow-wrap:anywhere">{{ trans('general.search_results_for', ['term' => $term]) }}</h2>
    @include('partials.search-results')
@endsection
