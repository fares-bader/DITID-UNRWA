@extends('layouts/default')
@section('title', trans('cmdb.performance'))
@section('content')
@php
    $metrics = ['availability'=>'#198367','service_availability'=>'#078ca5','incidents'=>'#b85e39','downtime_hours'=>'#bd4747','mttr'=>'#7356a4'];
    $value = static function (array $data, string $metric): string {
        $number = $data[$metric === 'incidents' ? 'count' : $metric] ?? null;
        return !$data['duration'] || $number === null ? '—' : (string) $number;
    };
@endphp
<x-cmdb.workspace :title="trans('cmdb.performance')" icon="chart-line" :subtitle="trans('cmdb.metrics_help')">
    <x-slot:actions>
        <a class="btn btn-default" href="{{ route('cmdb.reports') }}"><i class="fas fa-table-list"></i> {{ trans('general.cmdb_report_title') }}</a>
        @if(auth()->user()->can('reports.export') && auth()->user()->can('cmdb.export'))
            @foreach(['pdf'=>'pdf','xlsx'=>'excel'] as $format=>$icon)
                <a class="btn btn-{{ $format === 'pdf' ? 'default' : 'success' }}" href="{{ route('cmdb.performance.export', ['format'=>$format]+$filters) }}"><i class="fas fa-file-{{ $icon }}"></i> {{ strtoupper($icon) }}</a>
            @endforeach
        @endif
    </x-slot:actions>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form class="cm-panel cm-actions" style="align-items:end;margin-bottom:16px" action="{{ route('cmdb.performance') }}">
        @foreach(['from','to'] as $key)
            <div><label for="{{ $key }}">{{ trans('cmdb.'.$key) }}</label>
                <input type="date" required class="form-control" name="{{ $key }}" id="{{ $key }}" value="{{ $filters[$key] }}" max="{{ today()->toDateString() }}"></div>
        @endforeach
        @foreach(['site'=>[$locations,'general.cmdb_report_all_locations'],'type_id'=>[$types,'general.cmdb_report_all_types']] as $key=>[$choices,$title])
            <div style="flex:1 1 155px;min-width:0"><label for="{{ $key }}">{{ trans($key === 'site' ? 'general.cmdb_location' : 'cmdb.type') }}</label>
                <select class="form-control" style="width:100%" name="{{ $key }}" id="{{ $key }}"><option value="">{{ trans($title) }}</option>
                    @foreach($choices as $entry)<option value="{{ $entry->id }}" @selected(($filters[$key] ?? null) == $entry->id)>{{ $entry->name }}</option>@endforeach
                </select>
            </div>
        @endforeach
        <div><label for="scope">{{ trans('cmdb.scope') }}</label>
            <select class="form-control" name="scope" id="scope">
                <option value="">{{ trans('cmdb.total') }}</option>
                @foreach(['services','devices'] as $option)<option value="{{ $option }}" @selected(($filters['scope'] ?? '') === $option)>{{ trans($option === 'services' ? 'cmdb.report_services' : 'cmdb.devices') }}</option>@endforeach
            </select>
        </div>
        <x-button.icon icon="filter" :label="trans('cmdb.filter')" type="submit" class="btn-primary" />
        <x-button.icon icon="reset" :label="trans('cmdb.clear')" :href="route('cmdb.performance')" class="btn-default" />
    </form>
    <p>{{ trans('cmdb.total') }} <b>{{ $rows->count() }}</b> · {{ trans('cmdb.previous') }} <bdi>{{ $prior->format('Y-m-d H:i') }} — {{ $start->subSecond()->format('Y-m-d H:i') }}</bdi></p>
    <div class="cm-tiles">
        @foreach($metrics as $metric=>$color)
            <div class="cm-tile" style="--accent:{{ $color }}">{{ trans('cmdb.'.$metric) }}
                <strong style="color:var(--accent)">{{ $value($current,$metric) }}</strong>
                <small class="text-muted">{{ trans('cmdb.previous') }} · {{ $value($previous,$metric) }}</small>
            </div>
        @endforeach
    </div>
    <div class="cm-grid">
        @foreach(['services'=>true,'devices'=>false] as $group=>$service)
            <section class="cm-panel">
                <h3>{{ trans('cmdb.top_'.$group) }}</h3>
                @forelse($rows->where('service',$service)->where('current.count','>',0)->take(5) as $item)
                    <a class="cm-row" href="{{ route('cmdb.objects.incidents', $item['id']) }}">
                        <span style="flex:1">{{ $item['name'] }} · {{ $item['site'] }}<span class="cm-meter"><span style="background:#c16a43;width:{{ 100*$item['current']['count']/max(1,$rows->first()['current']['count']) }}%"></span></span></span>
                        <b>{{ $item['current']['count'] }}</b>
                    </a>
                @empty <p class="cm-empty">{{ trans('cmdb.no_incidents') }}</p> @endforelse
            </section>
        @endforeach
    </div>
    @foreach(['site'=>$sites,'items'=>$rows] as $key=>$records)
        <section class="cm-panel" style="margin-bottom:16px">
            <h3>{{ trans('cmdb.'.$key) }} · {{ $records->count() }}</h3>
            <div class="table-responsive" style="max-height:460px;overflow:auto">
                <table class="table table-hover">
                    <thead><tr><th>{{ trans('cmdb.'.$key) }}</th>
                        @foreach($metrics as $metric=>$color)@continue($metric === 'service_availability')<th>{{ trans('cmdb.'.$metric) }}</th>@endforeach
                    </tr></thead>
                    <tbody>
                        @forelse($records as $entry)
                            <tr><td>@if(isset($entry['id']))<a href="{{ route('cmdb.objects.incidents', $entry['id']) }}">{{ $entry['name'] }}</a> · {{ $entry['type'] }}<br>@endif
                                {{ $entry['site'] }}</td>
                                @foreach($metrics as $metric=>$color)
                                    @continue($metric === 'service_availability')
                                    <td><b>{{ $value($entry['current'],$metric) }}</b><br><small class="text-muted">{{ trans('cmdb.previous') }} · {{ $value($entry['previous'],$metric) }}</small></td>
                                @endforeach
                            </tr>
                        @empty <tr><td colspan="5">{{ trans('general.cmdb_report_no_results') }}</td></tr> @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</x-cmdb.workspace>
@endsection
