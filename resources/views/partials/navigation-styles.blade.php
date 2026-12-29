<style>
    :root { --work-surface:#fff; --work-text:#182e46; --work-muted:#536b80; --work-line:#dce4ed; --work-soft:#f2f6fa; --work-accent:#146996; --work-rail:color-mix(in srgb,var(--main-theme-color) 23%,#0c1e32); }
    [data-theme="dark"] { --work-surface:#212c38; --work-text:#eef5fd; --work-muted:#b1c2d4; --work-line:#3c4b5b; --work-soft:#293847; --work-accent:#8fd3fc; }
    .main-header { container:app-header / inline-size; max-height:none; }
    .main-header .navbar.navbar-static-top { display:flex; align-items:center; gap:12px; min-height:62px; padding:0 16px; margin:0!important; background:var(--work-surface)!important; border-bottom:1px solid var(--work-line); box-shadow:none; }
    .main-header .navbar .nav.navbar-nav,.main-header .navbar .left-navblock,.main-header .navbar .navbar-custom-menu { background:transparent!important; }
    .main-header .navbar .navbar-custom-menu .dropdown-menu { margin-inline:0!important; background:var(--work-surface)!important; border:1px solid var(--work-line); padding:6px; border-radius:10px; box-shadow:0 10px 24px #0b253324; max-width:calc(100vw - 22px); }
    .main-header .navbar .navbar-custom-menu :is(.nav-create,.user) .dropdown-menu > li:not(.divider) { background:transparent!important; }
    .main-header .navbar .navbar-custom-menu .dropdown-menu > li > a { color:var(--work-text)!important; background:transparent!important; border-radius:6px; padding:9px 12px; text-align:start; }
    .main-header .navbar .navbar-custom-menu .dropdown-menu > li:is(:hover,.active) > a { color:var(--work-accent)!important; background:var(--work-soft)!important; }
    [dir=rtl] .main-header .navbar .navbar-custom-menu .dropdown-menu { left:0!important; right:auto!important; }
    .main-header .navbar::before,.main-header .navbar::after { display:none; }
    .main-header .navbar .sidebar-toggle.btn { display:grid!important; place-items:center; flex:none; width:36px; height:36px; padding:0!important; margin:0!important; position:static; border:0; border-radius:8px; }
    .main-header .navbar .navbar-left { min-width:0; max-width:20%; margin:0; }
    .main-header .navbar .left-navblock { margin:0; padding:0; max-width:100%; }
    .main-header .navbar .logo.navbar-brand { display:block!important; float:none; width:auto!important; max-width:100%; height:auto; line-height:38px; padding:0; margin:0; font-size:17px; font-weight:700; text-align:start; text-overflow:ellipsis; overflow:hidden; white-space:nowrap; }
    .main-header .logo .navbar-brand-img { max-height:34px; max-width:100%; width:auto; }
    .main-header .navbar .navbar-custom-menu { flex:none; }
    .main-header .navbar-left + .navbar-custom-menu { margin-inline-start:auto; }
    .main-header .navbar-custom-menu > .navbar-nav { display:flex; align-items:center; float:none; margin:0; gap:3px; padding:0; }
    .main-header .navbar-custom-menu > .navbar-nav::before,.main-header .navbar-custom-menu > .navbar-nav::after { display:none; }
    .main-header .navbar-custom-menu > .navbar-nav > li.nav-create { margin:0; }
    .main-header .navbar .navbar-custom-menu > .navbar-nav > li > a, .main-header .navbar .sidebar-toggle.btn, .main-header .navbar .logo.navbar-brand { color:var(--work-text)!important; background:transparent!important; }
    .main-header .navbar .navbar-custom-menu > .navbar-nav > li > a { display:flex; align-items:center; justify-content:center; padding:0 10px; height:38px; min-width:35px; border-radius:8px; gap:6px; }
    .main-header .navbar .navbar-custom-menu > .navbar-nav > li > a:hover,.main-header .navbar .sidebar-toggle.btn:hover { background:var(--work-soft)!important; }
    .main-header .navbar .navbar-custom-menu > .navbar-nav > li.nav-create > a { width:38px; background:var(--work-accent)!important; color:var(--work-surface)!important; font-size:17px; }
    .main-header .navbar .navbar-custom-menu > .navbar-nav > li.nav-create > a:is(:hover,[aria-expanded=true]) { box-shadow:inset 0 0 0 40px #0002; }
    .main-header .nav-create .dropdown-menu i { margin-inline-end:8px; }
    .main-header .navbar .user .user-image { margin:0; height:28px; width:28px; }
    .main-header .user-menu > a span { max-width:130px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
    .main-header .nav-shortcuts { display:flex; flex:none; align-items:center; gap:2px; list-style:none; margin:0; padding:0; padding-inline-end:12px; border-inline-end:1px solid var(--work-line); }
    .main-header .nav-shortcuts a { display:grid; place-items:center; width:38px; height:38px; border-radius:9px; font-size:17px; color:var(--work-muted); text-decoration:none; }
    .main-header .nav-shortcuts a:is(:hover,:focus-visible,[aria-current]) { background:var(--work-soft); color:var(--work-accent); }
    .main-header .nav-shortcuts a[aria-current] { box-shadow:inset 0 -2px var(--work-accent); }
    .main-header .navbar :is(a,button):focus-visible { outline:2px solid var(--work-accent); outline-offset:2px; }
    .global-search { position:relative; display:flex; align-items:center; flex:1 1 36%; max-width:540px; min-width:0; height:38px; margin:0 auto; border:1px solid var(--work-line); background:var(--work-soft); border-radius:9px; color:var(--work-muted); }
    .global-search:focus-within { border-color:var(--work-accent); box-shadow:0 0 0 3px color-mix(in srgb,var(--work-accent) 12%,transparent); }
    .global-search #tagSearch { width:100%; height:100%; min-width:0; background:transparent!important; color:var(--work-text)!important; border:0!important; box-shadow:none; outline:0; padding:0 5px; font:inherit; }
    .global-search #tagSearch::placeholder { color:var(--work-muted); opacity:1; }
    .global-search #topSearchButton { background:none; color:inherit; border:0; padding:0 10px; height:100%; }
    .global-search kbd { white-space:nowrap; margin-inline-end:8px; padding:2px 5px; color:inherit; background:var(--work-surface); border:1px solid var(--work-line); box-shadow:none; }
    #search-suggestions { position:absolute; top:calc(100% + 7px); inset-inline-start:0; width:max(100%,340px); max-height:min(68vh,540px); overflow:auto; background:var(--work-surface); color:var(--work-text); border:1px solid var(--work-line); border-radius:12px; padding:9px; z-index:1050; box-shadow:0 12px 32px #0b253321; }
    .search-full { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr)); gap:16px; align-items:start; }
    .search-full .search-group, .search-status { padding:12px; background:var(--work-surface); border:1px solid var(--work-line); border-radius:12px; }
    .search-group h3,.search-hit,.search-all { display:flex; gap:10px; align-items:center; justify-content:space-between; padding:10px 12px; margin:0; border-radius:7px; font-size:14px; font-weight:600; color:var(--work-text)!important; overflow-wrap:anywhere; }
    .search-group h3 { background:var(--work-soft); font-size:13px; }
    .search-group h3 a,.search-all { color:var(--work-accent)!important; }
    .search-hit small { display:block; color:var(--work-muted); font-weight:400; }
    .search-hit:hover,.search-hit:focus { background:var(--work-soft); }
    .search-all { position:sticky; bottom:-9px; background:var(--work-surface); border-top:1px solid var(--work-line); justify-content:center; }
    [dir=rtl] .search-hit i { transform:scaleX(-1); }
    body.sidebar-mini .wrapper,body.sidebar-mini .main-sidebar { background:var(--work-rail)!important; }
    body.sidebar-mini .main-sidebar { padding-top:6px; }
    .sidebar .sidebar-menu > li.header { color:#a1b8cc!important; background:transparent!important; font-size:11px; text-transform:uppercase; font-weight:600; padding:18px 18px 6px; letter-spacing:.065em; }
    [dir=rtl] .sidebar-menu > li.header { letter-spacing:normal!important; }
    .sidebar .sidebar-menu li > a, .sidebar .sidebar-menu li > a i { color:#e1eaf4!important; }
    .sidebar .sidebar-menu > li > a { padding:11px 13px!important; margin:2px 8px; border:0!important; border-radius:8px; font-weight:500; background:none!important; }
    .sidebar .sidebar-menu > li > a > i:first-child { width:18px; margin-inline-end:8px; text-align:center; }
    .sidebar .sidebar-menu > li.treeview > a { padding-inline-end:30px!important; white-space:normal; line-height:1.45; }
    .sidebar .sidebar-menu > li.treeview > a > .pull-right { position:absolute; left:auto; right:auto; inset-inline-end:10px; margin:0; top:50%; translate:0 -50%; }
    .sidebar .sidebar-menu > li.active > a, .sidebar .sidebar-menu > li:hover > a, .sidebar .sidebar-menu li > a:focus-visible { color:#fff!important; background:#ffffff15!important; }
    .sidebar .sidebar-menu > li.active > a { background:color-mix(in srgb,var(--main-theme-color) 56%,#10263c)!important; font-weight:600; box-shadow:inset 3px 0 #89dcff; }
    [dir=rtl] .sidebar .sidebar-menu > li.active > a { box-shadow:inset -3px 0 #89dcff; }
    .sidebar .sidebar-menu .treeview-menu { background:var(--work-rail)!important; padding:3px 8px; }
    .sidebar .sidebar-menu .treeview-menu > li > a { padding:8px 12px; white-space:normal; border-radius:6px; font-size:13px; }
    .sidebar .sidebar-menu .treeview-menu > li:is(.active,:hover) > a { background:#ffffff15!important; color:#fff!important; }
    .sidebar-menu .badge { background:#ffffff21; color:white; margin-inline-start:4px; }
    .sidebar-menu .badge.sidebar-badge--attention { background:#f5bd68; color:#49300a; }
    .sidebar-menu li.header:has(+li.header), .sidebar-menu li.header:last-child { display:none; }
    body:not(.sidebar-collapse) .sidebar .sidebar-menu > li > a,body.sidebar-open .sidebar .sidebar-menu > li > a { display:flex; align-items:center; white-space:normal; gap:3px; }
    .sidebar .sidebar-menu > li > a > i:first-child { flex:none; }
    .sidebar .sidebar-menu > li > a > span { overflow-wrap:anywhere; }
    @media(min-width:768px) {
        [dir=rtl] body.sidebar-mini .main-sidebar { right:0; left:auto; }
        [dir=rtl] body.sidebar-mini :is(.main-header,.content-wrapper,.main-footer) { margin-left:0!important; margin-right:230px; }
        [dir=rtl] body.sidebar-mini.sidebar-collapse :is(.main-header,.content-wrapper,.main-footer) { margin-right:50px; }
        [dir=rtl] .sidebar-mini.sidebar-collapse .sidebar-menu > li:hover > a > span:not(.pull-right), [dir=rtl] .sidebar-mini.sidebar-collapse .sidebar-menu > li:hover > .treeview-menu { left:auto!important; right:50px; }
        [dir=rtl] .sidebar-mini.sidebar-collapse .sidebar-menu > li > a { text-align:center!important; }
        .main-header .navbar .navbar-custom-menu > .navbar-nav > li { position:relative; }
        .sidebar-mini.sidebar-collapse .sidebar .sidebar-menu > li > a { padding:11px 0!important; margin:3px 5px; text-align:center; }
        .sidebar-mini.sidebar-collapse .sidebar .sidebar-menu > li > a > i:first-child { margin:0; }
        .sidebar-mini.sidebar-collapse .sidebar .sidebar-menu > li:not(:hover) > a > span, .sidebar-mini.sidebar-collapse .sidebar .sidebar-menu > li > a > .pull-right { display:none!important; }
        .sidebar-mini.sidebar-collapse .sidebar .sidebar-menu > li:hover > a > span:not(.pull-right) { background:var(--work-rail)!important; color:white!important; text-align:start; }
    }
    @container app-header (max-width:1100px) {
        .main-header .user-menu > a > span, .global-search kbd { display:none!important; }
        .main-header .navbar.navbar-static-top { gap:8px; padding-inline:10px; }
        .main-header .nav-shortcuts { padding-inline-end:8px; }
        .main-header .nav-shortcuts a { width:34px; }
    }
    @container app-header (max-width:850px) {
        .main-header .navbar.navbar-static-top { display:grid; grid-template-columns:36px minmax(0,1fr) auto; padding:8px 10px; gap:6px; }
        .main-header .navbar .navbar-left { display:block; max-width:none; }
        .main-header .navbar .logo.navbar-brand { font-size:14px; }
        .main-header .navbar .navbar-custom-menu { grid-column:3; grid-row:1; justify-self:end; }
        .global-search { grid-column:1/-1; margin:0; max-width:none; }
        .global-search:has(+.nav-shortcuts) { grid-column:1/3; }
        .global-search #search-suggestions { width:100%; }
        .main-header .nav-shortcuts { border:0; padding:0; }
        .main-header .nav-shortcuts a { width:38px; }
        .main-header .navbar .navbar-custom-menu > .navbar-nav > li > a { min-width:32px; padding:0 7px; }
    }
    @container app-header (max-width:530px) {
        .global-search:has(+.nav-shortcuts), .main-header .nav-shortcuts { grid-column:1/-1; }
        .main-header .nav-shortcuts { justify-content:space-evenly; }
        .main-header .nav-shortcuts a { width:clamp(40px,12vw,56px); }
    }
    @media(max-width:767px) {
        [dir=rtl] body.sidebar-mini .main-sidebar { right:0; left:auto; transform:translateX(230px); }
        [dir=rtl] body.sidebar-mini.sidebar-open .main-sidebar { transform:none; }
        [dir=rtl] body.sidebar-mini.sidebar-open :is(.content-wrapper,.main-footer) { transform:translateX(-230px); }
        .sidebar-open .main-sidebar { padding-top:65px!important; }
        .sidebar-open:has(.global-search) .main-sidebar { padding-top:100px!important; }
        .main-header .navbar .navbar-custom-menu > .navbar-nav > li { position:static; }
        .main-header .navbar .navbar-custom-menu .dropdown-menu { position:absolute; right:10px!important; left:auto!important; }
        [dir=rtl] .main-header .navbar .navbar-custom-menu .dropdown-menu { left:10px!important; right:auto!important; }
    }
    @media(max-width:530px) {
        .sidebar-open:has(.nav-shortcuts) .main-sidebar { padding-top:144px!important; }
    }
</style>
