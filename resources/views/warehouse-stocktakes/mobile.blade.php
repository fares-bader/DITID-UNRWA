<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ Helper::determineLanguageDirection() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#112f46">
    <title>{{ trans('field.title') }}</title>
    {{-- Keep the offline document self-contained. Load all account and stock data separately. --}}
    <style>{!! file_get_contents(resource_path('assets/css/stocktake-mobile.css')) !!}</style>
</head>
<body data-manifest="{{ route('warehouse-stocktakes.manifest', $stocktake, false) }}"
      data-sync="{{ route('warehouse-stocktakes.sync', $stocktake, false) }}"
      data-worker="{{ url('stocktake-worker.js') }}" data-id="{{ $stocktake->id }}">
<header>
    <nav>
        <a href="{{ route('warehouse-stocktakes.show', $stocktake) }}"><span class="arrow" aria-hidden="true">‹</span> {{ trans('field.back') }}</a>
        <span id="connection" role="status"></span>
    </nav>
    <section>
        <div><h1>{{ trans('field.title') }} <bdi>#{{ $stocktake->id }}</bdi></h1>
            <strong id="warehouse"></strong><div id="session-name"></div></div>
        <button type="button" id="sync" disabled>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10a8 8 0 0 0-14-3L4 10m0-6v6h6m-6 4a8 8 0 0 0 14 3l2-3m0 6v-6h-6"/></svg>
            <span>{{ trans('field.sync') }}</span>
        </button>
    </section>
</header>
<main>
    <p id="message" role="status">{{ trans('field.loading') }}</p>
    <button id="reload" hidden>{{ trans('field.resync') }}</button>
    <div id="workspace" hidden>
        <div class="panel">
            <div id="progress-text"><label for="progress" title="{{ trans('field.complete') }}">{{ trans('field.progress') }} <bdi id="totals"></bdi></label><strong id="percent"></strong></div>
            <progress id="progress" max="1" value="0"></progress>
            <div class="status-line"><small id="offline-ready"></small><small id="last"></small></div>
            <button id="scan" type="button" class="primary">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8V3h5m8 0h5v5m0 8v5h-5m-8 0H3v-5M7 8v8m3-8v8m4-8v8m3-8v8"/></svg>
                {{ trans('field.scan') }}
            </button>
            <small id="camera-info" hidden>{{ trans('field.unsupported') }}</small>
            <form id="search" role="search">
                <input id="term" type="search" enterkeyhint="search" autocomplete="off" aria-label="{{ trans('field.find') }}" placeholder="{{ trans('field.find') }}">
                <button type="submit" aria-label="{{ trans('field.lookup') }}" title="{{ trans('field.lookup') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="M15 15l6 6"/></svg></button>
            </form>
        </div>
        <p id="closed" hidden>{{ trans('field.locked') }}</p>
        <div id="filters">
            @foreach(['all'=>'stocktakes.all', 'uncounted'=>'stocktakes.uncounted', 'queued'=>'field.queued', 'review'=>'field.review'] as $filter => $key)
                <button type="button" data-filter="{{ $filter }}">{{ trans($key) }} <b></b></button>
            @endforeach
        </div>
        <p id="tip">{{ trans('field.pending_help') }}</p>
        <div id="items"></div>
        <button type="button" id="more" hidden>{{ trans('field.more') }}</button>
        <footer>
            <p>{{ trans('field.device') }}</p>
            <button type="button" id="clear">{{ trans('field.clear') }}</button>
        </footer>
    </div>
</main>
<dialog id="camera" aria-labelledby="scan-title">
    <h2 id="scan-title">{{ trans('field.scan') }}</h2>
    <p>{{ trans('field.scan_hint') }}</p>
    <div class="lens"><video playsinline muted></video></div>
    <button type="button" id="stop">{{ trans('field.stop') }}</button>
</dialog>
<dialog id="editor" aria-labelledby="item-name">
    <form id="count">
        <div class="heading"><span>{{ trans('field.edit') }}</span><button id="close" type="button" aria-label="{{ trans('field.close') }}">×</button></div>
        <h2 id="item-name"></h2><p id="item-tag"></p>
        <div id="conflict" hidden>
            <strong>{{ trans('field.different') }}</strong>
            <p>{{ trans('field.server') }} <bdi id="theirs"></bdi></p>
            <p>{{ trans('field.mine') }} <bdi id="mine"></bdi></p>
        </div>
        <p id="alert" role="alert" hidden></p>
        <label for="qty">{{ trans('stocktakes.counted') }}</label>
        <div class="stepper" dir="ltr">
            <button type="button" id="minus">−</button>
            <input id="qty" type="number" inputmode="numeric" step="1" min="0" placeholder="{{ trans('stocktakes.not_set') }}" required>
            <button type="button" id="plus">+</button>
        </div>
        <label for="note">{{ trans('stocktakes.note') }}</label>
        <textarea id="note" rows="2" maxlength="1000"></textarea>
        <label class="attachment" id="attachment">{{ trans('field.attach') }}<input id="photo" type="file" accept="image/*" capture="environment"></label>
        <div id="preview" hidden><img alt="{{ trans('field.photo') }}"><button type="button" id="remove">{{ trans('field.remove') }}</button></div>
        <button type="submit" class="primary" id="save">{{ trans('field.save') }}</button>
        <button type="button" id="discard" hidden>{{ trans('field.use_remote') }}</button>
    </form>
</dialog>
<script id="labels" type="application/json">@json(trans('field') + trans('stocktakes'))</script>
<script>{!! file_get_contents(public_path('js/dist/zxing.min.js')) !!}</script>
<script>{!! file_get_contents(resource_path('assets/js/stocktake-mobile.js')) !!}</script>
</body>
</html>
