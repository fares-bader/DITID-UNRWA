@extends('layouts/default')

@section('title', trans('general.dashboard'))

@section('header_right')
    <div class="home-shortcuts" role="group" aria-label="{{ trans('general.home_actions') }}">
        @can('create', \App\Models\Asset::class)
            <x-button.icon icon="create" class="btn-primary" :href="route('hardware.create')" :label="trans('general.new_asset')" />
        @endcan
        @can('checkout', \App\Models\Asset::class)
            <x-button.icon icon="checkout-all" class="btn-default" :href="route('hardware.bulkcheckout.show')" :label="trans('general.bulk_checkout')" />
        @endcan
        @can('checkin', \App\Models\Asset::class)
            <x-button.icon icon="barcode" class="btn-default" :href="route('hardware/quickscancheckin')" :label="trans('general.quickscan_checkin')" />
        @endcan
    </div>
@endsection

@section('content')
    @php
        $inventory = [
            ['listed_assets', 'assets', 'hardware.index', 'laptop', '#276da6'],
            ['license', 'licenses', 'licenses.index', 'key', '#7556b2'],
            ['accessory', 'accessories', 'accessories.index', 'headphones', '#168170'],
            ['consumable', 'consumables', 'consumables.index', 'box-open', '#ac641c'],
            ['component', 'components', 'components.index', 'microchip', '#4761aa'],
            ['user', 'people', 'users.index', 'users', '#a14868'],
        ];
        $operations = [
            ['ready_to_deploy', 'home_available', 'hardware.index', ['status_type' => 'RTD'], '#08735d'],
            ['pending_requests', 'dashboard_pending_requests', 'unrwa.requests.manage', ['status' => 'Pending'], '#99530b'],
            ['due_for_checkin', 'dashboard_due_checkins', 'assets.checkins.due', [], '#b13a48'],
            ['due_for_audit', 'home_audits', 'assets.audit.due', [], '#7050ab'],
            ['recent_deliveries', 'dashboard_recent_deliveries', 'document.center', ['document_type' => 'load_note', 'from' => now()->subDays(30)->toDateString(), 'to' => now()->toDateString()], '#276da6'],
        ];
    @endphp
    <div class="home-board">
        @if(filled($snipeSettings->dashboard_message))
            <div class="box box-body">{!! Helper::parseEscapedMarkedown($snipeSettings->dashboard_message) !!}</div>
        @endif
        <section class="home-inventory" aria-label="{{ trans('general.home_overview') }}">
            @foreach($inventory as [$key, $label, $route, $icon, $color])
                <a class="home-metric" href="{{ route($route) }}" style="--tone:{{ $color }}">
                    <span class="home-icon"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i></span>
                    <span class="metric-label">{{ trans('general.'.$label) }}</span>
                    <strong>
                        {{ number_format($counts[$key]) }}
                        @if(in_array($key, ['accessory', 'consumable', 'component'], true))
                            <small>{{ trans_choice('general.home_stock_records', $counts[$key]) }}</small>
                        @elseif($key === 'license')
                            <small>{{ trans_choice('general.home_license_seats', $counts[$key]) }}</small>
                        @endif
                    </strong>
                </a>
            @endforeach
        </section>
        <section class="home-ops" aria-labelledby="home-ops-title">
            <h2 id="home-ops-title"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i>{{ trans('general.home_today') }}</h2>
            <div class="home-queue">
                @foreach($operations as [$key, $label, $route, $params, $color])
                    @if($counts[$key] !== null)
                        <a href="{{ route($route, $params) }}" style="--tone:{{ $color }}">
                            <span>{{ trans('general.'.$label) }}</span>
                            <strong>{{ number_format($counts[$key]) }}</strong>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
        @if($counts['grand_total'] + $counts['component'] === 0)
            <div class="box box-body home-start">
                <h2>{{ trans('general.home_start') }}</h2>
                <p>{{ trans('general.dashboard_empty') }}</p>
                <div class="home-actions">
                    @can('create', \App\Models\Asset::class)
                    <a class="btn btn-default btn-sm" href="{{ route('hardware.create') }}">{{ trans('general.new_asset') }}</a>
                    @endcan
                    @can('create', \App\Models\License::class)
                    <a class="btn btn-default btn-sm" href="{{ route('licenses.create') }}">{{ trans('general.new_license') }}</a>
                    @endcan
                    @can('create', \App\Models\Accessory::class)
                    <a class="btn btn-default btn-sm" href="{{ route('accessories.create') }}">{{ trans('general.new_accessory') }}</a>
                    @endcan
                    @can('create', \App\Models\Consumable::class)
                    <a class="btn btn-default btn-sm" href="{{ route('consumables.create') }}">{{ trans('general.new_consumable') }}</a>
                    @endcan
                    @can('create', \App\Models\Component::class)
                    <a class="btn btn-default btn-sm" href="{{ route('components.create') }}">{{ trans('general.new_component') }}</a>
                    @endcan
                    @can('create', \App\Models\User::class)
                    <a class="btn btn-default btn-sm" href="{{ route('users.create') }}">{{ trans('general.new_user') }}</a>
                    @endcan
                </div>
            </div>
        @else
            <div class="home-main">
    <div class="box box-default dashboard-activity-box">
      <div class="box-header with-border">
        <h2 class="box-title"><x-icon type="history" /> {{ trans('general.recent_activity') }}</h2>
        <div class="box-tools pull-right">
            <a href="{{ route('reports.activity') }}" class="btn btn-default btn-sm">
                {{ trans('general.viewall') }}
            </a>
            <button type="button" class="btn btn-box-tool" data-widget="collapse">
                <x-icon type="minus" />
                <span class="sr-only">{{ trans('general.collapse') }}</span>
            </button>
        </div>
      </div><!-- /.box-header -->
      <div class="box-body">
        <table
            data-cookie-id-table="dashActivityReport"
            data-height="320"
            data-pagination="false"
            data-side-pagination="server"
            data-id-table="dashActivityReport"
            data-sort-order="desc"
            data-show-columns="false"
            data-sort-name="created_at"
            id="dashActivityReport"
            class="table table-striped snipe-table"
            data-url="{{ route('api.activity.index', ['limit' => 25]) }}">
            <thead>
            <tr>
                <th scope="col" data-field="icon" data-visible="true" style="width: 40px;" class="hidden-xs" data-formatter="iconFormatter"><span class="sr-only">{{ trans('admin/hardware/table.icon') }}</span></th>
                <th scope="col" data-visible="true" data-field="created_at" data-formatter="dashboardActivityDate">{{ trans('general.date') }}</th>
                <th scope="col" data-visible="true" data-field="admin" data-formatter="usersLinkObjFormatter">{{ trans('general.created_by') }}</th>
                <th scope="col" data-visible="true" data-field="action_type">{{ trans('general.action') }}</th>
                <th scope="col" data-visible="true" data-field="item" data-formatter="polymorphicItemFormatter">{{ trans('general.item') }}</th>
                <th scope="col" data-visible="true" data-field="target" data-formatter="polymorphicItemFormatter">{{ trans('general.target') }}</th>
            </tr>
            </thead>
        </table>
      </div><!-- ./box-body -->
    </div><!-- /.box -->
