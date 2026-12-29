<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ Helper::determineLanguageDirection() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $user->display_name }} · {{ now()->toDateString() }}</title>
    <style>
        * { box-sizing:border-box; }
        body { margin:0; font:12px/1.45 Arial, sans-serif; background:#edf1f5; color:#182836; overflow-wrap:anywhere; }
        nav, main { margin:16px auto; width:min(100%, 210mm); }
        nav, header, .summary, .sign { display:flex; align-items:center; justify-content:space-between; gap:10px; }
        nav { flex-wrap:wrap; padding:0 12px; font-size:14px; }
        nav a { color:#185379; }
        nav button { font:inherit; border:0; padding:10px 18px; border-radius:6px; background:#15557f; color:white; cursor:pointer; }
        nav p { width:100%; color:#80350e; margin:0; }
        main { background:white; padding:12mm 14mm; box-shadow:0 3px 16px #112b4220; }
        header { border-bottom:2px solid #273f53; padding-bottom:12px; text-align:center; }
        header > div { width:25%; text-align:start; }
        header > div:last-child { text-align:end; }
        header strong { font-size:17px; letter-spacing:1px; }
        header img { display:block; max-height:40px; max-width:100%; margin-bottom:3px; }
        h1 { font-size:18px; margin:0; text-transform:uppercase; }
        small { color:#485c69; font-size:11px; display:block; }
        dl { display:grid; grid-template-columns:auto 1fr auto 1fr; margin:14px 0 0; border:1px solid #aebbc5; border-radius:4px; overflow:hidden; }
        dt, dd { padding:6px; margin:0; border-bottom:1px solid #d2dae1; }
        dt { background:#f0f3f6; font-size:11px; align-content:center; }
        dd { font-weight:bold; }
        .summary { padding:8px 2px; border-bottom:1px solid #aebbc5; font-weight:bold; }
        table { width:100%; border-collapse:collapse; table-layout:fixed; font-size:11px; margin-top:14px; }
        th, td { border:1px solid #8d9ba7; padding:5px; text-align:center; }
        th { background:#edf1f4; }
        .start { text-align:start; }
        .group { text-align:start; font-size:12px; background:#fff; border-top:2px solid #455a6c; }
        footer { margin-top:22px; border:1px solid #899aa6; border-radius:4px; }
        .sign { padding:10px; min-height:54px; }
        .sign + .sign { border-top:1px solid #b4c0c9; }
        .sign div { flex:1; }
        .sign span { width:27%; padding-bottom:14px; border-bottom:1px solid #899aa6; }
        @media screen and (max-width:650px) {
            main { padding:12px; }
            header { flex-wrap:wrap; }
            header > div { width:auto; }
            h1 { font-size:16px; }
            dl { grid-template-columns:auto 1fr; }
            table, table small { font-size:10px; }
            td,th { padding:3px; }
        }
        @page { size:A4 portrait; margin:12mm 14mm 15mm; @bottom-center { content:counter(page) ' / ' counter(pages); font:10px Arial; } }
        @media print {
            body,main { margin:0; width:100%; background:white; padding:0; box-shadow:none; color:#111; print-color-adjust:exact; -webkit-print-color-adjust:exact; }
            nav, .screen-only { display:none; }
            tr,footer,header,dl { break-inside:avoid; }
            thead { display:table-header-group; break-after:avoid; }
        }
    </style>
</head>
<body>
    <nav>
        <a href="{{ route('view-assets') }}{{ $returnFragment ?? '' }}">{{ trans('portal.mine') }}</a>
        @if($rows->isNotEmpty())<button type="button" id="print">{{ trans('portal.print') }}</button>@endif
        @if($stale ?? false)<p role="alert">{{ trans('portal.stale') }}</p>@endif
    </nav>
    <main>
        <header>
            <div>
                @if($snipeSettings->logo_print_assets && $snipeSettings->acceptance_pdf_logo)
                    <img src="{{ Storage::disk('public')->url($snipeSettings->acceptance_pdf_logo) }}" alt="">
                @endif
                <strong dir="ltr">U.N.R.W.A.</strong>
            </div>
            <h1>{{ $title }}</h1>
            <div><small>{{ trans('general.date') }}</small><bdi>{{ Helper::getFormattedDateObject(now(), 'datetime', false) }}</bdi></div>
        </header>
        <dl>
            <dt>{{ trans('portal.employee') }}</dt><dd><bdi>{{ $user->display_name }}</bdi></dd>
            <dt>{{ trans('admin/users/table.employee_num') }}</dt><dd><bdi>{{ $user->employee_num ?: '—' }}</bdi></dd>
            <dt>{{ trans('portal.department') }}</dt><dd>{{ $user->department?->name ?: '—' }}</dd>
            <dt>{{ trans('general.location') }}</dt><dd>{{ $user->userloc?->name ?: '—' }}</dd>
        </dl>
        @yield('document')
    </main>
    <script nonce="{{ csrf_token() }}">
        document.getElementById('print')?.addEventListener('click', () => window.print());
    </script>
</body>
</html>
