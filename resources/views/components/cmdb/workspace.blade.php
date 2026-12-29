@props(['title', 'icon', 'subtitle' => null])
<style>
.cm-work{--line:var(--ui-border-color,#dce5ed);--tint:var(--ui-table-head-bg,#f4f8fb);--paper:var(--ui-card-bg,#fff);color:var(--color-fg,#263b50);margin-bottom:20px}
[data-theme="dark"] .cm-work{--paper:var(--ui-table-head-bg,#192633);--tint:#ffffff09}
.cm-head,.cm-row,.cm-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.cm-head,.cm-row{justify-content:space-between}
.cm-head{padding:18px 20px;border-inline-start:4px solid #2683b6;margin-bottom:16px}
.cm-head h2,.cm-panel h3{font-weight:600;margin:0;font-size:19px;line-height:1.4}
.cm-head h2 i,.cm-panel h3 i{color:#3088b8;margin-inline-end:7px}
.cm-head p{margin:5px 0 0;max-width:780px}
.cm-head,.cm-panel,.cm-tile,.cm-work .cm-editor>.box{background:var(--paper);border-radius:11px;box-shadow:0 2px 7px #14385b0c;border:1px solid var(--line);overflow-wrap:anywhere;min-width:0}
.cm-head{border-inline-start:4px solid #2683b6}
.cm-panel,.cm-tile{padding:17px 19px}
.cm-panel h3{font-size:16px;margin-bottom:12px}
.cm-grid,.cm-tiles,.cm-types{display:grid;gap:15px;margin-bottom:16px;grid-template-columns:repeat(2,minmax(0,1fr))}
.cm-tiles{grid-template-columns:repeat(auto-fit,minmax(150px,1fr))}
.cm-types{grid-template-columns:repeat(auto-fill,minmax(min(310px,100%),1fr))}
.cm-tile{border-top:3px solid var(--accent,#3088b8);color:inherit;display:block}
.cm-tile strong{display:block;font-size:26px;font-weight:650;line-height:1.25;margin-top:6px}
.cm-tile i{color:var(--accent,#3088b8);margin-inline-end:6px}
a.cm-tile:hover,.cm-work a.cm-row:hover{background:var(--tint);text-decoration:none}
.cm-row{padding:11px 0;border-top:1px solid var(--line)}
.cm-scroll{max-height:310px;overflow:auto;padding-inline-end:6px}
.cm-meter{height:7px;background:#8294a222;border-radius:8px;overflow:hidden;margin:7px 0;display:flex}
.cm-meter span{display:block;background:#3189b6}
.cm-work .table>tbody>tr>td{vertical-align:middle;padding:12px 9px}
.cm-work .table>thead>tr>th{background:var(--tint);white-space:nowrap;border:0}
.cm-work .btn,.cm-work .form-control{border-radius:6px}
.cm-work .cm-editor .box-body{padding:22px}
.cm-work .cm-editor .box-footer{padding:13px 22px;border-radius:0 0 11px 11px;background:var(--tint)}
.cm-work .cm-editor h4{font-size:16px;font-weight:600;margin:0 0 12px}
.cm-work .cm-editor .field-row{background:var(--tint);border:1px solid var(--line);border-radius:9px;padding:13px;margin:0 0 10px}
.cm-work .cm-actions .form-control{width:auto;max-width:100%}
.cm-work .cm-actions .cm-query{flex:1 1 210px}
.cm-work .cm-empty{padding:24px;text-align:center;background:var(--tint);border-radius:9px}
.cm-work .cm-type-icon{font-size:21px;padding:10px;border-radius:10px;color:#2885ad;background:#2982b714}
.cm-work .cm-boolean label{display:inline-flex;align-items:center;gap:8px;padding:0!important;min-height:24px;max-width:100%;font-weight:400}
.cm-work .cm-boolean input[type=checkbox]{position:static!important;float:none!important;margin:0!important;flex:0 0 20px;width:20px;height:20px}
.cm-work .cm-boolean span{white-space:nowrap}
.cm-types article{display:flex;flex-direction:column;gap:10px}
.cm-types .cm-row{margin-top:auto}
@media(max-width:850px){.cm-grid{grid-template-columns:1fr}.cm-panel,.cm-head,.cm-work .cm-editor .box-body{padding:12px}.cm-tiles{gap:9px;grid-template-columns:repeat(2,minmax(0,1fr))}.cm-tile{padding:12px}}
</style>
<div class="cm-work">
    <div class="cm-head">
        <div><h2><i class="fas fa-{{ $icon }}" aria-hidden="true"></i>{{ $title }}</h2>
            @if($subtitle)<p class="text-muted">{{ $subtitle }}</p>@endif
        </div>
        <div class="cm-actions">{{ $actions ?? '' }}</div>
    </div>
    {{ $slot }}
</div>
