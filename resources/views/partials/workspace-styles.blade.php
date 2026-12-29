<style id="unified-workspace-styles">
.content-wrapper{--ws-gutter:clamp(15px,1.5vw,26px);--ws-radius:12px}
.workspace-content{color:var(--work-text);padding:0 var(--ws-gutter) 20px}
/* Expand only the page column. Keep the field grid and split views intact. */
.workspace-content>:is(#webui,#app)>.row>div[class*="col-"]:only-child,
.workspace-content>:is(#webui,#app) form>.row>div[class*="-offset-"]:only-child:has(>.box){width:100%;margin-inline:0}
/* Livewire renders the assignment summary only after a target is selected. */
.workspace-content>:is(#webui,#app)>.row>.col-md-7:has(+.col-md-5):not(:has(+.col-md-5>div:not([hidden]))){width:100%}
.workspace-content .form-group>div:has(>.add_field_button){text-align:left}
.content-wrapper>.content-header{padding:16px var(--ws-gutter)}
.content-header h1.pagetitle{margin:0;padding:0;color:var(--work-text);font-size:21px;line-height:1.45;overflow-wrap:anywhere;max-width:100%}
.content-header>.row>.col-md-12{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
.content-header .pagetitle ul{margin:0;padding:0;list-style:none;display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.content-header .pagetitle .breadcrumb-item{font-size:16px}
.content-header .pagetitle .breadcrumb-item:last-child{font-size:18px;font-weight:600}
.content-header .breadcrumb-item .fa-angle-right{margin-inline-start:4px;color:var(--work-muted);font-size:12px;vertical-align:middle}
.content-header .page-actions{display:flex;flex-wrap:wrap;gap:7px;align-items:center;margin-inline-start:auto;max-width:100%}
#expand-info-panel-button i{font-size:19px}
[dir=ltr] #expand-info-panel-button[aria-expanded=false] i,[dir=rtl] #expand-info-panel-button[aria-expanded=true] i{transform:scaleX(-1)}
.content-wrapper .btn.workspace-icon{display:inline-flex;align-items:center;justify-content:center;vertical-align:middle;flex:none;padding:0;width:36px;height:36px;border-radius:8px;line-height:1;font-size:15px}
.content-wrapper .workspace-icon.btn-sm{width:32px;height:32px;font-size:14px}
.content-wrapper .workspace-icon.btn-xs{width:28px;height:28px;font-size:13px}
.content-wrapper .workspace-icon i{margin:0}
.content-header .btn-default{background:var(--work-surface);border-color:var(--work-line);color:var(--work-muted)}
.content-header .btn-default:is(:hover,:focus-visible){border-color:var(--work-accent);color:var(--work-accent);background:var(--work-soft)}
.content-header :is(a,button):focus-visible{outline:2px solid var(--work-accent);outline-offset:2px}
.workspace-content :is(.box,.nav-tabs-custom,.side-box,.panel){border:1px solid var(--work-line);border-radius:var(--ws-radius);box-shadow:0 3px 10px #142d4906;background:var(--work-surface);color:var(--work-text)}
.workspace-content .box>.box-header{padding:16px 18px;border-bottom:1px solid var(--work-line);border-radius:12px 12px 0 0;background:var(--work-surface);color:var(--work-text)}
.workspace-content .box>.box-body{padding:18px}
.workspace-content .box>.box-footer{padding:14px 18px;background:var(--work-soft);border-color:var(--work-line);border-radius:0 0 12px 12px}
.workspace-content :is(.box-title,h3){line-height:1.45}
.workspace-content .box-title{font-weight:600;font-size:17px}
.workspace-content :is(.well,.panel-heading){border-color:var(--work-line);background:var(--work-soft);color:var(--work-text);box-shadow:none;border-radius:9px}
.workspace-content :is(.panel-heading,.well){padding:12px 15px}
.workspace-content .panel-heading{border-radius:11px 11px 0 0}
.workspace-content .panel{overflow:visible}
.workspace-content :is(.btn,.input-group-addon){border-radius:7px}
.workspace-content .btn{transition:background-color .15s,border-color .15s;white-space:normal}
.workspace-content .btn-default{background:var(--work-surface);border-color:var(--work-line);color:var(--work-text)}
.workspace-content .btn-default:hover{border-color:var(--work-accent);background:var(--work-soft);color:var(--work-accent)}
.workspace-content :is(a,button,input,select,textarea,summary):focus-visible{outline:2px solid var(--work-accent);outline-offset:3px}
.workspace-content :is(.form-control,.select2-selection){border:1px solid var(--work-line);border-radius:7px;background-color:var(--work-surface);color:var(--work-text);box-shadow:none}
.workspace-content .form-control:focus{border-color:var(--work-accent);box-shadow:0 0 0 3px color-mix(in srgb,var(--work-accent) 12%,transparent)}
.workspace-content :is(input:not([type=radio],[type=checkbox]),select).form-control{min-height:36px}
.workspace-content textarea.form-control{min-height:90px;resize:vertical}
.workspace-content :is(input,textarea):disabled,.workspace-content select:disabled{background:var(--work-soft);opacity:.8}
.workspace-content .form-group{margin-bottom:20px}
.workspace-content .control-label{font-weight:600;color:var(--work-text)}
.workspace-content :is(.help-block,.text-muted){color:var(--work-muted)}
.workspace-content .help-block{line-height:1.6;font-size:13px}
.workspace-content :is(legend,.legend){font-size:17px;font-weight:600;color:var(--work-accent);padding-bottom:10px;border-color:var(--work-line);margin-block:10px 20px}
.workspace-content .has-error .form-control{border-color:#bd4545}
.workspace-content .has-error .help-block{color:#bd4545}
.workspace-content .alert{border-radius:9px;line-height:1.6}
.workspace-content .table>thead>tr>th{background:var(--work-soft);color:var(--work-muted);border-bottom:1px solid var(--work-line);padding:11px 10px;font-size:13px;vertical-align:middle}
.workspace-content .table>tbody>tr>td{border-color:var(--work-line);vertical-align:middle}
.workspace-content .table-hover>tbody>tr:hover{background:var(--work-soft)}
.workspace-content .table-responsive{border-color:var(--work-line);border-radius:9px}
.workspace-content .fixed-table-toolbar{padding-bottom:8px}
.workspace-content .fixed-table-toolbar .columns{display:flex;max-width:100%;flex-wrap:wrap;gap:4px}
.workspace-content .fixed-table-toolbar .columns>.btn-group{margin:0;flex:none}
.workspace-content .fixed-table-toolbar .columns .btn-tableButton{border-radius:7px!important;padding-inline:10px;margin:0}
.workspace-content .fixed-table-toolbar .columns .btn-tableButton:not(.btn-warning,.btn-danger,.active){color:var(--work-muted)!important;background:var(--work-surface)!important;border-color:var(--work-line)}
.workspace-content .fixed-table-toolbar .columns .btn-tableButton:not(.btn-warning,.btn-danger):is(:hover,:focus,[aria-expanded=true]){color:var(--work-accent)!important;background:var(--work-soft)!important;border-color:var(--work-accent)}
.workspace-content .pagination>li>a,.workspace-content .pagination>li>span{border-color:var(--work-line)}
.workspace-content .nav-tabs-custom>.nav-tabs{display:flex;flex-wrap:wrap;gap:4px;padding:7px;border-color:var(--work-line)}
.workspace-content .nav-tabs-custom>.nav-tabs>li{float:none;margin:0;border:0}
.workspace-content .nav-tabs-custom>.nav-tabs>li>a{border:0;border-radius:7px;color:var(--work-muted);padding:10px 12px;display:flex;align-items:center;gap:6px;min-height:38px}
.workspace-content .nav-tabs-custom>.nav-tabs>li.active>a,.workspace-content .nav-tabs-custom>.nav-tabs>li>a:hover{background:var(--work-soft);color:var(--work-accent);box-shadow:inset 0 -2px var(--work-accent)}
.workspace-content .nav-tabs-custom>.tab-content{padding:18px;border-radius:0 0 12px 12px;background:var(--work-surface)}
.workspace-content .side-box .info-panel-actions{display:flex;justify-content:center;flex-wrap:wrap;gap:6px}
.workspace-content .side-box .info-panel-actions .btn{margin:0;min-height:32px}
.workspace-content dl.table-display{display:grid;grid-template-columns:minmax(120px,34%) minmax(0,1fr);margin:0}
.workspace-content dl.table-display>:is(dt,dd){float:none;width:auto;margin:0;padding:11px 9px;border-bottom:1px solid var(--work-line);white-space:normal;overflow-wrap:anywhere}
.workspace-content dl.table-display>dt{color:var(--work-muted);font-weight:600;font-size:13px}
.workspace-content dl.table-display>dd:empty{min-height:38px}

.workspace-content .workspace-section-title{display:flex;align-items:center;gap:9px;font-size:17px;font-weight:600;margin:0 0 16px;color:var(--work-accent)}
.workspace-content .workspace-links{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;margin-bottom:22px}
.workspace-content .workspace-links>.col-md-3{float:none;width:auto;padding:0}
.workspace-content .workspace-links .btn{display:flex;align-items:center;gap:12px;text-align:start!important;padding:18px!important;margin:0!important;height:100%;min-height:80px;background:var(--work-surface);border:1px solid var(--work-line);border-radius:12px;color:var(--work-text);font-weight:600}
.workspace-content .workspace-links .btn:hover{border-color:var(--work-accent);color:var(--work-accent);box-shadow:0 4px 14px #142d4910}
.workspace-content .workspace-links .btn i{color:var(--work-accent);font-size:22px}
.workspace-content .settings-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px}
.workspace-content .settings-grid::before,.workspace-content .settings-grid::after{display:none}
.workspace-content .settings-grid>div{float:none;width:auto;padding:0;min-width:0}
.workspace-content .settings-grid .admin{height:100%;margin:0;transition:border-color .15s}
.workspace-content .settings-grid .admin:hover{border-color:var(--work-accent)}
.workspace-content .settings-grid .box-body{text-align:start;padding:20px}
.workspace-content .settings-grid .settings_button{display:block;font-size:16px;color:var(--work-text);font-weight:600}
.workspace-content .settings-grid :is(.settings_button,.link-danger) i{display:inline-grid;place-items:center;width:42px;height:42px;font-size:22px;color:var(--work-accent);border-radius:10px;background:var(--work-soft);margin-inline-end:10px;vertical-align:middle}
.workspace-content .settings-grid .link-danger i{color:#b13232}
[data-theme=dark] .workspace-content .settings-grid .link-danger i{color:#ffabaa}
.workspace-content .settings-grid :is(.settings_button,.link-danger) br{display:none}
.workspace-content .settings-grid p{line-height:1.65;color:var(--work-muted);margin:14px 0 0}
.workspace-content .workspace-account-nav{display:flex;flex-wrap:wrap;gap:7px;padding:10px;margin-bottom:18px;border:1px solid var(--work-line);border-radius:12px;background:var(--work-surface)}
.workspace-account-nav a{display:flex;align-items:center;gap:7px;padding:9px 13px;border-radius:7px;color:var(--work-muted)}
.workspace-account-nav a:hover,.workspace-account-nav a[aria-current=page]{color:var(--work-accent);background:var(--work-soft);text-decoration:none}
[data-theme=dark] .content-header #setting-search input,[data-theme=dark] .workspace-content .select2-container .select2-selection__placeholder,[data-theme=dark] .workspace-content .select2-container .select2-search__field::placeholder{color:var(--work-muted)!important}
[data-theme=dark] .content-header #setting-search input{background:var(--work-surface);border-color:var(--work-line)}
.workspace-content .workspace-filter label{width:100%;max-width:420px;color:var(--work-muted);margin-bottom:16px}
.workspace-content .workspace-filter input{margin-top:6px}
.workspace-content .workspace-permission{display:flow-root;border:1px solid var(--work-line);border-radius:10px;padding:0 15px;margin-bottom:12px}
.workspace-content .workspace-permission:has(>.form-group[display="none"]),.workspace-content .workspace-permission[hidden],.workspace-content .workspace-links>[hidden]{display:none!important}
.workspace-content .workspace-permission>.form-group,.workspace-content .workspace-permission .callout-legend{margin-block:0}
.workspace-content .workspace-permission .callout-legend{border:0;background:var(--work-soft);color:var(--work-text);border-radius:9px;box-shadow:none;padding:12px 4px}
.workspace-content .workspace-permission .form-group .form-group{margin-block:0}
.workspace-content .workspace-permission .nonadmin>.form-group{padding-block:10px;margin-bottom:0;border-color:var(--work-line)!important}
.workspace-content .workspace-quantity{width:100%;margin-bottom:6px}
.workspace-content .workspace-quantity .input-group-addon{width:65%;white-space:normal;text-align:start;overflow-wrap:anywhere}
.workspace-content .workspace-count{display:flex;align-items:center;gap:10px;padding:12px 16px;margin-bottom:18px;border-radius:10px;color:var(--work-accent);background:var(--work-soft);font-weight:600}
.workspace-content .workspace-count strong{margin-inline-start:auto;font-size:18px}
.workspace-content .workspace-scan .box-body{overflow-x:auto}
.workspace-content .workspace-scan:has(tbody tr) .workspace-scan-empty{display:none}
.workspace-content :is(.workspace-scan-empty,.no-records-found td){padding:24px 12px;text-align:center;color:var(--work-muted)}
.workspace-content .workspace-scan td{overflow-wrap:anywhere}
.workspace-content .workspace-form .unrwa-fieldset{margin-bottom:26px;min-width:0}
.workspace-content .unrwa-legend i{margin-inline-end:8px}
.workspace-content :is(.unrwa-highlight,.unrwa-automation){border-inline-start:4px solid var(--work-accent);padding:16px 15px 1px;background:var(--work-soft);border-radius:8px;margin-bottom:16px}
.workspace-content .unrwa-highlight{border-color:#d79123}
.workspace-content .workspace-form .box-body{padding-block:22px}
.workspace-content .workspace-section-title,.workspace-content legend.callout-legend{padding:11px 14px;background:var(--work-soft);border:0;border-inline-start:3px solid var(--work-accent);border-radius:7px;box-shadow:none}
.workspace-content legend.callout-legend h4{margin:0;color:inherit;font-size:16px;font-weight:600}
.workspace-content .alert-msg{display:block;font-size:13px;line-height:1.6;color:#b23537;margin-top:5px}
[data-theme=dark] .workspace-content :is(.alert-msg,.has-error .help-block){color:#ffabaa}
.workspace-content .workspace-form .box-footer .btn:not(.workspace-icon){min-width:94px}
.workspace-content .fixed-table-toolbar .search input{max-width:100%}
.workspace-content .fixed-table-toolbar .columns .btn{min-height:36px}
.workspace-content .modal-content{border:1px solid var(--work-line);border-radius:12px}
.workspace-content .modal-header,.workspace-content .modal-footer{border-color:var(--work-line)}
.workspace-content .record-facts>div:only-child{grid-column:1/-1}
.workspace-content .record-facts>div>strong{color:var(--work-accent);font-size:17px}
[data-theme=dark] .select2-container--open .select2-dropdown{color:var(--work-text);background:var(--work-surface);border-color:var(--work-line)}
[data-theme=dark] .workspace-content .select2-selection__rendered{color:var(--work-text)}
[data-theme=dark] .workspace-scan .table>tbody>tr.success>td{background:#163f37;color:#c1f6e2}
[data-theme=dark] .workspace-scan .table>tbody>tr.danger>td{background:#512d36;color:#ffe0e3}
.workspace-content #permissions .table td,.workspace-content .permissions .table td{padding:12px}
.workspace-content :is(input[type=checkbox],input[type=radio]){accent-color:var(--work-accent)}
.workspace-content details>summary{cursor:pointer;padding:10px 0;color:var(--work-accent);font-weight:600}
[data-theme=dark] .workspace-content :is(.modal-content,.list-group-item,.select2-dropdown){background:var(--work-surface);color:var(--work-text);border-color:var(--work-line)}
[data-theme=dark] .workspace-content :is(.modal-header,.modal-footer,.list-group-item){border-color:var(--work-line)}
[data-theme=dark] .workspace-content :is(input[type=date],input[type=datetime-local]){color-scheme:dark}
[data-theme=dark] .workspace-content .select2-search__field{background:var(--work-surface);color:var(--work-text)}
@media(max-width:991px){
.workspace-content .form-group:has(>div>[data-target="#createModal"],>div>.add_field_button){display:grid;grid-template-columns:minmax(0,1fr) auto;column-gap:8px;margin-inline:0}
.workspace-content .form-group:has(>div>[data-target="#createModal"],>div>.add_field_button)>*{grid-column:1/-1;width:auto;min-width:0;padding-inline:0;margin-inline:0}
.workspace-content .form-group>div:has(+div>[data-target="#createModal"],+div>.add_field_button){grid-column:1}
.workspace-content .form-group>div:has(>[data-target="#createModal"],>.add_field_button){grid-column:2}
.workspace-content .form-group:has(>div>[data-target="#createModal"],>div>.add_field_button)::before,
.workspace-content .form-group:has(>div>[data-target="#createModal"],>div>.add_field_button)::after{display:none}
}
@media(max-width:767px){
.content-wrapper>.content-header{padding:12px var(--ws-gutter)}
.content-header h1.pagetitle{font-size:18px}
.content-header .pagetitle .breadcrumb-item:last-child{font-size:16px}
.content-wrapper .btn.workspace-icon:not(.btn-xs){width:38px;height:38px}
.content-header .pagetitle .breadcrumb-item{font-size:14px}
.workspace-content .box>.box-body,.workspace-content .nav-tabs-custom>.tab-content{padding:13px}
.workspace-content .form-horizontal .form-group{margin-inline:0}
.workspace-content .form-horizontal .control-label{padding-inline:0;text-align:start;margin-bottom:6px}
.workspace-content dl.table-display{grid-template-columns:1fr}
.workspace-content dl.table-display>dt{border:0;padding-bottom:2px}
.workspace-content dl.table-display>dd{padding-top:4px}
.workspace-content .nav-tabs-custom>.nav-tabs{flex-wrap:wrap}
.workspace-content .nav-tabs-custom>.nav-tabs>li{flex:none;width:auto}
.workspace-content .nav-tabs-custom>.nav-tabs>li>a{position:relative;width:auto;white-space:nowrap}
.workspace-content .nav-tabs-custom>.nav-tabs>li>a>.hidden-lg:not(.hidden-xs){display:inline-flex;align-items:center;gap:6px}
.workspace-content .nav-tabs-custom>.nav-tabs>li>a>.hidden-xs{display:none!important}
.workspace-content .inventory-record{margin-inline:15px}
.workspace-content .nav-tabs-custom>.nav-tabs::after{display:none}
.workspace-content .workspace-links{grid-template-columns:repeat(auto-fit,minmax(min(145px,100%),1fr))}
.workspace-content .settings-grid{grid-template-columns:1fr;margin-inline:15px}
.workspace-content .btn-group>.btn{white-space:nowrap}
.workspace-content .workspace-account-nav{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
.workspace-content .workspace-account-nav a{padding:8px;font-size:13px;overflow-wrap:anywhere}
.workspace-content .workspace-form .box-footer .row{display:flex;gap:6px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.workspace-content .bootstrap-table .fixed-table-toolbar{width:100%;clear:both;display:flex;flex-direction:column;gap:10px;padding-top:10px}
.workspace-content .bootstrap-table .fixed-table-toolbar>.columns{width:100%;margin:0}
.workspace-content .bootstrap-table .fixed-table-toolbar>.bs-bars:empty{display:none}
.workspace-content .bootstrap-table .fixed-table-toolbar>.search,.workspace-content .fixed-table-toolbar>.search>.input-group{width:100%;max-width:100%;margin:0}
.workspace-content .form-horizontal .form-group>div[class*="col-md-"]{padding-inline:0}
.workspace-content .workspace-form .input-group{max-width:100%}
.workspace-content .workspace-links .btn{min-height:62px;padding:12px!important}
.workspace-content .record-facts>div:last-child:nth-child(even){grid-column:auto}
.workspace-account-nav a{flex:none}
.workspace-content .modal-dialog{margin:10px}
}
@media(prefers-reduced-motion:reduce){.workspace-content *{transition:none!important;scroll-behavior:auto!important}}
@media print{.workspace-account-nav{display:none!important}.workspace-content :is(.box,.nav-tabs-custom){box-shadow:none;border-color:#aebbc5}.workspace-content .table>thead>tr>th{background:#edf1f4!important;color:#182836!important}}
</style>
