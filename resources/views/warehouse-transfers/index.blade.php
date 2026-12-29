@extends('layouts/default')
@section('title'){{ trans('general.warehouse_transfers') }} @parent @stop
@section('header_right')
    @can('warehouse_transfers.create')
        <x-button.icon icon="create" :label="trans('general.warehouse_transfer_new')" :href="route('warehouse-transfers.create')" class="btn-primary" />
    @endcan
@endsection
@section('content')
<x-container>
    @foreach(['incoming' => [$incoming, trans('general.warehouse_transfer_incoming')], 'outgoing' => [$outgoing, trans('general.warehouse_transfer_outgoing')]] as $key => [$transfers, $heading])
        <x-box header="{{ $heading }}">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ trans('general.warehouse_transfer_source') }}</th>
                            <th>{{ trans('general.warehouse_transfer_destination') }}</th>
                            <th>{{ trans('general.warehouse_transfer_sent_by') }}</th>
                            <th>{{ trans('general.warehouse_transfer_approved_by') }}</th>
                            <th>{{ trans('general.status') }}</th>
                            <th>{{ trans('general.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transfers as $transfer)
                            <tr>
                                <td>{{ $transfer->id }}</td>
                                <td>{{ $transfer->sourceLocation?->name ?? trans('general.na') }}</td>
                                <td>{{ $transfer->destinationLocation?->name ?? trans('general.na') }}</td>
                                <td>{{ $transfer->requester?->display_name ?: trim(($transfer->requester?->first_name ?? '').' '.($transfer->requester?->last_name ?? '')) ?: trans('general.na') }}</td>
                                <td>{{ $transfer->approver?->display_name ?: trim(($transfer->approver?->first_name ?? '').' '.($transfer->approver?->last_name ?? '')) ?: trans('general.na') }}</td>
                                <td>{{ trans('general.warehouse_transfer_'.$transfer->status) }}</td>
                                <td class="text-nowrap">
                                    <x-button.icon icon="view" :label="trans('general.warehouse_transfer_details').' #'.$transfer->id" :href="route('warehouse-transfers.show', $transfer)" class="btn-xs btn-default" />
                                    @if($key === 'incoming' && $transfer->status === 'pending')
                                        @can('warehouse_transfers.approve', $transfer)
                                        <form method="POST" action="{{ route('warehouse-transfers.approve', $transfer) }}" style="display:inline">
                                            @csrf
                                            <button class="btn btn-xs btn-success" type="submit">{{ trans('general.warehouse_transfer_approve') }}</button>
                                        </form>
                                        @endcan
                                        @can('warehouse_transfers.reject', $transfer)
                                        <form method="POST" action="{{ route('warehouse-transfers.reject', $transfer) }}" style="display:inline">
                                            @csrf
                                            <button class="btn btn-xs btn-danger" type="submit">{{ trans('general.warehouse_transfer_reject') }}</button>
                                        </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7">{{ trans('general.no_results') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-box>
    @endforeach
</x-container>
@endsection
