@extends('layouts/default')
@section('title', trans('cmdb.impact'))
@section('content')
<x-cmdb.workspace :title="trans('cmdb.impact').' · '.$origin->name" icon="bolt" :subtitle="trans('cmdb.simulation')">
    <x-slot:actions>
        <a class="btn btn-default" href="{{ route('cmdb.objects.show', $origin) }}">{{ trans('cmdb.open') }}</a>
        <a class="btn btn-primary" href="{{ route('cmdb.dashboard') }}">{{ trans('cmdb.dashboard') }}</a>
    </x-slot:actions>
    <div class="cm-tiles">
        @foreach(['affected' => [$affected->count(), '#2279ac'], 'direct' => [$affected->where('depth',1)->count(), '#cd4c34'], 'indirect'=>[$affected->where('depth','>',1)->count(), '#ae700c'], 'affected_services'=>[$affected->where('service',true)->count(), '#8056b6']] as $label => [$value,$color])
            <div class="cm-tile" style="--accent:{{ $color }}">{{ trans('cmdb.'.$label) }}<strong>{{ $value }}</strong></div>
        @endforeach
    </div>
    @if($affected->isEmpty())
        <div class="cm-panel">{{ trans('cmdb.no_impact') }}</div>
    @else
        <p>{{ trans('cmdb.impact_key') }}</p>
        <x-cmdb.map :graph="$graph" :mini="true" />
        <section class="cm-panel" style="margin-top:15px">
            <h3>{{ trans('cmdb.affected') }}</h3>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr>
                        @foreach(['general.cmdb_report_item_name','cmdb.distance','cmdb.operational_status','general.cmdb_location','general.cmdb_department','cmdb.owner'] as $label)
                            <th>{{ trans($label) }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach($affected as $node)
                            <tr>
                                <td><a href="{{ $node['url'] }}"><strong>{{ $node['name'] }}</strong></a><br>{{ $node['type'] }}
                                    @if($node['service'])<span class="label label-info">{{ trans('cmdb.service') }}</span>@endif
                                    @if($node['critical'])<span class="label label-danger">{{ trans('cmdb.critical') }}</span>@endif
                                    @foreach($affectedAssets->get($node['id'], []) as $asset)
                                        <div><i class="fas fa-laptop"></i> <a href="{{ route('hardware.show', $asset) }}" title="{{ $asset->name }}">{{ $asset->asset_tag }}</a></div>
                                    @endforeach
                                </td>
                                <td>{{ $node['depth'] }} · {{ trans($node['depth'] === 1 ? 'cmdb.direct' : 'cmdb.indirect') }}</td>
                                <td><i class="fas fa-circle" style="color:{{ $node['color'] }}"></i> {{ $node['status'] }}</td>
                                <td>{{ collect([$node['location'],$node['sublocation']])->filter()->implode(' / ') ?: '—' }}</td>
                                <td>{{ collect([$node['department'],$node['subdepartment']])->filter()->implode(' / ') ?: '—' }}</td>
                                <td>{{ $node['owner'] ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-cmdb.workspace>
@endsection
