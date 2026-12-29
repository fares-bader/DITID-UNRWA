@props(['title', 'icon' => null, 'initials' => null])

<header class="record-summary">
    <div class="record-identity">
        <span class="record-mark" aria-hidden="true">
            @if ($icon)
                <x-icon :type="$icon"/>
            @else
                {{ $initials }}
            @endif
        </span>
        <div>
            <h2 dir="auto">{{ $title }}</h2>
            <div class="record-meta">{{ $subtitle }}</div>
        </div>
    </div>
    <div class="record-facts">{{ $slot }}</div>
</header>

@push('js')
<script nonce="{{ csrf_token() }}">
    document.querySelectorAll('.record-facts [data-record-tab]').forEach(button => {
        button.addEventListener('click', () => {
            const tab = document.querySelector('.record-page .nav-tabs a[href="#' + button.dataset.recordTab + '"]');
            if (tab) {
                $(tab).tab('show');
                tab.focus();
                tab.scrollIntoView({block: 'nearest', inline: 'nearest'});
            }
        });
    });
</script>
@endpush

@push('css')
<style>
    .record-page { color:var(--work-text); }
    .record-summary,.record-page .nav-tabs-custom,.record-page .side-box { border:1px solid var(--work-line); border-radius:14px; box-shadow:0 3px 8px #142d4906; background:var(--work-surface); }
    .record-summary { display:flex; flex-wrap:wrap; align-items:center; gap:18px; margin-bottom:16px; padding:18px 20px; background:linear-gradient(115deg,color-mix(in srgb,var(--work-accent) 7%,var(--work-surface)),var(--work-surface) 46%); overflow-wrap:anywhere; }
    .record-identity { display:flex; gap:14px; align-items:center; flex:1 1 290px; min-width:0; }
    .record-mark { width:56px; height:56px; flex:none; display:grid; place-items:center; border-radius:16px; font-size:22px; font-weight:600; color:white; background:linear-gradient(135deg,#146996,#234466); }
    .employee-record .record-mark { border-radius:50%; background:linear-gradient(135deg,#087c7a,#205379); }
    .record-identity h2 { margin:0 0 6px; font-size:22px; font-weight:650; line-height:1.25; text-align:inherit; }
    .record-meta { display:flex; gap:5px 12px; flex-wrap:wrap; color:var(--work-muted); font-size:14px; align-items:center; }
    .record-meta bdi { color:var(--work-accent); font-weight:600; }
    .record-facts { display:grid; grid-auto-flow:column; grid-auto-columns:minmax(0,1fr); flex:1.6 1 480px; gap:8px; }
    .record-facts:not(:has(> *)) { display:none; }
    .record-facts > div,.record-facts button { border:0; border-inline-start:1px solid var(--work-line); padding:6px 12px; text-align:start; background:transparent; color:inherit; font-size:14px; }
    .record-facts small { display:block; color:var(--work-muted); font-size:13px; margin-bottom:5px; }
    .record-facts button { border:1px solid var(--work-line); border-radius:10px; background:var(--work-surface); }
    .record-facts button:hover,.record-facts button:focus { border-color:var(--work-accent); background:var(--work-soft); }
    .record-facts button strong { font-size:22px; line-height:1; color:var(--work-accent); }
    .record-facts button i { float:inline-end; color:var(--work-muted); }
    .record-page .nav-tabs-custom > ul.nav-tabs { display:flex; flex-wrap:wrap; gap:3px; padding:6px; border-bottom:1px solid var(--work-line); }
    .record-page .nav-tabs-custom > ul.nav-tabs > li { margin:0; border:0; float:none; }
    .record-page .nav-tabs-custom > ul.nav-tabs > li > a { display:flex; gap:4px; align-items:center; justify-content:center; min-width:38px; min-height:38px; padding:7px; color:var(--work-muted); border:0; border-radius:7px; font-size:13px; }
    .record-page .nav-tabs-custom > ul.nav-tabs > li > a:hover,.record-page .nav-tabs-custom > ul.nav-tabs > li.active > a { background:var(--work-soft); color:var(--work-accent); box-shadow:inset 0 -2px var(--work-accent); }
    .record-page .nav-tabs .badge { font-size:11px; padding:3px 6px; border-radius:8px; }
    .record-page .nav-tabs-custom > .tab-content { border-radius:0 0 14px 14px; padding:16px; background:var(--work-surface); }
    .record-page .side-box .box-header { padding:12px!important; }
    .record-page .side-box .info-panel-actions { display:flex; flex-wrap:wrap; gap:5px; justify-content:center; }
    .record-page #details .well { border:1px solid var(--work-line); background:var(--work-soft); border-radius:10px; box-shadow:none; overflow-wrap:anywhere; }
    .record-dates { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin:0 0 16px; }
    .record-dates .well { margin:0; padding:12px; font-size:14px; }
    .record-dates strong { display:inline-block; margin-bottom:5px; }
    .record-dates .text-muted { display:block; color:var(--work-muted); font-size:13px; }
    .record-page #details dl.table-display { display:grid; grid-template-columns:minmax(115px,34%) minmax(0,1fr); }
    .record-page #details dl.table-display > :is(dt,dd) { float:none; width:auto; margin:0; padding:10px 8px; border-bottom:1px solid var(--work-line); overflow-wrap:anywhere; white-space:normal; }
    .record-page #details dl.table-display > dt { font-size:14px; color:var(--work-muted); }
    .record-page #details dl.table-display > dt.record-heading { grid-column:1/-1; color:var(--work-accent); font-size:15px; padding-top:16px; }
    .record-page #details dl.table-display > dt.record-heading:first-child { padding-top:4px; }
    .record-page dd.record-spacer { display:none; }
    .record-page #details dd .label { display:inline-block; white-space:normal; text-align:start; margin-block:2px; }
    @media(max-width:767px) {
        .record-summary { padding:14px; gap:12px; }
        .record-facts,.record-dates { grid-auto-flow:row; grid-template-columns:repeat(2,minmax(0,1fr)); }
        .record-facts > div:last-child,.record-dates .well:last-child { grid-column:1/-1; }
        .record-dates { grid-template-columns:1fr; gap:6px; }
        .record-dates .text-muted { display:inline; }
        .record-page .nav-tabs-custom > ul.nav-tabs { flex-wrap:wrap; }
        .record-page .nav-tabs-custom > ul.nav-tabs::after { display:none; }
        .record-page .nav-tabs-custom > ul.nav-tabs > li > a { position:relative; width:auto; }
        .record-page .nav-tabs-custom > ul.nav-tabs > li { display:block!important; width:auto; flex:none; white-space:nowrap; }
        .record-page .nav-tabs-custom > .tab-content { padding:12px; }
        .record-page #details dl.table-display { grid-template-columns:1fr; }
        .record-page #details dl.table-display > dt:not(.record-heading) { border:0; padding-bottom:0; }
        .record-page #details dl.table-display > dd { padding-top:4px; }
    }
</style>
@endpush
