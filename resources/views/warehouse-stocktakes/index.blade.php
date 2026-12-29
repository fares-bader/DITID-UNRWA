@extends('layouts/default')
@section('title'){{ trans('stocktakes.title') }} @parent @stop
@section('header_right')
    @can('warehouse_stocktakes.create')
        <x-button.icon icon="create" :label="trans('stocktakes.new')" :href="route('warehouse-stocktakes.create')" class="btn-primary" />
    @endcan
@endsection
@section('content')
<x-container>
    <p class="text-muted">{{ trans('stocktakes.intro') }}</p>
    <x-box header="{{ trans('stocktakes.title') }}">
        <div class="table-responsive"><table class="table table-striped table-hover">
            <thead><tr><th>#</th><th>{{ trans('general.title') }}</th><th>{{ trans('stocktakes.warehouse') }}</th><th>{{ trans('stocktakes.status') }}</th><th>{{ trans('stocktakes.created_by') }}</th><th>{{ trans('stocktakes.created_at') }}</th><th>{{ trans('general.actions') }}</th></tr></thead>
            <tbody>@forelse($stocktakes as $stocktake)
                <tr>
                    <td>{{ $stocktake->id }}</td>
                    <td>{{ $stocktake->title }}</td>
                    <td>{{ $stocktake->warehouse_name }}</td>
                    <td>{{ trans('stocktakes.'.$stocktake->status) }}</td>
                    <td>{{ $stocktake->creator?->display_name ?? trans('general.na') }}</td>
                    <td><bdi>{{ $stocktake->created_at->format('Y-m-d H:i') }}</bdi></td>
                    <td><x-button.icon icon="view" :label="trans('stocktakes.details').' #'.$stocktake->id" :href="route('warehouse-stocktakes.show', $stocktake)" class="btn-default btn-xs" /></td>
                </tr>
            @empty<tr><td colspan="7">{{ trans('general.no_results') }}</td></tr>@endforelse</tbody>
        </table></div>
        {{ $stocktakes->links() }}
    </x-box>
</x-container>
@endsection
