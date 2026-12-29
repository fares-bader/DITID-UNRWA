@if($searchSources)
    <form id="global-search" class="global-search" role="search" action="{{ route('global.search') }}" method="get">
        <label for="tagSearch" class="sr-only">{{ trans('general.global_search') }}</label>
        <button id="topSearchButton" type="submit" aria-label="{{ trans('general.search') }}"><x-icon type="search" /></button>
        <input type="search" id="tagSearch" name="q" dir="auto" required maxlength="191" autocomplete="off" aria-controls="search-suggestions"
               placeholder="{{ trans('general.search_anywhere') }}" aria-keyshortcuts="Control+k Meta+k">
        <kbd dir="ltr">Ctrl K</kbd>
        <input type="hidden" name="quick" value="1">
        <div id="search-suggestions" aria-live="polite" hidden></div>
    </form>
    @push('js')
        <script nonce="{{ csrf_token() }}">
        (function () {
            const form = document.getElementById('global-search');
            const input = form.querySelector('input');
            const panel = document.getElementById('search-suggestions');
            let timer, active;
            function closePanel() {
                clearTimeout(timer);
                if (active) active.abort();
                panel.hidden = true;
            }
            function suggest() {
                closePanel();
                const term = input.value.trim();
                if (term.length < 2) return;
                timer = setTimeout(async function () {
                    const url = new URL(form.action);
                    url.searchParams.set('q', term);
                    url.searchParams.set('preview', '1');
                    const controller = active = new AbortController();
                    panel.textContent = @json(trans('general.search_wait'));
                    panel.hidden = false;
                    try {
                        const response = await fetch(url, {signal: controller.signal, cache: 'no-store'});
                        if (!response.ok || response.redirected) throw new Error();
                        const html = await response.text();
                        if (!controller.signal.aborted) panel.innerHTML = html;
                    } catch (error) {
                        if (!controller.signal.aborted) panel.textContent = @json(trans('general.search_failed'));
                    }
                }, 260);
            }
            input.addEventListener('input', suggest);
            input.addEventListener('click', () => { if (panel.hidden) suggest(); });
            form.addEventListener('focusout', event => { if (!form.contains(event.relatedTarget)) closePanel(); });
            form.addEventListener('submit', event => { if (!input.value.trim()) event.preventDefault(); closePanel(); });
            document.addEventListener('keydown', event => {
                if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && !input.disabled && !document.body.classList.contains('modal-open')) {
                    event.preventDefault();
                    input.focus();
                    input.select();
                    suggest();
                }
            });
            form.addEventListener('keydown', event => {
                if (event.key === 'Escape') { event.preventDefault(); closePanel(); input.focus(); return; }
                if (panel.hidden || !['ArrowDown', 'ArrowUp'].includes(event.key)) return;
                const links = [input, ...panel.querySelectorAll('.search-hit,.search-all')];
                const next = links.indexOf(document.activeElement) + (event.key === 'ArrowDown' ? 1 : -1);
                event.preventDefault();
                links[(next + links.length) % links.length].focus();
            });
        })();
        </script>
    @endpush
@endif