<section class="box box-default home-chart">
    <div class="box-header with-border">
        <h2 class="box-title">{{ trans($snipeSettings->dash_chart_type === 'name' ? 'general.assets_by_status' : 'general.assets_by_status_type') }}</h2>
    </div>
    <div class="box-body">
        <div class="home-ring"><canvas id="statusPieChart" aria-hidden="true"></canvas><strong id="chart-total"></strong></div>
        <div id="status-legend" aria-live="polite"></div>
    </div>
</section>

            </div>
            <div class="home-breakdown">
                @php
                    $showCompanies = $snipeSettings->full_multiple_companies_support && ! $snipeSettings->scope_locations_fmcs;
                    $summaries = [
                        $showCompanies ? [
                            'key' => 'companies', 'id' => 'dashCompanySummary', 'url' => route('api.companies.index'),
                            'columns' => [
                                'users_count' => ['users', 'general.people'],
                                'assets_count' => ['assets', 'general.asset_count'],
                                'accessories_count' => ['accessories', 'general.accessories_count'],
                                'consumables_count' => ['consumables', 'general.consumables_count'],
                                'components_count' => ['components', 'general.components_count'],
                                'licenses_count' => ['licenses', 'general.licenses_count'],
                            ],
                        ] : [
                            'key' => 'locations', 'id' => 'dashLocationSummary', 'url' => route('api.dashboard.locations'),
                            'hint' => 'general.home_location_totals',
                            'columns' => [
                                'assets_count' => ['assets', 'general.home_current_location'],
                                'assigned_assets_count' => ['checkout', 'general.home_assigned_location'],
                                'users_count' => ['users', 'general.people'],
                            ],
                        ],
                        [
                            'key' => 'categories', 'id' => 'dashCategorySummary', 'url' => route('api.dashboard.categories'),
                            'hint' => 'general.home_category_totals',
                            'columns' => [
                                'assets_count' => ['assets', 'general.asset_count'],
                                'accessories_qty' => ['accessories', 'general.accessories'],
                                'consumables_qty' => ['consumables', 'general.consumables'],
                                'components_qty' => ['components', 'general.components'],
                                'license_seats' => ['licenses', 'admin/licenses/general.license_seats'],
                            ],
                        ],
                    ];
                @endphp
                @foreach($summaries as $summary)
                    <section class="box box-default home-details">
                        <div class="box-header with-border">
                            <h2 class="box-title">{{ trans('general.'.$summary['key']) }}</h2>
                            <div class="box-tools pull-right">
                                <a href="{{ route($summary['key'].'.index') }}" class="btn btn-default btn-sm">{{ trans('general.viewall') }}</a>
                                <button type="button" class="btn btn-box-tool" data-widget="collapse">
                                    <x-icon type="minus" />
                                    <span class="sr-only">{{ trans('general.collapse') }}</span>
                                </button>
                            </div>
                        </div>
                        <div class="box-body">
                            @isset($summary['hint'])
                                <p class="home-hint" id="{{ $summary['id'] }}-hint">{{ trans($summary['hint']) }}</p>
                            @endisset
                            <table id="{{ $summary['id'] }}" class="table table-striped snipe-table"
                                   @isset($summary['hint']) aria-describedby="{{ $summary['id'] }}-hint" @endisset
                                   data-cookie-id-table="{{ $summary['id'] }}" data-height="400"
                                   data-side-pagination="server" data-show-columns="false"
                                   data-sort-order="desc" data-sort-name="assets_count" data-url="{{ $summary['url'] }}">
                                <thead>
                                    <tr>
                                        <th scope="col" data-field="name" data-formatter="{{ $summary['key'] }}LinkFormatter" data-sortable="true">{{ trans('general.name') }}</th>
                                        @if($summary['key'] === 'categories')
                                            <th scope="col" data-field="category_type" data-sortable="true">{{ trans('general.home_category_type') }}</th>
                                        @endif
                                        @foreach($summary['columns'] as $field => [$icon, $label])
                                            <th scope="col" data-field="{{ $field }}" data-sortable="true" title="{{ trans($label) }}">
                                                @if($field === 'assigned_assets_count')
                                                    {{ trans('general.assigned') }}
                                                @else
                                                    <x-icon :type="$icon" />
                                                    <span class="sr-only">{{ trans($label) }}</span>
                                                @endif
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
@endsection

