<div class="workspace-count" role="status" aria-atomic="true">
    <i class="fas fa-list-check" aria-hidden="true"></i>
    {{ trans('general.workspace_selected') }}
    <strong data-selection-count>0</strong>
</div>
@push('js')
    <script nonce="{{ csrf_token() }}">
        $(function () {
            const counter = document.querySelector('[data-selection-count]');
            const form = counter.closest('form');
            const selector = 'select[multiple][name^="selected_"]';
            const refresh = () => {
                counter.textContent = form.querySelectorAll(selector + ' option:checked:not([value=""])').length;
            };
            $(form).on('change', selector, refresh);
            refresh();
        });
    </script>
@endpush
