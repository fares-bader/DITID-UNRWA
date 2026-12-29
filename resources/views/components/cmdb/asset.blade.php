@props(['asset'])
@can('cmdb.use_asset', $asset)
    <article class="panel panel-default">
        <div class="panel-heading">
            <i class="fas fa-laptop" aria-hidden="true"></i>
            <a href="{{ route('hardware.show', $asset) }}"><strong>{{ $asset->asset_tag }}</strong> {{ $asset->name }}</a>
            <small class="text-muted"> · {{ trans('cmdb.asset_live') }}</small>
        </div>
        <div class="panel-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:14px;overflow-wrap:anywhere">
            @foreach([
                'general.serial_number' => $asset->serial,
                'general.model_name' => $asset->model?->name,
                'general.category' => $asset->model?->category?->name,
                'general.manufacturer' => $asset->model?->manufacturer?->name,
                'general.status' => $asset->status?->name,
                'general.location' => ($asset->location ?: $asset->defaultLoc)?->name,
                'cmdb.assigned' => $asset->assignedTo?->display_name ?: $asset->assignedTo?->name,
            ] as $label => $value)
                <div><small class="text-muted">{{ trans($label) }}</small><br><bdi>{{ $value ?? '—' }}</bdi></div>
            @endforeach
        </div>
    </article>
@endcan
