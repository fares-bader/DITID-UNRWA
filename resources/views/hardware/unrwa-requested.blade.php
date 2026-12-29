@extends('layouts/default')

@section('title', trans('general.unrwa_manage_requests'))

@section('content')
<div class="row">
    <div class="col-md-12">
        
        @if(session('unrwa_fulfillment_results'))
            @php
                $fulfillmentResults = session('unrwa_fulfillment_results');
                $fulfilledAssets = $fulfillmentResults['successes'] ?? [];
                $failedAssets = $fulfillmentResults['failures'] ?? [];
            @endphp
            <div class="alert {{ count($failedAssets) ? (count($fulfilledAssets) ? 'alert-warning' : 'alert-danger') : 'alert-success' }}" role="status" aria-live="polite" aria-atomic="true">
                <h4><i class="fas {{ count($failedAssets) ? 'fa-triangle-exclamation' : 'fa-check-circle' }}" aria-hidden="true"></i> {{ trans('general.bulk_checkout_summary') }}</h4>
                <p>{{ trans('general.bulk_checkout_completed', ['count' => count($fulfilledAssets)]) }} · {{ trans('general.bulk_checkout_failed', ['count' => count($failedAssets)]) }}</p>

                @if(count($fulfilledAssets))
                    <details>
                        <summary>{{ trans('general.bulk_checkout_completed_items') }}</summary>
                        <ul>@foreach($fulfilledAssets as $assetTag)<li><bdi dir="ltr">{{ $assetTag }}</bdi></li>@endforeach</ul>
                    </details>
                @endif

                @if(count($failedAssets))
                    <p>{{ trans('general.bulk_checkout_next_step') }}</p>
                    <ul>
                        @foreach($failedAssets as $failedAsset)
                            <li>
                                <strong><bdi dir="ltr">{{ $failedAsset['asset_tag'] ?: trans('general.asset_tag_unavailable') }}</bdi></strong>
                                @forelse($failedAsset['messages'] as $message)
                                    <div>{{ $message }}</div>
                                @empty
                                    <div>{{ trans('general.bulk_checkout_failed_unknown') }}</div>
                                @endforelse
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if(!empty($fulfillmentResults['remainders']))
                    <h5>{{ trans('general.unrwa_remainder_result_title') }}</h5>
                    <ul>
                        @foreach($fulfillmentResults['remainders'] as $remainder)
                            <li>
                                {{ trans('general.unrwa_remainder_result', ['count' => $remainder['quantity'], 'request' => $remainder['request_id']]) }}
                                @if($remainder['action'] === 'separate')
                                    {{ trans('general.unrwa_remainder_created', ['id' => $remainder['follow_up_request_id']]) }}
                                @else
                                    {{ trans('general.unrwa_remainder_canceled') }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if(session('unrwa_load_note_url'))
                    <a class="btn btn-primary btn-sm" href="{{ session('unrwa_load_note_url') }}" target="_blank" rel="noopener">
                        <i class="fas fa-print" aria-hidden="true"></i> {{ trans('general.unrwa_print_load_note') }}
                    </a>
                @endif
            </div>
        @else
            @if(session('success'))
                <div class="alert alert-success" role="status"><i class="fas fa-check" aria-hidden="true"></i> {{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger" role="alert"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> {{ session('error') }}</div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning" role="status">{{ session('warning') }}</div>
            @endif
        @endif

        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fas fa-list-alt"></i> {{ trans('general.request_equipment') }}</h3>
            </div>
            <div class="box-body">
                <form class="workflow-filters" method="get" action="{{ route('unrwa.requests.manage') }}">
                    <div class="form-group">
                        <label for="request-search">{{ trans('general.request_search_label') }}</label>
                        <input type="search" name="q" value="{{ $search }}" maxlength="191" id="request-search" class="form-control" placeholder="{{ trans('general.request_search_help') }}">
                    </div>
                    <div class="form-group">
                        <label for="request-status-filter">{{ trans('general.status') }}</label>
                        <select id="request-status-filter" name="status" class="form-control">
                            <option value="">{{ trans('general.request_all_statuses') }}</option>
                            @foreach(['Pending','Fulfilled','Canceled'] as $option)
                                <option value="{{ $option }}" @selected($status === $option)>{{ trans('general.unrwa_request_status_'.strtolower($option)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="request-group-filter">{{ trans('general.unrwa_group_filter') }}</label>
                        <select id="request-group-filter" name="group" class="form-control">
                            <option value="">{{ trans('general.unrwa_group_filter_all') }}</option>
                            <option value="grouped" @selected($group === 'grouped')>{{ trans('general.unrwa_group_filter_linked') }}</option>
                            <option value="individual" @selected($group === 'individual')>{{ trans('general.unrwa_group_filter_unlinked') }}</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">{{ trans('general.search') }}</button>
                    <a href="{{ route('unrwa.requests.manage') }}" class="btn btn-default">{{ trans('general.cmdb_report_clear') }}</a>
                </form>
                
                <form action="{{ route('unrwa.requests.bulk-fulfill') }}" method="POST" id="bulkFulfillForm">
                    @csrf
                    
                    @can('unrwa_requests.fulfill')
                    @can('checkout', \App\Models\Asset::class)
                    <div style="margin-bottom: 15px;">
                        <button type="button" id="btnBulkFulfill" class="btn btn-success">
                            <i class="fas fa-check-double"></i> {{ trans('general.request_bulk_fulfill') }} (<span id="request-selection-count">0</span>)
                        </button>
                        <button type="button" id="clear-requests" class="btn btn-default" style="display:none">{{ trans('general.clear_selected_rows') }}</button>
                    </div>
                    @endcan
                    @endcan
                    <p id="bulk-selection-message" class="text-danger" role="status" aria-live="polite"></p>

                    <div class="table-responsive desktop-request-table">
                        <table class="table table-striped table-hover snipe-table" id="unrwaRequestsTable">
<thead>
                                <tr>
                                    <th style="width: 30px;"></th>
                                    <th>{{ trans('general.id') }}</th>
                                    <th>{{ trans('general.unrwa_request_priority') }}</th>
                                    <th>{{ trans('general.unrwa_request_requested_by') }}</th>
                                    <th>{{ trans('general.category') }}</th>
                                    <th>{{ trans('general.unrwa_request_requested_model') }}</th>
                                    <th>{{ trans('general.unrwa_request_requested_quantity') }}</th>
                                    <th>{{ trans('general.request_available') }}</th>
                                    <th>{{ trans('general.status') }}</th>
                                    <th>{{ trans('general.unrwa_batch_column') }}</th>
                                    <th>{{ trans('general.unrwa_request_submitted_on') }}</th>
                                    <th>{{ trans('general.notes') }}</th>
                                    <th class="text-right">{{ trans('general.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($requests as $req)
                                    <tr class="request-record {{ $req->batch_groups->isNotEmpty() ? 'has-delivery-group' : '' }}" @if($req->batch_groups->isNotEmpty()) style="--request-group-color: {{ $req->batch_groups->first()->color }};" @endif>
                                        <td>
                                            @if($req->status == 'Pending' && $req->available_count > 0 && $req->remaining_quantity > 0 && auth()->user()->can('unrwa_requests.fulfill') && auth()->user()->can('checkout', \App\Models\Asset::class))
                                                <input type="checkbox" id="request-selection-{{ $req->id }}" name="request_ids[]" value="{{ $req->id }}" class="req-checkbox" data-user="{{ $req->user_id }}" style="transform: scale(1.3);">
                                                <label class="sr-only" for="request-selection-{{ $req->id }}">{{ trans('general.request_select_label', ['id' => $req->id, 'name' => $req->user?->display_name ?? '—']) }}</label>
                                            @endif
                                        </td>
                                        
                                        <td><a class="request-id-link" href="{{ route('unrwa.requests.show', $req->id) }}" aria-label="{{ trans('general.unrwa_request_view_details', ['id' => $req->id]) }}"><bdi dir="ltr">{{ $req->id }}</bdi></a>
                                            @if($req->parent_request_id)
                                                <small class="request-lineage"><span>{{ trans('general.unrwa_request_follow_up_badge') }}</span><bdi dir="ltr">{{ trans('general.unrwa_request_follow_up_chain', ['child' => $req->id, 'parent' => $req->parent_request_id]) }}</bdi></small>
                                            @endif
                                        </td>
                                        
                                        <td>
                                            @if($req->request_tier == 'Manager/Admin')
                                                <span class="request-priority-icon priority-manager" role="img" tabindex="0" data-toggle="tooltip" title="{{ trans('general.unrwa_priority_manager') }}" aria-label="{{ trans('general.unrwa_priority_manager') }}"><i class="fas fa-star" aria-hidden="true"></i></span>
                                            @else
                                                <span class="request-priority-icon priority-user" role="img" tabindex="0" data-toggle="tooltip" title="{{ trans('general.unrwa_priority_user') }}" aria-label="{{ trans('general.unrwa_priority_user') }}"><i class="fas fa-user" aria-hidden="true"></i></span>
                                            @endif
                                        </td>
                                        
                                        <td>{{ $req->user ? $req->user->display_name : trans('general.request_not_known') }}</td>
                                        
                                        <td style="font-weight: bold;">{{ $req->category ? $req->category->name : '—' }}</td>
                                        
                                        <td>
                                            @if($req->assetModel) <span class="text-info">{{ $req->assetModel->name }}</span>
                                            @else <span class="text-muted">{{ trans('general.request_any_model') }}</span> @endif
                                        </td>
                                        
                                        <td style="font-weight: bold; font-size: 14px;">{{ $req->quantity }}</td>
                                        
                                        <td style="font-weight: bold; font-size: 14px;">
                                            @if($req->status == 'Pending')
                                                @if($req->available_count >= $req->remaining_quantity)
                                                    <span class="text-success"><i class="fas fa-check-circle"></i> {{ $req->available_count }}</span>
                                                @else
                                                    <span class="text-danger"><i class="fas fa-times-circle"></i> {{ $req->available_count }}</span>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        
                                        <td>
                                            @if($req->status == 'Pending') 
                                                @if($req->fulfilled_quantity > 0)<span class="label label-info">{{ trans('general.unrwa_request_status_in_progress') }} {{ $req->fulfilled_quantity }}/{{ $req->quantity }}</span>@else<span class="label label-warning">{{ trans('general.unrwa_request_status_pending') }}</span>@endif
                                            @elseif($req->status == 'Fulfilled') 
                                                <span class="label label-success">{{ trans('general.unrwa_request_status_fulfilled') }}</span>
                                            @else 
                                                <span class="label label-default">{{ trans('general.unrwa_request_status_'.strtolower($req->status)) }}</span>
                                            @endif
                                        </td>

                                        <td class="batch-groups-cell">
                                            @forelse($req->batch_groups as $batchGroup)
                                                <div class="request-batch-group">
                                                    <span class="request-batch-pill" role="group" style="--batch-color: {{ $batchGroup->color }};" data-toggle="tooltip" title="{{ trans('general.unrwa_batch_tooltip', ['requests' => $batchGroup->request_count, 'assets' => $batchGroup->asset_count]) }}" aria-label="{{ trans('general.unrwa_batch_tooltip', ['requests' => $batchGroup->request_count, 'assets' => $batchGroup->asset_count]) }}">
                                                        <i class="fas fa-link" aria-hidden="true"></i>
                                                        <bdi dir="ltr">{{ trans('general.unrwa_batch_number', ['id' => $batchGroup->display_id]) }}</bdi>
                                                    </span>
                                                    <small>{{ trans('general.unrwa_batch_summary', ['requests' => $batchGroup->request_count, 'assets' => $batchGroup->asset_count]) }}</small>
                                                </div>
                                            @empty
                                                <span class="text-muted">&mdash;</span>
                                            @endforelse
                                        </td>
                                        
                                        <td>{{ $req->created_at->format('Y-m-d H:i') }}</td>
                                        
                                        <td>
                                            <button type="button" class="btn btn-default btn-sm" data-toggle="tooltip" title="{{ $req->notes ?: trans('general.unrwa_request_no_notes') }}" aria-label="{{ trans('general.notes') }} {{ $req->notes ?: trans('general.unrwa_request_no_notes') }}">
                                                <i class="fas fa-comment"></i>
                                            </button>
                                        </td>
                                        
                                        <td class="text-right">
                                            @if($req->status == 'Pending')
                                                @can('unrwa_requests.edit')
                                                <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#editModal" data-request="{{ $req->id }}" data-url="{{ route('unrwa.requests.update', $req->id) }}" data-category="{{ $req->category_id }}" data-model="{{ $req->model_id }}" data-quantity="{{ $req->quantity }}" data-notes="{{ $req->notes }}" title="{{ trans('general.request_edit_label') }}" aria-label="{{ trans('general.request_edit_label') }} {{ $req->id }}">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                @endcan
                                                @can('unrwa_requests.cancel')
                                                <button type="button" class="btn btn-sm btn-danger cancel-btn" data-url="{{ route('unrwa.requests.cancel', $req->id) }}" title="{{ trans('general.request_reject_label') }}" aria-label="{{ trans('general.request_reject_label') }} {{ $req->id }}">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                @endcan

                                                @if($req->available_count > 0 && $req->remaining_quantity > 0 && auth()->user()->can('unrwa_requests.fulfill') && auth()->user()->can('checkout', \App\Models\Asset::class))
                                                    <a href="{{ route('unrwa.requests.fulfill', $req->id) }}" class="btn btn-sm bg-maroon" data-toggle="tooltip" title="{{ trans('general.unrwa_fulfill_request', ['id' => $req->id]) }}" aria-label="{{ trans('general.unrwa_fulfill_request', ['id' => $req->id]) }}">
                                                        <i class="fas fa-check" aria-hidden="true"></i>
                                                    </a>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-default" disabled title="{{ trans('general.request_no_stock') }}"><i class="fas fa-ban text-danger"></i></button>
                                                @endif

                                            @elseif($req->status == 'Fulfilled' && $req->log_id)
                                                <!-- ====== UNRWA Customization: Print Load Note Button ====== -->
                                                @can('load_notes.print')
                                                    <a href="{{ route('hardware.loadnote', $req->log_id) }}" target="_blank" rel="noopener" class="btn btn-sm btn-default" data-toggle="tooltip" title="{{ trans('general.unrwa_print_load_note') }}" aria-label="{{ trans('general.unrwa_print_request_load_note', ['id' => $req->id]) }}">
                                                        <i class="fas fa-print" aria-hidden="true"></i>
                                                    </a>
                                                @endcan
                                                <!-- ========================================================= -->
                                            @else
                                            @if($req->status === 'Fulfilled')<span class="text-muted">{{ trans('general.original_note_missing') }}</span>@endif
                                            @endif
                                        </td>
                                    </tr>

                                @empty
                                    <tr>
                                        <td colspan="13" class="text-center text-muted">{{ trans('general.request_empty') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mobile-request-cards" aria-label="{{ trans('general.request_equipment') }}">
                        @if($requests->isEmpty())
                            <div class="alert alert-info">{{ trans('general.request_empty') }}</div>
                        @endif
                        @foreach($requests as $req)
                            <article class="request-card {{ $req->batch_groups->isNotEmpty() ? 'has-delivery-group' : '' }}" @if($req->batch_groups->isNotEmpty()) style="--request-group-color: {{ $req->batch_groups->first()->color }};" @endif>
                                <div class="request-card-head">
                                    <strong><a class="request-id-link" href="{{ route('unrwa.requests.show', $req->id) }}" aria-label="{{ trans('general.unrwa_request_view_details', ['id' => $req->id]) }}">#{{ $req->id }}</a> @if($req->parent_request_id)<small class="request-lineage"><span>{{ trans('general.unrwa_request_follow_up_badge') }}</span><bdi dir="ltr">{{ trans('general.unrwa_request_follow_up_chain', ['child' => $req->id, 'parent' => $req->parent_request_id]) }}</bdi></small>@endif</strong>
                                    <span class="request-card-priority-status">
                                        @if($req->request_tier == 'Manager/Admin')
                                            <span class="request-priority-icon priority-manager" role="img" tabindex="0" data-toggle="tooltip" title="{{ trans('general.unrwa_priority_manager') }}" aria-label="{{ trans('general.unrwa_priority_manager') }}"><i class="fas fa-star" aria-hidden="true"></i></span>
                                        @else
                                            <span class="request-priority-icon priority-user" role="img" tabindex="0" data-toggle="tooltip" title="{{ trans('general.unrwa_priority_user') }}" aria-label="{{ trans('general.unrwa_priority_user') }}"><i class="fas fa-user" aria-hidden="true"></i></span>
                                        @endif
                                        <span class="request-status-text">@if($req->status === 'Pending'){{ $req->fulfilled_quantity ? trans('general.unrwa_request_status_in_progress') : trans('general.unrwa_request_status_pending') }}@else{{ trans('general.unrwa_request_status_'.strtolower($req->status)) }}@endif</span>
                                    </span>
                                </div>
                                <p><strong>{{ trans('general.unrwa_request_requested_by') }}</strong> {{ $req->user?->display_name ?? trans('general.request_not_known') }}</p>
                                <p><strong>{{ trans('general.category') }}</strong> {{ $req->category?->name ?? '—' }} · {{ $req->assetModel?->name ?? trans('general.request_any_model') }}</p>
                                <p><strong>{{ trans('general.quantity') }}</strong> {{ $req->fulfilled_quantity }}/{{ $req->quantity }} {{ trans('general.unrwa_request_fulfilled_quantity') }} @if($req->status === 'Pending') · {{ trans('general.request_available') }} {{ $req->available_count }} @endif</p>
                                @foreach($req->batch_groups as $batchGroup)
                                    <div class="request-batch-group mobile-batch-group">
                                        <span class="request-batch-pill" role="group" style="--batch-color: {{ $batchGroup->color }};" data-toggle="tooltip" title="{{ trans('general.unrwa_batch_tooltip', ['requests' => $batchGroup->request_count, 'assets' => $batchGroup->asset_count]) }}" aria-label="{{ trans('general.unrwa_batch_tooltip', ['requests' => $batchGroup->request_count, 'assets' => $batchGroup->asset_count]) }}">
                                            <i class="fas fa-link" aria-hidden="true"></i> <bdi dir="ltr">{{ trans('general.unrwa_batch_number', ['id' => $batchGroup->display_id]) }}</bdi>
                                        </span>
                                        <small>{{ trans('general.unrwa_batch_summary', ['requests' => $batchGroup->request_count, 'assets' => $batchGroup->asset_count]) }}</small>
                                    </div>
                                @endforeach
                                @if($req->notes)<p class="request-card-notes">{{ $req->notes }}</p>@endif
                                <div class="request-card-actions">
                                    @if($req->status === 'Pending')
                                        @if($req->available_count > 0 && $req->remaining_quantity > 0)
                                            <button type="button" class="btn btn-default btn-sm mobile-request-select" data-request-id="{{ $req->id }}" data-user="{{ $req->user_id }}" aria-pressed="false">{{ trans('general.select') }}</button>
                                            @can('unrwa_requests.fulfill')
                                            @can('checkout', \App\Models\Asset::class)
                                                <a href="{{ route('unrwa.requests.fulfill', $req->id) }}" class="btn btn-success btn-sm" title="{{ trans('general.unrwa_fulfill_request', ['id' => $req->id]) }}" aria-label="{{ trans('general.unrwa_fulfill_request', ['id' => $req->id]) }}"><i class="fas fa-check" aria-hidden="true"></i></a>
                                            @endcan
                                            @endcan
                                        @endif
                                        @can('unrwa_requests.edit')<button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#editModal" data-request="{{ $req->id }}" data-url="{{ route('unrwa.requests.update', $req->id) }}" data-category="{{ $req->category_id }}" data-model="{{ $req->model_id }}" data-quantity="{{ $req->quantity }}" data-notes="{{ $req->notes }}">{{ trans('general.request_edit_label') }}</button>@endcan
                                        @can('unrwa_requests.cancel')<button type="button" class="btn btn-danger btn-sm cancel-btn" data-url="{{ route('unrwa.requests.cancel', $req->id) }}">{{ trans('general.request_reject') }}</button>@endcan
                                    @elseif($req->status === 'Fulfilled' && $req->log_id)
                                        @can('load_notes.print')<a href="{{ route('hardware.loadnote', $req->log_id) }}" target="_blank" rel="noopener" class="btn btn-default btn-sm" data-toggle="tooltip" title="{{ trans('general.unrwa_print_load_note') }}" aria-label="{{ trans('general.unrwa_print_request_load_note', ['id' => $req->id]) }}"><i class="fas fa-print" aria-hidden="true"></i></a>@endcan
                                    @elseif($req->status === 'Fulfilled')
                                        <span class="text-muted">{{ trans('general.original_note_missing') }}</span>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                    {{ $requests->links() }}
                </form> 

                @can('unrwa_requests.edit')
                    <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalTitle">
                        <div class="modal-dialog" role="document">
                            <form id="edit-request" class="modal-content" method="POST">
                            @csrf
                                <div class="modal-header bg-primary">
                                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('general.close') }}"><span aria-hidden="true">&times;</span></button>
                                    <h4 class="modal-title" id="editModalTitle">{{ trans('general.request_edit_label') }} #<span id="edit-request-id"></span></h4>
                                </div>
                                <div class="modal-body text-left">
                                    <div class="form-group">
                                        <label for="edit_cat">{{ trans('general.category') }}</label>
                                        <select class="form-control edit-category" id="edit_cat" name="category_id" required>
                                            @foreach($categories as $cat)
                                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_model">{{ trans('general.request_optional_model') }}</label>
                                        <select class="form-control edit-model" id="edit_model" name="model_id">
                                            <option value="">{{ trans('general.request_any_model') }}</option>
                                            @foreach($models as $model)
                                                <option value="{{ $model->id }}" data-category="{{ $model->category_id }}">{{ $model->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_qty">{{ trans('general.quantity') }}</label>
                                        <input type="number" class="form-control edit-qty" id="edit_qty" name="quantity" min="1" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_notes">{{ trans('general.notes') }}</label>
                                        <textarea class="form-control edit-notes" id="edit_notes" name="notes" rows="3"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('general.close') }}</button>
                                        <button type="submit" class="btn btn-primary">{{ trans('general.save') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endcan

                <form id="actionForm" method="POST" style="display: none;">
                    @csrf
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@section('moar_scripts')
<script nonce="{{ csrf_token() }}">
    $(document).ready(function() {
        $('[data-toggle="tooltip"]').tooltip();
        var key = 'request-selection:' + @json(auth()->id()) + ':' + '{{ hash('sha256', serialize([$status, $group, $search])) }}';
        var selectedRequests = new Map();
        try {
            if (new URLSearchParams(location.search).has('page')) {
                selectedRequests = new Map(JSON.parse(sessionStorage.getItem(key) || '[]'));
            }
        } catch (error) { selectedRequests.clear(); }
        function refreshSelection() {
            $('.req-checkbox').each(function () {
                this.checked = selectedRequests.has(this.value);
                $('.mobile-request-select[data-request-id="' + this.value + '"]').attr('aria-pressed', this.checked)
                    .text(this.checked ? @json(trans('general.request_selected')) : @json(trans('general.select')));
            });
            $('#request-selection-count').text(selectedRequests.size);
            $('#clear-requests').toggle(selectedRequests.size > 0);
            try { sessionStorage.setItem(key, JSON.stringify(Array.from(selectedRequests))); } catch (error) {}
        }
        refreshSelection();
        $('#clear-requests').on('click', function () { selectedRequests.clear(); refreshSelection(); $('#bulk-selection-message').empty(); });
        $('.mobile-request-select').on('click', function() {
            var $button = $(this);
            var $checkbox = $('#request-selection-' + $button.data('request-id'));
            $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
        });
        $(document).on('change', '.req-checkbox', function() {
            if (this.checked) { selectedRequests.set(this.value, this.dataset.user); }
            else { selectedRequests.delete(this.value); }
            refreshSelection();
            $('#bulk-selection-message').empty();
        });

        $(document).on('click', '#btnBulkFulfill', function(e) {
            e.preventDefault();
            if (!selectedRequests.size) {
                $('#bulk-selection-message').text(@json(trans('general.request_select_one')));
                return;
            }
            if (new Set(selectedRequests.values()).size !== 1) {
                $('#bulk-selection-message').text(@json(trans('general.request_one_user')));
                return;
            }
            var form = $('#bulkFulfillForm');
            form.find('.req-checkbox').removeAttr('name');
            selectedRequests.forEach(function (user, id) {
                $('<input>', {type: 'hidden', name: 'request_ids[]', value: id}).appendTo(form);
            });
            form.submit();
        });

        $(document).on('click', '.cancel-btn', function() {
            if(confirm(@json(trans('general.unrwa_request_cancel_confirm')))) {
                var url = $(this).data('url');
                var $form = $('#actionForm');
                $form.attr('action', url);
                $form.submit();
            }
        });

        $('#edit_cat').on('change', function () {
            var category = this.value;
            $('#edit_model').val('').find('option[data-category]').each(function () {
                this.disabled = this.hidden = this.dataset.category !== category;
            });
        });
        $('#editModal').on('show.bs.modal', function (event) {
            var item = event.relatedTarget.dataset;
            $('#edit-request').attr('action', item.url);
            $('#edit-request-id').text(item.request);
            $('#edit_cat').val(item.category).trigger('change');
            $('#edit_model').val(item.model);
            $('#edit_qty').val(item.quantity);
            $('#edit_notes').val(item.notes);
        });
    });
</script>
@endsection
