@extends('layouts/default')
@section('title', $object->name)

@section('content')
@php
    $attributeValues = $object->attributes ?? [];
    $fieldDefinitions = collect($object->type?->schema_definition ?? []);
    $formatValue = function ($value) {
        if (is_bool($value)) return $value ? 'Yes' : 'No';
        if (is_array($value) || is_object($value)) return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return filled($value) ? (string) $value : '—';
    };
    $locationPath = collect([$object->location?->name, $object->sublocation?->name])->filter()->implode(' / ');
    $departmentPath = collect([$object->department?->name, $object->subdepartment?->name])->filter()->implode(' / ');
    $relationsCount = $object->relatedObjects->count() + $object->incomingRelations->count();
@endphp

<style>
    .cmdb-detail .cmdb-hero { border: 0; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(24,42,60,.08); }
    .cmdb-detail .cmdb-hero-main { display:flex; align-items:center; gap:18px; padding:24px; background:linear-gradient(115deg,#f4f9fc,#fff); }
    .cmdb-detail .cmdb-type-icon { width:58px; height:58px; flex:0 0 58px; display:grid; place-items:center; border-radius:14px; color:#16729a; background:#e5f3f8; font-size:24px; }
    .cmdb-detail .cmdb-kicker { color:#718096; font-size:12px; text-transform:uppercase; letter-spacing:.06em; }
    .cmdb-detail .cmdb-section { border:0; border-radius:9px; box-shadow:0 1px 5px rgba(24,42,60,.07); margin-bottom:18px; }
    .cmdb-detail .cmdb-section > .box-header { padding:15px 18px; }
    .cmdb-detail .cmdb-section > .box-body { padding:18px; }
    .cmdb-detail .cmdb-fact { min-height:67px; margin-bottom:12px; }
    .cmdb-detail .cmdb-fact dt { color:#748091; font-weight:500; font-size:12px; margin-bottom:5px; }
    .cmdb-detail .cmdb-fact dd { color:#263746; font-weight:600; margin:0; overflow-wrap:anywhere; }
    .cmdb-detail .cmdb-empty { padding:22px; text-align:center; color:#788596; background:#f7f9fb; border-radius:7px; }
    .cmdb-detail .cmdb-related-item { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:11px 0; border-bottom:1px solid #edf0f3; }
    .cmdb-detail .cmdb-related-item:last-child { border-bottom:0; }
    .cmdb-detail .cmdb-mono { font-family:monospace; direction:ltr; unicode-bidi:isolate; }
    @media (max-width:767px) { .cmdb-detail .cmdb-hero-main { align-items:flex-start; padding:18px; } .cmdb-detail .cmdb-hero-actions { margin-top:16px; } }
</style>

<div class="cmdb-detail">
    <div class="box cmdb-hero">
        <div class="cmdb-hero-main">
            <div class="cmdb-type-icon"><i class="{{ $object->type?->icon ?: 'fas fa-server' }}" aria-hidden="true"></i></div>
            <div style="flex:1;min-width:0">
                <div class="cmdb-kicker">Configuration item <span class="cmdb-mono">#{{ $object->id }}</span></div>
                <h2 style="margin:5px 0 8px;font-weight:700;">{{ $object->name }}</h2>
                <a href="{{ route('cmdb.types.show', $object->type_id) }}" class="label label-info"><i class="{{ $object->type?->icon ?: 'fas fa-server' }}" aria-hidden="true"></i> {{ $object->type?->name ?: 'Uncategorized' }}</a>
            </div>
            <div class="cmdb-hero-actions">
                <a href="{{ route('cmdb.objects.index') }}" class="btn btn-default"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to objects</a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="box cmdb-section">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-info-circle text-primary" aria-hidden="true"></i> Overview</h3></div>
                <div class="box-body"><div class="row">
                    <div class="col-sm-4"><dl class="cmdb-fact"><dt>Configuration type</dt><dd><a href="{{ route('cmdb.types.show', $object->type_id) }}">{{ $object->type?->name ?: '—' }}</a></dd></dl></div>
                    <div class="col-sm-4"><dl class="cmdb-fact"><dt>Created by</dt><dd>{{ $object->creator?->username ?: trim(($object->creator?->first_name ?? '').' '.($object->creator?->last_name ?? '')) ?: '—' }}</dd></dl></div>
                    <div class="col-sm-4"><dl class="cmdb-fact"><dt>Created</dt><dd>{{ $object->created_at?->format('M j, Y · H:i') ?: '—' }}</dd></dl></div>
                    <div class="col-sm-4"><dl class="cmdb-fact"><dt>Last updated</dt><dd>{{ $object->updated_at?->format('M j, Y · H:i') ?: '—' }}</dd></dl></div>
                    <div class="col-sm-4"><dl class="cmdb-fact"><dt>Location</dt><dd>{{ $locationPath ?: '—' }}</dd></dl></div>
                    <div class="col-sm-4"><dl class="cmdb-fact"><dt>Department</dt><dd>{{ $departmentPath ?: '—' }}</dd></dl></div>
                </div>
                @if(filled($object->notes))
                    <hr><h4>Notes</h4><div style="white-space:pre-wrap;overflow-wrap:anywhere;">{{ $object->notes }}</div>
                @endif
                </div>
            </div>

            <div class="box cmdb-section">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-list-alt text-primary" aria-hidden="true"></i> Configuration data</h3><span class="label label-default pull-right">{{ count($attributeValues) }} values</span></div>
                <div class="box-body">
                    @if(count($attributeValues))
                        <div class="table-responsive"><table class="table table-bordered table-striped" style="margin:0"><thead><tr><th style="width:35%">Property</th><th>Value</th></tr></thead><tbody>
                        @foreach($attributeValues as $key => $value)
                            @php($field = $fieldDefinitions->firstWhere('name', $key))
                            <tr><th scope="row">{{ $field['name'] ?? str($key)->replace('_', ' ')->headline() }} @if(!empty($field['type']))<small class="text-muted">· {{ $field['type'] }}</small>@endif</th><td style="overflow-wrap:anywhere;">{{ $formatValue($value) }}</td></tr>
                        @endforeach
                        </tbody></table></div>
                    @else
                        <div class="cmdb-empty"><i class="fas fa-inbox fa-2x" aria-hidden="true"></i><p style="margin:8px 0 0">No configuration values have been recorded for this item.</p></div>
                    @endif
                </div>
            </div>

            <div class="box cmdb-section">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-project-diagram text-primary" aria-hidden="true"></i> Relationships</h3><span class="label label-default pull-right">{{ $relationsCount }}</span></div>
                <div class="box-body">
                    @if($relationsCount)
                        <div class="row">
                            <div class="col-md-6"><h4>Connected to</h4>
                                @forelse($object->relatedObjects as $related)
                                    <div class="cmdb-related-item"><span><i class="{{ $related->type?->icon ?: 'fas fa-server' }} text-primary" aria-hidden="true"></i> <a href="{{ route('cmdb.objects.show', $related->id) }}">{{ $related->name }}</a></span><small class="text-muted">{{ $related->pivot?->relation_type ?: 'Related' }}</small></div>
                                @empty <div class="text-muted">No outgoing relationships.</div> @endforelse
                            </div>
                            <div class="col-md-6"><h4>Referenced by</h4>
                                @forelse($object->incomingRelations as $related)
                                    <div class="cmdb-related-item"><span><i class="{{ $related->type?->icon ?: 'fas fa-server' }} text-primary" aria-hidden="true"></i> <a href="{{ route('cmdb.objects.show', $related->id) }}">{{ $related->name }}</a></span><small class="text-muted">{{ $related->pivot?->relation_type ?: 'Related' }}</small></div>
                                @empty <div class="text-muted">No incoming relationships.</div> @endforelse
                            </div>
                        </div>
                    @else
                        <div class="cmdb-empty"><i class="fas fa-project-diagram fa-2x" aria-hidden="true"></i><p style="margin:8px 0 0">No relationships are linked to this item yet.</p></div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="box cmdb-section">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-laptop text-primary" aria-hidden="true"></i> Linked assets</h3><span class="label label-default pull-right">{{ $object->assets->count() }}</span></div>
                <div class="box-body">
                    @forelse($object->assets as $asset)
                        <div class="cmdb-related-item"><span><i class="fas fa-desktop text-muted" aria-hidden="true"></i> <a href="{{ route('hardware.show', $asset) }}">{{ $asset->asset_tag }}</a><br><small class="text-muted">{{ $asset->name ?: $asset->model?->name }}</small></span><i class="fas fa-external-link-alt text-muted" aria-hidden="true"></i></div>
                    @empty <div class="cmdb-empty">No physical assets are linked yet.</div> @endforelse
                </div>
            </div>

            <div class="box cmdb-section">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-paperclip text-primary" aria-hidden="true"></i> Files</h3><span class="label label-default pull-right">{{ $object->files->count() }}</span></div>
                <div class="box-body">
                    @forelse($object->files as $file)
                        <div class="cmdb-related-item"><span><i class="fas fa-file-alt text-muted" aria-hidden="true"></i> <a href="{{ route('cmdb.objects.download-file', $file->id) }}">{{ $file->original_name }}</a>@if(filled($file->notes))<br><small class="text-muted">{{ $file->notes }}</small>@endif<br><small class="text-muted">{{ $file->created_at?->format('M j, Y') }} · {{ $file->uploader?->username ?: 'Unknown user' }}</small></span><a href="{{ route('cmdb.objects.download-file', $file->id) }}" class="btn btn-default btn-xs" aria-label="Download {{ $file->original_name }}"><i class="fas fa-download" aria-hidden="true"></i></a></div>
                    @empty <div class="cmdb-empty">No files have been attached.</div> @endforelse
                </div>
            </div>

            <div class="box cmdb-section">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-history text-primary" aria-hidden="true"></i> Activity history</h3><span class="label label-default pull-right">{{ $object->action_logs_count }}</span></div>
                <div class="box-body">
                    @forelse($activityLogs as $log)
                        @php($logUser = $log->adminuser)
                        <div class="cmdb-related-item" style="align-items:flex-start"><span><strong>{{ str($log->action_type)->replace('_', ' ')->headline() }}</strong>@if(filled($log->note))<br><span>{{ $log->note }}</span>@endif<br><small class="text-muted">{{ $logUser?->username ?: trim(($logUser?->first_name ?? '').' '.($logUser?->last_name ?? '')) ?: 'System' }} · {{ $log->created_at?->format('M j, Y · H:i') }}</small></span></div>
                    @empty <div class="cmdb-empty">No activity has been recorded yet.</div> @endforelse
                    @if($activityLogs->hasPages())<div class="text-center">{{ $activityLogs->links() }}</div>@endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
