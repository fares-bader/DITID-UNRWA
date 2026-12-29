<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ Helper::determineLanguageDirection() }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>
        @section('title')
        @show
        :: {{ $snipeSettings->site_name }}
    </title>
    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1" name="viewport">

    <meta name="mobile-web-app-capable" content="yes">


    <link rel="apple-touch-icon"
          href="{{ ($snipeSettings) && ($snipeSettings->favicon!='') ?  Storage::disk('public')->url(e($snipeSettings->logo)) :  config('app.url').'/img/snipe-logo-bug.png' }}">
    <link rel="apple-touch-startup-image"
          href="{{ ($snipeSettings) && ($snipeSettings->favicon!='') ?  Storage::disk('public')->url(e($snipeSettings->logo)) :  config('app.url').'/img/snipe-logo-bug.png' }}">
    <link rel="shortcut icon" type="image/ico"
          href="{{ ($snipeSettings) && ($snipeSettings->favicon!='') ?  Storage::disk('public')->url(e($snipeSettings->favicon)) : config('app.url').'/favicon.ico' }}">


    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="language" content="{{ Helper::mapBackToLegacyLocale(app()->getLocale()) }}">
    <meta name="language-direction" content="{{ Helper::determineLanguageDirection() }}">
    <meta name="baseUrl" content="{{ config('app.url') }}/">
    <meta name="theme-color" content="{{ $snipeSettings->header_color ?? '#5fa4cc' }}">

    <script nonce="{{ csrf_token() }}">
        window.Laravel = {csrfToken: '{{ csrf_token() }}'};
    </script>

    @include('partials.theme-mode-preflight')

    {{-- stylesheets --}}
    <link rel="stylesheet" href="{{ url(mix('css/dist/all.css')) }}">

    {{-- page level css --}}
    @include('partials.navigation-styles')
    @include('partials.workspace-styles')
    @stack('css')


    @include('partials.theme-mode-tenant-vars')

    {{-- Custom CSS --}}
    @if (($snipeSettings) && ($snipeSettings->custom_css))
        <style>
            {!! $snipeSettings->show_custom_css() !!}
        </style>
    @endif


    <style id="workflow-styles">
        a.skip-main:not(:focus):not(:active) { left:auto; inset-inline-start:0; clip-path:inset(50%); }
        .workflow-heading > .box-tools { position:static; }
        .workflow-heading > .box-tools, .workflow-heading > .box-title { min-width:0; overflow-wrap:anywhere; }
        .table-responsive:focus-visible { outline:2px solid var(--main-theme-color); }
        #documentCenterTable td { vertical-align:middle; }
        #documentCenterTable .btn-group { display:inline-flex; }
        #documentCenterTable ul { min-width:160px; overflow-wrap:anywhere; }
        .workflow-heading, .workflow-filters, .table-bulk-wrapper > form { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
        .box-header.workflow-heading { justify-content:space-between; }
        .workflow-heading::before, .workflow-heading::after { display:none; }
        .workflow-filters { align-items:flex-end; padding:12px; margin-block-end:14px; background:var(--ui-table-head-bg); border:1px solid var(--ui-border-color); border-radius:var(--ui-radius-sm); }
        .workflow-filters .form-group { flex:1 1 145px; min-width:0; margin:0; }
        .workflow-filters .form-group:first-child { flex:2 1 260px; }
        .workflow-filters .form-control { width:100%; }
        .cmdb-modal .modal-body { overflow-x:auto; }
        fieldset[name="custom-fields"] { min-width:0; }
        fieldset[name="custom-fields"] .select2-container { width:100% !important; max-width:100%; min-width:0; }
        fieldset[name="custom-fields"] .select2-selection__rendered { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .cmdb-modal .select2-container { max-width:100%; min-width:0; }
        .cmdb-modal .select2-selection__choice { max-width:95%; white-space:normal; overflow-wrap:anywhere; }
        .table-bulk-toolbar { padding-top:10px; width: min(100%, 440px); max-width:100%; }
        .table-bulk-wrapper > form { flex-wrap:nowrap; gap:6px; }
        .table-bulk-wrapper .select2-container, .table-bulk-wrapper select { flex:1 1 0; min-width:0; }
        .table-bulk-wrapper .select2-selection__rendered { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .fixed-table-toolbar .bs-bars { max-width:100%; }
        [data-theme="dark"] :is(.document-summary,.document-filter-bar,.document-action-bar,.cmdb-detail .cmdb-hero-main,.cmdb-detail .cmdb-empty,.request-card,.unrwa-request-page .item-row,.unrwa-request-page .unrwa-model-field) { background:var(--ui-table-head-bg); color:var(--color-fg); border-color:var(--ui-border-color); }
        [data-theme="dark"] :is(.document-summary-item,.document-summary-item strong,.document-filter-bar label,.document-selection-status,.document-dropdown-action,.cmdb-detail .cmdb-fact dd,.unrwa-request-page .item-row-heading h4,.request-card-notes) { color:var(--color-fg); }
        [data-theme="dark"] :is(.workflow-filters,.document-filter-bar,.fixed-table-toolbar) input.form-control { background-color:var(--ui-table-head-bg); color:var(--color-fg); border-color:var(--ui-border-color); color-scheme:dark; }
        [data-theme="dark"] .document-dropdown-action:hover { background:var(--ui-table-head-bg); }
        @media (max-width:767px) {
            .workflow-cards, .workflow-cards > tbody, .workflow-cards > tbody > tr { display:block; width:100%; }
            .workflow-cards > thead { position:absolute; clip-path:inset(50%); width:1px; height:1px; overflow:hidden; }
            .workflow-cards > tbody > tr { margin-bottom:12px; border:1px solid var(--ui-border-color); border-radius:var(--ui-radius-sm); }
            .table-responsive .workflow-cards > tbody > tr > td[data-label] { display:block; text-align:start !important; white-space:normal; overflow-wrap:anywhere; padding:9px 12px; }
            .workflow-cards td[data-label]::before { content:attr(data-label); display:inline-block; vertical-align:middle; width:38%; padding-inline-end:8px; font-size:12px; font-weight:600; }
            .workflow-cards td[data-label] .btn, .workflow-cards td[data-label] .label { max-width:100%; white-space:normal; }
            .workflow-filters > .form-group { flex-basis:100%; }
            .workflow-heading .btn, .workflow-filters > .btn { white-space:normal; }
            .workflow-heading .box-title { overflow-wrap:anywhere; }
            .fixed-table-toolbar .bs-bars, .table-bulk-toolbar, .fixed-table-toolbar .search { width:100%; }
            .fixed-table-toolbar .columns { max-width:100%; display:flex; flex-wrap:wrap; }
            .fixed-table-toolbar .columns > .btn-group { max-width:100%; display:flex; flex-wrap:wrap; }
            .fixed-table-toolbar .columns .btn { padding-inline:9px; }
            .fixed-table-pagination, .pagination { max-width:100%; overflow-x:auto; }
            .cmdb-detail .cmdb-hero-main { flex-wrap:wrap; }
            .cmdb-detail .cmdb-hero-actions { flex-basis:100%; }
            .cmdb-detail .cmdb-related-item { flex-wrap:wrap; overflow-wrap:anywhere; }
            .request-card-head, .request-card-actions { flex-wrap:wrap; }
            .request-card { overflow-wrap:anywhere; }
        }
    </style>

    <script nonce="{{ csrf_token() }}">
        window.snipeit = {
            settings: {
                "per_page": {{ $snipeSettings->per_page }},
                "first_day_of_week": {{ (int) $snipeSettings->week_start }}
            }
        };
    </script>

    <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <script src="{{ url(asset('js/html5shiv.js')) }}" nonce="{{ csrf_token() }}"></script>
    <script src="{{ url(asset('js/respond.js')) }}" nonce="{{ csrf_token() }}"></script>


</head>

    <body class="sidebar-mini{{ (session('menu_state')!='open') ? ' sidebar-collapse' : '' }}">

        <a class="skip-main" href="#main">{{ trans('general.skip_to_main_content') }}</a>
        <div class="wrapper">

            <header class="main-header">

                <!-- Logo -->

                <!-- Header Navbar: style can be found in header.less -->
                <nav class="navbar navbar-static-top" role="navigation">
                    <!-- Sidebar toggle button above the compact sidenav -->
                    <a href="#" class="sidebar-toggle btn btn-white" aria-controls="main-navigation" data-toggle="push-menu"
                       role="button">
                        <span class="sr-only">{{ trans('general.toggle_navigation') }}</span>
                    </a>
                    <div class="nav navbar-nav navbar-left">
                        <div class="left-navblock">
                            @if ($snipeSettings->brand == '3')
                                <a class="logo navbar-brand no-hover" href="{{ config('app.url') }}">
                                    @if ($snipeSettings->logo!='')
                                        <img class="navbar-brand-img"
                                             src="{{ Storage::disk('public')->url($snipeSettings->logo) }}"
                                             alt="{{ $snipeSettings->site_name }} logo">
                                    @endif
                                    {{ $snipeSettings->site_name }}
                                </a>
                            @elseif ($snipeSettings->brand == '2')
                                <a class="logo navbar-brand no-hover" href="{{ config('app.url') }}">
                                    @if ($snipeSettings->logo!='')
                                        <img class="navbar-brand-img"
                                             src="{{ Storage::disk('public')->url($snipeSettings->logo) }}"
                                             alt="{{ $snipeSettings->site_name }} logo">
                                    @endif
                                    <span class="sr-only">{{ $snipeSettings->site_name }}</span>
                                </a>
                            @else
                                <a class="logo navbar-brand no-hover" href="{{ config('app.url') }}">
                                    {{ $snipeSettings->site_name }}
                                </a>
                            @endif
                        </div>
                    </div>

                    @php
                        $searchSources = auth()->check() ? \App\Http\Controllers\GlobalSearchController::availableSources() : [];
                        $navItems = [
                            'assets' => ['hardware', 'asset', \App\Models\Asset::class],
                            'licenses' => ['licenses', 'license', \App\Models\License::class],
                            'accessories' => ['accessories', 'accessory', \App\Models\Accessory::class],
                            'consumables' => ['consumables', 'consumable', \App\Models\Consumable::class],
                            'components' => ['components', 'component', \App\Models\Component::class],
                            'users' => ['users', 'user', \App\Models\User::class],
                        ];
                    @endphp
                    @include('partials.global-search')
                    @if (array_intersect_key($navItems, $searchSources))
                        <ul class="nav-shortcuts" aria-label="{{ trans('general.nav_shortcuts') }}">
                            @foreach ($navItems as $navKey => [$navRoute])
                                @if (isset($searchSources[$navKey]))
                                    <li>
                                        <a href="{{ route($navRoute.'.index') }}"
                                           @if ($snipeSettings->shortcuts_enabled) accesskey="{{ $loop->iteration }}" @endif
                                           @if (request()->is($navRoute, $navRoute.'/*')) aria-current="page" @endif
                                           aria-label="{{ trans('general.'.$navKey) }}" title="{{ trans('general.'.$navKey) }}"
                                           data-tooltip="true" data-placement="bottom">
                                            <x-icon :type="$navKey" />
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    @endif
                    <div class="navbar-custom-menu">
                        <ul class="nav navbar-nav">
                            @can('admin')
                                @php($createItems = array_filter($navItems, fn (array $entry) => auth()->user()->can('create', $entry[2])))
                                @if ($createItems)
                                    <li class="dropdown nav-create">
                                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                           aria-label="{{ trans('general.create') }}" title="{{ trans('general.create') }}">
                                            <x-icon type="plus" />
                                        </a>
                                        <ul class="dropdown-menu">
                                            @foreach ($createItems as $navKey => [$navRoute, $navLabel])
                                                <li @if (request()->routeIs($navRoute.'.create')) class="active" @endif>
                                                    <a href="{{ route($navRoute.'.create') }}">
                                                        <x-icon :type="$navKey" class="fa-fw" />
                                                        {{ trans('general.'.$navLabel) }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                @endif
                            @endcan

                            @can('admin')
                                @if ($snipeSettings->show_alerts_in_menu == '1')
                                    <livewire:alert-menu/>
                                @endif
                            @endcan



                            <!-- User Account: style can be found in dropdown.less -->
                            @auth
                                <li>
                                    <a href="{{ route('account.notifications') }}" title="{{ trans('portal.center') }}" aria-label="{{ trans('portal.center') }}{{ ($unread_count ?? 0) > 0 ? ' · '.trans('portal.unread').': '.$unread_count : '' }}">
                                        <i class="far fa-bell" aria-hidden="true"></i>
                                        <span class="sr-only">{{ trans('portal.center') }} · {{ trans('portal.unread') }}</span>
                                        @if(($unread_count ?? 0) > 0)<span class="label label-danger">{{ $unread_count }}</span>@endif
                                    </a>
                                </li>
                                <li class="dropdown user user-menu">

                                    <a aria-label="{{ auth()->user()->display_name }}" href="#" class="dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        @if (auth()->user()->present()->gravatar())
                                            <img src="{{ Auth::user()->present()->gravatar() }}" class="user-image"
                                                 alt="">
                                        @else
                                            <x-icon type="user" />
                                        @endif

                                        <span class="hidden-xs">
                                            {{ Auth::user()->display_name }}
                                            <strong class="caret"></strong>
                                        </span>
                                    </a>


                                    <ul class="dropdown-menu">

                                        <!-- User assets -->
                                        <li {!! (request()->is('account/view-assets') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('view-assets') }}">
                                                <x-icon type="checkmark" class="fa-fw" />
                                                {{ trans('general.viewassets') }}
                                            </a>
                                        </li>
                                        @can('viewRequestable', \App\Models\Asset::class)
                                            <li {!! (request()->is('account/requested') ? ' class="active" aria-current="page"' : '') !!}>
                                                <a href="{{ route('account.requested') }}">
                                                    <x-icon type="requested" class="fa-fw" />
                                                    {{ trans('general.requested_assets_menu') }}
                                                </a></li>
                                        @endcan

                                        @can('self.profile')
                                        <li {!! (request()->is('account/accept') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('account.accept') }}">
                                                <x-icon type="checkmark" class="fa-fw" />
                                                {{ trans('general.accept_assets_menu') }}
                                            </a>
                                        </li>

                                        @endcan
                                        <li {!! (request()->is('account/profile') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('profile') }}">
                                                <x-icon type="user" class="fa-fw" />
                                                {{ trans('general.editprofile') }}
                                            </a>
                                        </li>

                                        @can('self.profile')
                                            @if (Auth::user()->ldap_import!='1')
                                                <li {!! (request()->is('account/password') ? ' class="active" aria-current="page"' : '') !!}>
                                                    <a href="{{ route('account.password.index') }}">
                                                        <x-icon type="password" class="fa-fw"/>
                                                        {{ trans('general.changepassword') }}
                                                    </a>
                                                </li>
                                            @endif
                                        @endcan

                                        <li>
                                            <a type="button" data-theme-toggle aria-label="{{ trans('general.dark_mode') }}" class="btn-link btn-anchor" onclick="event.preventDefault();">
                                                {{ trans('general.dark_mode') }}
                                            </a>
                                        </li>

                                        @can('self.api')
                                            <li {!! (request()->is('account/api') ? ' class="active" aria-current="page"' : '') !!}>
                                                <a href="{{ route('user.api') }}">
                                                    <x-icon type="api-key" class="fa-fw" />
                                                     {{ trans('general.manage_api_keys') }}
                                                </a>
                                            </li>
                                        @endcan

                                        <li class="divider"></li>
                                        <li>
                                            <a href="{{ route('logout.get') }}"
                                               onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                                <x-icon type="logout" class="fa-fw" />
                                                 {{ trans('general.logout') }}
                                            </a>

                                            <form id="logout-form" action="{{ route('logout.post') }}" method="POST" style="display: none;">
                                                <button type="submit" style="display: none;" title="logout"></button>
                                                {{ csrf_field() }}
                                            </form>

                                        </li>
                                    </ul>
                                </li>
                            @endauth


                            @can('superadmin')
                                <li>
                                    <a href="{{ route('settings.index') }}" title="{{ trans('general.admin') }}" data-tooltip="true" data-placement="bottom">
                                        <x-icon type="admin-settings" />
                                        <span class="sr-only">{{ trans('general.admin') }}</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                </nav>

                <!-- Sidebar toggle button-->
            </header>

            <!-- Left side column. contains the logo and sidebar -->
            <aside class="main-sidebar" id="main-navigation">
                <!-- sidebar: style can be found in sidebar.less -->
                <section class="sidebar">
                    <!-- sidebar menu: : style can be found in sidebar.less -->
                    <ul class="sidebar-menu" data-widget="tree">
                        @can('admin')
                            <li class="header">{{ trans('general.overview') }}</li>
                            <li class="firstnav {{ request()->routeIs('home') ? 'active' : '' }}" @if(request()->routeIs('home')) aria-current="page" @endif>
                                <a href="{{ route('home') }}">
                                    <x-icon type="dashboard" class="fa-fw" />
                                    <span>{{ trans('general.dashboard') }}</span>
                                </a>
                            </li>
                        @endcan
                        <li class="{{ request()->routeIs('account.portal') ? 'active' : '' }}">
                            <a href="{{ route('account.portal') }}"><i class="fas fa-id-card fa-fw" aria-hidden="true"></i> <span>{{ trans('portal.title') }}</span></a>
                        </li>
                        <li class="{{ request()->routeIs('account', 'view-assets') ? 'active' : '' }}">
                            <a href="{{ route('view-assets') }}"><i class="fas fa-briefcase fa-fw" aria-hidden="true"></i> <span>{{ trans('portal.mine') }}</span></a>
                        </li>
                        <li class="{{ request()->routeIs('account.notifications') ? 'active' : '' }}">
                            <a href="{{ route('account.notifications') }}"><i class="fas fa-inbox fa-fw" aria-hidden="true"></i> <span>{{ trans('portal.center') }}</span></a>
                        </li>
                        <li class="header">{{ trans('general.inventory') }}</li>
                        @can('inventory_dashboard.view')
                            <li{!! (request()->routeIs('inventory.dashboard') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('inventory.dashboard') }}">
                                    <i class="fas fa-chart-pie fa-fw" aria-hidden="true"></i>
                                    <span>{{ trans('general.inventory_dashboard') }}</span>
                                </a>
                            </li>
                        @endcan
                        @can('index', \App\Models\Asset::class)
                                <li class="treeview{{ (request()->is('statuslabels/*') || (request()->is('hardware*') && !request()->is('hardware/bulkcheckout') && !request()->is('hardware/quickscancheckin') && !request()->is('hardware/checkins/due') && !request()->is('hardware/audit/due') && !request()->is('hardware/bulkaudit')) ? ' active' : '') }}">
                                <a href="#">
                                    <x-icon type="assets" class="fa-fw" />
                                    <span>{{ trans('general.assets') }}</span>
                                    <x-icon type="angle-left" class="pull-right fa-fw"/>
                                </a>
                                <ul class="treeview-menu">
                                    <li {!! (!request()->query('status_type') && (request()->is('hardware')) ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ url('hardware') }}">
                                            <x-icon type="circle" class="text-grey fa-fw"/>
                                            {{ trans('general.list_all') }}
                                            <span class="badge">
                                                {{ (isset($total_assets)) ? $total_assets : '' }}
                                            </span>
                                        </a>
                                    </li>

                                    <?php $status_navs = \App\Models\Statuslabel::where('show_in_nav', '=', 1)->withCount('assets as asset_count')->get(); ?>
                                    @if (count($status_navs) > 0)
                                        @foreach ($status_navs as $status_nav)
                                            <li{!! (request()->is('statuslabels/'.$status_nav->id) ? ' class="active" aria-current="page"' : '') !!}>
                                                <a href="{{ route('statuslabels.show', ['statuslabel' => $status_nav->id]) }}">
                                                    <i class="fas fa-circle text-grey fa-fw"
                                                       aria-hidden="true"{!!  ($status_nav->color!='' ? ' style="color: '.e($status_nav->color).'"' : '') !!}></i>
                                                    {{ $status_nav->name }}
                                                    <span class="badge badge-secondary">{{ $status_nav->asset_count }}</span></a></li>
                                        @endforeach
                                    @endif


                                    <li id="deployed-sidenav-option" {!! (request()->query('status_type') == 'Deployed' ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ url('hardware?status_type=Deployed') }}">
                                            <x-icon type="circle" class="text-blue fa-fw" />
                                            {{ trans('general.deployed') }}
                                            <span class="badge">{{ (isset($total_deployed_sidebar)) ? $total_deployed_sidebar : '' }}</span>
                                        </a>
                                    </li>
                                    <li id="rtd-sidenav-option"{!! (request()->query('status_type') == 'RTD' ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ url('hardware?status_type=RTD') }}">
                                            <x-icon type="circle" class="text-green fa-fw" />
                                            {{ trans('general.ready_to_deploy') }}
                                            <span class="badge">{{ (isset($total_rtd_sidebar)) ? $total_rtd_sidebar : '' }}</span>
                                        </a>
                                    </li>
                                    <li id="pending-sidenav-option"{!! (request()->query('status_type') == 'Pending' ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ url('hardware?status_type=Pending') }}">
                                            <x-icon type="circle" class="text-orange fa-fw" />
                                            {{ trans('general.pending') }}
                                            <span class="badge">{{ (isset($total_pending_sidebar)) ? $total_pending_sidebar : '' }}</span>
                                        </a>
                                    </li>
                                    <li id="undeployable-sidenav-option"{!! (request()->query('status_type') == 'Undeployable' ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ url('hardware?status_type=Undeployable') }}">
                                            <x-icon type="x" class="text-red fa-fw" />
                                            {{ trans('general.undeployable') }}
                                            <span class="badge">{{ (isset($total_undeployable_sidebar)) ? $total_undeployable_sidebar : '' }}</span>
                                        </a>
                                    </li>
                                    <li id="byod-sidenav-option"{!! (request()->query('status_type') == 'byod' ? ' class="active" aria-current="page"' : '') !!}>
                                        <a
                                            href="{{ url('hardware?status_type=byod') }}">
                                            <x-icon type="x" class="text-red fa-fw" />
                                            {{ trans('general.byod') }}
                                            <span class="badge">{{ (isset($total_byod_sidebar)) ? $total_byod_sidebar : '' }}</span>
                                        </a>
                                    </li>
                                    <li id="archived-sidenav-option"{!! (request()->query('status_type') == 'Archived' ? ' class="active" aria-current="page"' : '') !!}>
                                        <a
                                            href="{{ url('hardware?status_type=Archived') }}">
                                            <x-icon type="x" class="text-red fa-fw" />
                                            {{ trans('admin/hardware/general.archived') }}
                                            <span class="badge">{{ (isset($total_archived_sidebar)) ? $total_archived_sidebar : '' }}</span>
                                        </a>
                                    </li>
                                    <li id="requestable-sidenav-option"{!! (request()->query('status_type') == 'Requestable' ? ' class="active" aria-current="page"' : '') !!}>
                                        <a
                                            href="{{ url('hardware?status_type=Requestable') }}">
                                            <x-icon type="checkmark" class="text-blue fa-fw" />
                                            {{ trans('admin/hardware/general.requestable') }}
                                        </a>
                                    </li>

                                    @can('create', \App\Models\Asset::class)
                                        <li{!! (request()->query('status_type') == 'Deleted' ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ url('hardware?status_type=Deleted') }}">
                                                <i class="fa-solid fa-trash-can fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.deleted') }}
                                            </a>
                                        </li>
                                    @endcan
                                </ul>
                                </li>
                            @endcan
                                 <!-- ====== UNRWA Customization: CMDB Module ====== -->
@can('cmdb.view')
<li class="treeview {!! (Request::is('cmdb/*') ? ' active' : '') !!}">
    <a href="#">
        <i class="fas fa-network-wired fa-fw" aria-hidden="true"></i>
        <span>{{ trans('general.cmdb_nav') }}</span>
        <i class="fa fa-angle-left pull-right" aria-hidden="true"></i>
    </a>
    <ul class="treeview-menu">
        <li @class(['active' => request()->routeIs('cmdb.dashboard')])>
            <a href="{{ route('cmdb.dashboard') }}"><i class="fas fa-chart-pie fa-fw"></i> {{ trans('cmdb.dashboard') }}</a>
        </li>
        <li @class(['active' => request()->routeIs('cmdb.incidents', 'cmdb.objects.incidents')])>
            <a href="{{ route('cmdb.incidents') }}"><i class="fas fa-triangle-exclamation fa-fw"></i> {{ trans('cmdb.incidents') }}</a>
        </li>
        @can('cmdb.map.view')
        <li @class(['active' => request()->routeIs('cmdb.racks')])>
            <a href="{{ route('cmdb.racks') }}"><i class="fas fa-server fa-fw"></i> {{ trans('cmdb.racks') }}</a>
        </li>
        <li @class(['active' => request()->routeIs('cmdb.map')])>
            <a href="{{ route('cmdb.map') }}"><i class="fas fa-project-diagram fa-fw"></i> {{ trans('cmdb.map') }}</a>
        </li>
        @endcan
        @can('admin')
        <li @class(['active' => request()->routeIs('cmdb.relationships.*')])>
            <a href="{{ route('cmdb.relationships.index') }}"><i class="fas fa-arrows-alt-h fa-fw"></i> {{ trans('cmdb.types') }}</a>
        </li>
        @endcan
        <li {!! (Request::is('cmdb/objects*') ? ' class="active" aria-current="page"' : '') !!}>
            <a href="{{ route('cmdb.objects.index') }}"><i class="fas fa-server fa-fw" aria-hidden="true"></i> {{ trans('general.cmdb_items') }}</a>
        </li>
        <li {!! (Request::is('cmdb/types*') ? ' class="active" aria-current="page"' : '') !!}>
            <a href="{{ route('cmdb.types.index') }}"><i class="fas fa-sitemap fa-fw" aria-hidden="true"></i> {{ trans('general.cmdb_types_nav') }}</a>
        </li>
        @can('cmdb.types')
        <li @class(['active' => request()->routeIs('cmdb.lists.*')])>
            <a href="{{ route('cmdb.lists.index') }}"><i class="fas fa-list-ul fa-fw" aria-hidden="true"></i> {{ trans('cmdb.custom_lists') }}</a>
        </li>
        @endcan
        @can('cmdb.reports')
        <li {!! (Request::is('cmdb/reports*') ? ' class="active" aria-current="page"' : '') !!}>
            <a href="{{ route('cmdb.performance') }}"><i class="fas fa-chart-line fa-fw" aria-hidden="true"></i> {{ trans('general.cmdb_report') }}</a>
        </li>
        @endcan
    </ul>
</li>
@endcan
<!-- ============================================== -->
                        @can('view', \App\Models\License::class)
                            <li{!! (request()->is('licenses*') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('licenses.index') }}">
                                    <x-icon type="licenses" class="fa-fw"/>
                                    <span>{{ trans('general.licenses') }}</span>
                                </a>
                            </li>
                        @endcan
                        @can('index', \App\Models\Accessory::class)
                            <li id="accessories-sidenav-option"{!! (request()->is('accessories*') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('accessories.index') }}">
                                    <x-icon type="accessories" class="fa-fw" />
                                    <span>{{ trans('general.accessories') }}</span>
                                </a>
                            </li>
                        @endcan
                        @can('view', \App\Models\Consumable::class)
                            <li id="consumables-sidenav-option"{!! (request()->is('consumables*') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ url('consumables') }}">
                                    <x-icon type="consumables" class="fa-fw" />
                                    <span>{{ trans('general.consumables') }}</span>
                                </a>
                            </li>
                        @endcan
                        @can('view', \App\Models\Component::class)
                            <li id="components-sidenav-option"{!! (request()->is('components*') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('components.index') }}">
                                    <x-icon type="components" class="fa-fw" />
                                    <span>{{ trans('general.components') }}</span>
                                </a>
                            </li>
                        @endcan
                        @can('view', \App\Models\PredefinedKit::class)
                            <li id="kits-sidenav-option"{!! (request()->is('kits') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('kits.index') }}">
                                    <x-icon type="kits" class="fa-fw" />
                                    <span>{{ trans('general.kits') }}</span>
                                </a>
                            </li>
                        @endcan

                        @if (Gate::allows('checkout', \App\Models\Asset::class) || Gate::allows('checkin', \App\Models\Asset::class) || Gate::allows('audit', \App\Models\Asset::class) || Gate::allows('view', \App\Models\Asset::class) || Gate::allows('index', \App\Models\MaintenanceType::class))
                            <li class="header">{{ trans('general.asset_operations') }}</li>
                        @endif

                        @if (Gate::allows('checkout', \App\Models\Asset::class) || Gate::allows('checkin', \App\Models\Asset::class))
                            <li class="treeview{{ (request()->is('hardware/bulkcheckout') || request()->is('hardware/quickscancheckin') || request()->is('hardware/checkins/due') ? ' active' : '') }}">
                                <a href="#">
                                    <i class="fas fa-right-left fa-fw" aria-hidden="true"></i>
                                    <span>{{ trans('general.checkout_checkin') }}</span>
                                    <x-icon type="angle-left" class="pull-right fa-fw"/>
                                </a>
                                <ul class="treeview-menu">
                                    @can('checkout', \App\Models\Asset::class)
                                        <li{!! (request()->is('hardware/bulkcheckout') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('hardware.bulkcheckout.show') }}">
                                                <i class="fa-solid fa-arrow-right-from-bracket fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.bulk_checkout') }}
                                            </a>
                                        </li>
                                    @endcan
                                    @can('checkin', \App\Models\Asset::class)
                                        <li{!! (request()->is('hardware/quickscancheckin') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('hardware/quickscancheckin') }}">
                                                <i class="fa-solid fa-barcode fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.quickscan_checkin') }}
                                            </a>
                                        </li>
                                        <li id="checkin-due-sidenav-option"{!! (request()->is('hardware/checkins/due') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('assets.checkins.due') }}">
                                                <x-icon type="due" class="text-orange fa-fw"/>
                                                {{ trans('general.checkin_due') }}
                                                <span class="badge sidebar-badge--attention">{{ (isset($total_due_and_overdue_for_checkin)) ? $total_due_and_overdue_for_checkin : '' }}</span>
                                            </a>
                                        </li>
                                    @endcan
                                </ul>
                            </li>
                        @endif

                        @if (Gate::allows('audit', \App\Models\Asset::class) || Gate::allows('view', \App\Models\Asset::class) || Gate::allows('index', \App\Models\MaintenanceType::class))
                            <li class="treeview{{ (request()->is('hardware/audit/due') || request()->is('hardware/bulkaudit') || request()->is('maintenances*') || request()->is('maintenance-types*') ? ' active' : '') }}">
                                <a href="#">
                                    <x-icon type="audit" class="fa-fw"/>
                                    <span>{{ trans('general.audit_maintenance') }}</span>
                                    <x-icon type="angle-left" class="pull-right fa-fw"/>
                                </a>
                                <ul class="treeview-menu">
                                    @can('audit', \App\Models\Asset::class)
                                        <li id="audit-due-sidenav-option"{!! (request()->is('hardware/audit/due') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('assets.audit.due') }}">
                                                <x-icon type="audit" class="text-yellow fa-fw"/>
                                                {{ trans('general.audit_due') }}
                                                <span class="badge sidebar-badge--attention">{{ (isset($total_due_and_overdue_for_audit)) ? $total_due_and_overdue_for_audit : '' }}</span>
                                            </a>
                                        </li>
                                        <li id="bulk-audit-sidenav-option"{!! (request()->is('hardware/bulkaudit') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('assets.bulkaudit') }}">
                                                <i class="fa-solid fa-list-check fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.bulkaudit') }}
                                            </a>
                                        </li>
                                    @endcan
                                    @can('view', \App\Models\Asset::class)
                                        <li{!! (request()->is('maintenances') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('maintenances.index') }}">
                                                <x-icon type="maintenances" class="fa-fw"/>
                                                {{ trans('general.maintenances') }}
                                            </a>
                                        </li>
                                    @endcan
                                    @can('index', \App\Models\MaintenanceType::class)
                                        <li{!! (request()->is('maintenance-types*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('maintenance-types.index') }}">
                                                <x-icon type="circle" class="text-grey fa-fw"/>
                                                {{ trans('admin/maintenance_types/general.maintenance_types') }}
                                            </a>
                                        </li>
                                    @endcan
                                </ul>
                            </li>
                        @endif

                        <li class="header">{{ trans('general.people_and_requests') }}</li>
                        @can('view', \App\Models\User::class)
                                <li class="treeview{{ (request()->is('users*') ? ' active' : '') }}" id="users-sidenav-option">
                                    <a href="#">
                                        <x-icon type="users" class="fa-fw" />
                                        <span>{{ trans('general.people') }}</span>
                                        <x-icon type="angle-left" class="pull-right fa-fw"/>
                                    </a>

                                    <ul class="treeview-menu">
                                        <li {!! ((request()->is('users')  && (request()->input() == null)) ? ' class="active" aria-current="page"' : '') !!} id="users-sidenav-list-all">
                                            <a href="{{ route('users.index') }}">
                                                <x-icon type="circle" class="text-grey fa-fw fa-fw"/>
                                                {{ trans('general.list_all') }}
                                            </a>
                                        </li>
                                        <li{!! (request()->is('users') && request()->input('superadmins') == 'true' ? ' class="active" aria-current="page"' : '') !!} id="users-sidenav-superadmins">
                                            <a href="{{ route('users.index', ['superadmins' => 'true']) }}">
                                                <x-icon type="superadmin" class="text-danger fa-fw"/>
                                                {{ trans('general.show_superadmins') }}
                                            </a>
                                        </li>
                                        <li{!! (request()->is('users') && request()->input('admins') == 'true' ? ' class="active" aria-current="page"' : '') !!} id="users-sidenav-list-admins">
                                            <a href="{{ route('users.index', ['admins' => 'true']) }}">
                                                <x-icon type="admin" class="text-warning fa-fw"/>
                                                {{ trans('general.show_admins') }}
                                            </a>
                                        </li>
                                        <li{!! (request()->is('users') && request()->input('status') == 'deleted' ? ' class="active" aria-current="page"' : '') !!} id="users-sidenav-deleted">
                                            <a href="{{ route('users.index', ['status' => 'deleted']) }}">
                                                <x-icon type="x" class="text-danger fa-fw"/>
                                                {{ trans('general.deleted_users') }}
                                            </a>
                                        </li>
                                        <li{!! (request()->is('users') && request()->input('activated') == '1' ? ' class="active" aria-current="page"' : '') !!} id="users-sidenav-activated">
                                            <a href="{{ route('users.index', ['activated' => true]) }}">
                                                <i class="fa-solid fa-person-circle-check text-success fa-fw"></i>
                                                {{ trans('general.login_enabled') }}
                                            </a>
                                        </li>
                                        <li{!! (request()->is('users') && request()->input('activated') == '0' ? ' class="active" aria-current="page"' : '') !!} id="users-sidenav-not-activated">
                                            <a href="{{ route('users.index', ['activated' => false]) }}">
                                                <i class="fa-solid fa-person-circle-xmark text-danger fa-fw"></i>
                                                {{ trans('general.login_disabled') }}
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                        @endcan
                        @canany(['unrwa_requests.submit', 'unrwa_requests.view', 'document_center.view'])
                        <li class="treeview{{ (Request::is('unrwa-requests*') || Request::is('document-center*') ? ' active' : '') }}">
                            <a href="#">
                                <i class="fas fa-inbox fa-fw" aria-hidden="true"></i>
                                <span>{{ trans('general.requests_and_handover') }}</span>
                                <x-icon type="angle-left" class="pull-right fa-fw"/>
                            </a>
                            <ul class="treeview-menu">
                                @can('unrwa_requests.submit')
                                    <li{!! (Request::is('unrwa-requests') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ route('unrwa.requests.create') }}">
                                            <i class="fas fa-desktop fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.request_it_equipment') }}
                                        </a>
                                    </li>
                                @endcan
                                @can('unrwa_requests.view')
                                    <li{!! (Request::is('unrwa-requests/manage') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ route('unrwa.requests.manage') }}">
                                            <i class="fas fa-list-check fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.manage_requests') }}
                                        </a>
                                    </li>
                                @endcan
                                @can('document_center.view')
                                    <li{!! (Request::is('document-center*') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ route('document.center') }}">
                                            <i class="fas fa-file-invoice fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.document_center') }}
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </li>

                        @endcanany
                        @canany(['warehouse_stocktakes.view', 'warehouse_transfers.view'])
                            <li class="header">{{ trans('general.nav_warehouse') }}</li>
                        @endcanany
                        @can('warehouse_stocktakes.view')
                            <li{!! (request()->is('warehouse-stocktakes*') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('warehouse-stocktakes.index') }}"><i class="fas fa-clipboard-check fa-fw" aria-hidden="true"></i><span>{{ trans('stocktakes.title') }}</span></a>
                            </li>
                        @endcan
                        @can('warehouse_transfers.view')
                            <li{!! (request()->is('warehouse-transfers*') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('warehouse-transfers.index') }}">
                                    <i class="fas fa-warehouse fa-fw" aria-hidden="true"></i>
                                    <span>
                                        {{ trans('general.warehouse_transfers') }}
                                        @if(($warehouse_transfer_alert_count ?? 0) > 0)<span class="badge sidebar-badge--attention">{{ $warehouse_transfer_alert_count }}</span>@endif
                                    </span>
                                </a>
                            </li>
                        @endcan
                        @canany(['import', 'backend.interact'])
                            <li class="header">{{ trans('general.administration') }}</li>
                        @endcanany
                        @can('import')
                            <li id="import-sidenav-option"{!! (request()->is('import*') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('imports.index') }}">
                                    <x-icon type="import" class="fa-fw" />
                                    <span>{{ trans('general.import') }}</span>
                                </a>
                            </li>
                        @endcan
                        @can('backend.interact')
                            <li id="settings-sidenav-option" class="treeview {!! (request()->is(App\Helpers\Helper::SettingUrls()) ? ' active' : '') !!}">
                                <a href="#" id="settings">
                                    <x-icon type="settings" class="fa-fw" />
                                    <span>{{ trans('general.settings') }}</span>
                                    <x-icon type="angle-left" class="pull-right fa-fw"/>
                                </a>

                                <ul class="treeview-menu">
                                    @if(Gate::allows('view', App\Models\CustomField::class) || Gate::allows('view', App\Models\CustomFieldset::class))
                                        <li {!! (request()->is('fields*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('fields.index') }}">
                                                <i class="fa-solid fa-list-check fa-fw" aria-hidden="true"></i>
                                                {{ trans('admin/custom_fields/general.custom_fields') }}
                                            </a>
                                        </li>
                                    @endif

                                    @can('view', \App\Models\Statuslabel::class)
                                        <li {!! (request()->is('statuslabels*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('statuslabels.index') }}">
                                                <i class="fa-solid fa-tags fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.status_labels') }}
                                            </a>
                                        </li>
                                    @endcan

                                    @can('view', \App\Models\AssetModel::class)
                                        <li {!! (request()->is('models*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('models.index') }}">
                                                <i class="fa-solid fa-cubes fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.asset_models') }}
                                            </a>
                                        </li>
                                    @endcan

                                    @can('view', \App\Models\Category::class)
                                        <li {!! (request()->is('categories*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('categories.index') }}">
                                                <i class="fa-solid fa-folder-tree fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.categories') }}
                                            </a>
                                        </li>
                                    @endcan

                                    @can('view', \App\Models\Manufacturer::class)
                                        <li {!! (request()->is('manufacturers*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('manufacturers.index') }}">
                                                <i class="fa-solid fa-industry fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.manufacturers') }}
                                            </a>
                                        </li>
                                    @endcan

                                    @can('view', \App\Models\Supplier::class)
                                        <li {!! (request()->is('suppliers*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('suppliers.index') }}">
                                                <i class="fa-solid fa-truck fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.suppliers') }}
                                            </a>
                                        </li>
                                    @endcan

                                    @can('view', \App\Models\Department::class)
                                        <li {!! (request()->is('departments*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('departments.index') }}">
                                                <i class="fa-solid fa-sitemap fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.departments') }}
                                            </a>
                                        </li>
                                    @endcan

                                    @can('view', \App\Models\Location::class)
                                        <li {!! (request()->is('locations*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('locations.index') }}">
                                                <i class="fa-solid fa-location-dot fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.locations') }}
                                            </a>
                                        </li>
                                    @endcan

                                    @can('view', \App\Models\Company::class)
                                        <li {!! (request()->is('companies*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('companies.index') }}">
                                                <i class="fa-solid fa-building fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.companies') }}
                                            </a>
                                        </li>
                                    @endcan

                                    @can('view', \App\Models\Depreciation::class)
                                        <li  {!! (request()->is('depreciations*') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('depreciations.index') }}">
                                                <i class="fa-solid fa-chart-line fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.depreciation') }}
                                            </a>
                                        </li>
                                    @endcan
                                </ul>
                            </li>
                        @endcan

                        @can('reports.view')
                            <li class="header">{{ trans('general.insights') }}</li>
                            <li class="treeview{{ (request()->is('reports*') ? ' active' : '') }}">

                                <a href="#" class="dropdown-toggle">
                                    <x-icon type="reports" class="fa-fw" />
                                    <span>{{ trans('general.reports') }}</span>
                                    <x-icon type="angle-left" class="pull-right"/>
                                </a>

                                <ul class="treeview-menu">
                                    <li {!! (request()->is('reports') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ route('reports.index') }}">
                                            <i class="fa-solid fa-table-list fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.list_all') }}
                                        </a>
                                    </li>
                                    @can('activity.view')
                                        <li {!! (request()->is('reports/activity') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('reports.activity') }}">
                                                <i class="fa-solid fa-clock-rotate-left fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.activity_report') }}
                                            </a>
                                        </li>
                                    @endcan
                                    <li {!! (request()->is('reports/custom') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ url('reports/custom') }}">
                                            <i class="fa-solid fa-sliders fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.custom_report') }}
                                        </a>
                                    </li>
                                    <li {!! (request()->routeIs('reports.custom.component') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ route('reports.custom.component') }}">
                                            <i class="fa-solid fa-puzzle-piece fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.custom_component_report') }}
                                        </a>
                                    </li>
                                    <li {!! (request()->routeIs('reports.custom.consumable') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ route('reports.custom.consumable') }}">
                                            <i class="fa-solid fa-box-open fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.custom_consumable_report') }}
                                        </a>
                                    </li>
                                    @can('activity.view')
                                        <li {!! (request()->is('reports/audit') ? ' class="active" aria-current="page"' : '') !!}>
                                            <a href="{{ route('reports.audit') }}">
                                                <i class="fa-solid fa-clipboard-check fa-fw" aria-hidden="true"></i>
                                                {{ trans('general.audit_report') }}</a>
                                        </li>
                                    @endcan
                                    <li {!! (request()->is('reports/depreciation') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ url('reports/depreciation') }}">
                                            <i class="fa-solid fa-chart-pie fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.depreciation_report') }}
                                        </a>
                                    </li>
                                    <li {!! (request()->is('reports/licenses') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ url('reports/licenses') }}">
                                            <i class="fa-solid fa-key fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.license_report') }}
                                        </a>
                                    </li>
                                    <li {!! (request()->routeIs('ui.reports.maintenances') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ route('ui.reports.maintenances') }}">
                                            <i class="fa-solid fa-screwdriver-wrench fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.asset_maintenance_report') }}
                                        </a>
                                    </li>
                                    <li {!! (request()->is('reports/unaccepted_assets') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ url('reports/unaccepted_assets') }}">
                                            <i class="fa-solid fa-file-circle-exclamation fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.unaccepted_asset_report') }}
                                        </a>
                                    </li>
                                    <li  {!! (request()->is('reports/accessories') ? ' class="active" aria-current="page"' : '') !!}>
                                        <a href="{{ url('reports/accessories') }}">
                                            <i class="fa-solid fa-keyboard fa-fw" aria-hidden="true"></i>
                                            {{ trans('general.accessory_report') }}
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        @endcan

                     <!--    @can('viewRequestable', \App\Models\Asset::class)
                           <li{!! (request()->is('account/requestable-assets') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('requestable-assets') }}">
                                    <x-icon type="requestable" class="fa-fw" />
                                    <span>{{ trans('general.requestable_items') }}</span>
                                </a>
                            </li>
                        @endcan -->
                    </ul>
                </section>
                <!-- /.sidebar -->
            </aside>

            <!-- Content Wrapper. Contains page content -->

            <div class="content-wrapper" role="main" id="setting-list">

                @include('partials.impersonation-banner')

                @if ($debug_in_production)
                    <div class="row" style="margin-bottom: 0px; background-color: red; color: white; font-size: 15px;">
                        <div class="col-md-12"
                             style="margin-bottom: 0px; background-color: #b50408 ; color: white; padding: 10px 20px 10px 30px; font-size: 16px;">
                            <x-icon type="warning" class="fa-3x pull-left"/>
                            <strong>{{ strtoupper(trans('general.debug_warning')) }}:</strong>
                            {!! trans('general.debug_warning_text') !!}
                        </div>
                    </div>
                @endif

                <!-- Content Header (Page header) -->
                <section class="content-header">


                    <div class="row">
                        <div class="col-md-12" style="margin-bottom: 0px;">

                            <h1 class="pull-left pagetitle">

                                @if (Breadcrumbs::has() && (Breadcrumbs::current()->count() > 1))
                                    <ul>

                                    @foreach (Breadcrumbs::current() as $crumbs)
                                        @if ($crumbs->url() && !$loop->last)
                                            <li class="breadcrumb-item">
                                                <a href="{{ $crumbs->url() }}" @if ($loop->first) aria-label="{{ $crumbs->title() }}" @endif>
                                                    @if ($loop->first)
                                                        <x-icon type="home" />
                                                    @else
                                                        {{ $crumbs->title() }}
                                                    @endif
                                                </a>
                                                <x-icon type="angle-right" />
                                            </li>
                                        @elseif (is_null($crumbs->url()) && !$loop->last)
                                            <li class="breadcrumb-item active">
                                                {{ $crumbs->title() }}
                                                <x-icon type="angle-right" />
                                            </li>
                                       @else
                                            <li class="breadcrumb-item active">
                                                {{ $crumbs->title() }}
                                            </li>
                                        @endif
                                    @endforeach

                                    </ul>
                                @else
                                    @yield('title')
                                @endif

                            </h1>

                                @if (isset($helpText))
                                    @include ('partials.more-info',
                                                           [
                                                               'helpText' => $helpText,
                                                               'helpPosition' => (isset($helpPosition)) ? $helpPosition : 'left'
                                                           ])
                                @endif
                                @hasSection('header_right')
                                    <div class="page-actions">
                                        @yield('header_right')
                                    </div>
                                @endif

                        </div>
                    </div>
                </section>


                <section class="content workspace-content" id="main" tabindex="-1" style="padding-top: 0px;">

                    <!-- Notifications -->
                    <div class="row">
                        @if (config('app.lock_passwords'))
                            <div class="col-md-12">
                                <x-callout type="info" role="status">
                                    {{ trans('general.some_features_disabled') }}
                                </x-callout>
                            </div>
                        @endif

                        <x-notifications />
                    </div>


                    <!-- Content -->
                    <div id="{!! (request()->is('*api*') ? 'app' : 'webui') !!}">
                        @yield('content')
                    </div>

                </section>

            </div><!-- /.content-wrapper -->
            <footer class="main-footer hidden-print" style="display:grid;flex-direction:column;">

                <div class="hidden-xs pull-left">
                    <div class="pull-left footer-links">
                         {!! trans('general.footer_credit') !!}

                    </div>
                    <div class="pull-right">
                    @if ($snipeSettings->version_footer!='off')
                        @if (($snipeSettings->version_footer=='on') || (($snipeSettings->version_footer=='admin') && (Auth::user()->isSuperUser()=='1')))
                            &nbsp; {{ trans('general.version') }} {{ config('version.app_version') }} -
                            {{ trans('general.build') }} {{ config('version.build_version') }} ({{ config('version.branch') }})
                        @endif
                    @endif

                    @if (isset($user) && ($user->isSuperUser()) && (app()->environment('local')))
                       <a href="{{ url('telescope') }}" class="label label-default" rel="noopener">Open Telescope</a>
                    @endif




                    @if ($snipeSettings->support_footer!='off')
                        @if (($snipeSettings->support_footer=='on') || (($snipeSettings->support_footer=='admin') && (Auth::user()->isSuperUser()=='1')))
                            <a target="_blank" class="label label-default"
                               href="https://snipe-it.readme.io/docs/overview"
                               rel="noopener">{{ trans('general.user_manual') }}</a>
                            <a target="_blank" class="label label-default" href="https://snipeitapp.com/support/"
                               rel="noopener">{{ trans('general.bug_report') }}</a>
                        @endif
                    @endif

                    @if ($snipeSettings->privacy_policy_link!='')
                        <a target="_blank" class="label label-default" rel="noopener"
                           href="{{  $snipeSettings->privacy_policy_link }}"
                           target="_new">{{ trans('admin/settings/general.privacy_policy') }}</a>
                    @endif
                    </div>
                    <br>
                    @if ($snipeSettings->footer_text!='')
                        <div class="pull-left">
                            {!!  Helper::parseEscapedMarkedown($snipeSettings->footer_text)  !!}
                        </div>
                    @endif
                </div>
            </footer>
        </div><!-- ./wrapper -->


        <!-- end main container -->

        <div class="modal modal-danger fade" id="dataConfirmModal" tabindex="-1" role="dialog" aria-labelledby="dataConfirmModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                        <h4 class="modal-title" id="dataConfirmModalLabel">
                            <span class="modal-header-icon"></span>&nbsp;
                        </h4>
                    </div>
                    <div class="modal-body"></div>
                    <div class="modal-footer">
                        <form method="post" id="deleteForm" role="form" action="">
                            {{ csrf_field() }}
                            {{ method_field('DELETE') }}

                            <button type="button" class="btn btn-default pull-left"
                                    data-dismiss="modal">{{ trans('general.cancel') }}</button>
                            <button type="submit" class="btn btn-outline"
                                    id="dataConfirmOK">{{ trans('general.yes') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>


        <div class="modal modal-warning fade" id="restoreConfirmModal" tabindex="-1" role="dialog"
             aria-labelledby="confirmModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                        <h4 class="modal-title" id="confirmModalLabel">&nbsp;</h4>
                    </div>
                    <div class="modal-body"></div>
                    <div class="modal-footer">
                        <form method="post" id="restoreForm" role="form">
                            {{ csrf_field() }}
                            {{ method_field('POST') }}

                            <button type="button" class="btn btn-default pull-left"
                                    data-dismiss="modal">{{ trans('general.cancel') }}</button>
                            <button type="submit" class="btn btn-outline"
                                    id="dataConfirmOK">{{ trans('general.yes') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>



        {{-- Javascript files --}}
        <script src="{{ url(mix('js/dist/all.js')) }}" nonce="{{ csrf_token() }}"></script>
        <script src="{{ url('js/select2/i18n/'.Helper::mapBackToLegacyLocale(app()->getLocale()).'.js') }}"></script>

        {{-- Page level javascript --}}
        @stack('js')

        @section('moar_scripts')
        @show


        <script nonce="{{ csrf_token() }}">

            // Handle the first selected tabs regardless of permissions
            if ($('li.snipetab').is(':first-of-type')) {
                var hash = $('li.snipetab:first-of-type').children().attr('href');
                $('li.snipetab:first-of-type').addClass('active');
                $('div'+hash+'.snipetab-pane').addClass('in active');
            }


            //color picker with addon
            $(".color").colorpicker();


            var clipboard = new ClipboardJS('.js-copy-link');

            clipboard.on('success', function(e) {
                e.text = e.text.replace(/^\s/, '').trim();
                var clickedElement = $(e.trigger);
                clickedElement.tooltip('hide').attr('data-original-title', '{{ trans('general.copied') }}').tooltip('show');
            });


            // Reference: https://jqueryvalidation.org/validate/
            //
            // Two form-ids get the same validator: `create-form` is the default
            // id emitted by the form blade component, and `checkout_form` is
            // the anti-double-submit id used by the six checkout flows. Both
            // need the same error styling + select2 error placement, so we
            // init in a loop instead of duplicating the options block.
            var snipeValidatorOptions = {
                ignore: 'input[type=hidden]',
                errorClass: 'alert-msg',
                errorElement: 'div',
                errorPlacement: function(error, element) {
                    // Screen readers only announce inserted error text when the
                    // error element carries role=alert (aria-live=assertive is
                    // implied, but set explicitly for older AT compatibility).
                    // The X icon is applied via the .alert-msg::before CSS rule
                    // (see resources/assets/less/app.less); prepending it here
                    // would be wiped on re-validation, when jQuery Validate
                    // calls label.html(msg) on the existing element.
                    error.attr('role', 'alert');
                    error.attr('aria-live', 'assertive');

                    if ($(element).hasClass('select2') || $(element).hasClass('js-data-ajax')) {
                        // If the element is a select2 then append the error to the parent div
                        element.parent('div').append(error);

                     } else if ($(element).parent().hasClass('input-group')) {
                        var end_input_group = $(element).next('.input-group-addon').parent();
                        error.insertAfter(end_input_group);
                    } else {
                        error.insertAfter(element);
                    }

                },
                highlight: function(inputElement) {
                    // Put the error-state class on the enclosing .form-group
                    // so both the input AND its <label class="control-label">
                    // get Bootstrap 3's has-error decoration (the label goes
                    // red via .has-error .control-label). .closest() walks up
                    // regardless of nesting, so this works for plain inputs,
                    // input-groups (input + addon), and select2-wrapped selects
                    // without a per-shape branch.
                    var $group = $(inputElement).closest('.form-group');
                    $group.addClass('has-error');
                    // Blow away any inline help block that would collide with
                    // the newly-inserted error text.
                    $group.find('.help-block').remove();
                },
                unhighlight: function(inputElement) {
                    $(inputElement).closest('.form-group').removeClass('has-error');
                },

            };

            $('#create-form, #checkout_form, #userForm, #adjustQuantityForm').each(function () {
                $(this).validate(snipeValidatorOptions);
            });

            $.extend($.validator.messages, {
                required: "{{ trans('validation.generic.required') }}",
                email: "{{ trans('validation.generic.email') }}"
            });

            $.validator.addMethod('pattern', function(value, element, param) {
                if (this.optional(element)) {
                    return true;
                }
                if (typeof param === 'string') {
                    param = new RegExp('^(?:' + param + ')$');
                }
                return param.test(value);
            }, '{{ trans('validation.generic.invalid_value_in_field') }}');

            // Generic radio-toggles-required-select handler. Any form pattern
            // where a radio group hides/shows sibling <select>s (checkout-to
            // type in checkout forms today; any future similar toggle) can
            // opt in by giving the radios a `data-required-select` attribute
            // whose value is a CSS selector for the field the checked radio
            // should mark required. Radios that don't set the attribute are
            // ignored; selects that only appear as data-required-select
            // targets get their required attribute cleared when a different
            // radio in the same group is chosen. Runs once on ready + on
            // every change so page-refresh state and interactive toggles
            // both stay in sync.
            //
            // The visibility check is critical for asset create/edit, where
            // the checkout-selector partial is rendered hidden and only
            // revealed after a deployable status is picked. Without it, the
            // browser tries to enforce required on an invisible select and
            // silently blocks the save.
            var applyRadioRequiredSelects = function () {
                // Group opted-in radios by name, collecting the list of CSS
                // selectors each group can point at. Reading via .attr()
                // rather than .data() because .data() caches on first access
                // and can miss late-changing values in select2 / Bootstrap
                // data-toggle="buttons" environments. Only VISIBLE radios
                // count — a hidden checkout-selector on asset create/edit
                // is inert and shouldn't be pinning required on anything.
                var groups = {};
                $('input[type=radio][data-required-select]:visible').each(function () {
                    var name = this.name;
                    var target = this.getAttribute('data-required-select');
                    if (!name || !target) return;
                    if (!groups[name]) groups[name] = [];
                    if (groups[name].indexOf(target) === -1) groups[name].push(target);
                });

                // For each group, pin required on the currently-checked
                // radio's target and clear it from every sibling target.
                // If the target select itself is hidden (e.g., the "user"
                // form-group is display:none because a non-deployable status
                // was picked), don't set required on it — the browser would
                // block form submit on an invisible element.
                Object.keys(groups).forEach(function (name) {
                    var $checked = $('input[name="' + name + '"]:checked');
                    var checkedTarget = $checked.length ? $checked[0].getAttribute('data-required-select') : null;
                    groups[name].forEach(function (selector) {
                        var $target = $(selector);
                        var shouldBeRequired = selector === checkedTarget && $target.is(':visible');
                        $target.prop('required', shouldBeRequired);
                    });
                });
            };
            $(document).on('change', 'input[type=radio][data-required-select]', applyRadioRequiredSelects);
            $(document).ready(applyRadioRequiredSelects);


            function showHideEncValue(e) {
                // Use element id to find the text element to hide / show
                var targetElement = e.id+"-to-show";
                var hiddenElement = e.id+"-to-hide";
                var targetEl = document.getElementById(targetElement);
                var isMarkdown = targetEl && targetEl.dataset.markdown;
                var audio = new Audio('{{ config('app.url') }}/sounds/lock.mp3');
                if($(e).hasClass('fa-lock')) {
                    @if ((isset($user)) && ($user->enable_sounds))
                        audio.play()
                    @endif
                    $(e).removeClass('fa-lock').addClass('fa-unlock');
                    // Show the encrypted custom value and hide the element with asterisks
                    if (isMarkdown) {
                        targetEl.style.display = "block";
                    } else {
                        targetEl.style.fontSize = "100%";
                    }
                    document.getElementById(hiddenElement).style.display = "none";

                } else {
                    @if ((isset($user)) && ($user->enable_sounds))
                        audio.play()
                    @endif
                    $(e).removeClass('fa-unlock').addClass('fa-lock');
                    // ClipboardJS can't copy display:none elements so use a trick to hide the value
                    if (isMarkdown) {
                        targetEl.style.display = "none";
                    } else {
                        // ClipboardJS can't copy display:none elements so use a trick to hide the value
                        targetEl.style.fontSize = "0px";
                    }
                    document.getElementById(hiddenElement).style.display = "";

                 }
             }




            $(document).ready(function () {
                const panelButton = document.getElementById('expand-info-panel-button');
                if (panelButton) {
                    const sidePanel = document.querySelector('.workspace-content .side-box');
                    const mainPanel = document.querySelector('.workspace-content .main-panel');
                    function setPanelExpanded(expanded) {
                        sidePanel.parentElement.hidden = !expanded;
                        sidePanel.classList.toggle('expanded', expanded);
                        mainPanel.classList.toggle('col-md-9', expanded);
                        mainPanel.classList.toggle('col-md-12', !expanded);
                        panelButton.setAttribute('aria-expanded', String(expanded));
                    }

                    if (sidePanel && mainPanel) {
                        setPanelExpanded(localStorage.getItem('side_panel_state') !== 'collapsed');
                        panelButton.addEventListener('click', function () {
                            const expanded = panelButton.getAttribute('aria-expanded') !== 'true';
                            setPanelExpanded(expanded);
                            localStorage.setItem('side_panel_state', expanded ? 'expanded' : 'collapsed');
                        });
                    }
                }



                // This handles the show/hide for cloned items
                $('#use_cloned_image').click(function() {
                    if ($('#use_cloned_image').is(':checked')) {
                        $('#image_delete').prop('checked', false);
                        $('#image-upload').hide();
                        $('#existing-image').show();
                    } else {
                        $('#image-upload').show();
                        $('#existing-image').hide();
                    }
                    //$('#image-upload').hide();
                });

                // Invoke Bootstrap 3's tooltip
                $('[data-tooltip="true"]').tooltip({
                    container: 'body',
                    animation: true,
                    trigger: 'hover focus',
                });

                $('[data-toggle="popover"]').popover();
                $('.select2 span').addClass('needsclick');
                $('.select2 span').removeAttr('title');

                // This javascript handles saving the state of the menu (expanded or not)
                $('body').bind('expanded.pushMenu', function () {
                    $.ajax({
                        type: 'GET',
                        url: "{{ route('account.menuprefs', ['state'=>'open']) }}",
                        _token: "{{ csrf_token() }}"
                    });

                });

                $('body').bind('collapsed.pushMenu', function () {
                    $.ajax({
                        type: 'GET',
                        url: "{{ route('account.menuprefs', ['state'=>'close']) }}",
                        _token: "{{ csrf_token() }}"
                    });
                });

            });

            // Initiate the ekko lightbox
            $(document).on('click', '[data-toggle="lightbox"]', function (event) {
                event.preventDefault();
                $(this).ekkoLightbox();
            });
            // Anti-double-click on checkout forms. The old implementation did
            //   event.preventDefault(); $btn.prop('disabled', true); this.submit();
            // which submitted the form NATIVELY (without re-firing the submit
            // event), bypassing jQuery Validate entirely — hence any JS
            // validation error was visible for a single frame before the form
            // shipped straight to the server.
            //
            // New shape: let the normal submit lifecycle run, and only disable
            // the button when the submit has not been cancelled by a prior
            // handler (jQuery Validate calls event.preventDefault() when the
            // form is invalid, so we skip the disable in that case and the
            // operator can fix + retry). jQuery Validate is bound at .validate()
            // time (line ~2390 above) which runs before this ready() callback,
            // so its handler is registered — and fires — first.
            $(document).ready(function () {
                $('#checkout_form').on('submit', function (event) {
                    if (event.isDefaultPrevented()) {
                        return;
                    }
                    $('#submit_button').prop('disabled', true);
                });
            });

            // Select encrypted custom fields to hide them in the asset list
            $(document).ready(function() {
                // Selector for elements with css-padlock class
                var selector = 'td.css-padlock';

                // Function to add original value to elements
                function addValue($element) {
                    var originalHtml = $element.html().trim();
                    var originalText = $element.text().trim();
                    var hasHtmlContent = originalHtml !== '' && originalHtml !== originalText;

                    // Show asterisks only for non-empty values
                    if (originalText !== '') {
                        var asterisks = '*'.repeat(11);
                        // Avoid reprocessing already-asterisked elements
                        if (originalText !== asterisks) {
                            if (hasHtmlContent) {
                                $element.data('encrypted-html', originalHtml);
                            }
                            $element.attr('value', originalText);
                        }

                        // Hide the original value and show a fixed-length asterisk placeholder
                        $element.text(asterisks);

                        // Add click event to show original value
                        $element.click(function() {
                            var $this = $(this);
                            if ($this.text().trim() === asterisks) {
                                var savedHtml = $this.data('encrypted-html');
                                if (savedHtml) {
                                    $this.html(savedHtml);
                                } else {
                                    $this.text($this.attr('value'));
                                }
                            } else {
                                $this.text(asterisks);
                            }
                        });
                    }
                }
                // Add value to existing elements
                $(selector).each(function() {
                    addValue($(this));
                });

                // Function to handle mutations in the DOM because content is generated dynamically
                var observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        // Check if new nodes have been inserted
                        if (mutation.type === 'childList') {
                            mutation.addedNodes.forEach(function(node) {
                                if ($(node).is(selector)) {
                                    addValue($(node));
                                } else {
                                    $(node).find(selector).each(function() {
                                        addValue($(this));
                                    });
                                }
                            });
                        }
                    });
                });

                // Configure the observer to observe changes in the DOM
                var config = { childList: true, subtree: true };
                observer.observe(document.body, config);
            });


        </script>

        @if ((session()->get('topsearch')=='true') || (request()->is('/')))
            <script nonce="{{ csrf_token() }}">
                if (window.matchMedia('(pointer:fine)').matches) $('#tagSearch').trigger('focus');
            </script>
        @endif

        @include('partials.theme-mode-toggle')

        </body>
</html>
