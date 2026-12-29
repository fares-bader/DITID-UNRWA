@extends('layouts/default')
@section('title', trans('cmdb.dashboard'))
@section('content')
<x-cmdb.workspace :title="trans('cmdb.dashboard')" icon="chart-pie" :subtitle="trans('cmdb.scope_note')">
    <x-slot:actions>
        <a class="btn btn-default" href="{{ route('cmdb.incidents', ['state'=>'active']) }}"><i class="fas fa-triangle-exclamation"></i> {{ trans('cmdb.incidents') }}</a>
        @can('cmdb.map.view')<a class="btn btn-default" href="{{ route('cmdb.map') }}"><i class="fas fa-project-diagram"></i> {{ trans('cmdb.map') }}</a>@endcan
        <a class="btn btn-primary" href="{{ route('cmdb.objects.index') }}">{{ trans('general.cmdb_items') }}</a>
    </x-slot:actions>
    @if(app(\App\Policies\CmdbPolicy::class)->locationIds(auth()->user()) === [])
        <p class="alert alert-info">{{ trans('cmdb.no_locations') }}</p>
    @endif
    <div class="cm-tiles">
        @foreach(['total'=>['server','#2279ac'], 'down'=>['circle-xmark','#cc4941'], 'maintenance'=>['wrench','#ad7214'], 'critical_services'=>['cloud','#8056b6'], 'isolated'=>['unlink','#537287'], 'unowned'=>['user-slash','#547580']] as $key => [$icon, $color])
            <a class="cm-tile" style="--accent:{{ $color }}" href="{{ route('cmdb.objects.index', $key === 'total' ? [] : ['filter'=>$key]) }}">
                <i class="fas fa-{{ $icon }}"></i>{{ trans('cmdb.'.$key) }}<strong>{{ number_format($counts[$key]) }}</strong>
            </a>
        @endforeach
    </div>
    <div class="cm-panel" style="margin-bottom:16px">
        <h3><i class="fas fa-heart-pulse"></i>{{ trans('cmdb.health') }} · {{ $counts['total'] ? round(100 * $counts['operational'] / $counts['total'], 1).'%' : '—' }}</h3>
        <p class="text-muted">{{ trans('cmdb.health_note') }}</p>
        <div class="cm-meter" style="height:12px">
            @foreach(\App\Models\CmdbObject::STATUS_COLORS + ['unknown'=>'#94a3b8'] as $state => $color)
                <span style="width:{{ 100 * $counts[$state] / max(1, $counts['total']) }}%;background:{{ $color }}"></span>
            @endforeach
        </div>
        <div class="cm-actions">
            @foreach(\App\Models\CmdbObject::STATUS_COLORS + ['unknown'=>'#94a3b8'] as $state => $color)
                <a href="{{ route('cmdb.objects.index', ['filter'=>$state]) }}"><i class="fas fa-circle" style="color:{{ $color }};font-size:10px"></i> {{ trans('cmdb.'.$state) }} <b>{{ $counts[$state] }}</b></a>
            @endforeach
        </div>
    </div>
    <div class="cm-grid">
        @foreach($groups as $group => $rows)
            <section class="cm-panel"><h3><i class="fas fa-{{ $group === 'site' ? 'location-dot' : 'layer-group' }}"></i>{{ trans('cmdb.'.$group) }}</h3>
                <div class="cm-scroll">
                    @forelse($rows as $row)
                        <a class="cm-row" href="{{ route('cmdb.objects.index', [$group=>$row['id']]) }}">
                            <span style="flex:1">{{ $row['name'] ?: trans('cmdb.unknown') }}<span class="cm-meter"><span style="width:{{ 100*$row['total']/max(1,$counts['total']) }}%"></span></span></span>
                            <b>{{ $row['total'] }}</b>
                        </a>
                    @empty <p class="cm-empty">{{ trans('cmdb.no_items') }}</p> @endforelse
                </div>
            </section>
        @endforeach
        <section class="cm-panel"><h3><i class="fas fa-triangle-exclamation"></i>{{ trans('cmdb.issues') }}</h3>
            @forelse($issues as $item)
                <div class="cm-row">
                    <div><a href="{{ route('cmdb.objects.show', $item) }}">{{ $item->name }}</a><br><small>{{ $item->responsible?->display_name ?: trans('cmdb.unowned') }} · <bdi>{{ $item->updated_at?->format('Y-m-d H:i') }}</bdi></small></div>
                    <x-cmdb.state :item="$item" />
                    @can('cmdb.map.view')<a class="btn btn-default btn-sm" href="{{ route('cmdb.objects.impact', $item) }}">{{ trans('cmdb.impact') }}</a>@endcan
                </div>
            @empty <p class="cm-empty">{{ trans('cmdb.no_items') }}</p> @endforelse
        </section>
        <section class="cm-panel"><h3><i class="fas fa-clock-rotate-left"></i>{{ trans('cmdb.changes') }}</h3>
            @forelse($changes as $entry)
                <div class="cm-row"><div><a href="{{ route('cmdb.objects.show', $entry->item_id) }}#history">{{ $entry->item?->name }}</a><br>
                    <small>{{ trans('cmdb.'.(in_array($entry->action_type,['create','update','uploaded','deleted','restore']) ? $entry->action_type : 'activity')) }} · {{ $entry->adminuser?->display_name ?: trans('general.cmdb_system') }}</small></div>
                    <small dir="ltr">{{ $entry->created_at?->format('Y-m-d H:i') }}</small>
                </div>
            @empty <p class="cm-empty">{{ trans('general.cmdb_no_activity') }}</p> @endforelse
        </section>
    </div>
</x-cmdb.workspace>
@endsection
