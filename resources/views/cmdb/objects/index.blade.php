@extends('layouts/default')
@section('title', trans('general.cmdb_items'))

@section('content')
<x-cmdb.workspace :title="trans($archived ? 'cmdb.archive_list' : 'general.cmdb_items').' · '.$objects->total()" icon="server">
    <x-slot:actions>
        <a class="btn btn-default" href="{{ route('cmdb.dashboard') }}">{{ trans('cmdb.dashboard') }}</a>
        @can('cmdb.map.view')<a class="btn btn-default" href="{{ route('cmdb.map') }}"><i class="fas fa-project-diagram"></i> {{ trans('cmdb.map') }}</a>@endcan
        @can('cmdb.delete')<a class="btn btn-default" href="{{ route('cmdb.objects.index', ['archived'=>(int)!$archived]) }}">{{ trans($archived ? 'general.cmdb_back' : 'cmdb.archive_list') }}</a>@endcan
        @can('cmdb.create')
            <x-button.icon icon="create" :label="trans('general.cmdb_new_object')" :href="route('cmdb.objects.create')" class="btn-primary" />
        @endcan
    </x-slot:actions>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if(app(\App\Policies\CmdbPolicy::class)->locationIds(auth()->user()) === [])
        <div class="alert alert-info">{{ trans('cmdb.no_locations') }}</div>
    @endif
    <section class="cm-panel">
        @if(request()->filled('site') || request()->filled('type'))
            <p class="cm-actions">
                @if(request()->filled('site'))
                    <strong>{{ trans('cmdb.site') }} · {{ $objects->first()?->sublocation?->name ?? $objects->first()?->location?->name ?? trans('cmdb.unknown') }}</strong>
                @endif
                @if(request()->filled('type'))
                    <strong>{{ trans('cmdb.type') }} · {{ $objects->first()?->type?->name ?? trans('cmdb.unknown') }}</strong>
                @endif
            </p>
        @endif
        <form method="get" action="{{ route('cmdb.objects.index') }}" class="cm-actions" style="margin-bottom:16px">
            @foreach(['archived', 'site', 'type'] as $parameter)
                @if(request()->filled($parameter))<input type="hidden" name="{{ $parameter }}" value="{{ request()->integer($parameter) }}">@endif
            @endforeach
            <input class="form-control cm-query" name="q" type="search" maxlength="191" value="{{ $search }}" aria-label="{{ trans('general.search') }}" placeholder="{{ trans('general.cmdb_search_help') }}">
            <select name="filter" class="form-control" aria-label="{{ trans('cmdb.filter') }}">
                <option value="">{{ trans('cmdb.total') }}</option>
                @foreach([...array_keys(\App\Models\CmdbObject::STATUS_COLORS), 'unknown', 'critical_services', 'unowned', 'isolated'] as $key)
                    <option value="{{ $key }}" @selected($filter === $key)>{{ trans('cmdb.'.$key) }}</option>
                @endforeach
            </select>
            <x-button.icon icon="search" :label="trans('general.search')" type="submit" class="btn-primary" />
            <x-button.icon icon="reset" :label="trans('cmdb.clear')" :href="route('cmdb.objects.index')" class="btn-default" />
        </form>
        <div class="table-responsive">
            <table class="table table-hover workflow-cards" id="cmdbObjectsTable">
                <thead><tr>
                    @foreach(['general.cmdb_report_item_name','cmdb.operational_status','general.cmdb_location','cmdb.owner','general.cmdb_relations','general.actions'] as $label)
                        <th>{{ trans($label) }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @forelse($objects as $obj)
                        @if($archived)
                            <tr><td colspan="5">#{{ $obj->id }} · {{ $obj->name }} · {{ $obj->type?->name }} · {{ $obj->deleted_at }}</td>
                                <td><form action="{{ route('cmdb.objects.restore', $obj) }}" method="post">@csrf<button class="btn btn-default btn-sm">{{ trans('general.restore') }}</button></form></td></tr>
                            @continue
                        @endif
                        <tr>
                            <td data-label="{{ trans('general.cmdb_report_item_name') }}">
                                <a href="{{ route('cmdb.objects.show',$obj) }}"><strong>{{ $obj->name }}</strong></a>
                                <br><small class="text-muted"><i class="{{ $obj->type?->icon }}"></i> {{ $obj->type?->name }} · #{{ $obj->id }}</small>
                                @if($obj->attributes)
                                    <details><summary class="text-primary" style="cursor:pointer">{{ trans('general.cmdb_properties') }}</summary>
                                        @foreach($obj->attributes as $key => $val)
                                            <div><b>{{ $key }}</b> · {{ is_bool($val) ? trans($val ? 'cmdb.boolean_true' : 'cmdb.boolean_false') : (is_array($val) ? implode(', ', $val) : $val) }}</div>
                                        @endforeach
                                    </details>
                                @endif
                            </td>
                            <td data-label="{{ trans('cmdb.operational_status') }}"><x-cmdb.state :item="$obj" /><br><small @class(['text-danger'=>$obj->criticality === 'critical'])>{{ trans('cmdb.'.($obj->criticality ?: 'unknown')) }}</small></td>
                            <td data-label="{{ trans('general.cmdb_location') }}">{{ collect([$obj->location?->name,$obj->sublocation?->name])->filter()->implode(' / ') ?: '—' }}<br><small class="text-muted">{{ collect([$obj->department?->name,$obj->subdepartment?->name])->filter()->implode(' / ') }}</small></td>
                            <td data-label="{{ trans('cmdb.owner') }}">{{ $obj->responsible?->display_name ?: '—' }}</td>
                            <td data-label="{{ trans('general.cmdb_relations') }}"><div class="cm-actions">
                                @foreach(['manageLinks'=>['desktop','general.assets',$obj->assets->count()], 'manageRelations'=>['project-diagram','general.cmdb_relations',$obj->relatedObjects->count()+$obj->incomingRelations->count()], 'manageFiles'=>['paperclip','general.files',$obj->files->count()]] as $modal=>[$icon,$label,$count])
                                    <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#{{ $modal }}Modal{{ $obj->id }}" title="{{ trans($label) }}" aria-label="{{ trans($label) }} {{ $count }}"><i class="fas fa-{{ $icon }}"></i> {{ $count }}</button>
                                @endforeach
                            </div></td>
                            <td data-label="{{ trans('general.actions') }}"><div class="cm-actions">
                                @can('cmdb.map.view')
                                    <a class="btn btn-default btn-sm workspace-icon" href="{{ route('cmdb.objects.impact', $obj) }}" data-tooltip="true" title="{{ trans('cmdb.impact') }}" aria-label="{{ trans('cmdb.impact') }} #{{ $obj->id }}"><i class="fas fa-bolt" aria-hidden="true"></i></a>
                                @endcan
                                <x-button.icon icon="history" :label="trans('general.history').' #'.$obj->id" :href="route('cmdb.objects.show', $obj).'#history'" class="btn-default btn-sm" />
                                @if(auth()->user()->can('cmdb.edit') && auth()->user()->can('cmdb.manage_service', $obj))
                                    <x-button.icon icon="edit" :label="trans('cmdb.edit').' #'.$obj->id" :href="route('cmdb.objects.edit', $obj)" class="btn-default btn-sm" />
                                @endif
                                @if(auth()->user()->can('cmdb.relationships') && auth()->user()->can('index', \App\Models\Asset::class))
                                    <x-button.icon icon="link" :label="trans('general.cmdb_link_physical').' #'.$obj->id" class="btn-default btn-sm" data-toggle="modal" data-target="#linkModal{{ $obj->id }}" />
                                @endif
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="cm-empty">{{ trans('cmdb.no_items') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $objects->links() }}
    </section>
</x-cmdb.workspace>
<!-- ====== ALL MODALS OUTSIDE THE TABLE TO PREVENT HTML DOM HOISTING BUGS ====== -->
@foreach($objects as $obj)
    @continue($archived)

    <!-- 1. Modal: ربط الأجهزة (Assets) -->
    <div class="modal fade cmdb-modal" id="linkModal{{ $obj->id }}" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-navy" style="color: white;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('general.close') }}" style="color: white;"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><i class="fas fa-link"></i> {{ trans('general.cmdb_link_physical') }} {{ $obj->name }}</h4>
                </div>
                @can('cmdb.relationships')
                <form action="{{ route('cmdb.objects.link') }}" method="POST">
                    @csrf
                    <input type="hidden" name="object_id" value="{{ $obj->id }}">
                    <div class="modal-body">
                        <div class="form-group">
                            <label>{{ trans('general.cmdb_select_assets') }}</label>
                        <select class="form-control cmdb-lookup" name="asset_ids[]" multiple required data-url="{{ route('api.cmdb.selectlist', 'assets') }}" data-placeholder="{{ trans('general.cmdb_select_assets') }}"></select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('general.cancel') }}</button>
                        <button type="submit" class="btn bg-navy"><i class="fas fa-save"></i> {{ trans('general.cmdb_save_links') }}</button>
                    </div>
                </form>
                @endcan
            </div>
        </div>
    </div>

    <!-- 2. Modal: إدارة الأجهزة المربوطة (Assets Linked) -->
    <div class="modal fade cmdb-modal" id="manageLinksModal{{ $obj->id }}" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success" style="color: white;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('general.close') }}" style="color: white;"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><i class="fas fa-desktop"></i> {{ trans('general.cmdb_report_linked_assets') }} {{ $obj->name }}</h4>
                </div>
                <div class="modal-body">
                    @if($obj->assets->count() > 0)
                        <table class="table table-striped">
                            <thead><tr><th>{{ trans('general.asset_tag') }}</th><th>{{ trans('general.cmdb_name_model') }}</th><th class="text-right">{{ trans('general.load_note_action') }}</th></tr></thead>
                            <tbody>
                                @foreach($obj->assets as $linkedAsset)
                                    <tr>
                                        <td style="font-weight:bold;">{{ $linkedAsset->asset_tag }}</td>
                                        <td>{{ $linkedAsset->name ?: $linkedAsset->model?->name }}</td>
                                        <td class="text-right">
                                            @can('cmdb.relationships')
                                            <form action="{{ route('cmdb.objects.unlink') }}" method="POST" data-confirm="{{ trans('general.cmdb_unlink_confirm') }}">
                                                @csrf
                                                <input type="hidden" name="object_id" value="{{ $obj->id }}">
                                                <input type="hidden" name="asset_id" value="{{ $linkedAsset->id }}">
                                                <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-unlink"></i> {{ trans('general.cmdb_unlink') }}</button>
                                            </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="alert alert-warning text-center">{{ trans('general.cmdb_no_assets') }}</div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('general.close') }}</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Modal: الارتباطات (Object-to-Object) -->
    <div class="modal fade cmdb-modal" id="manageRelationsModal{{ $obj->id }}" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-purple" style="color: white;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('general.close') }}" style="color: white;"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><i class="fas fa-project-diagram"></i> {{ trans('general.cmdb_dependencies') }} {{ $obj->name }}</h4>
                </div>
                <div class="modal-body">
                    <x-cmdb.relations :item="$obj" :types="$relationshipTypes" />
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Modal: المرفقات (Attachments) -->
    <div class="modal fade cmdb-modal" id="manageFilesModal{{ $obj->id }}" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-yellow" style="color: white;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('general.close') }}" style="color: white;"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><i class="fas fa-paperclip"></i> {{ trans('general.cmdb_files_label') }} {{ $obj->name }}</h4>
                </div>
                <div class="modal-body">
                    <div class="box box-solid">
                        <div class="box-body">
                            @can('cmdb.edit')
                            <form action="{{ route('cmdb.objects.upload-file') }}" method="POST" enctype="multipart/form-data" class="workflow-filters">
                                @csrf
                                <input type="hidden" name="object_id" value="{{ $obj->id }}">
                                <div class="form-group">
                                    <input type="file" class="form-control" name="file" required style="width: 100%;">
                                </div>
                                <div class="form-group">
                                    <input type="text" class="form-control" name="notes" placeholder="{{ trans('general.notes') }}" style="width: 100%;">
                                </div>
                                <button type="submit" class="btn btn-warning" style="background-color: #f39c12; border-color: #e67e22; color: white;"><i class="fas fa-upload"></i> {{ trans('general.cmdb_upload') }}</button>
                            </form>
                            @endcan
                        </div>
                    </div>
                    <div class="box box-solid" style="margin-bottom: 0;">
                        <div class="box-body">
                            @if($obj->files->count() > 0)
                                <table class="table table-bordered table-striped">
                                    <thead class="bg-gray">
                                        <tr>
                                            <th>{{ trans('general.cmdb_file_name') }}</th>
                                            <th>{{ trans('general.cmdb_extension') }}</th>
                                            <th>{{ trans('general.notes') }}</th>
                                            <th>{{ trans('general.cmdb_uploader') }}</th>
                                            <th>{{ trans('general.date') }}</th>
                                            <th class="text-right">{{ trans('general.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($obj->files as $file)
                                            <tr>
                                                <td style="font-weight:bold;">{{ $file->original_name }}</td>
                                                <td><span class="label label-default">{{ strtoupper($file->extension) }}</span></td>
                                                <td>{{ $file->notes ?: '-' }}</td>
                                                <td>{{ $file->uploader ? $file->uploader->display_name : trans('general.cmdb_system') }}</td>
                                                <td>{{ $file->created_at->format('Y-m-d H:i') }}</td>
                                                <td class="text-right">
                                                    <x-button.icon icon="download" :label="trans('general.cmdb_download').' #'.$file->id" :href="route('cmdb.objects.download-file', $file->id)" class="btn-xs btn-primary" />
                                                    @can('cmdb.delete')
                                                    <form action="{{ route('cmdb.objects.delete-file') }}" method="POST" style="display:inline-block;" data-confirm="{{ trans('general.cmdb_remove_file') }}">
                                                        @csrf
                                                        <input type="hidden" name="file_id" value="{{ $file->id }}">
                                                        <x-button.icon icon="delete" :label="trans('general.cmdb_delete_file').' #'.$file->id" type="submit" class="btn-xs btn-danger" />
                                                    </form>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="text-center text-muted" style="padding: 20px;"><i class="fas fa-folder-open fa-2x"></i><br>{{ trans('general.cmdb_no_files') }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endforeach
@endsection

@section('moar_scripts')
<script nonce="{{ csrf_token() }}">
    $(document).ready(function() {
        $('.cmdb-modal form[data-confirm]').on('submit', function () { return window.confirm(this.dataset.confirm); });
        $('.cmdb-lookup').closest('.modal').on('shown.bs.modal', function () {
            var $modal = $(this);
            $modal.find('.cmdb-lookup').each(function () {
                var $field = $(this);
                if ($field.data('select2')) { return; }
                $field.select2({
                    dropdownParent: $modal,
                    width: '100%',
                    placeholder: $field.data('placeholder'),
                    ajax: {
                        url: $field.data('url'), dataType: 'json', delay: 250,
                        data: function (params) { return {search: params.term || '', page: params.page || 1}; }
                    }
                });
            });
        });
    });
</script>
@endsection
