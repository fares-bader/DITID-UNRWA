@extends('layouts/default')
@section('title', $object->name)

@section('content')
@php
    $tabs = [
        'overview' => ['circle-info','general.overview', null],
        'relations' => ['project-diagram','general.cmdb_relations', $object->relatedObjects->count()+$object->incomingRelations->count()],
        'local-map' => ['map','cmdb.mini', null],
        'physical' => ['desktop','general.cmdb_report_linked_assets', $object->assets->count()],
        'documents' => ['paperclip','general.files', $object->files->count()],
        'history' => ['history','general.history', $object->action_logs_count],
        'services' => ['cloud','cmdb.services', $services->count()],
    ];
    if (auth()->user()->can('index', \App\Models\Maintenance::class)) {
        $tabs['repairs'] = ['wrench','general.maintenances', $maintenances->count()];
    }
    if ($graph === null) {
        unset($tabs['local-map']);
    }
    $attributeValues = $object->attributes ?? [];
    $fieldDefinitions = collect($object->type?->schema_definition ?? []);
    $formatValue = static function (mixed $value): string {
        if (is_bool($value)) {
            return trans($value ? 'cmdb.boolean_true' : 'cmdb.boolean_false');
        }
        if (is_array($value) || is_object($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return filled($value) ? (string) $value : '—';
    };
    $locationPath = collect([$object->location?->name, $object->sublocation?->name])->filter()->implode(' / ');
    $departmentPath = collect([$object->department?->name, $object->subdepartment?->name])->filter()->implode(' / ');

@endphp

<style>
    .cmdb-detail .cmdb-hero { border: 0; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(24,42,60,.08); }
    .cmdb-detail .cmdb-hero-main { display:flex; align-items:center; flex-wrap:wrap; gap:18px; padding:24px; background:linear-gradient(115deg,#f4f9fc,#fff); }
    .cmdb-detail .cmdb-hero-title { flex:1 1 min(200px,calc(100% - 76px)); min-width:0; }
    .cmdb-detail .cmdb-hero-title .label { white-space:normal; overflow-wrap:anywhere; }
    .cmdb-detail .cmdb-type-icon { width:58px; height:58px; flex:0 0 58px; display:grid; place-items:center; border-radius:14px; color:#16729a; background:#e5f3f8; font-size:24px; }
    .cmdb-detail .cmdb-kicker { color:#718096; font-size:12px; text-transform:uppercase; letter-spacing:.06em; }
    .cmdb-detail .cmdb-section { border:0; border-radius:9px; box-shadow:0 1px 5px rgba(24,42,60,.07); margin-bottom:18px; }
    .cmdb-detail .cmdb-section > .box-header { padding:15px 18px; }
    .cmdb-detail .cmdb-section > .box-body { padding:18px; }
    .cmdb-detail .cmdb-fact { margin-bottom:0; }
    .cmdb-detail .cmdb-fact dt { color:#748091; font-weight:500; font-size:12px; margin-bottom:5px; }
    .cmdb-detail .cmdb-fact dd { color:#263746; font-weight:600; margin:0; overflow-wrap:anywhere; }
    .cmdb-detail .cmdb-empty { padding:22px; text-align:center; color:#788596; background:#f7f9fb; border-radius:7px; }
    .cmdb-detail .cmdb-related-item { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:11px 0; border-bottom:1px solid #edf0f3; }
    .cmdb-detail .cmdb-related-item:last-child { border-bottom:0; }
    .cmdb-detail .cmdb-mono { font-family:monospace; direction:ltr; unicode-bidi:isolate; }
    @media (max-width:767px) { .cmdb-detail .cmdb-hero-main { align-items:flex-start; padding:18px; } .cmdb-detail .cmdb-hero-actions { margin-top:16px; } }
.cmdb-detail .cmdb-hero-actions,.ci-nav {display:flex;align-items:center;flex-wrap:wrap;gap:7px}
.ci-nav {padding:10px 16px;border-top:1px solid var(--ui-border-color,#e2e8ef);margin:0;list-style:none}
.ci-nav a {display:flex;align-items:center;justify-content:center;gap:5px;min-width:46px;height:42px;font-size:17px;border-radius:9px;color:inherit;padding:0 11px}
.ci-nav .active a,.ci-nav a:hover {background:#2982b719;color:#2884bc;box-shadow:inset 0 -3px #2678ac}
.ci-nav small {font-size:12px;font-weight:bold}
.cmdb-detail h2{overflow-wrap:anywhere}
.cmdb-detail .tab-pane {padding:0}
.cmdb-detail .cmdb-section {overflow-wrap:anywhere}
.ci-summary {display:flex;flex-wrap:wrap;padding:14px 24px;gap:14px;border-top:1px solid var(--ui-border-color,#e2e8ef)}
.ci-summary>div{flex:1 1 150px;overflow-wrap:anywhere}
.ci-summary small{display:block;margin-bottom:4px;opacity:.8}
</style>

@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="cmdb-detail">
    <div class="box cmdb-hero">
        <div class="cmdb-hero-main">
            <div class="cmdb-type-icon"><i class="{{ $object->type?->icon ?: 'fas fa-server' }}" aria-hidden="true"></i></div>
            <div class="cmdb-hero-title">
                <div class="cmdb-kicker">{{ trans('general.cmdb_report_item_name') }} <span class="cmdb-mono">#{{ $object->id }}</span></div>
                <h2 style="margin:5px 0 8px;font-weight:700;">{{ $object->name }}</h2>
                <a href="{{ route('cmdb.types.show', $object->type_id) }}" class="label label-info"><i class="{{ $object->type?->icon ?: 'fas fa-server' }}" aria-hidden="true"></i> {{ $object->type?->name ?: trans('general.cmdb_uncategorized') }}</a>
            </div>
            <div class="cmdb-hero-actions">
                <a href="{{ route('cmdb.objects.incidents', $object) }}" class="btn btn-default"><i class="fas fa-triangle-exclamation"></i> {{ trans('cmdb.incidents') }}</a>
                <a href="{{ route('cmdb.objects.versions', $object) }}" class="btn btn-default"><i class="fas fa-code-compare"></i> {{ trans('cmdb.versions') }}</a>
                @isset($graph)<a href="{{ route('cmdb.objects.impact', $object) }}" class="btn btn-default"><i class="fas fa-bolt"></i> {{ trans('cmdb.impact') }}</a>
                <a href="{{ route('cmdb.map', ['focus'=>$object->id]) }}" class="btn btn-default"><i class="fas fa-project-diagram"></i> {{ trans('cmdb.show_map') }}</a>@endisset
                @can('cmdb.manage_service', $object)
                @can('cmdb.edit')
                    <x-button.icon icon="edit" :label="trans('cmdb.edit')" :href="route('cmdb.objects.edit', $object)" class="btn-primary" />
                @endcan
                @can('cmdb.delete')
                    <form method="post" action="{{ route('cmdb.objects.archive',$object) }}" data-confirm="{{ trans('cmdb.confirm_archive') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-default workspace-icon" data-tooltip="true" title="{{ trans('cmdb.archive') }}" aria-label="{{ trans('cmdb.archive') }}"><i class="fas fa-box-archive text-danger" aria-hidden="true"></i></button>
                    </form>
                @endcan
                @endcan
                <x-button.icon icon="back" :label="trans('general.cmdb_back')" :href="route('cmdb.objects.index')" class="btn-default" />
            </div>
        </div>
        <div class="ci-summary">
            <div><small>{{ trans('cmdb.operational_status') }}</small><x-cmdb.state :item="$object" /></div>
            <div><small>{{ trans('cmdb.criticality') }}</small><strong @class(['text-danger'=> $object->criticality==='critical'])>{{ trans('cmdb.'.($object->criticality ?: 'unknown')) }}</strong></div>
            <div><small>{{ trans('cmdb.owner') }}</small><strong>{{ $object->responsible?->display_name ?: '—' }}</strong></div>
            <div><small>{{ trans('general.cmdb_location') }}</small><strong>{{ $locationPath ?: '—' }}</strong></div>
            <div><small>{{ trans('general.cmdb_department') }}</small><strong>{{ $departmentPath ?: '—' }}</strong></div>
        </div>
        @if(auth()->user()->can('cmdb.status') && auth()->user()->can('cmdb.manage_service', $object))
            <form class="form-inline" style="padding:0 24px 14px" method="post" action="{{ route('cmdb.objects.status', $object) }}">
                @csrf @method('PATCH')
                <select name="operational_status" class="form-control input-sm" aria-label="{{ trans('cmdb.operational_status') }}">
                    <option value="">{{ trans('cmdb.unknown') }}</option>
                    @foreach(array_keys(\App\Models\CmdbObject::STATUS_COLORS) as $status)
                        <option value="{{ $status }}" @selected($object->operational_status === $status)>{{ trans('cmdb.'.$status) }}</option>
                    @endforeach
                </select>
                <button class="btn btn-default btn-sm">{{ trans('cmdb.status_change') }}</button>
            </form>
        @endif
        <ul class="ci-nav" role="tablist">
            @foreach($tabs as $key => [$icon,$label,$count])
                <li @class(['active'=>$loop->first])><a href="#{{ $key }}" role="tab" data-toggle="tab" title="{{ trans($label) }}" aria-label="{{ trans($label) }}" aria-controls="{{ $key }}"><i class="fas fa-{{ $icon }}"></i>@if($count)<small>{{ $count }}</small>@endif</a></li>
            @endforeach
        </ul>
    </div>
    <div class="tab-content">
        <div id="overview" class="tab-pane active" role="tabpanel">
            <div class="box cmdb-section">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-info-circle text-primary" aria-hidden="true"></i> {{ trans('general.overview') }}</h3></div>
                <div class="box-body"><div class="row">
                    <div class="col-sm-4"><dl class="cmdb-fact"><dt>{{ trans('general.cmdb_report_created_by') }}</dt><dd>{{ $object->creator?->username ?: trim(($object->creator?->first_name ?? '').' '.($object->creator?->last_name ?? '')) ?: '—' }}</dd></dl></div>
                    <div class="col-sm-4"><dl class="cmdb-fact"><dt>{{ trans('general.cmdb_report_created_at') }}</dt><dd>{{ $object->created_at?->format('M j, Y · H:i') ?: '—' }}</dd></dl></div>
                    <div class="col-sm-4"><dl class="cmdb-fact"><dt>{{ trans('general.cmdb_updated') }}</dt><dd>{{ $object->updated_at?->format('M j, Y · H:i') ?: '—' }}</dd></dl></div>
                </div>
                @if(filled($object->notes))
                    <hr><h4>{{ trans('general.notes') }}</h4><div style="white-space:pre-wrap;overflow-wrap:anywhere;">{{ $object->notes }}</div>
                @endif
                </div></div>
            <div class="box cmdb-section">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-list-alt text-primary" aria-hidden="true"></i> {{ trans('general.cmdb_data') }}</h3><span class="label label-default pull-right">{{ count($attributeValues) }}</span></div>
                <div class="box-body">
                    @if(count($attributeValues))
                        <div class="table-responsive"><table class="table table-bordered table-striped" style="margin:0"><thead><tr><th style="width:35%">{{ trans('general.cmdb_property') }}</th><th>{{ trans('general.cmdb_value') }}</th></tr></thead><tbody>
                        @foreach($attributeValues as $key => $value)
                            @php($field = $fieldDefinitions->firstWhere('name', $key))
                            <tr><th scope="row">{{ $field['name'] ?? str($key)->replace('_', ' ')->headline() }} @if(!empty($field['type']))<small class="text-muted">· {{ $field['type'] }}</small>@endif</th><td style="overflow-wrap:anywhere;">{{ $formatValue($value) }}</td></tr>
                        @endforeach
                        </tbody></table></div>
                    @else
                        <div class="cmdb-empty"><i class="fas fa-inbox fa-2x" aria-hidden="true"></i><p style="margin:8px 0 0">{{ trans('general.cmdb_no_values') }}</p></div>
                    @endif
                </div></div>
        </div>
        <div id="relations" class="tab-pane box cmdb-section" role="tabpanel">
            <div class="box-header with-border"><h3 class="box-title">{{ trans('general.cmdb_relations') }}</h3></div>
            <div class="box-body"><x-cmdb.relations :item="$object" :types="$relationshipTypes" /></div>
        </div>
        @isset($graph)<div id="local-map" class="tab-pane" role="tabpanel"><x-cmdb.map :graph="$graph" :mini="true" /></div>@endisset
        <div id="physical" class="tab-pane box cmdb-section" role="tabpanel">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-laptop text-primary" aria-hidden="true"></i> {{ trans('general.cmdb_report_linked_assets') }}</h3><span class="label label-default pull-right">{{ $object->assets->count() }}</span></div>
                <div class="box-body">
                    @forelse($object->assets as $asset)
                        <x-cmdb.asset :asset="$asset" />
                    @empty <div class="cmdb-empty">{{ trans('general.cmdb_no_assets') }}</div> @endforelse
                </div></div>
        <div id="documents" class="tab-pane box cmdb-section" role="tabpanel">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-paperclip text-primary" aria-hidden="true"></i> {{ trans('general.files') }}</h3><span class="label label-default pull-right">{{ $object->files->count() }}</span></div>
                <div class="box-body">
                    @forelse($object->files as $file)
                        <div class="cmdb-related-item"><span><i class="fas fa-file-alt text-muted" aria-hidden="true"></i> <a href="{{ route('cmdb.objects.download-file', $file->id) }}">{{ $file->original_name }}</a>@if(filled($file->notes))<br><small class="text-muted">{{ $file->notes }}</small>@endif<br><small class="text-muted">{{ $file->created_at?->format('M j, Y') }} · {{ $file->uploader?->username ?: trans('general.request_not_known') }}</small></span><a href="{{ route('cmdb.objects.download-file', $file->id) }}" class="btn btn-default btn-xs" aria-label="{{ trans('general.cmdb_download') }} {{ $file->original_name }}"><i class="fas fa-download" aria-hidden="true"></i></a></div>
                    @empty <div class="cmdb-empty">{{ trans('general.cmdb_no_files') }}</div> @endforelse
                </div></div>
        <div id="history" class="tab-pane box cmdb-section" role="tabpanel">
                <div class="box-header with-border"><h3 class="box-title"><i class="fas fa-history text-primary" aria-hidden="true"></i> {{ trans('general.history') }}</h3><span class="label label-default pull-right">{{ $object->action_logs_count }}</span></div>
                <div class="box-body">
                    @forelse($activityLogs as $log)
                        @php($logUser = $log->adminuser)
                        <div class="cmdb-related-item" style="align-items:flex-start"><span><strong>{{ str($log->action_type)->replace('_', ' ')->headline() }}</strong>@if(filled($log->note))<br><span>{{ $log->note }}</span>@endif<br><small class="text-muted">{{ $logUser?->username ?: trim(($logUser?->first_name ?? '').' '.($logUser?->last_name ?? '')) ?: trans('general.cmdb_system') }} · {{ $log->created_at?->format('M j, Y · H:i') }}</small></span></div>
                    @empty <div class="cmdb-empty">{{ trans('general.cmdb_no_activity') }}</div> @endforelse
                    @if($activityLogs->hasPages())<div class="text-center">{{ $activityLogs->fragment('history')->links() }}</div>@endif
                </div></div>
        <div id="services" class="tab-pane box cmdb-section" role="tabpanel">
            <div class="box-header with-border"><h3 class="box-title">{{ trans('cmdb.services') }}</h3></div>
            <div class="box-body">
                @forelse($services as $service)
                    <div class="cmdb-related-item"><a href="{{ route('cmdb.objects.show',$service) }}">{{ $service->name }}</a><x-cmdb.state :item="$service" /></div>
                @empty
                    <div class="cmdb-empty">{{ trans('cmdb.no_services') }}</div>
                @endforelse
            </div>
        </div>
        @isset($tabs['repairs'])
        <div id="repairs" class="tab-pane box cmdb-section" role="tabpanel">
            <div class="box-header with-border"><h3 class="box-title">{{ trans('general.maintenances') }}</h3></div>
            <div class="box-body">
                @forelse($maintenances as $record)
                    <div class="cmdb-related-item"><a href="{{ route('hardware.show',$record->item_id) }}">{{ $object->assets->find($record->item_id)?->asset_tag }}</a><strong>{{ $record->name }}</strong><span>{{ $record->start_date?->format('Y-m-d') }} — {{ $record->completed_at?->format('Y-m-d') ?: trans('cmdb.maintenance') }}</span></div>
                @empty
                    <div class="cmdb-empty">{{ trans('cmdb.no_maintenance') }}</div>
                @endforelse
            </div>
        </div>
        @endisset
    </div>
</div>
@endsection
@section('moar_scripts')
<script nonce="{{ csrf_token() }}">
$(function () {
    const tabs = $('.ci-nav a');
    tabs.tooltip({container:'body'}).on('shown.bs.tab', function () {history.replaceState(null,'',this.hash);});
    tabs.filter(function () {return this.hash === location.hash;}).tab('show');
    $('.cmdb-detail form[data-confirm]').on('submit',function(){return confirm(this.dataset.confirm);});
    $('.cmdb-detail .cmdb-lookup').each(function () {
        $(this).select2({width:'100%',placeholder:this.dataset.placeholder,ajax:{url:this.dataset.url,dataType:'json',delay:250,
            data: params=>({search:params.term||'',page:params.page||1})}});
    });
});
</script>
@endsection