@section('moar_scripts')
    @include('partials.bootstrap-table', ['simple_view' => true, 'nopages' => true])
@endsection

@push('js')
    <script src="{{ url(mix('js/dist/Chart.min.js')) }}"></script>
    <script nonce="{{ csrf_token() }}">
        function dashboardActivityDate(value) {
            const parts = value?.datetime?.match(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}:\d{2}):\d{2}$/);
            if (!parts) return '';

            const time = document.createElement('time');
            time.dir = 'ltr';
            time.dateTime = value.datetime.replace(' ', 'T');
            time.title = value.formatted || value.datetime;
            time.textContent = parts[3] + '/' + parts[2] + '/' + parts[1] + ' ' + parts[4];
            return time.outerHTML;
        }

        (function () {
            const canvas = document.getElementById('statusPieChart');
            if (!canvas) return;
            const board = canvas.closest('.home-board');
            let previousWidth = board.clientWidth;
            let resizeTimer;
            new ResizeObserver(() => {
                if (previousWidth === board.clientWidth) return;
                previousWidth = board.clientWidth;
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(() => {
                    $(board).find('table.snipe-table[id]').each(function () {
                        if ($(this).data('bootstrap.table')) $(this).bootstrapTable('resetView');
                    });
                }, 150);
            }).observe(board);
            const legend = document.getElementById('status-legend');
            function message(text) {
                canvas.parentElement.hidden = true;
                legend.textContent = text;
            }
            $.ajax({
                url: "{{ $snipeSettings->dash_chart_type === 'name' ? route('api.statuslabels.assets.byname') : route('api.statuslabels.assets.bytype') }}",
                method: 'GET',
                dataType: 'json',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            })
                .done(function (data) {
                    const dataset = data.datasets?.[0];
                    if (!dataset?.data.length) return message(@json(trans('general.no_results')));
                    const total = dataset.data.reduce((sum, count) => sum + Number(count), 0);
                    document.getElementById('chart-total').textContent = total.toLocaleString();
                    data.labels.forEach(function (label, index) {
                        const row = document.createElement('div');
                        const dot = document.createElement('i');
                        dot.style.backgroundColor = dataset.backgroundColor[index];
                        const share = document.createElement('strong');
                        share.textContent = Math.round(dataset.data[index] * 100 / total) + '%';
                        row.append(dot, label, share);
                        legend.append(row);
                    });
                    new Chart(canvas, {type:'doughnut', data, options:{
                        responsive:true, maintainAspectRatio:false, cutoutPercentage:76,
                        legend:{display:false}, tooltips:{callbacks:{label: tip => data.labels[tip.index]}},
                        animation:{duration:window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 350}
                    }});
                }).fail(() => message(@json(trans('general.home_chart_failed'))));
        })();
    </script>
