@foreach($items as $item)
    <div class="ep-row">
        @switch($kind)
            @case('acceptance')
                <div>
                    <strong>{{ $item->checkoutable?->present()->name ?? trans('portal.unavailable') }}</strong>
                    <small>{{ $item->checkoutable_item_type }} · {{ trans('general.qty') }} {{ $item->qty ?: 1 }}</small>
                </div>
                @if($item->checkoutable)
                    <a class="btn btn-sm btn-primary" href="{{ route('account.accept.item', $item) }}">{{ trans('general.accept_decline') }}</a>
                @endif
                @break
            @case('return')
                <a href="{{ route('view-assets') }}#assets">
                    <strong><bdi>{{ $item->asset_tag }}</bdi> {{ $item->name }}</strong>
                    <small>{{ $item->expected_checkin_formatted_date }}</small>
                </a>
                @if(\Carbon\Carbon::parse($item->expected_checkin)->isPast())
                    <span class="ep-pill ep-late">{{ trans('portal.overdue') }}</span>
                @else
                    <span class="ep-pill">{{ trans('portal.due') }}</span>
                @endif
                @break
            @case('equipment')
                <a href="{{ route('unrwa.requests.show', $item) }}">
                    <strong>#{{ $item->id }} · {{ $item->user?->display_name }}</strong>
                    <small>{{ $item->category?->name }} × {{ $item->quantity }}</small>
                </a>
                @break
            @case('transfer')
                <a href="{{ route('warehouse-transfers.show', $item) }}">
                    <strong>{{ trans('portal.transfer_event', ['id' => $item->id]) }}</strong>
                    <small>{{ trans('general.warehouse_transfer_source') }} · {{ $item->sourceLocation?->name }} / {{ trans('general.warehouse_transfer_destination') }} · {{ $item->destinationLocation?->name }}</small>
                </a>
                @break
            @case('stocktake')
                <a href="{{ route('warehouse-stocktakes.show', $item) }}">
                    <strong>#{{ $item->id }} · {{ $item->title }}</strong>
                    <small>{{ $item->warehouse?->name ?? $item->warehouse_name }}</small>
                </a>
                @break
        @endswitch
    </div>
@endforeach
{{ $items->onEachSide(1)->links() }}
