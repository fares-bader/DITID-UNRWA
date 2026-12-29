@props(['tableId'])

<dialog class="smart-views hidden-print" id="{{ $tableId }}-layouts" aria-labelledby="{{ $tableId }}-layouts-title">
    <div class="smart-row smart-title">
        <label id="{{ $tableId }}-layouts-title" for="{{ $tableId }}-picker">{{ trans('general.smart_views') }}</label>
        <button type="button" class="close" data-layout="close" aria-label="{{ trans('general.close') }}">&times;</button>
    </div>
    <div class="smart-row">
        <select class="form-control input-sm" id="{{ $tableId }}-picker">
            <option value="" disabled>{{ trans('general.smart_current') }}</option>
        </select>
        <button type="button" class="btn btn-default btn-sm" data-layout="remove" disabled title="{{ trans('general.delete') }}" aria-label="{{ trans('general.delete') }}"><i class="fas fa-trash-alt"></i></button>
    </div>
    <div class="smart-row">
        <button type="button" class="btn btn-theme btn-sm" data-layout="new" aria-expanded="false"><i class="fas fa-plus"></i> {{ trans('general.smart_new') }}</button>
        <label class="smart-density"><input type="checkbox"> {{ trans('general.smart_compact') }}</label>
    </div>
    <div class="smart-row smart-editor" hidden>
        <input type="text" class="form-control input-sm" maxlength="50" autocomplete="off" aria-label="{{ trans('general.smart_name') }}" placeholder="{{ trans('general.smart_name') }}">
        <button type="button" class="btn btn-theme btn-sm" data-layout="save">{{ trans('general.save') }}</button>
        <button type="button" class="btn btn-default btn-sm" data-layout="cancel">{{ trans('general.cancel') }}</button>
        <small>{{ trans('general.smart_hint') }}</small>
    </div>
    <small role="status"></small>
    <button type="button" class="btn btn-default btn-sm btn-block" data-layout="reset"><i class="fas fa-undo"></i> {{ trans('general.smart_default') }}</button>
</dialog>

