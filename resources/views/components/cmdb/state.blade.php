@props(['item'])
<span style="white-space:nowrap;font-weight:600;font-size:13px"><i class="fas fa-circle" style="font-size:10px;color:{{ \App\Models\CmdbObject::STATUS_COLORS[$item->operational_status] ?? '#8794a6' }}" aria-hidden="true"></i> {{ trans('cmdb.'.($item->operational_status ?: 'unknown')) }}</span>
