@props(['label', 'target'])
<div class="workspace-filter" hidden>
    <label>
        <i class="fas fa-search" aria-hidden="true"></i> {{ $label }}
        <input type="search" class="form-control" autocomplete="off" data-filter-target="{{ $target }}">
    </label>
    <p role="status" class="text-muted" hidden>{{ trans('general.no_results') }}</p>
</div>
@once
    @push('js')
        <script nonce="{{ csrf_token() }}">
            document.querySelectorAll('[data-filter-target]').forEach(input => {
                const panel = input.closest('.workspace-filter');
                const rows = Array.from(document.querySelectorAll(input.dataset.filterTarget));
                if (!rows.length) return;
                const texts = rows.map(row => row.textContent.toLocaleLowerCase());
                panel.hidden = false;
                input.addEventListener('input', () => {
                    const query = input.value.trim().toLocaleLowerCase();
                    rows.forEach((row, index) => row.hidden = !texts[index].includes(query));
                    panel.querySelector('[role="status"]').hidden = rows.some(row => !row.hidden);
                });
                input.addEventListener('keydown', event => {
                    if (event.key === 'Enter') event.preventDefault();
                });
            });
        </script>
    @endpush
@endonce
