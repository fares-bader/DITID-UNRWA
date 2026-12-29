@extends('layouts/default')
@section('title', trans('portal.center'))
@section('content')
    @include('account.styles')
    <div class="employee-space">
        <div class="ep-grid">
            <section class="ep-panel">
                <div class="ep-bar">
                    <h2><i class="fas fa-list-check" aria-hidden="true"></i>{{ trans('portal.tasks') }} <span class="ep-pill">{{ collect($tasks)->sum(fn ($group) => $group->total()) }}</span></h2>
                    <a href="{{ route('account.portal') }}">{{ trans('portal.title') }}</a>
                </div>
                @forelse($tasks as $kind => $items)
                    <h3 id="{{ $kind }}">{{ trans('portal.'.$kind) }} <span class="ep-pill">{{ $items->total() }}</span></h3>
                    @include('account.overview')
                @empty
                    <p class="ep-empty"><i class="fas fa-check-circle" aria-hidden="true"></i> {{ trans('portal.clear') }}</p>
                @endforelse
            </section>
            <section class="ep-panel" id="inbox">
                <div class="ep-bar">
                    <h2><i class="far fa-bell" aria-hidden="true"></i>{{ trans('portal.notifications') }}</h2>
                    @if($unread > 0)
                        <form method="POST" action="{{ route('account.notifications.read-all') }}">
                            @csrf
                            <button class="btn btn-sm btn-default" type="submit">{{ trans('portal.read_all') }}</button>
                        </form>
                    @endif
                </div>
                <nav class="ep-actions" style="margin-top:12px" aria-label="{{ trans('portal.notifications') }}">
                    @foreach(['unread','all'] as $mode)
                        <a href="{{ route('account.notifications', ['filter' => $mode]) }}#inbox" class="btn btn-sm {{ $mode === $filter ? 'btn-primary' : 'btn-default' }}" @if($mode === $filter) aria-current="page" @endif>
                            {{ trans('portal.'.$mode) }} @if($mode === 'unread') ({{ $unread }}) @endif
                        </a>
                    @endforeach
                </nav>
                @forelse($notifications as $notice)
                    @php
                        $data = $notice->data;
                        $topic = $notice->type === \App\Notifications\WarehouseTransferRequested::class ? 'transfer' : ($data['topic'] ?? '');
                        $id = (int) ($data['transfer_id'] ?? $data['record_id'] ?? 0);
                        $transfer = $transfers->get($id);
                    @endphp
                    <div class="ep-row {{ $notice->unread() ? 'ep-new' : '' }}">
                        <div>
                            @if($topic === 'transfer' && $transfer)
                                <a href="{{ route('warehouse-transfers.show', $transfer) }}"><strong>{{ trans('portal.transfer_event', ['id' => $id]) }} · {{ trans('general.warehouse_transfer_'.($data['status'] ?? $transfer->status)) }}</strong></a>
                                <small>{{ $transfer->sourceLocation?->name }} / {{ $transfer->destinationLocation?->name }}</small>
                            @elseif($topic === 'cmdb' && $cmdbItems->has($id))
                                <a href="{{ route('cmdb.objects.show', $id) }}"><strong>{{ trans('cmdb.alert_'.$data['event']) }} · {{ $cmdbItems->get($id)->name }}</strong></a>
                                @if($data['event'] === 'service_affected' && $cmdbItems->has($data['subject_id']))
                                    <small>{{ trans('cmdb.source') }} · {{ $cmdbItems->get($data['subject_id'])->name }}</small>
                                @elseif($data['event'] === 'warranty_due' && $alertAssets->has($data['subject_id']))
                                    <small>{{ $alertAssets->get($data['subject_id']) }}</small>
                                @elseif($data['event'] === 'license_due' && $alertLicenses->has($data['subject_id']))
                                    <small>{{ $alertLicenses->get($data['subject_id']) }}</small>
                                @endif
                                @if($data['due'])<small>{{ trans('cmdb.date') }} · <bdi>{{ $data['due'] }}</bdi></small>@endif
                            @elseif($topic === 'equipment')
                                <a href="{{ route('account.portal', ['order' => $id]) }}#my-requests"><strong>{{ trans('portal.request_event', ['id' => $id]) }} · {{ trans('general.unrwa_request_status_'.$data['status']) }}</strong></a>
                            @else
                                <strong>{{ trans('portal.unavailable') }}</strong>
                            @endif
                            <small>{{ Helper::getFormattedDateObject($notice->created_at, 'datetime', false) }}</small>
                        </div>
                        @if($notice->unread())
                            <form method="POST" action="{{ route('account.notifications.read', $notice) }}">
                                @csrf
                                <button class="btn btn-default btn-sm" type="submit">{{ trans('portal.read') }}</button>
                            </form>
                        @else
                            <span class="ep-pill">{{ trans('portal.read_label') }}</span>
                        @endif
                    </div>
                @empty
                    <p class="ep-empty">{{ trans($filter === 'all' ? 'portal.empty' : 'portal.caught_up') }}</p>
                @endforelse
                {{ $notifications->onEachSide(1)->links() }}
            </section>
        </div>
    </div>
@endsection
