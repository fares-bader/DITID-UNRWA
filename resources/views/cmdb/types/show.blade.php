@extends('layouts/default')
@section('title', $type->name)

@section('content')
<x-cmdb.workspace :title="$type->name" icon="sitemap" :subtitle="$type->description">
    <x-slot:actions>
        @can('cmdb.types')
            <x-button.icon icon="edit" :label="trans('cmdb.type_edit')" :href="route('cmdb.types.edit', $type)" class="btn-primary" />
        @endcan
        <x-button.icon icon="back" :label="trans('general.back').' · '.trans('general.cmdb_types_nav')" :href="route('cmdb.types.index')" class="btn-default" />
    </x-slot:actions>
    <div class="row">
        <div class="col-md-5">
            <div class="box cm-panel"><div class="box-header with-border"><h3 class="box-title"><i class="fas fa-sitemap text-primary" aria-hidden="true"></i> {{ trans('general.cmdb_default_associations') }}</h3></div><div class="box-body">
                <dl class="dl-horizontal"><dt>{{ trans('general.cmdb_location') }}</dt><dd>{{ $type->defaultLocation?->name ?: '—' }}</dd><dt>{{ trans('general.cmdb_sublocation') }}</dt><dd>{{ $type->defaultSublocation?->name ?: '—' }}</dd><dt>{{ trans('general.cmdb_department') }}</dt><dd>{{ $type->defaultDepartment?->name ?: '—' }}</dd><dt>{{ trans('general.cmdb_subdepartment') }}</dt><dd>{{ $type->defaultSubdepartment?->name ?: '—' }}</dd></dl>
                <p class="text-muted"><i class="fas fa-info-circle" aria-hidden="true"></i> {{ trans('general.cmdb_associations_help') }}</p>
            </div></div>
            <div class="box cm-panel"><div class="box-header with-border"><h3 class="box-title"><i class="fas fa-chart-bar text-primary" aria-hidden="true"></i> {{ trans('cmdb.total') }}</h3></div><div class="box-body"><div class="text-muted">{{ trans('general.cmdb_items') }}</div><div style="font-size:30px;font-weight:700;color:#16729a">{{ $type->objects_count }}</div><div class="text-muted">{{ trans('cmdb.fields') }}: {{ count($type->schema_definition ?? []) }}</div></div></div>
        </div>
        <div class="col-md-7">
            <div class="box cm-panel"><div class="box-header with-border"><h3 class="box-title"><i class="fas fa-list-alt text-primary" aria-hidden="true"></i> {{ trans('cmdb.fields') }}</h3><span class="label label-default pull-right">{{ count($type->schema_definition ?? []) }}</span></div><div class="box-body">
                @if(count($type->schema_definition ?? []))
                    <div class="table-responsive"><table class="table table-bordered table-striped" style="margin:0"><thead><tr><th>{{ trans('cmdb.field_name') }}</th><th>{{ trans('cmdb.field_type') }}</th></tr></thead><tbody>@foreach($type->schema_definition as $field)<tr><th scope="row">{{ $field['name'] ?? '—' }}@if($field['required'] ?? false) <span class="text-danger" aria-hidden="true">*</span><span class="sr-only"> {{ trans('cmdb.field_required') }}</span>@endif</th><td><span class="label label-info">{{ trans('cmdb.'.($field['type'] ?? 'text')) }}</span>@if(($field['type'] ?? '') === 'list') <span>{{ $customLists->get($field['list_id'] ?? null)?->name }}</span>@endif</td></tr>@endforeach</tbody></table></div>
                @else <div class="text-center text-muted" style="padding:24px"><i class="fas fa-inbox fa-2x" aria-hidden="true"></i><p>{{ trans('cmdb.no_fields') }}</p></div>@endif
            </div></div>
            <div class="box cm-panel"><div class="box-header with-border"><h3 class="box-title"><i class="fas fa-server text-primary" aria-hidden="true"></i> {{ trans('general.cmdb_items') }}</h3><span class="label label-default pull-right">{{ $type->objects_count }}</span></div><div class="box-body">
                @forelse($typeObjects as $object)
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #edf0f3"><span><i class="{{ $type->icon ?: 'fas fa-server' }} text-primary" aria-hidden="true"></i> <a href="{{ route('cmdb.objects.show', $object->id) }}">{{ $object->name }}</a></span><small class="text-muted">#{{ $object->id }} · {{ $object->created_at?->format('M j, Y') }}</small></div>
                @empty <div class="text-center text-muted" style="padding:18px">{{ trans('cmdb.no_items') }}</div>@endforelse
                @if($typeObjects->hasPages())<div class="text-center">{{ $typeObjects->links() }}</div>@endif
            </div></div>
        </div>
    </div>
</x-cmdb.workspace>
@endsection