@push('css')
<style>
    .smart-views { width:360px; max-width:calc(100vw - 28px); margin:auto; padding:18px; background:var(--work-surface); border:1px solid var(--work-line); border-radius:12px; color:var(--work-text); box-shadow:0 12px 48px #081d3433; }
    .smart-views::backdrop { background:#10264155; }
    .smart-row:not([hidden]) { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:14px; }
    .smart-title { justify-content:space-between; }
    .smart-title label { font-size:17px; margin:0; }
    .smart-title .close { color:inherit; opacity:.75; }
    .smart-row .form-control { flex:1; min-width:0; border-radius:6px; }
    .smart-views .btn { border-radius:6px; }
    .smart-density { display:flex; align-items:center; gap:5px; margin:0; margin-inline-start:auto; cursor:pointer; font-size:14px; font-weight:400; }
    .smart-density input { margin:0; width:17px; height:17px; }
    .smart-editor { color:var(--work-muted); }
    .smart-editor .form-control { flex-basis:100%; }
    .smart-views [role=status]:not(:empty) { display:block; margin-bottom:12px; font-weight:600; color:var(--work-accent); }
    .smart-table .fixed-table-container { border:1px solid var(--work-line); border-radius:9px; }
    .smart-table .fixed-table-body .table > thead > tr > th { background-color:var(--work-soft); color:var(--work-text); }
    .smart-table .fixed-table-body .table > tbody > tr:hover > td { background-color:color-mix(in srgb,var(--work-accent) 9%,var(--work-surface)); }
    .smart-table.is-compact .table > tbody > tr > td { padding-block:3px!important; font-size:13px; }
    .smart-table.is-compact .table > tbody > tr > td img { max-height:26px; object-fit:contain; }
</style>
@endpush

@push('js')
<script nonce="{{ csrf_token() }}">
    (function () {
        const table = document.getElementById(@json($tableId));
        const bar = document.getElementById(table.id + '-layouts');
        const key = 'smart-layouts:v1:' + table.dataset.cookieIdTable;
        const defaults = JSON.parse(table.dataset.columns).flat();
        const action = name => bar.querySelector('[data-layout="' + name + '"]');
        const picker = bar.querySelector('select');
        const density = bar.querySelector('input[type=checkbox]');
        const editor = bar.querySelector('.smart-editor');
        const input = editor.querySelector('input');
        const status = bar.querySelector('[role=status]');
        let layouts = [];
        let applying = false;

        const originalButtons = table.dataset.buttons;
        $(table).data('buttons', function () {
            return {
                ...window[originalButtons]?.call(this),
                btnLayouts: {
                    icon: 'fa-solid fa-sliders',
                    attributes: {
                        title: @json(trans('general.smart_views')),
                        'aria-label': @json(trans('general.smart_views')),
                        'aria-haspopup': 'dialog',
                        'aria-controls': bar.id
                    },
                    event() {
                        bar.showModal();
                    }
                }
            };
        });
        action('close').onclick = () => bar.close();
        bar.addEventListener('close', () => {
            status.textContent = '';
            editor.hidden = true;
            action('new').setAttribute('aria-expanded', 'false');
            table.closest('.bootstrap-table').querySelector('button[name="btnLayouts"]')?.focus();
        });

        function error() {
            status.textContent = @json(trans('general.smart_error'));
        }

        function read() {
            try {
                const stored = JSON.parse(localStorage.getItem(key) || '[]');
                layouts = stored.filter(item => typeof item?.name === 'string' && Array.isArray(item.fields) && Array.isArray(item.hidden));
                density.checked = localStorage.getItem(key + ':compact') === '1';
            } catch {
                error();
            }
        }

        function write(next) {
            try {
                localStorage.setItem(key, JSON.stringify(next));
                layouts = next;
                return true;
            } catch {
                error();
                return false;
            }
        }

        function setDensity(compact) {
            density.checked = compact;
            table.closest('.bootstrap-table')?.classList.toggle('is-compact', compact);
            try {
                localStorage.setItem(key + ':compact', compact ? '1' : '0');
            } catch {
                error();
            }
        }

        function snapshot() {
            const columns = $(table).bootstrapTable('getOptions').columns.flat();
            return {
                fields: columns.map(column => column.field),
                hidden: columns.filter(column => !column.visible).map(column => column.field),
                compact: density.checked
            };
        }

        function syncPicker(preferred) {
            const current = snapshot();
            const match = layouts.find(item => item.name === preferred) || layouts.find(item => item.compact === current.compact &&
                JSON.stringify(item.fields) === JSON.stringify(current.fields) &&
                JSON.stringify(item.hidden) === JSON.stringify(current.hidden));
            picker.value = match?.name || '';
            action('remove').disabled = !match;
        }

        function render() {
            picker.options.length = 1;
            layouts.forEach(item => picker.add(new Option(item.name, item.name)));
            picker.disabled = !layouts.length;
            syncPicker();
        }

        function apply(layout) {
            const fields = new Set(layout.fields);
            const hidden = new Set(layout.hidden);
            const columns = $(table).bootstrapTable('getOptions').columns.flat();
            const changeable = columns.filter(column => column.switchable && !column.checkbox && !column.radio && fields.has(column.field));
            const show = changeable.filter(column => !column.visible && !hidden.has(column.field));
            const hide = changeable.filter(column => column.visible && hidden.has(column.field));
            applying = true;
            try {
                $(table).bootstrapTable('showColumn', show.map(column => column.field));
                if (columns.some(column => !column.checkbox && column.visible && !hide.includes(column))) {
                    $(table).bootstrapTable('hideColumn', hide.map(column => column.field));
                }
                $(table).bootstrapTable('orderColumns', Object.fromEntries(layout.fields.map((field, index) => [field, index])));
                setDensity(layout.compact);
            } finally {
                applying = false;
                syncPicker(layout.name);
            }
        }

        function edit(open) {
            editor.hidden = !open;
            action('new').setAttribute('aria-expanded', String(open));
            input.value = '';
            action('save').disabled = true;
            (open ? input : action('new')).focus();
        }

        action('new').onclick = () => edit(editor.hidden);
        action('cancel').onclick = () => edit(false);
        input.oninput = () => action('save').disabled = !input.value.trim();
        input.onkeydown = event => {
            if (event.key === 'Enter' || event.key === 'Escape') {
                event.preventDefault();
                if (event.key === 'Enter') action('save').click();
                else edit(false);
            }
        };
        action('save').onclick = () => {
            const name = input.value.trim();
            if (!name) return;
            const others = layouts.filter(item => item.name !== name);
            if (others.length !== layouts.length && !confirm(@json(trans('general.smart_replace')))) return;
            if (write([{name, ...snapshot()}, ...others])) {
                render();
                edit(false);
                status.textContent = @json(trans('general.smart_saved'));
            }
        };
        action('remove').onclick = () => {
            if (picker.value && confirm(@json(trans('general.smart_delete'))) && write(layouts.filter(item => item.name !== picker.value))) {
                render();
                status.textContent = @json(trans('general.smart_removed'));
            }
        };
        action('reset').onclick = () => {
            status.textContent = '';
            apply({fields: defaults.map(column => column.field), hidden: defaults.filter(column => column.visible === false).map(column => column.field), compact: false});
        };
        picker.onchange = () => {
            status.textContent = '';
            const layout = layouts.find(item => item.name === picker.value);
            if (layout) apply(layout);
        };
        density.onchange = () => {
            status.textContent = '';
            setDensity(density.checked);
            syncPicker();
        };
        $(table).one('post-header.bs.table', () => {
            queueMicrotask(() => {
                read();
                table.closest('.bootstrap-table').classList.add('smart-table');
                setDensity(density.checked);
                render();
                $(table).on('column-switch.bs.table column-switch-all.bs.table reorder-column.bs.table', () => {
                    if (!applying) {
                        status.textContent = '';
                        syncPicker();
                    }
                });
            });
        });
    })();
</script>
@endpush
