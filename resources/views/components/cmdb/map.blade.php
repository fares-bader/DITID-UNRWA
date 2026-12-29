@props(['graph', 'mini' => false])
<style>
.ci-map {--paper:var(--work-surface,var(--ui-table-head-bg,#fff));--ink:var(--work-text,var(--color-fg,#233c54));--line:var(--work-line,var(--ui-border-color,#dae3ef));background:var(--paper);color:var(--ink);border:1px solid var(--line);border-radius:12px;overflow:hidden;display:flex;flex-direction:column}
.ci-map:fullscreen,.ci-map.ci-max {position:fixed;inset:0;z-index:1100;border-radius:0}
.ci-tools,.ci-legend {display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:12px 14px}
.ci-tools .form-control {width:auto;flex:1 1 125px;min-width:0}
.ci-tools .ci-find {display:flex;flex:2 1 255px;min-width:0;position:relative}
.ci-find input {border-start-start-radius:7px;border-end-start-radius:7px}
.ci-find .btn {border-start-start-radius:0;border-end-start-radius:0}
.ci-options {display:flex;align-items:center;gap:6px;flex-wrap:wrap;padding:0 14px 12px}
.ci-options .ci-layout {margin-inline-start:auto;display:flex;gap:6px}
.ci-options .btn {border-radius:6px}
.ci-map .btn[aria-pressed]{transition:none}
.ci-map .btn[aria-pressed=true]{background:#166992;color:#fff!important;border-color:#126694}
.ci-results {position:absolute;inset-inline:0;top:calc(100% + 4px);max-height:260px;overflow:auto;background:var(--paper);border:1px solid var(--line);border-radius:10px;z-index:5;box-shadow:0 9px 24px #12354a2e;padding:5px}
.ci-jump {background:transparent;display:flex;align-items:center;width:100%;text-align:start;color:inherit;gap:10px;padding:9px;border:0;border-radius:7px}
.ci-jump:hover,.ci-jump:focus {background:#2180bb18}
.ci-jump>span {min-width:0;flex:1}
.ci-jump :is(strong,small) {display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.ci-jump small {opacity:.8}
.ci-jump i {color:var(--state);width:20px;text-align:center}
.ci-tools .btn {height:35px}
.ci-field {display:flex;position:relative;height:clamp(460px,65vh,840px);flex:auto;overflow:hidden;background-color:#f4f8fc;background-image:radial-gradient(#cbd8e5 1px, transparent 1px);background-size:20px 20px;border-block:1px solid var(--line)}
[data-theme=dark] .ci-field{background-color:#182431;background-image:radial-gradient(#344963 1px,transparent 1px)}
.ci-map-mini .ci-field{height:390px}
.ci-stage {position:relative;overflow:hidden;flex:1;touch-action:none;user-select:none;cursor:grab;outline-offset:-3px;direction:ltr}
.ci-zoom {display:flex;align-items:center;gap:2px;padding:4px;border:1px solid var(--line);background:var(--paper);border-radius:9px;box-shadow:0 2px 8px #16364f14}
.ci-zoom .btn {border:0;background:transparent;color:inherit;border-radius:5px;min-width:34px;padding:6px}
.ci-zoom .btn:hover {background:#2783ba20}
.ci-zoom b {text-align:center;font-size:12px;min-width:46px;direction:ltr}
.ci-stage:active {cursor:grabbing}
.ci-board,.ci-board svg {position:absolute;left:0;top:0;overflow:visible;transform-origin:0 0}
.ci-board svg {width:1px;height:1px;pointer-events:none}
.ci-board svg text {font:600 12px sans-serif;fill:var(--ink);stroke:var(--paper);paint-order:stroke;stroke-width:6px;stroke-linejoin:round}
.ci-node {background:var(--paper);color:var(--ink);border:1px solid var(--line);border-inline-start:5px solid var(--state);position:absolute;box-shadow:0 3px 10px #16364f15;border-radius:11px;width:204px;height:84px;display:flex;align-items:center;gap:10px;text-align:start;cursor:pointer;padding:10px}
.ci-node:hover,.ci-node:focus-visible,.ci-node[aria-pressed=true]{outline:3px solid #3896c8;z-index:2}
.ci-node[aria-pressed=true] {box-shadow:0 0 0 8px #3896c825,0 6px 12px #1e45551a}
.ci-node.ci-muted:not(:hover,:focus-visible){opacity:.46}
.ci-node>i,.ci-side h4 i {font-size:19px;background:#3382bc1c;color:#368abe;border-radius:9px;padding:10px;flex:none}
.ci-node>span {min-width:0;flex:auto}
.ci-node :is(strong,small){overflow:hidden;white-space:nowrap;text-overflow:ellipsis;display:block;line-height:20px}
.ci-node small {font-size:12px;opacity:.85}
.ci-node small:last-child:before,.ci-legend span:before {content:'';display:inline-block;width:9px;height:9px;border-radius:50%;margin-inline-end:5px;background:var(--state)}
.ci-side {position:relative;flex:0 0 min(328px,38%);padding:14px;background:var(--paper);border-inline-start:1px solid var(--line);overflow:auto;overflow-wrap:anywhere}
.ci-side h4 {font-weight:bold;margin:0 0 14px;font-size:17px}
.ci-side h5 {margin:12px 0 4px;font-weight:600;font-size:13px}
.ci-side dl {display:grid;grid-template-columns:auto 1fr;gap:7px;font-size:13px;margin:10px 0}
.ci-side dt{font-weight:500;opacity:.85;white-space:normal}
.ci-side dd {margin:0;text-align:end}
.ci-side .btn {margin-bottom:6px}
.ci-side [data-close] {float:inline-end}
.ci-side [data-previous] {margin-inline-end:4px;float:inline-end}
.ci-side .ci-range {display:flex;flex-wrap:wrap;gap:4px}
.ci-side .ci-range button {flex:1;padding:6px;white-space:normal;line-height:1.3}
.ci-side .ci-peers {border-top:1px solid var(--line);margin-top:8px}
.ci-side .ci-peers:empty{display:none}
.ci-side [data-link] {display:block;overflow-wrap:anywhere;margin:8px 0}
.ci-legend {gap:14px;font-size:12px}
.ci-legend b {margin-inline-end:auto}
.ci-empty {position:absolute;top:45%;width:100%;text-align:center;pointer-events:none}
.ci-map [hidden] {display:none!important}
@media(max-width:760px){
    .ci-field,.ci-map-mini .ci-field {height:clamp(470px,69vh,690px);flex-direction:column}
    .ci-tools,.ci-options,.ci-legend{padding:9px;gap:6px}
    .ci-options {padding-top:0}
    .ci-tools .ci-find {flex-basis:100%}
    .ci-side {flex-basis:45%;border-inline-start:0;border-top:1px solid var(--line);padding:10px}
    .ci-side h4 {margin-bottom:6px}
    .ci-side dl {grid-template-columns:auto minmax(0,1fr) auto minmax(0,1fr);gap:6px;font-size:12px}
    .ci-legend small {display:none}
    .ci-map:fullscreen,.ci-map.ci-max {overflow-y:auto}
}
</style>
<div class="ci-map {{ $mini ? 'ci-map-mini' : '' }}">
    @unless($mini)
        <div class="ci-tools">
            <form class="ci-find" role="search">
                <input class="form-control" type="search" placeholder="{{ trans('cmdb.map_search') }}" autocomplete="off" aria-label="{{ trans('cmdb.map_search') }}" aria-controls="ci-results" aria-expanded="false">
                <button class="btn btn-primary" aria-label="{{ trans('general.search') }}"><i class="fas fa-search"></i></button>
                <div id="ci-results" class="ci-results" hidden></div>
            </form>
            @foreach(['type'=>'general.cmdb_report_all_types','location'=>'general.cmdb_report_all_locations','department'=>'general.cmdb_report_all_departments','status'=>'cmdb.operational_status'] as $field => $label)
                <select class="form-control" data-filter="{{ $field }}" aria-label="{{ trans($label) }}"><option value="">{{ trans($label) }}</option></select>
            @endforeach
            <button type="button" class="btn btn-default" data-tool="clear" aria-label="{{ trans('cmdb.clear') }}" title="{{ trans('cmdb.clear') }}"><i class="fas fa-filter-circle-xmark"></i></button>
        </div>
    @endunless
    <div class="ci-options" @if($mini) style="padding-top:12px" @endif>
        <div class="ci-zoom" dir="ltr">
            @foreach(['zoom_out'=>'minus','zoom_in'=>'plus','fit'=>'compress-arrows-alt','fullscreen'=>'expand'] as $tool => $icon)
                <button class="btn btn-default" type="button" data-tool="{{ $tool }}" title="{{ trans('cmdb.'.$tool) }}" aria-label="{{ trans('cmdb.'.$tool) }}"><i class="fas fa-{{ $icon }}"></i></button>
                @if($tool === 'zoom_out')<b data-scale></b>@endif
            @endforeach
        </div>
        <button type="button" class="btn btn-default" data-tool="labels" aria-pressed="true"><i class="fas fa-tag"></i> {{ trans('cmdb.map_labels') }}</button>
        <div class="ci-layout">
            @if($mini)
                <a class="btn btn-default" href="{{ route('cmdb.map', ['focus' => $graph['focus']]) }}"><i class="fas fa-project-diagram"></i> {{ trans('cmdb.map') }}</a>
            @endif
            <button type="button" class="btn btn-default" data-tool="reset" title="{{ trans('cmdb.reset') }}" aria-label="{{ trans('cmdb.reset') }}"><i class="fas fa-rotate-left"></i></button>
            @if(!$mini && auth()->user()->can('cmdb.map.manage'))
                <button type="button" class="btn btn-primary" data-tool="save" title="{{ trans('cmdb.layout') }}"><i class="fas fa-save"></i> {{ trans('cmdb.save_layout') }}</button>
            @endif
        </div>
    </div>
    <div class="ci-field">
        <div class="ci-stage" tabindex="0" aria-label="{{ trans('cmdb.map') }}"><div class="ci-board"></div></div>
        <p class="ci-empty" hidden>{{ trans('cmdb.no_items') }}</p>
        <aside class="ci-side" aria-label="{{ trans('cmdb.identity') }}" hidden>
            <button type="button" class="btn btn-default btn-sm" data-close aria-label="{{ trans('general.close') }}" title="{{ trans('general.close') }}">×</button>
            <button type="button" class="btn btn-default btn-sm" data-previous aria-label="{{ trans('cmdb.map_return') }}" title="{{ trans('cmdb.map_return') }}"><i class="fas fa-undo"></i></button>
            <h4 aria-live="polite"></h4>
            @unless($mini)
                <div class="ci-range" role="group" aria-label="{{ trans('cmdb.map_range') }}">
                    @foreach(['map_all','map_direct','map_two_steps'] as $steps => $title)
                        <button type="button" class="btn btn-sm btn-default" data-range="{{ $steps }}">{{ trans('cmdb.'.$title) }}</button>
                    @endforeach
                </div>
            @endunless
            <dl></dl>
            <a class="btn btn-primary" data-open>{{ trans('cmdb.open') }} <i class="fas fa-external-link-alt"></i></a>
            <a class="btn btn-default" data-impact><i class="fas fa-bolt"></i> {{ trans('cmdb.impact') }}</a>
            <button type="button" class="btn btn-default" data-branch></button>
            <div class="ci-peers" aria-label="{{ trans('cmdb.map_connections') }}"></div>
            <a data-link><i class="fas fa-link"></i> {{ trans('cmdb.map_link') }}</a>
        </aside>
    </div>
    <div class="ci-legend"><b></b><small role="status">{{ trans(auth()->user()->can('cmdb.map.manage') ? 'cmdb.hint' : 'cmdb.read_only') }}</small></div>
</div>
<script nonce="{{ csrf_token() }}">
(() => {
    const root = document.currentScript.previousElementSibling;
    const get = selector => root.querySelector(selector);
    const stage = get('.ci-stage'), board = get('.ci-board'), panel = get('aside');
    const {nodes, edges, focus} = {{ Illuminate\Support\Js::from($graph) }};
    const canArrange = @json(auth()->user()->can('cmdb.map.manage'));
    const mini = @json($mini), labels = @json(trans('cmdb'));
    const key = 'cmdb-map-v1-{{ auth()->id() }}';
    const all = new Map(nodes.map(n => [n.id, n])), folded = new Set(), filters = [...root.querySelectorAll('[data-filter]')];
    const trail = [], ranges = [...root.querySelectorAll('[data-range]')];
    const rtl = getComputedStyle(root).direction === 'rtl';
    const portrait = matchMedia('(max-width: 760px)');
    let visible = [], links = [], selected = null, radius = 0, drag, scale = 1, left = 0, top = 0;
    let showLabels = edges.length <= 18;
    function make(tag, parent, text, cls) {
        const el = document.createElement(tag);
        if (cls) el.className = cls;
        if (text != null) el.textContent = text;
        parent.append(el);
        return el;
    }
    function svg(tag, parent, attrs) {
        const el = document.createElementNS('http://www.w3.org/2000/svg', tag);
        Object.entries(attrs).forEach(([k,v]) => el.setAttribute(k,v));
        parent.append(el);
        return el;
    }
    const status = msg => get('[role=status]').textContent = msg;
    const unique = values => [...new Set(values.filter(Boolean))].sort((a,b) => a.localeCompare(b));
    for (const filter of filters) {
        const field = filter.dataset.filter;
        unique(nodes.flatMap(n => [n[field], n['sub'+field]])).forEach(value => filter.add(new Option(value,value)));
        filter.onchange = () => {folded.clear(); deselect(); render();};
    }
    for (const name of unique(nodes.map(n => n.status))) {
        make('span',get('.ci-legend'),name).style.setProperty('--state', nodes.find(n => n.status === name).color);
    }
    for (const n of nodes) { n.children = []; n.parents = []; n.connections = []; }
    for (const edge of edges) {
        all.get(edge.from).children.push(edge.to);
        all.get(edge.to).parents.push(edge.from);
        all.get(edge.from).connections.push(edge);
        all.get(edge.to).connections.push(edge);
    }
    const text = {
        type: @json(trans('general.cmdb_report_type')), location: @json(trans('general.cmdb_location')),
        department: @json(trans('general.cmdb_department')), assets: @json(trans('general.assets'))
    };
    const arrows = new Set(edges.map(e => e.from+'-'+e.to));
    let positions = {};
    if (!mini && canArrange) try { positions = JSON.parse(localStorage.getItem(key)) || {}; } catch {}
    const filtered = n => filters.every(f => {
        const k = f.dataset.filter;
        return !f.value || n[k] === f.value || n['sub'+k] === f.value;
    });
    function arrange() {
        const eligible = nodes.filter(filtered);
        const allowed = new Set(eligible.map(n => n.id));
        for (const id of folded) {
            const todo = [...all.get(id).children];
            while (todo.length) {
                const child = todo.pop();
                if (child === id || !allowed.delete(child)) continue;
                todo.push(...all.get(child).children);
            }
        }
        // Walk both ways from the selection, keeping incoming and outgoing branches on opposite sides.
        const distance = new Map();
        if (radius) {
            const wave = [selected];
            distance.set(selected, 0);
            for (const id of wave) {
                const n = all.get(id), level = distance.get(id);
                if (Math.abs(level) === radius) continue;
                for (const [ids, sign] of [[n.parents,-1],[n.children,1]]) {
                    for (const peer of ids) {
                        if (!allowed.has(peer) || distance.has(peer)) continue;
                        distance.set(peer, level ? level + Math.sign(level) : sign);
                        wave.push(peer);
                    }
                }
            }
        }
        visible = eligible.filter(n => radius ? distance.has(n.id) : allowed.has(n.id));
        const shown = new Set(visible.map(n => n.id));
        links = edges.filter(e => shown.has(e.from) && shown.has(e.to));

        // Keep disconnected networks together and pack them in rows, with unlinked items in a grid.
        const remaining = new Set(shown), blocks = [], singles = [];
        for (const start of visible) {
            if (!remaining.delete(start.id)) continue;
            const group = [start];
            for (const n of group) {
                for (const id of [...n.parents,...n.children]) {
                    if (remaining.delete(id)) group.push(all.get(id));
                }
            }
            if (group.length === 1) {singles.push(start); continue;}
            const ranks = new Map();
            const roots = group.filter(n => !n.parents.some(id => shown.has(id)));
            const queue = roots.length ? roots : [start];
            for (const n of queue) ranks.set(n.id, 0);
            // Directed breadth-first ordering prevents cycles from moving a node repeatedly.
            for (const n of queue) {
                for (const child of n.children) {
                    if (!shown.has(child) || ranks.has(child)) continue;
                    ranks.set(child, ranks.get(n.id)+1);
                    queue.push(all.get(child));
                }
            }
            const levels = new Map();
            for (const n of group) {
                const level = radius ? distance.get(n.id) : ranks.get(n.id) ?? 0;
                if (!levels.has(level)) levels.set(level, []);
                levels.get(level).push(n);
            }
            const columns = [...levels.keys()].sort((a,b)=>a-b).map(k=>levels.get(k));
            const breadth = Math.max(...columns.map(col=>col.length));
            blocks.push(portrait.matches
                ? {columns, width:breadth*240, height:columns.length*158}
                : {columns, width:columns.length*368, height:breadth*142});
        }
        blocks.sort((a,b) => b.height-a.height || b.width-a.width);
        const rowWidth = Math.sqrt(blocks.reduce((sum,block)=>sum+block.width*block.height,0)*(portrait.matches ? 0.6 : 1.7));
        const place = (n,x,y) => {
            const p = radius ? null : positions[n.id];
            n.x = p?.x ?? (rtl ? -x : x);
            n.y = p?.y ?? y;
        };
        let x = 0, y = 0, rowHeight = 0;
        for (const {columns,width,height} of blocks) {
            if (x && x+width > rowWidth) {x=0; y+=rowHeight+32; rowHeight=0;}
            columns.forEach((col,i) => col.forEach((n,j) => {
                if (portrait.matches) place(n, x+(width-col.length*240)/2+j*240, y+i*158);
                else place(n, x+i*368, y+(height-col.length*142)/2+j*142);
            }));
            x += width;
            rowHeight = Math.max(rowHeight,height);
        }
        const wrap = Math.max(1,Math.ceil(Math.sqrt(singles.length)));
        singles.forEach((n,i) => place(n, i%wrap*240, y+rowHeight+Math.floor(i/wrap)*122));
    }
    function drawLink(e) {
        const a = all.get(e.from), b = all.get(e.to);
        const dx = b.x-a.x, dy = b.y-a.y;
        const horizontal = (!portrait.matches && Math.abs(dx) >= 212) || Math.abs(dy)<90;
        const sx = horizontal ? Math.sign(dx)*103 : 0, sy = horizontal ? 0 : Math.sign(dy)*43;
        const bend = arrows.has(e.to+'-'+e.from) ? 19 : 0;
        const x = a.x+102+sx, y = a.y+42+sy, endX = b.x+102-sx, endY = b.y+42-sy;
        const mx = (x+endX)/2 - bend*Math.sign(dy), my = (y+endY)/2 + bend*Math.sign(dx);
        e.path.setAttribute('d','M '+x+' '+y+' Q '+(2*mx-(x+endX)/2)+' '+(2*my-(y+endY)/2)+' '+endX+' '+endY);
        // Offset opposing link labels on vertical lanes so each can be read.
        const separate = bend && !horizontal;
        e.caption.setAttribute('text-anchor',separate ? (dy > 0 ? 'end' : 'start') : 'middle');
        e.caption.setAttribute('x',mx - (separate ? Math.sign(dy)*3 : 0));
        e.caption.setAttribute('y',my+4);
    }
    function move(n) {
        n.button.style.left = n.x+'px';
        n.button.style.top = n.y+'px';
    }
    function render() {
        arrange();
        board.replaceChildren();
        get('.ci-empty').hidden = visible.length > 0;
        if (!visible.length) get('[data-scale]').textContent = '—';
        const save = get('[data-tool=save]');
        if (save) save.disabled = radius > 0;
        get('.ci-legend b').textContent = visible.length+' '+labels.items+' · '+links.length+' '+labels.links;
        const layer = svg('svg',board,{'aria-hidden':'true'});
        const defs = svg('defs',layer,{});
        links.forEach((e,i) => {
            const arrow = 'ci-arrow-'+i;
            const marker = svg('marker',defs,{id:arrow,viewBox:'0 0 10 10',refX:10,refY:5,markerWidth:6,markerHeight:6,orient:'auto-start-reverse'});
            svg('path',marker,{d:'M0 0L10 5L0 10Z',fill:e.color});
            e.path = svg('path',layer,{stroke:e.color,fill:'none','stroke-width':2,'stroke-dasharray':({dashed:'8 5',dotted:'2 4'})[e.style]||'none'});
            if (e.direction !== 'none') e.path.setAttribute('marker-end','url(#'+arrow+')');
            if (e.direction === 'both') e.path.setAttribute('marker-start','url(#'+arrow+')');
        });
        for (const e of links) {
            e.caption = svg('text',layer,{'text-anchor':'middle'});
            e.caption.textContent = e.label.length>21 ? e.label.slice(0,20)+'…' : e.label;
            svg('title',e.caption,{}).textContent = e.label;
            drawLink(e);
        }
        for (const n of visible) {
            const button = n.button = make('button',board,null,'ci-node');
            button.type = 'button'; button.dataset.id = n.id; button.dir = document.documentElement.dir || 'auto';
            if (n.depth !== undefined) {
                button.style.borderColor = n.depth === 0 ? '#285f91' : n.depth === 1 ? '#cd4c34' : '#ae700c';
                button.style.borderWidth = '2px';
            }
            button.title = n.name+' · '+n.criticality;
            button.style.setProperty('--state',n.color);
            move(n);
            make('i',button,null,n.icon);
            const data = make('span',button);
            make('small',data,n.type);
            make('strong',data,n.name);
            make('small',data,n.status+' · '+n.criticality);
            button.onclick = () => navigate(n.id);
        }
        select(selected);
        fit();
    }
    function jump(parent, n, subtitle, go) {
        const button = make('button', parent, null, 'ci-jump');
        button.type = 'button';
        button.style.setProperty('--state',n.color);
        make('i',button,null,n.icon);
        const summary = make('span',button);
        make('strong',summary,n.name);
        make('small',summary,subtitle);
        make('i',button,null,'fas fa-chevron-'+(rtl ? 'left' : 'right'));
        button.onclick = go;
    }
    function highlight() {
        const active = all.get(selected);
        const near = active && new Set([selected,...active.children,...active.parents]);
        for (const n of visible) {
            n.button.setAttribute('aria-pressed', String(n.id === selected));
            n.button.classList.toggle('ci-muted', !!near && !radius && !near.has(n.id));
        }
        get('[data-tool=labels]').setAttribute('aria-pressed',String(showLabels));
        for (const e of links) {
            const related = e.from === selected || e.to === selected;
            e.path.style.opacity = active && !radius && !related ? '.17' : '1';
            e.path.style.strokeWidth = related ? 3 : 2;
            e.caption.style.display = showLabels && (!active || radius || related) ? '' : 'none';
        }
    }
    function select(id) {
        selected = id;
        panel.hidden = !id;
        highlight();
        if (!id) return;
        const n = all.get(id), heading = get('aside h4'), dl = get('aside dl');
        panel.scrollTop = 0;
        heading.replaceChildren(); dl.replaceChildren();
        make('i',heading,null,n.icon);
        make('span',heading,' '+n.name);
        const facts = [[text.type,n.type],[labels.operational_status,n.status],[labels.criticality,n.criticality],
            [labels.owner,n.owner],[text.location,[n.location,n.sublocation].filter(Boolean).join(' / ')],
            [text.department,[n.department,n.subdepartment].filter(Boolean).join(' / ')],[text.assets,n.assets]];
        for (const [label,value] of facts) {
            make('dt',dl,label); make('dd',dl,value === 0 ? 0 : value || '—');
        }
        get('[data-open]').href = n.url;
        get('[data-impact]').href = n.impactUrl;
        const url = new URL(@json(route('cmdb.map')));
        url.searchParams.set('focus',id);
        get('[data-link]').href = url;
        get('[data-previous]').hidden = !trail.length;
        for (const btn of ranges) btn.setAttribute('aria-pressed',String(+btn.dataset.range === radius));
        const peers = get('.ci-peers');
        peers.replaceChildren();
        for (const [direction,caption] of [['to',labels.map_outgoing],['from',labels.map_incoming]]) {
            const related = n.connections.filter(e => e[direction] !== id && filtered(all.get(e[direction])));
            if (!related.length) continue;
            make('h5',peers,caption+' · '+related.length);
            for (const e of related) {
                const peer = all.get(e[direction]);
                jump(peers,peer, e.label+' · '+peer.status, () => navigate(peer.id));
            }
        }
        if (!peers.childElementCount) make('p',peers,labels.isolated);
        const branch = get('[data-branch]');
        branch.hidden = !!radius || !n.children.length;
        branch.textContent = folded.has(id) ? labels.expand : labels.collapse;
        branch.onclick = () => {
            if (folded.has(id)) folded.delete(id); else folded.add(id);
            deselect(); render();
        };
    }
    function navigate(id, remember = true) {
        if (remember && selected && selected !== id) trail.push(selected);
        selected = id;
        if (radius || !visible.includes(all.get(id))) {
            folded.clear();
            render();
        } else {
            select(id);
            center(all.get(id));
        }
        status(all.get(id).name);
    }
    function deselect() {
        selected = null;
        trail.length = 0;
        radius = 0;
        panel.hidden = true;
        status(canArrange ? labels.hint : labels.read_only);
    }
    for (const btn of ranges) btn.onclick = () => {
        radius = +btn.dataset.range;
        folded.clear();
        render();
    };
    get('[data-previous]').onclick = () => navigate(trail.pop(),false);
    function transform() {
        board.style.transform = 'translate('+left+'px,'+top+'px) scale('+scale+')';
        get('[data-scale]').textContent = Math.round(scale*100)+'%';
    }
    function fit() {
        if (!visible.length || stage.clientWidth <= 40 || stage.clientHeight <= 40) return;
        const xs = visible.map(n=>n.x), ys = visible.map(n=>n.y);
        const x = Math.min(...xs), y = Math.min(...ys);
        const width = Math.max(...xs)-x+204, height = Math.max(...ys)-y+84;
        scale = Math.min(1.15,(stage.clientWidth-40)/width,(stage.clientHeight-40)/height);
        left = (stage.clientWidth-width*scale)/2-x*scale;
        top = (stage.clientHeight-height*scale)/2-y*scale;
        transform();
    }
    function zoom(factor,x=stage.clientWidth/2,y=stage.clientHeight/2) {
        const next = Math.min(2.6,Math.max(.005,scale*factor));
        left = x-(x-left)*next/scale; top = y-(y-top)*next/scale;
        scale = next; transform();
    }
    function center(n) {
        scale = 1;
        left = stage.clientWidth/2-n.x-102;
        top = stage.clientHeight/2-n.y-42;
        transform();
    }
    function clear() {
        for (const f of filters) f.value = '';
        folded.clear(); deselect(); render();
    }
    function overview() {
        const needsLayout = radius > 0;
        deselect();
        if (needsLayout) render();
        else {highlight(); fit();}
    }
    get('[data-close]').onclick = overview;
    if (!mini) {
        const form = get('.ci-find'), input = get('.ci-find input'), results = get('#ci-results');
        function openResults(open) {
            results.hidden = !open;
            input.setAttribute('aria-expanded',String(open));
        }
        function locate(n) {
            input.value = n.name;
            openResults(false);
            if (!filtered(n)) clear();
            navigate(n.id);
            stage.focus({preventScroll:true});
        }
        function search() {
            results.replaceChildren();
            const term = input.value.trim().toLocaleLowerCase();
            openResults(!!term);
            if (!term) return;
            const exact = [], partial = [];
            for (const n of nodes) {
                if (n.name.toLocaleLowerCase() === term || String(n.id) === term || '#'+n.id === term) exact.push(n);
                else if ([n.name,n.type,n.location,n.sublocation,n.owner].some(value => value?.toLocaleLowerCase().includes(term))) partial.push(n);
            }
            for (const n of [...exact,...partial].slice(0,15)) {
                const subtitle = ['#'+n.id,n.type,n.location,n.sublocation,n.owner].filter(Boolean).join(' · ');
                jump(results, n, subtitle, () => locate(n));
            }
            if (!results.childElementCount) make('div',results,labels.no_items,'ci-jump');
        }
        input.oninput = input.onfocus = search;
        form.onsubmit = event => {
            event.preventDefault();
            search();
            results.querySelector('button')?.click();
        };
        results.onmousedown = e => e.preventDefault();
        form.onfocusout = e => {if (!form.contains(e.relatedTarget)) openResults(false);};
        form.onkeydown = e => {
            if (e.key === 'Escape' && !results.hidden) {
                e.stopPropagation(); e.preventDefault(); input.focus(); openResults(false);
            }
            if (['ArrowDown','ArrowUp'].includes(e.key)) {
                e.preventDefault();
                const buttons = [input,...results.querySelectorAll('button')];
                const index = buttons.indexOf(e.target)+(e.key === 'ArrowDown' ? 1 : -1);
                buttons[(index+buttons.length)%buttons.length].focus();
            }
        };
    }
    const tool = (name,fn) => get('[data-tool='+name+']')?.addEventListener('click',fn);
    tool('zoom_in',()=>zoom(1.25)); tool('zoom_out',()=>zoom(.8)); tool('fit',fit);
    tool('labels',()=>{showLabels = !showLabels; highlight();});
    tool('fullscreen',async()=>{
        if (document.fullscreenElement) return document.exitFullscreen();
        if (root.classList.contains('ci-max')) return root.classList.remove('ci-max');
        try {await root.requestFullscreen();} catch {root.classList.add('ci-max');}
    });
    tool('clear',()=>{get('.ci-find input').value='';clear();status(canArrange ? labels.hint : labels.read_only);});
    tool('reset',()=>{
        positions={};
        if (canArrange && !mini) {try {localStorage.removeItem(key);} catch {status(labels.save_fail);}}
        clear(); status(canArrange ? labels.hint : labels.read_only);
    });
    tool('save',()=>{
        try {
            if (!radius && !filters.some(f=>f.value) && !folded.size) {
                for (const n of visible) positions[n.id] = {x:n.x, y:n.y};
            }
            localStorage.setItem(key,JSON.stringify(positions));
            status(labels.saved);
        }
        catch {status(labels.save_fail);}
    });
    const touches = new Map();
    function pinch() {
        const [a,b] = touches.values();
        return Math.hypot(a.clientX-b.clientX,a.clientY-b.clientY);
    }
    stage.onpointerdown = event => {
        if (event.button !== 0) return;
        moved = false;
        const button = event.target.closest('.ci-node');
        const n = canArrange && !radius ? all.get(Number(button?.dataset.id)) : null;
        (button || stage).setPointerCapture(event.pointerId);
        touches.set(event.pointerId,event);
        if (touches.size > 1) {drag = null; moved = true; return;}
        drag = {n,x:event.clientX,y:event.clientY,startX:n?.x ?? left,startY:n?.y ?? top};
    };
    stage.onpointermove = event => {
        if (!touches.has(event.pointerId)) return;
        const previous = touches.size === 2 ? pinch() : 0;
        touches.set(event.pointerId,event);
        if (previous) {
            const [a,b] = touches.values(), rect = stage.getBoundingClientRect();
            zoom(pinch()/previous,(a.clientX+b.clientX)/2-rect.left,(a.clientY+b.clientY)/2-rect.top);
            return;
        }
        if (!drag) return;
        const dx = event.clientX-drag.x, dy = event.clientY-drag.y, n = drag.n;
        if (!drag.moved && Math.hypot(dx,dy)<4) return;
        drag.moved = true;
        if (n) {
            n.x = drag.startX+dx/scale; n.y = drag.startY+dy/scale;
            if (!radius) positions[n.id] = {x:n.x,y:n.y};
            move(n);
            for (const e of n.connections) if (e.path?.isConnected) drawLink(e);
        } else {
            left=drag.startX+dx; top=drag.startY+dy; transform();
        }
    };
    let moved = false;
    stage.onpointerup = stage.onpointercancel = e => {touches.delete(e.pointerId); moved ||= !!drag?.moved; drag=null;};
    stage.addEventListener('click',event=>{
        if (moved && event.detail) {event.stopPropagation(); moved=false;}
        else if (!event.target.closest('.ci-node') && selected) overview();
    },true);
    stage.addEventListener('wheel',event=>{
        event.preventDefault(); const rect = stage.getBoundingClientRect();
        zoom(event.deltaY<0 ? 1.14 : 1/1.14,event.clientX-rect.left,event.clientY-rect.top);
    },{passive:false});
    root.onkeydown = e => {if (e.key==='Escape') {root.classList.remove('ci-max');overview();}};
    stage.onkeydown = e => {
        if (e.key==='+' || e.key==='-') {zoom(e.key==='+' ? 1.25 : .8); return;}
        const moveBy = {ArrowLeft:[60,0],ArrowRight:[-60,0],ArrowUp:[0,60],ArrowDown:[0,-60]}[e.key];
        if (!moveBy) return;
        e.preventDefault(); left+=moveBy[0]; top+=moveBy[1]; transform();
    };
    portrait.addEventListener('change',render);
    render();
    new ResizeObserver(()=>{
        if (!radius && selected && all.has(selected)) center(all.get(selected)); else fit();
    }).observe(stage);
    if (!mini && all.has(focus)) navigate(focus);
})();
</script>
