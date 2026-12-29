<div class="search-groups {{ $preview ? 'search-preview' : 'search-full' }}">
    @forelse($groups as $key => $group)
        <section class="search-group">
            <h3>{{ trans('general.'.$key) }}
                @if(!$type && $group['items']->hasMorePages())
                    <a href="{{ route('global.search', ['q' => $term, 'type' => $key]) }}">{{ trans('general.view_all') }}</a>
                @endif
            </h3>
            @foreach($group['items'] as $entry)
                @php
                    $title = match ($key) {
                        'users' => $entry->display_name,
                        'assets' => $entry->asset_tag,
                        default => $entry->name,
                    };
                    $detail = match ($key) {
                        'users' => [$entry->username, $entry->employee_num],
                        'assets' => [$entry->name, $entry->model?->name, $entry->serial],
                        'locations' => [$entry->city],
                        'components' => [$entry->model_number, $entry->serial],
                        'consumables' => [$entry->model_number, $entry->item_no],
                        'accessories', 'asset_models' => [$entry->model_number],
                        default => [],
                    };
                @endphp
                <a class="search-hit" href="{{ route($group['route'], $entry->id) }}">
                    <span><bdi>{{ $title ?: '#'.$entry->id }}</bdi><small>{{ implode(' · ', array_unique(array_filter($detail))) }}</small></span>
                    <i class="fas fa-angle-right" aria-hidden="true"></i>
                </a>
            @endforeach
            @if($type){{ $group['items']->links() }}@endif
        </section>
    @empty
        <p class="search-status">{{ trans('general.search_empty') }}</p>
    @endforelse
    @if($preview)
        <a class="search-all" href="{{ route('global.search', ['q' => $term]) }}">{{ trans('general.search_show_all') }}</a>
    @endif
</div>
