@extends('layouts/default')
@section('title', trans('portal.title'))
@section('content')
    @include('account.styles')
    <div class="employee-space">
        <header class="ep-panel ep-bar ep-identity">
            <div class="ep-person">
                <img src="{{ $user->present()->gravatar() }}" alt="" width="48" height="48">
                <div>
                    <h2>{{ trans('general.hello_name', ['name' => $user->display_name]) }}</h2>
                    <small>{{ collect([$user->jobtitle, $user->department?->name, $user->userloc?->name])->filter()->join(' · ') }}</small>
                </div>
            </div>
            <div class="ep-actions">
                @can('unrwa_requests.submit')
                    <a class="btn btn-primary btn-sm" href="{{ route('unrwa.requests.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ trans('general.unrwa_request_page_title') }}</a>
                @endcan
                <a class="btn btn-default btn-sm" href="{{ route('account.notifications') }}"><i class="far fa-bell" aria-hidden="true"></i>{{ trans('portal.center') }} @if($unread)<span class="badge">{{ $unread }}</span>@endif</a>
            </div>
        </header>
        <div class="ep-bar">
            <h2>{{ trans('portal.mine') }}</h2>
            <div class="ep-actions">
                <a class="btn btn-default btn-sm" href="{{ route('view-assets') }}"><i class="fas fa-list" aria-hidden="true"></i>{{ trans('general.viewall') }}</a>
                <a class="btn btn-primary btn-sm" href="{{ route('profile.print') }}" target="_blank" rel="noopener"><i class="fas fa-print" aria-hidden="true"></i>{{ trans('portal.preview') }}</a>
            </div>
        </div>
        <nav class="ep-metrics" aria-label="{{ trans('portal.mine') }}">
            @foreach(['assets' => 'laptop', 'accessories' => 'headphones', 'consumables' => 'box-open', 'licenses' => 'key'] as $type => $icon)
                <a class="ep-metric" href="{{ route('view-assets', ['type' => $type]) }}">
                    <i class="fas fa-{{ $icon }} ep-icon" aria-hidden="true"></i>
                    <span><strong>{{ number_format($counts[$type]) }}</strong>{{ trans('general.'.$type) }}</span>
                </a>
            @endforeach
        </nav>
        <div class="ep-grid">
            <div class="ep-column">
                <section class="ep-panel" id="acceptances">
                    <div class="ep-bar">
                        <h2><i class="fas fa-signature" aria-hidden="true"></i>{{ trans('portal.acceptance') }} <span class="ep-pill">{{ $acceptances->total() }}</span></h2>
                        <a href="{{ route('account.accept') }}">{{ trans('general.viewall') }}</a>
                    </div>
                    @if(!$acceptances->total())<p class="ep-empty">{{ trans('portal.no_acceptance') }}</p>@endif
                    @include('account.overview', ['kind' => 'acceptance', 'items' => $acceptances])
                </section>
                <section class="ep-panel" id="returns">
                    <div class="ep-bar"><h2><i class="far fa-clock" aria-hidden="true"></i>{{ trans('portal.return') }} <span class="ep-pill">{{ $returns->total() }}</span></h2></div>
                    @if(!$returns->total())<p class="ep-empty">{{ trans('portal.no_return') }}</p>@endif
                    @include('account.overview', ['kind' => 'return', 'items' => $returns])
                </section>
            </div>
            <div class="ep-column">
                <section class="ep-panel" id="my-requests">
                    <div class="ep-bar"><h2><i class="fas fa-clipboard-list" aria-hidden="true"></i>{{ trans('portal.requests') }} <span class="ep-pill">{{ $requests->total() }}</span></h2></div>
                    @if($orderId)<a href="{{ route('account.portal') }}#my-requests">{{ trans('general.viewall') }}</a>@endif
                    @forelse($requests as $order)
                        @php
                            $delivered = $order->status === 'Fulfilled' ? $order->quantity : min($order->quantity, $order->fulfilled_assets_count);
                            $status = $order->status === 'Pending' && $delivered ? 'in_progress' : strtolower($order->status);
                        @endphp
                        <div class="ep-row">
                            <div>
                                <strong>#{{ $order->id }} · {{ $order->assetModel?->name ?? $order->category?->name ?? trans('general.deleted') }}</strong>
                                <small>{{ Helper::getFormattedDateObject($order->created_at, 'date', false) }} · {{ trans('portal.progress', ['delivered' => $delivered, 'total' => $order->quantity]) }}</small>
                                @if($order->parent_request_id)<small>{{ trans('general.unrwa_request_follow_up_of', ['id' => $order->parent_request_id]) }}</small>@endif
                            </div>
                            <span class="ep-pill {{ $status === 'fulfilled' ? 'ep-done' : '' }}">{{ trans('general.unrwa_request_status_'.$status) }}</span>
                        </div>
                    @empty
                        <p class="ep-empty">{{ trans('general.unrwa_request_history_empty_title') }}</p>
                    @endforelse
                    {{ $requests->onEachSide(1)->links() }}
                </section>
                <section class="ep-panel">
                    <h2>{{ trans('portal.services') }}</h2>
                    <div class="ep-actions ep-row">
                        <a class="btn btn-default btn-sm" href="{{ route('view-assets') }}#eulas">{{ trans('general.eula_long') }}</a>
                        @can('viewRequestable', \App\Models\Asset::class)
                            <a class="btn btn-default btn-sm" href="{{ route('requestable-assets') }}">{{ trans('portal.catalog') }}</a>
                            <a class="btn btn-default btn-sm" href="{{ route('account.requested') }}">{{ trans('portal.catalog_requests') }}</a>
                        @endcan
                        @can('self.profile')
                            <a class="btn btn-default btn-sm" href="{{ route('profile') }}">{{ trans('general.editprofile') }}</a>
                        @endcan
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
