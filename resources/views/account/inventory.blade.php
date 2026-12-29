<style>
    .ep-tabs .nav-tabs { display:flex; flex-wrap:wrap; gap:4px; padding:7px; }
    .ep-tabs.nav-tabs-custom > .nav-tabs > li { margin:0; border:0; }
    .ep-tabs.nav-tabs-custom > .nav-tabs > li > a { color:var(--work-muted); border-radius:8px; padding:10px 13px; border:0; font-size:16px; }
    .ep-tabs.nav-tabs-custom > .nav-tabs > li.active > a { color:var(--work-accent); background:var(--work-soft); box-shadow:inset 0 -2px var(--work-accent); }
    .ep-tabs.nav-tabs-custom,.ep-tabs.nav-tabs-custom > .tab-content { background:var(--work-surface); border-radius:12px; }
    .ep-tabs.nav-tabs-custom > .tab-content { padding:16px; }
    .ep-tabs .tab-pane { overflow-x:auto; }
    .ep-tabs .ep-filters { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:12px; }
    .ep-filters input { flex:2 1 260px; min-width:0; }
    .ep-filters select { flex:1 1 150px; }
    .ep-tabs [hidden] { display:none!important; }
    .ep-tabs .ep-section h3 { background:var(--work-soft); padding:10px; border-radius:6px; color:var(--work-accent); }
    .ep-tabs .ep-line { display:grid; grid-template-columns:auto minmax(0,2fr) minmax(0,1fr) minmax(0,1fr) auto; align-items:center; gap:12px; padding:12px 8px; border-bottom:1px solid var(--work-line); font-weight:400; margin:0; }
    .ep-tabs .ep-line:has(input:checked) { background:var(--work-soft); }
    .ep-tabs .ep-line small { margin:0; font-size:12px; }
    .ep-tabs input[type=checkbox] { width:17px; height:17px; accent-color:var(--work-accent); margin:0; vertical-align:middle; }
    .ep-tabs .ep-line:has(input),.ep-tabs input[type=checkbox] { cursor:pointer; }
    @media(max-width:700px) {
        .ep-tabs .ep-line { grid-template-columns:18px minmax(0,1fr) auto; gap:7px; }
        .ep-tabs .ep-line .ident { grid-column:2; }
        .ep-tabs .ep-line .ep-pill { grid-area:1 / 3; }
        .ep-tabs.nav-tabs-custom > .nav-tabs > li > a { padding:9px; }
    }
</style>
@if($rows->isEmpty())
    <p class="ep-empty">{{ trans('portal.inventory_empty') }}</p>