@endpush

@push('css')
<style>
    .home-board { display:grid; gap:18px; grid-template-columns:minmax(0,1fr); color:var(--work-text); container:dashboard / inline-size; }
    .home-board .box,.home-metric,.home-ops { background:var(--work-surface); border:1px solid var(--work-line); border-radius:13px; box-shadow:0 2px 4px #142d4905; margin:0; min-width:0; }
    .home-board .box-header.with-border { padding:16px; border-color:var(--work-line); }
    .home-board .box-header .box-tools { top:10px; }
    .home-board h2,.home-board .box-title { font-size:16px; font-weight:600; margin:0; color:var(--work-text); }
    .home-actions { display:flex; flex-wrap:wrap; gap:6px; padding-block:4px 10px; }
    .home-actions a.btn { border-radius:7px; font-weight:600; padding:7px 10px; white-space:normal; }
    .home-shortcuts { display:flex; gap:7px; }
    [data-theme=dark] :is(.home-shortcuts,.home-board) .btn-default { color:var(--work-text)!important; }
    [data-theme=dark] :is(.home-shortcuts,.home-board) .btn-default:is(:hover,:focus) { color:var(--work-accent)!important; }
    [data-theme=dark] .home-board .table tbody a { color:var(--work-accent)!important; }
    .home-inventory,.home-main,.home-breakdown { display:grid; gap:14px; }
    .home-inventory { grid-template-columns:repeat(6,minmax(0,1fr)); }
    .home-metric { display:grid; align-items:center; grid-template-columns:1fr auto; gap:5px; padding:15px; }
    .home-metric:hover,.home-metric:focus { border-color:var(--tone); box-shadow:0 4px 10px #152c4512; }
    .home-metric strong { font-size:clamp(23px,2vw,32px); color:var(--work-text); line-height:1.15; }
    .home-metric small { color:var(--work-muted); font-size:12px; font-weight:400; }
    .home-metric .metric-label { font-size:14px; font-weight:600; color:var(--work-muted); overflow-wrap:anywhere; }
    .home-icon { grid-area:1 / 2 / 3 / 3; border-radius:11px; width:39px; height:39px; display:grid; place-items:center; color:var(--tone); background:color-mix(in srgb,var(--tone) 12%,white); font-size:17px; }
    .home-ops { display:flex; align-items:center; gap:14px; padding:10px 14px; }
    .home-ops h2 { display:flex; align-items:center; gap:9px; font-size:14px; line-height:1.4; }
    .home-ops h2 i { color:var(--work-accent); font-size:17px; }
    .home-queue { flex:1; display:flex; align-items:stretch; gap:3px; }
    .home-queue a { flex:auto; display:flex; align-items:center; justify-content:center; gap:9px; position:relative; border-radius:8px; padding:7px 10px; font-size:13px; color:var(--work-text); }
    .home-queue a::before { content:''; position:absolute; inset-inline-start:-2px; height:22px; border-inline-start:1px solid var(--work-line); }
    .home-queue a:is(:hover,:focus-visible) { background:var(--work-soft); color:var(--work-accent); }
    .home-queue a strong { order:-1; padding:4px 8px; min-width:29px; text-align:center; font-size:15px; font-variant-numeric:tabular-nums; border-radius:9px; color:var(--tone); background:color-mix(in srgb,var(--tone) 10%,var(--work-surface)); }
    [data-theme=dark] .home-queue a strong { color:color-mix(in srgb,var(--tone) 40%,white); background:color-mix(in srgb,var(--tone) 26%,var(--work-surface)); }
    @container dashboard (max-width:1080px) {
        .home-ops { display:block; padding:14px; }
        .home-queue { margin-top:8px; }
        .home-queue a:first-child::before { display:none; }
    }
    @container dashboard (max-width:760px) {
        .home-queue { display:block; }
        .home-queue a { justify-content:space-between; padding:7px 2px; }
        .home-queue a::before { display:none; }
        .home-queue a + a { border-top:1px solid var(--work-line); border-radius:0; }
        .home-queue a strong { order:0; }
    }
    .dashboard-activity-box time { display:inline-block; white-space:nowrap; font-variant-numeric:tabular-nums; font-size:13px; }
    .home-hint { color:var(--work-muted); font-size:13px; margin:0 0 4px; }
    .home-main { grid-template-columns:minmax(0,2fr) minmax(285px,1fr); }
    .home-breakdown { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .home-details { min-width:0; }
    .home-board .box-body { padding:12px 16px; }
    .home-board .home-chart,.home-board .dashboard-activity-box,.home-board .home-details { background:var(--work-surface)!important; }
    .home-inventory .home-metric { color:var(--work-text); }
    .home-board .fixed-table-toolbar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:6px; }
    .home-board .fixed-table-toolbar::before,.home-board .fixed-table-toolbar::after { display:none; }
    .home-board .fixed-table-toolbar .search { max-width:100%; }
    .home-board .fixed-table-toolbar .columns .btn-tableButton:not(.active) { border-color:var(--work-line)!important; }
    .home-board .fixed-table-toolbar .columns .btn-tableButton:is(:hover,:focus) { border-color:var(--work-accent)!important; }
    .home-board .fixed-table-pagination.clearfix { display:none!important; }
    .home-board .fixed-table-body { overflow:auto; }
    .home-board .bootstrap-table .fixed-table-container .table tbody tr .card-view {
        display:grid!important; grid-template-columns:minmax(0,2fr) minmax(0,3fr); gap:12px; padding:5px 0; align-items:baseline;
    }
    .home-board .bootstrap-table .fixed-table-container .table tbody tr .card-view .card-view-title {
        padding:0; min-width:0!important; text-align:start!important; line-height:1.5!important; color:var(--work-muted);
    }
    .home-board .bootstrap-table .fixed-table-container .table tbody tr .card-view .card-view-value {
        text-align:end!important; overflow-wrap:anywhere;
    }
    .home-board .card-view-value :is(nobr,span,a) { white-space:normal!important; }
    .home-board .card-view-title .sr-only { position:static; width:auto; height:auto; margin:0; white-space:normal; }
    .home-board .card-view-title i { display:none; }
    .home-board .bootstrap-table .fixed-table-container .table tbody tr .card-view-field-icon { display:none!important; }
    .home-ring { width:185px; height:185px; margin:4px auto 12px; position:relative; }
    .home-ring[hidden] { display:none; }
    .home-ring strong { position:absolute; inset:0; display:grid; place-items:center; pointer-events:none; font-size:28px; }
    #status-legend { max-height:142px; overflow:auto; }
    #status-legend div { display:flex; align-items:center; gap:9px; padding:4px; font-size:13px; }
    #status-legend i { width:10px; height:10px; border-radius:50%; flex:none; }
    #status-legend strong { margin-inline-start:auto; }
    @media(max-width:1300px) { .home-inventory { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    @media(max-width:1040px) { .home-main,.home-breakdown { grid-template-columns:minmax(0,1fr); } .home-chart { grid-row:1; } .home-chart .box-body { display:flex; align-items:center; flex-wrap:wrap; gap:16px; } #status-legend { flex:1 1 180px; } }
    @media(max-width:640px) { .home-inventory { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; } .home-metric { padding:11px; } .home-icon { width:30px; height:30px; font-size:14px; } .home-ops { padding:12px; } .home-actions a.btn { font-size:12px; padding:6px 7px; } .home-board .box-body { padding:10px; } }
    @container dashboard (max-width:370px) {
        .home-metric .metric-label { grid-column:1 / -1; }
        .home-metric .home-icon { grid-area:2 / 2; width:25px; height:25px; }
    }
</style>
@endpush
