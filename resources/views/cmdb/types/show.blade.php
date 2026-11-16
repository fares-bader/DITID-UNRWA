@extends('layouts/default')
@section('title', $type->name)

@section('content')
<style>
    .cmdb-type-detail .type-hero { display:flex;align-items:center;gap:18px;padding:22px;background:linear-gradient(115deg,#f3f9fc,#fff);border-radius:9px;box-shadow:0 2px 8px rgba(24,42,60,.08);margin-bottom:18px; }
    .cmdb-type-detail .type-icon { width:58px;height:58px;display:grid;place-items:center;border-radius:14px;background:#e5f3f8;color:#16729a;font-size:24px;flex:0 0 58px; }
    .cmdb-type-detail .type-section { border:0;border-radius:9px;box-shadow:0 1px 5px rgba(24,42,60,.07);margin-bottom:18px; }
    .cmdb-type-detail .type-section > .box-header { padding:15px 18px; }
    .cmdb-type-detail .type-section > .box-body { padding:18px; }
    @media(max-width:767px){.cmdb-type-detail .type-hero{align-items:flex-start;flex-wrap:wrap}.cmdb-type-detail .type-hero-actions{width:100%}}
</style>
<div class="cmdb-type-detail">
    <div class="type-hero">
        <div class="type-icon"><i class="{{ $type->icon ?: 'fas fa-server' }}" aria-hidden="true"></i></div>
        <div style="flex:1;min-width:180px"><div class="text-muted">CMDB configuration type · #{{ $type->id }}</div><h2 style="margin:5px 0;font-weight:700">{{ $type->name }}</h2><div class="text-muted">{{ $type->description ?: 'No description has been added.' }}</div></div>
        <div class="type-hero-actions">
            @can('cmdb.edit')<a href="{{ route('cmdb.types.edit', $type->id) }}" class="btn btn-info"><i class="fas fa-pen" aria-hidden="true"></i> Edit type</a>@endcan
            <a href="{{ route('cmdb.types.index') }}" class="btn btn-default"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to types</a>
        </div>
    </div>
    <div class="row">
        <div class="col-md-5">
            <div class="box type-section"><div class="box-header with-border"><h3 class="box-title"><i class="fas fa-sitemap text-primary" aria-hidden="true"></i> Default assignment</h3></div><div class="box-body">
                <dl class="dl-horizontal"><dt>Location</dt><dd>{{ $type->defaultLocation?->name ?: '—' }}</dd><dt>Sub-location</dt><dd>{{ $type->defaultSublocation?->name ?: '—' }}</dd><dt>Department</dt><dd>{{ $type->defaultDepartment?->name ?: '—' }}</dd><dt>Sub-department</dt><dd>{{ $type->defaultSubdepartment?->name ?: '—' }}</dd></dl>
                <p class="text-muted"><i class="fas fa-info-circle" aria-hidden="true"></i> These defaults prefill new configuration items of this type and can be changed on each item.</p>
            </div></div>
            <div class="box type-section"><div class="box-header with-border"><h3 class="box-title"><i class="fas fa-chart-bar text-primary" aria-hidden="true"></i> Usage</h3></div><div class="box-body"><div class="text-muted">Configuration items using this type</div><div style="font-size:30px;font-weight:700;color:#16729a">{{ $type->objects_count }}</div><div class="text-muted">Defined fields: {{ count($type->schema_definition ?? []) }}</div></div></div>
        </div>
        <div class="col-md-7">
            <div class="box type-section"><div class="box-header with-border"><h3 class="box-title"><i class="fas fa-list-alt text-primary" aria-hidden="true"></i> Field schema</h3><span class="label label-default pull-right">{{ count($type->schema_definition ?? []) }}</span></div><div class="box-body">
                @if(count($type->schema_definition ?? []))
                    <div class="table-responsive"><table class="table table-bordered table-striped" style="margin:0"><thead><tr><th>Field</th><th>Input type</th></tr></thead><tbody>@foreach($type->schema_definition as $field)<tr><th scope="row">{{ $field['name'] ?? 'Unnamed field' }}</th><td><span class="label label-info">{{ $field['type'] ?? 'text' }}</span></td></tr>@endforeach</tbody></table></div>
                @else <div class="text-center text-muted" style="padding:24px"><i class="fas fa-inbox fa-2x" aria-hidden="true"></i><p>No fields are defined for this type.</p></div>@endif
            </div></div>
            <div class="box type-section"><div class="box-header with-border"><h3 class="box-title"><i class="fas fa-server text-primary" aria-hidden="true"></i> Configuration items</h3><span class="label label-default pull-right">{{ $type->objects_count }}</span></div><div class="box-body">
                @forelse($typeObjects as $object)
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #edf0f3"><span><i class="{{ $type->icon ?: 'fas fa-server' }} text-primary" aria-hidden="true"></i> <a href="{{ route('cmdb.objects.show', $object->id) }}">{{ $object->name }}</a></span><small class="text-muted">#{{ $object->id }} · {{ $object->created_at?->format('M j, Y') }}</small></div>
                @empty <div class="text-center text-muted" style="padding:18px">No items use this type yet.</div>@endforelse
                @if($typeObjects->hasPages())<div class="text-center">{{ $typeObjects->links() }}</div>@endif
            </div></div>
        </div>
    </div>
</div>
@endsection