@else
    <div class="ep-filters hidden-print">
        <input id="ep-query" type="search" class="form-control" placeholder="{{ trans('portal.find') }}" aria-label="{{ trans('general.search') }}">
        <select id="ep-type" class="form-control" aria-label="{{ trans('portal.kind') }}">
            <option value="all">{{ trans('portal.entire') }}</option>
            @foreach(['assets', 'accessories', 'consumables', 'licenses', 'components'] as $type)
                @if($type !== 'components' || $rows->contains('type', $type))
                    <option value="{{ $type }}" @selected(request('type') === $type)>{{ trans('general.'.$type) }} ({{ $rows->where('type', $type)->sum('quantity') }})</option>
                @endif
            @endforeach
        </select>
        @if($personal)
            <a id="ep-print-type" hidden class="btn btn-default" href="{{ route('profile.print') }}" target="_blank" rel="noopener">{{ trans('portal.print_type') }}</a>
        @endif
    </div>
    <form id="ep-list" method="POST" action="{{ route('profile.print.selected') }}" target="_blank" rel="noopener">
        @if($personal)
            @csrf
            <input type="hidden" name="selection_count" value="0">
            <div class="ep-bar hidden-print">
                <label><input type="checkbox" id="ep-visible"> {{ trans('portal.select_shown') }}</label>
                <div class="ep-actions">
                    <button type="button" id="ep-clear" class="btn btn-link btn-sm" hidden>{{ trans('general.clear_selection') }}</button>
                    <button type="submit" class="btn btn-primary btn-sm" disabled><i class="fas fa-print" aria-hidden="true"></i> {{ trans('portal.print_selected') }} <span class="badge" aria-live="polite">0</span></button>
                </div>
            </div>
        @endif
        @foreach($rows->groupBy('group') as $group => $lines)
            @php($parent = $lines->first()['parent'])
            <section class="ep-section">
                <h3>
                    @if($parent)
                        <i class="fas fa-link" aria-hidden="true"></i> {{ trans('portal.linked') }} · <bdi>{{ $parent->name ?: $parent->model?->name }} [{{ $parent->asset_tag }}]</bdi>
                    @else
                        {{ trans('general.'.$group) }}
                    @endif
                </h3>
                @foreach($lines as $line)
                    <label class="ep-line" data-type="{{ $line['type'] }}">
                        <span>@if($personal)<input type="checkbox" name="items[]" value="{{ $line['key'] }}">@endif</span>
                        <span><strong><bdi>{{ $line['name'] }}</bdi></strong><small>@if($parent){{ trans('general.'.$line['type']) }} · @endif{{ $line['description'] }}</small></span>
                        <span class="ident">
                            @if($line['tag'])<small>{{ trans('admin/hardware/table.asset_tag') }}</small><bdi>{{ $line['tag'] }}</bdi>
                            @elseif($line['date'])<small>{{ trans('portal.issued') }}</small>{{ Helper::getFormattedDateObject($line['date'], 'date', false) }}@endif
                        </span>
                        <span class="ident">@if($line['serial'])<small>{{ trans('general.serial') }}</small><bdi>{{ $line['serial'] }}</bdi>@endif</span>
                        <span class="ep-pill">× {{ $line['quantity'] }}</span>
                    </label>
                @endforeach
            </section>
        @endforeach
        <p class="ep-empty" hidden>{{ trans('general.no_results') }}</p>
    </form>
    <script nonce="{{ csrf_token() }}">
    (() => {
        const form = document.getElementById('ep-list');
        const query = document.getElementById('ep-query');
        const type = document.getElementById('ep-type');
        const printType = document.getElementById('ep-print-type');
        const select = document.getElementById('ep-visible');
        const clear = document.getElementById('ep-clear');
        const boxes = [...form.querySelectorAll('.ep-line input')];
        const sections = [...form.querySelectorAll('section')];
        const visibleBoxes = () => boxes.filter(box => !box.closest('.ep-line').hidden);

        function updateSelection() {
            if (!select) return;
            const visible = visibleBoxes();
            const count = boxes.filter(box => box.checked).length;
            const selected = visible.filter(box => box.checked).length;
            select.disabled = !visible.length;
            select.checked = selected > 0 && selected === visible.length;
            select.indeterminate = selected > 0 && selected < visible.length;
            form.elements.selection_count.value = count;
            form.querySelector('.badge').textContent = count;
            form.querySelector('[type=submit]').disabled = !count;
            clear.hidden = !count;
        }

        function filter() {
            const term = query.value.trim().toLowerCase();
            sections.forEach(section => {
                const matchGroup = section.querySelector('h3').textContent.toLowerCase().includes(term);
                section.querySelectorAll('.ep-line').forEach(line => {
                    line.hidden = (type.value !== 'all' && line.dataset.type !== type.value)
                        || (!matchGroup && !line.textContent.toLowerCase().includes(term));
                });
                section.hidden = !section.querySelector('.ep-line:not([hidden])');
            });
            form.querySelector('.ep-empty').hidden = sections.some(section => !section.hidden);
            updateSelection();
            if (printType) {
                printType.hidden = type.value === 'all' || !!term || select.disabled;
                printType.search = new URLSearchParams({type:type.value}).toString();
            }
        }
        query.addEventListener('input', filter);
        type.addEventListener('change', filter);
        select?.addEventListener('change', () => visibleBoxes().forEach(box => box.checked = select.checked));
        clear?.addEventListener('click', () => {
            boxes.forEach(box => box.checked = false);
            updateSelection();
        });
        form.addEventListener('change', updateSelection);
        window.addEventListener('pageshow', filter);
        filter();
    })();
    </script>
@endif
