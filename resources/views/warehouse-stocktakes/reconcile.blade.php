@extends('layouts/default')
@section('title'){{ trans('stocktakes.reconcile') }} #{{ $stocktake->id }} @parent @stop
@section('header_right')
    <x-button.icon icon="back" :label="trans('general.back')" :href="route('warehouse-stocktakes.show', $stocktake)" class="btn-default" />
@endsection
@section('content')
@php($event = $plan['event'])
<x-container class="col-md-12">
    <x-box header="{{ trans('stocktakes.reconcile') }}">
        <h3>{{ $stocktake->title }} <small>#{{ $stocktake->id }} · {{ $stocktake->warehouse_name }}</small></h3>
        @if($event)
            <div class="alert alert-success">
                <strong>{{ trans('stocktakes.event_reconciled') }} #{{ $event->id }}</strong> · {{ $event->actor?->display_name }} · <bdi>{{ $event->created_at }}</bdi>
                <div>{{ $event->note }}</div>
            </div>
        @else
            <p>{{ trans('stocktakes.preview_help') }}</p>
        @endif
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead><tr>
                    @foreach(['type', 'name', 'expected', 'counted', 'difference', 'status'] as $column)
                        <th>{{ trans('stocktakes.'.$column) }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                @forelse($plan['rows'] as $row)
                    @php($line = $row['line'])
                    @php($eligible = $row['decision'] === 'eligible')
                    <tr>
                        <td>{{ trans('stocktakes.'.$line->item_type) }}</td>
                        <td><strong>{{ $line->name }}</strong> <bdi>{{ $line->asset_tag }} {{ $line->serial }}</bdi>
                            @if($line->item_id)<small>#{{ $line->item_id }}</small>@endif
                            @if($line->note)<div class="text-muted">{{ $line->note }}</div>@endif
                        </td>
                        <td>{{ $line->expected_quantity }}</td><td>{{ $line->counted_quantity }}</td>
                        <td><bdi class="{{ $row['delta'] < 0 ? 'text-danger' : 'text-success' }}">{{ sprintf('%+d', $row['delta']) }}</bdi></td>
                        <td class="{{ $eligible ? 'text-success' : 'text-warning' }}">
                            {{ trans('stocktakes.decision_'.($event && $eligible ? 'applied' : $row['decision'])) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">{{ trans('stocktakes.no_differences') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(!$event && $plan['eligible'])
            <form method="POST" action="{{ route('warehouse-stocktakes.reconcile', $stocktake) }}">
                @csrf
                <input type="hidden" name="preview" value="{{ $plan['preview'] }}">
                <div class="form-group">
                    <label for="reason">{{ trans('stocktakes.reason') }}</label>
                    <textarea class="form-control" id="reason" name="reason" rows="2" maxlength="500" required>{{ old('reason') }}</textarea>
                </div>
                <div class="checkbox"><label><input type="checkbox" name="confirm" value="1" required> {{ trans('stocktakes.confirm_reconcile', ['count' => $plan['eligible']]) }}</label></div>
                <button type="submit" class="btn btn-primary">{{ trans('stocktakes.apply') }}</button>
            </form>
        @endif
    </x-box>
</x-container>
@endsection
