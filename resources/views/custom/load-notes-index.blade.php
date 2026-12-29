@extends('layouts/default')

@section('title', trans('general.document_center'))

@section('content')
<x-container>
    <x-box>
        <div class="document-summary" aria-label="{{ trans('general.load_note_delivery_report') }}">
            <div class="document-summary-item">
                <i class="fas fa-file-invoice text-blue" aria-hidden="true"></i>
                <span>{{ trans('general.load_note_report_notes') }}</span>
                <strong>{{ number_format($reportStats['notes']) }}</strong>
            </div>
            <div class="document-summary-item">
                <i class="fas fa-boxes-stacked text-teal" aria-hidden="true"></i>
                <span>{{ trans('general.load_note_report_items') }}</span>
                <strong>{{ number_format($reportStats['delivery_items']) }}</strong>
            </div>
            <div class="document-summary-item">
                <i class="fas fa-users text-purple" aria-hidden="true"></i>
                <span>{{ trans('general.load_note_report_recipients') }}</span>
                <strong>{{ number_format($reportStats['recipients']) }}</strong>
            </div>
        </div>

        @can('document_center.upload_signed')
            @if($archiveMethod === null)
                <div class="alert alert-info">
                    <i class="fas fa-info-circle" aria-hidden="true"></i> {{ trans('general.note_archive_setup') }}
                    @can('superuser')
                        <a href="{{ route('settings.sharepoint.index') }}">{{ trans('admin/settings/sharepoint.title') }}</a>
                    @endcan
                </div>
            @endif
        @endcan

        <form method="GET" action="{{ route('document.center') }}" class="document-filter-bar">
            <div class="form-group">
                <label for="filterType">{{ trans('general.load_note_document_type') }}</label>
                <select id="filterType" name="document_type" class="form-control">
                    <option value="">{{ trans('general.load_note_all_documents') }}</option>
                    <option value="load_note" @selected(($filters['document_type'] ?? '') === 'load_note')>{{ trans('general.load_note_type_load_note') }}</option>
                    <option value="return_receipt" @selected(($filters['document_type'] ?? '') === 'return_receipt')>{{ trans('general.load_note_return_receipts') }}</option>
                </select>
            </div>
            <div class="form-group document-filter-recipient">
                <label for="filterRecipient">{{ trans('general.load_note_recipient') }}</label>
                <select id="filterRecipient" name="target_user_id" class="form-control">
                    <option value="">{{ trans('general.load_note_all_recipients') }}</option>
                    @foreach($users as $recipient)
                        <option value="{{ $recipient->id }}" @selected((string) ($filters['target_user_id'] ?? '') === (string) $recipient->id)>
                            {{ $recipient->display_name ?: $recipient->username }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group document-filter-date">
                <label for="filterFrom">{{ trans('general.load_note_from') }}</label>
                <input id="filterFrom" type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="form-group document-filter-date">
                <label for="filterTo">{{ trans('general.load_note_to') }}</label>
                <input id="filterTo" type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="form-group document-filter-recipient">
                <label for="document-search">{{ trans('general.search') }}</label>
                <input class="form-control" id="document-search" type="search" name="q" maxlength="191" value="{{ $filters['q'] ?? '' }}" placeholder="{{ trans('general.note_search') }}">
            </div>
            <div class="form-group">
                <label for="document-sort">{{ trans('general.note_sort') }}</label>
                <select class="form-control" name="sort" id="document-sort">
                    @foreach(['date', 'reference', 'type', 'recipient', 'quantity', 'issuer'] as $field)
                        <option value="{{ $field }}" @selected(($filters['sort'] ?? 'date') === $field)>{{ trans('general.load_note_'.$field) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="document-direction">{{ trans('general.note_order') }}</label>
                <select class="form-control" name="direction" id="document-direction">
                    <option value="desc">{{ trans('general.note_desc') }}</option>
                    <option value="asc" @selected(($filters['direction'] ?? '') === 'asc')>{{ trans('general.note_asc') }}</option>
                </select>
            </div>
            <div class="document-filter-actions">
                <x-button.icon icon="filter" :label="trans('general.load_note_filter')" type="submit" class="btn-primary" />
                @if(collect($filters)->filter()->isNotEmpty())
                    <x-button.icon icon="reset" :label="trans('general.load_note_clear')" :href="route('document.center')" class="btn-default" />
                @endif
            </div>
        </form>

        @can('document_center.print')
        <form id="combinedLoadNoteForm" method="POST" action="{{ route('document.center.load-note.combined') }}">
            @csrf
            <input type="hidden" name="target_user_id" value="{{ $filters['target_user_id'] ?? '' }}">
            <input type="hidden" name="from" value="{{ $filters['from'] ?? '' }}">
            <input type="hidden" name="to" value="{{ $filters['to'] ?? '' }}">
            <div class="document-action-bar">
                <div class="document-selection-status" id="documentSelectionStatus" aria-live="polite">
                    @if(empty($filters['target_user_id']))
                        {{ trans('general.load_note_recipient_filter_help') }}
                    @else
                        {{ trans('general.load_note_selected_count', ['count' => 0]) }}
                    @endif
                </div>
                <button type="button" id="clear-document-selection" class="btn btn-default btn-sm" style="display:none">{{ trans('general.clear_selected_rows') }}</button>
                <div class="btn-group">
                    <button type="button" class="btn btn-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" @disabled(empty($filters['target_user_id']))>
                        <i class="fas fa-file-invoice" aria-hidden="true"></i> {{ trans('general.load_note_combined_actions') }} <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right">
                        <li>
                            <button type="submit" form="combinedLoadNoteForm" name="selection_mode" value="selected" class="document-dropdown-action">
                                <i class="fas fa-check-square" aria-hidden="true"></i> {{ trans('general.load_note_print_selected') }}
                            </button>
                        </li>
                        <li>
                            <button type="submit" form="combinedLoadNoteForm" name="selection_mode" value="all" class="document-dropdown-action">
                                <i class="fas fa-layer-group" aria-hidden="true"></i> {{ trans('general.load_note_generate_all') }}
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
            @error('log_ids')<div class="alert alert-danger">{{ $message }}</div>@enderror
            @error('target_user_id')<div class="alert alert-warning">{{ $message }}</div>@enderror
        </form>
        @endcan

        @if($groupedLogs->isEmpty())
            <div class="callout callout-info" role="status">
                <h4><i class="fas fa-folder-open" aria-hidden="true"></i> {{ trans('general.load_note_empty_title') }}</h4>
                <p>{{ trans('general.load_note_empty_help') }}</p>
                @if(collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('document.center') }}" class="btn btn-default btn-sm">
                        <i class="fas fa-filter-circle-xmark" aria-hidden="true"></i> {{ trans('general.load_note_clear') }}
                    </a>
                @endif
            </div>
        @else
        <div class="table-responsive">
                <table id="documentCenterTable" class="table table-striped workflow-cards">
                <thead>
                    <tr>
                        <th data-field="select" class="text-center" style="width:42px;">{{ trans('general.load_note_select') }}</th>
                        <th data-field="ref_no">{{ trans('general.load_note_reference') }}</th>
                        <th data-field="date">{{ trans('general.load_note_date') }}</th>
                        <th data-field="doc_type">{{ trans('general.load_note_type') }}</th>
                        <th data-field="target">{{ trans('general.load_note_recipient') }}</th>
                        <th data-field="item_count" class="text-center">{{ trans('general.load_note_quantity') }}</th>
                        <th data-field="items">{{ trans('general.load_note_materials_identifiers') }}</th>
                        <th data-field="issuer">{{ trans('general.load_note_issuer') }}</th>
                        <th data-field="action" class="text-center" style="min-width: 120px;">{{ trans('general.load_note_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($groupedLogs as $key => $logs)
                        @php
                            $first = $logs->firstWhere('item_type', \App\Models\Asset::class) ?? $logs->first();
                            $signed = $logs->first(fn ($row) => $row->signed_note_path && $row->item_type === \App\Models\Asset::class);
                            $isCheckout = $first->action_type === 'checkout';
                            $typeLabel = $first->is_transfer ? trans('general.note_transfer') : trans($isCheckout ? 'general.note_delivery' : 'general.note_return');
                            $badge = $first->is_transfer ? 'bg-orange' : ($isCheckout ? 'bg-maroon' : 'bg-purple');

                            $reference = $isCheckout ? 'ISD/' . date('y', strtotime($first->created_at)) . '/' . $first->id : 'RTN-' . $first->id;
                        @endphp
                        <tr>
                            <td data-label="{{ trans('general.load_note_select') }}" class="text-center" style="vertical-align: middle;">
                                @if($isCheckout && $first->target_id && auth()->user()->can('document_center.print'))
                                    <input class="load-note-select" type="checkbox" form="combinedLoadNoteForm" name="log_ids[]" value="{{ $first->id }}" data-target-user="{{ $first->target_id }}" aria-label="{{ trans('general.select') }} {{ $reference }}" @disabled(empty($filters['target_user_id']))>
                                @endif
                            </td>
                            <td data-label="{{ trans('general.load_note_reference') }}" style="vertical-align: middle; font-weight:bold; font-size: 13px;">
                                <bdi dir="ltr">{{ $reference }}</bdi>
                                @if($signed && $signed->signed_note_archive_status)
                                    @canany(['document_center.upload_signed', 'document_center.download_signed'])
                                        <div class="small">
                                            @if($signed->signed_note_archive_status === 'internal')
                                                <span class="text-warning"><i class="fas fa-server" aria-hidden="true"></i> {{ trans('general.note_status_internal') }}</span>
                                            @elseif($signed->signed_note_archive_status === 'emailed')
                                                <span class="text-info"><i class="fas fa-envelope" aria-hidden="true"></i> {{ trans('general.note_status_emailed') }}</span>
                                            @elseif($signed->signed_note_archive_status === 'sharepoint')
                                                <span class="text-success"><i class="fas fa-check-circle" aria-hidden="true"></i> {{ trans('general.note_status_sharepoint') }}</span>
                                            @endif
                                        </div>
                                    @endcanany
                                @endif
                            </td>
                            <td data-label="{{ trans('general.load_note_date') }}" style="vertical-align: middle;"><bdi dir="ltr">{{ $first->created_at }}</bdi></td>

                            <td data-label="{{ trans('general.load_note_type') }}"><span class="badge {{ $badge }}">{{ $typeLabel }}</span></td>

                            <td data-label="{{ trans('general.load_note_recipient') }}" style="vertical-align: middle;">
                                @if($first->target)
                                    <i class="fas fa-user text-muted"></i> {!! $first->target->present()->nameUrl() !!}
                                @else
                                    -
                                @endif
                            </td>
                            <td data-label="{{ trans('general.load_note_quantity') }}" class="text-center" style="vertical-align: middle;">
                                <span class="label label-default"><bdi dir="ltr">{{ $logs->count() }}</bdi></span>
                            </td>
                            <td data-label="{{ trans('general.load_note_materials_identifiers') }}">
                                <ul style="padding-inline-start: 15px; margin-bottom: 0; line-height: 1.6;">
                                @foreach($logs as $log)
                                    @if($log->item)
                                        <li>
                                            {!! $log->item->present()->nameUrl() !!}
                                            <span class="text-muted" style="font-size:11px;">
                                                {{ trans('general.'.strtolower(class_basename($log->item_type))) }}
                                                @if($log->item->asset_tag) · <bdi dir="ltr">{{ $log->item->asset_tag }}</bdi> @endif
                                                @if($log->item->serial) · <bdi dir="ltr">{{ $log->item->serial }}</bdi> @endif
                                                @if($log->item->model?->name) · {{ $log->item->model->name }} @endif
                                            </span>
                                        </li>
                                    @endif
                                @endforeach
                                </ul>
                            </td>
                            <td data-label="{{ trans('general.load_note_issuer') }}" style="vertical-align: middle;">
                                @if($first->adminuser)
                                    {!! $first->adminuser->present()->nameUrl() !!}
                                @endif
                            </td>
                            <td data-label="{{ trans('general.load_note_action') }}" style="vertical-align: middle; text-align:center;">
                                <div class="btn-group">
                                    @if($first->item_type === \App\Models\Asset::class)
                                    @if($isCheckout && auth()->user()->can('load_notes.print'))
                                        <x-button.icon icon="print" :label="trans('general.note_print_original').' · '.$reference" :href="route('hardware.loadnote', $first->id)" class="btn-sm btn-info" target="_blank" rel="noopener" />
                                    @elseif(!$isCheckout && auth()->user()->can('checkin_receipts.print'))
                                        <x-button.icon icon="print" :label="trans('general.note_print_return').' · '.$reference" :href="route('hardware.checkin_receipt', $first->id)" class="btn-sm btn-primary" target="_blank" rel="noopener" />
                                    @endif


                                    @if($signed && auth()->user()->can('document_center.download_signed'))
                                        <x-button.icon icon="signature" :label="trans('general.note_view_signed').' · '.$reference" :href="route('document.center.download-signed', $signed->id)" class="btn-sm btn-success" target="_blank" rel="noopener" />
                                        @if($signed->signed_note_archive_status === 'internal' && in_array($archiveMethod, ['api', 'email'], true))
                                            @can('document_center.upload_signed')
                                                <form class="btn-group" method="POST" action="{{ route('document.center.archive-signed', $signed->id) }}">
                                                    @csrf
                                                    <x-button.icon icon="import" :label="trans('general.note_archive_retry').' · '.$reference" type="submit" class="btn-sm btn-default" />
                                                </form>
                                            @endcan
                                        @endif
                                    @elseif(!$signed && auth()->user()->can('document_center.upload_signed'))
                                        <x-button.icon icon="upload" :label="trans('general.note_upload_signed').' · '.$reference" class="btn-sm btn-default"
                                            data-toggle="modal" data-target="#uploadSignedModal" :data-logid="$first->id" />
                                    @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
        <div id="document-pages">{{ $page->links() }}</div>
    </x-box>
</x-container>

<!-- ====== UNRWA: Upload Signed Note Modal ====== -->
@can('document_center.upload_signed')
<div class="modal fade" id="uploadSignedModal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('document.center.upload-signed') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="log_id" id="modal_log_id" value="">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('general.close') }}"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><i class="fas fa-signature text-primary"></i> {{ trans('general.note_upload_signed') }}</h4>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle" aria-hidden="true"></i>
                        {{ trans(match ($archiveMethod) { null => 'general.note_archive_setup', 'local' => 'general.note_local_storage', default => 'general.note_storage' }) }}
                    </div>
                    <div class="form-group">
                        <label>{{ trans('general.note_file') }}</label>
                        <input type="file" name="signed_file" accept=".pdf,.jpg,.jpeg,.png" required class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('general.cancel') }}</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-cloud-upload-alt"></i> {{ trans('general.cmdb_upload') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
<!-- ============================================== -->

@stop

@push('css')
<style>
.document-summary {
    display: flex;
    flex-wrap: wrap;
    gap: 0;
    margin: 0 0 16px;
    padding: 10px 14px;
    background: #f7f9fc;
    border: 1px solid #e6ebf1;
    border-radius: 4px;
}

.document-summary-item {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 190px;
    padding: 3px 18px;
    color: #5e6874;
    border-inline-end: 1px solid #e1e6ec;
}

.document-summary-item:first-child { padding-inline-start: 4px; }
.document-summary-item:last-child { border-inline-end: 0; }
.document-summary-item strong { margin-inline-start: auto; color: #263445; font-size: 16px; }

.document-filter-bar {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(175px, 100%), 1fr));
    gap: 12px;
    align-items: end;
    margin-bottom: 14px;
    padding: 14px;
    background: #fbfcfd;
    border: 1px solid #e6ebf1;
    border-radius: 4px;
}

.document-filter-bar .form-group { min-width: 0; margin: 0; }
.document-filter-bar label { margin-bottom: 5px; color: #596575; font-size: 12px; }
.document-filter-actions { display: flex; align-items: center; gap: 10px; padding-bottom: 0; white-space: nowrap; }

.document-action-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 8px;
    padding: 9px 12px;
    background: #f5f8fb;
    border-inline-start: 3px solid #3c8dbc;
    border-radius: 3px;
}

.document-selection-status { color: #596575; font-size: 12px; }
.document-dropdown-action { display: block; width: 100%; padding: 8px 14px; border: 0; background: transparent; color: #333; text-align: start; }
.document-dropdown-action:hover, .document-dropdown-action:focus { background: #f4f6f8; color: #222; text-decoration: none; }
.document-dropdown-action .fas { width: 20px; color: #68788a; }

@media (max-width: 991px) {
    .document-filter-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .document-filter-recipient { grid-column: span 2; }
}

@media (max-width: 600px) {
    .document-summary { padding: 8px 10px; }
    .document-summary-item { flex: 1 1 100%; min-width: 0; padding: 7px 2px; border-inline-end: 0; border-bottom: 1px solid #e1e6ec; }
    .document-summary-item:last-child { border-bottom: 0; }
    .document-filter-bar { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; padding: 11px; }
    .document-filter-recipient { grid-column: span 2; }
    .document-filter-actions { grid-column: span 2; }
    .document-action-bar { align-items: flex-start; flex-direction: column; }
    .document-action-bar .btn-group { width: 100%; }
    .document-action-bar .dropdown-toggle { width: 100%; text-align: start; }
}
</style>
@endpush

@section('moar_scripts')
<script nonce="{{ csrf_token() }}">
        $(function() {
            var $table = $('#documentCenterTable');
            var $combinedForm = $('#combinedLoadNoteForm');
            var $selectionStatus = $('#documentSelectionStatus');
            var selectionKey = 'document-selection:' + @json(auth()->id()) + ':' + @json(collect($filters)->except('page')->filter()->sortKeys()->toJson());
            var selectedLogIds = new Set();
            try {
                if (new URLSearchParams(location.search).has('page')) {
                    selectedLogIds = new Set(JSON.parse(sessionStorage.getItem(selectionKey) || '[]'));
                }
            } catch (error) { selectedLogIds.clear(); }
            var selectedCountTemplate = @json(trans('general.load_note_selected_count', ['count' => '__COUNT__']));

            var updateSelectionStatus = function () {
                $('#clear-document-selection').toggle(selectedLogIds.size > 0);
                try { sessionStorage.setItem(selectionKey, JSON.stringify(Array.from(selectedLogIds))); } catch (error) {}
                if ($combinedForm.find('[name="target_user_id"]').val()) {
                    $selectionStatus.text(selectedCountTemplate.replace('__COUNT__', selectedLogIds.size));
                }
            };

            var restoreSelectedRows = function () {
                $table.find('.load-note-select').each(function () {
                    this.checked = selectedLogIds.has(String(this.value));
                });
            };

            $table.on('change', '.load-note-select', function () {
                if (this.checked) {
                    selectedLogIds.add(String(this.value));
                } else {
                    selectedLogIds.delete(String(this.value));
                }

                updateSelectionStatus();
            });

            $('#clear-document-selection').on('click', function () {
                selectedLogIds.clear();
                restoreSelectedRows();
                updateSelectionStatus();
            });
            restoreSelectedRows();
            updateSelectionStatus();

            $combinedForm.on('submit', function (event) {
                var selectionMode = (event.originalEvent.submitter || document.activeElement).value || 'selected';
                var recipientId = $combinedForm.find('[name="target_user_id"]').val();

                if (!recipientId) {
                    event.preventDefault();
                    window.alert(@json(trans('general.load_note_select_recipient')));
                    return;
                }

                $table.find('.load-note-select').removeAttr('name');
                $combinedForm.find('input[data-selection-cache="true"]').remove();

                if (selectionMode === 'selected') {
                    if (selectedLogIds.size === 0) {
                        event.preventDefault();
                        window.alert(@json(trans('general.load_note_select_records')));
                        return;
                    }

                    selectedLogIds.forEach(function (logId) {
                        $('<input>', {
                            type: 'hidden',
                            name: 'log_ids[]',
                            value: logId,
                            'data-selection-cache': 'true'
                        }).appendTo($combinedForm);
                    });
                }
            });

            // Pass the Log ID to the Modal
            $('#uploadSignedModal').on('show.bs.modal', function (event) {
                var button = $(event.relatedTarget);
                var logId = button.data('logid');
                var modal = $(this);
                modal.find('#modal_log_id').val(logId);
            });
        });
    </script>
@stop
