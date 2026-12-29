@extends('layouts/default')
@section('title', trans('cmdb.racks'))
@section('content')
<style>
.sr-plan{display:grid;gap:12px;grid-auto-columns:135px;grid-auto-rows:94px;overflow:auto;padding:15px;background:radial-gradient(#6590ac44 1px,transparent 1px) 0 0/12px 12px;border-radius:9px;max-height:350px;direction:ltr}
.sr-plan a{display:block;overflow:auto;background:var(--paper);color:inherit;padding:9px 12px;border:1px solid var(--line);border-top:4px solid #7793a6;border-radius:6px;box-shadow:0 4px 9px #15334b12}
.sr-plan a:hover,.sr-plan a[aria-current]{border-color:#2686b7;box-shadow:0 0 0 2px #2686b7}
.sr-plan b{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sr-cabinet{background:#182936;border:7px solid #304859;border-radius:10px;display:grid;grid-template-columns:38px minmax(0,1fr);gap:2px;padding:8px;direction:ltr;max-height:740px;overflow:auto;grid-auto-rows:35px}
.sr-cabinet .sr-u{color:#c8d5e1;font:12px monospace;align-self:center;text-align:center}
.sr-slot{display:flex;align-items:center;justify-content:space-between;gap:6px;border:0;background:#263a4a;color:#b0c1cd;border-radius:4px;padding:0 10px;grid-column:2;min-width:0}
button.sr-slot:hover,button.sr-slot:focus,.sr-slot.picked{background:#165e85;color:#fff;outline:1px solid #6ec4ec}
.sr-cabinet .sr-unit{background:#e8f0f5;color:#142f43;border-left:7px solid var(--state);font-size:13px}
.sr-unit strong,.sr-unit small{white-space:nowrap;text-overflow:ellipsis;overflow:hidden}
.sr-unit small{max-width:48%}
.sr-controls summary{cursor:pointer;font-weight:600;color:#2980b6;padding:8px 0}
.sr-controls .cm-actions{align-items:end;margin-block:8px}
.sr-controls label{margin-bottom:0;min-width:0}
.sr-controls input[type=number]{width:92px!important}
.sr-controls .cm-panel{margin-bottom:14px}
.sr-controls .cm-grid{align-items:start}
.sr-controls .cm-row:target{background:var(--tint);outline:2px solid #3088b8}
</style>
<x-cmdb.workspace :title="trans('cmdb.racks')" icon="server" :subtitle="trans('cmdb.rack_help')">
    <x-slot:actions>
        @if($room && auth()->user()->can('cmdb.export'))
            <a class="btn btn-default" href="{{ route('cmdb.racks.document', $room->id) }}"><i class="fas fa-file-pdf"></i> {{ trans('cmdb.room_pdf') }}</a>
            @if($rack)<a class="btn btn-default" href="{{ route('cmdb.racks.document', [$room->id, $rack->id]) }}"><i class="fas fa-file-pdf"></i> {{ trans('cmdb.rack_pdf') }}</a>@endif
        @endif
        @if($rooms->isNotEmpty())
            <form method="get" class="cm-actions">
                <select name="room" class="form-control" aria-label="{{ trans('cmdb.room') }}" style="max-width:310px">
                    @foreach($rooms as $entry)
                        <option value="{{ $entry->id }}" @selected($room->id == $entry->id)>{{ $locations->get($entry->location_id)->name }} / {{ $entry->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary">{{ trans('cmdb.open_room') }}</button>
            </form>
        @endif
    </x-slot:actions>
    <div class="sr-controls">
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if($canManage)
        <section class="cm-panel">
            <details @if(!$room) open @endif>
                <summary><i class="fas fa-plus"></i> {{ trans('cmdb.new_room') }} @if($room) / {{ trans('cmdb.room_edit') }} @endif</summary>
                <form class="cm-actions" action="{{ route('cmdb.rooms.store') }}" method="post">
                    @csrf
                    <label>{{ trans('general.cmdb_location') }}<select required class="form-control" name="location_id">
                        @foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach
                    </select></label>
                    <label>{{ trans('cmdb.room') }}<input class="form-control" name="name" maxlength="100" required></label>
                    <button class="btn btn-primary" @disabled($locations->isEmpty())>{{ trans('cmdb.new_room') }}</button>
                </form>
                @if($room)
                    <div class="cm-actions">
                        <form class="cm-actions" action="{{ route('cmdb.rooms.update', $room->id) }}" method="post">
                            @csrf @method('PUT')
                            <label>{{ trans('cmdb.room_edit') }}<input class="form-control" name="name" value="{{ $room->name }}" maxlength="100" required></label>
                            <button class="btn btn-default">{{ trans('general.save') }}</button>
                        </form>
                        @if($racks->isEmpty())
                            <form class="cm-actions sr-remove" action="{{ route('cmdb.rooms.delete', $room->id) }}" method="post">
                                @csrf @method('DELETE')
                                <button class="btn btn-default text-danger">{{ trans('general.delete') }}</button>
                            </form>
                        @endif
                    </div>
                @endif
            </details>
            @if($room)
                @foreach($rack ? [null,$rack] : [null] as $editing)
                    <details @if(!$rack) open @endif>
                        <summary><i class="fas fa-{{ $editing ? 'pen' : 'plus' }}"></i> {{ trans($editing ? 'cmdb.rack_edit' : 'cmdb.new_rack') }} {{ $editing?->name }}</summary>
                        <form class="cm-actions" method="post" action="{{ $editing ? route('cmdb.racks.update', [$room->id,$rack->id]) : route('cmdb.racks.store', $room->id) }}">
                            @csrf
                            @if($editing) @method('PUT') @endif
                            <label>{{ trans('general.name') }}<input class="form-control" name="name" value="{{ $editing?->name }}" maxlength="100" required></label>
                            @foreach(['capacity'=>42,'grid_row'=>1,'grid_col'=>min(24,1+$racks->count())] as $field=>$default)
                                <label>{{ trans('cmdb.'.$field) }}<input class="form-control" type="number" name="{{ $field }}" value="{{ $editing?->$field ?? $default }}" min="1" max="{{ $field === 'capacity' ? 100 : 24 }}" required></label>
                            @endforeach
                            <button class="btn btn-primary">{{ trans('general.save') }}</button>
                        </form>
                        @if($editing && $mounts->isEmpty())
                            <form class="sr-remove" method="post" action="{{ route('cmdb.racks.delete', [$room->id,$rack->id]) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-default text-danger">{{ trans('general.delete') }} · {{ $rack->name }}</button>
                            </form>
                        @endif
                    </details>
                @endforeach
            @endif
        </section>
    @endif
    @if(!$room)
        <div class="cm-panel">{{ trans('cmdb.no_rooms') }}</div>
    @elseif(!$rack)
        <div class="cm-panel">{{ trans('cmdb.no_racks') }}</div>
    @else
        <section class="cm-panel">
            <h3>{{ trans('cmdb.plan') }} · {{ $room->name }} <small>{{ $usage->sum() }} / {{ $racks->sum('capacity') }} U</small></h3>
            <div class="sr-plan">
                @foreach($racks as $entry)
                    <a href="{{ route('cmdb.racks', ['room'=>$room->id,'rack'=>$entry->id]) }}#cabinet" @if($rack->id == $entry->id) aria-current="true" @endif style="grid-column:{{ $entry->grid_col }};grid-row:{{ $entry->grid_row }}" title="{{ $entry->name }}">
                        <b><i class="fas fa-server"></i> {{ $entry->name }}</b>
                        <span class="cm-meter"><span style="width:{{ $usage->get($entry->id,0)*100/$entry->capacity }}%"></span></span>
                        <small>{{ $usage->get($entry->id,0) }} / {{ $entry->capacity }} U</small>
                    </a>
                @endforeach
            </div>
        </section>
        @php
            $occupied = $usage->get($rack->id,0);
            $slots = [];
            foreach ($mounts as $row) {
                foreach (range($row->start_u,$row->top) as $unit) { $slots[$unit] = $row; }
            }
        @endphp
        <div class="cm-grid" id="cabinet">
            <section class="cm-panel">
                <h3>{{ $rack->name }} · {{ $rack->capacity }} U</h3>
                <p>{{ trans('cmdb.occupied') }} <b>{{ $occupied }} U</b> · {{ trans('cmdb.available') }} <b>{{ $rack->capacity - $occupied }} U</b></p>
                <div class="sr-cabinet">
                    @for($unit = $rack->capacity; $unit >= 1; $unit--)
                        @php($line = $rack->capacity - $unit + 1)
                        <span class="sr-u" style="grid-row:{{ $line }};grid-column:1">U{{ $unit }}</span>
                        @if(!isset($slots[$unit]))
                            <button type="button" class="sr-slot" data-unit="{{ $unit }}" style="grid-row:{{ $line }}" @disabled(!$canManage) aria-label="{{ trans('cmdb.empty_slot') }} U{{ $unit }}"><small>{{ trans('cmdb.empty_slot') }}</small>@if($canManage)<i class="fas fa-plus"></i>@endif</button>
                        @elseif($slots[$unit]->top == $unit)
                            @php($slot = $slots[$unit])
                            <a class="sr-slot sr-unit" href="#device-{{ $slot->id }}" style="grid-row:{{ $line }}/span {{ $slot->height_u }};--state:{{ $slot->color }}" title="{{ $slot->label }}">
                                <strong>{{ $slot->label }}</strong><small><i class="fas fa-circle" style="color:var(--state)"></i> {{ $slot->status }}</small>
                            </a>
                        @endif
                    @endfor
                </div>
            </section>
            <div>
                @if($canManage)
                    <section class="cm-panel" id="mount">
                        <h3><i class="fas fa-plus"></i> {{ trans('cmdb.mount') }}</h3>
                        <p class="text-muted">{{ trans('cmdb.rack_pick') }}</p>
                        <form action="{{ route('cmdb.racks') }}#mount" class="cm-actions">
                            <input type="hidden" name="rack" value="{{ $rack->id }}">
                            <input type="hidden" name="room" value="{{ $room->id }}">
                            <select class="form-control" name="kind" aria-label="{{ trans('cmdb.type') }}" id="rack-kind">
                                @foreach($kinds as $value=>$label)<option value="{{ $value }}" @selected($kind === $value)>{{ $label }}</option>@endforeach
                            </select>
                            <input class="form-control cm-query" type="search" name="search" placeholder="{{ trans('cmdb.rack_search') }}" aria-label="{{ trans('cmdb.rack_search') }}" value="{{ $search }}">
                            <x-button.icon icon="search" :label="trans('general.search')" type="submit" class="btn-primary" />
                        </form>
                        <form method="post" action="{{ route('cmdb.mounts.store', $rack->id) }}">
                            @csrf
                            <input type="hidden" name="kind" value="{{ $kind }}">
                            <label for="device">{{ trans('cmdb.choose') }} · {{ $choices->total() }}</label>
                            <select name="device_id" id="device" class="form-control" required>
                                <option value="">{{ trans('cmdb.choose') }}</option>
                                @foreach($choices as $device)
                                    <option value="{{ $device->id }}" @selected(old('device_id') == $device->id)>
                                        @if($kind === 'asset'){{ $device->asset_tag }} · {{ $device->name ?: $device->model?->name }} · {{ $device->serial }}
                                        @elseif($kind === 'object') #{{ $device->id }} · {{ $device->name }} · {{ $device->type?->name }} {{ $device->assets->pluck('asset_tag')->implode(', ') }}
                                        @else {{ $device->name }} · {{ $device->model_number }} · #{{ $device->id }} @if($kind === 'component') · {{ $device->asset_tag }} · {{ $device->assigned_qty - $device->mounted_count }} @endif @endif
                                    </option>
                                @endforeach
                            </select>
                            @if($kind === 'object')
                                <label>{{ trans('cmdb.linked_asset_id') }}</label><select class="form-control" name="linked_asset_id">
                                    <option value="">{{ trans('cmdb.choose') }}</option>
                                    @foreach($choices->pluck('assets')->flatten()->unique('id') as $linked)<option value="{{ $linked->id }}">{{ $linked->asset_tag }} · {{ $linked->serial }}</option>@endforeach
                                </select>
                            @endif
                            @include('cmdb.partials.mount-documentation', ['entry'=>null, 'prefix'=>'new'])
                            <div class="cm-actions">
                                <label>{{ trans('cmdb.start_u') }}<input id="mount-start" class="form-control" type="number" name="start_u" min="1" max="{{ $rack->capacity }}" value="{{ old('start_u') }}" required></label>
                                <label>{{ trans('cmdb.height_u') }}<input class="form-control" type="number" name="height_u" min="1" max="{{ $rack->capacity }}" value="{{ old('height_u',1) }}" required></label>
                                <button class="btn btn-primary" @disabled($choices->isEmpty() || $occupied >= $rack->capacity)>{{ trans('cmdb.mount') }}</button>
                            </div>
                        </form>
                        {{ $choices->links() }}
                    </section>
                @endif
                <section class="cm-panel">
                    <h3>{{ trans('cmdb.devices') }} · {{ $mounts->count() }}</h3>
                    @forelse($mounts as $row)
                        <article class="cm-row" id="device-{{ $row->id }}">
                            <div style="width:100%">
                                <bdi class="label label-default">U{{ $row->start_u }}–{{ $row->top }}</bdi>
                                @if($row->device)
                                    <a href="{{ route(match($row->kind) {'asset'=>'hardware.show', 'object'=>'cmdb.objects.show','component'=>'components.show',default=>'accessories.show'}, match($row->kind) {'component'=>$row->device->component_id,'accessory'=>$row->device->accessory_id,default=>$row->device->id}) }}"><strong>{{ $row->label }}</strong></a>
                                    <small><i class="fas fa-circle" style="color:{{ $row->color }}"></i> {{ $row->status }}</small>
                                    @if($row->kind === 'object')
                                        @foreach($row->device->assets as $linked)<a class="btn btn-xs btn-default" href="{{ route('hardware.show', $linked) }}">{{ $linked->asset_tag }}</a>@endforeach
                                    @endif
                                @else {{ $row->label }} @endif
                                @if($row->device)
                                    <p class="text-muted">{{ $row->info }}</p>
                                    @foreach(['manifest','notes'] as $field)@if($row->$field)<div><b>{{ trans('cmdb.'.$field) }}</b><p style="white-space:pre-wrap">{{ $row->$field }}</p></div>@endif @endforeach
                                @endif
                                @if($canManage && isset($kinds[$row->kind]))
                                    <details>
                                        <summary>{{ trans('cmdb.move') }} / {{ trans('cmdb.unmount') }}</summary>
                                        @if($row->device)
                                            <form class="cm-actions" method="post" action="{{ route('cmdb.mounts.update', [$rack->id,$row->id]) }}">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="device_id" value="{{ $row->device_id }}">
                                                <input type="hidden" name="kind" value="{{ $row->kind }}">
                                                @if($row->kind === 'object')
                                                    <label>{{ trans('cmdb.linked_asset_id') }}<select class="form-control" name="linked_asset_id" required>
                                                        <option value="">{{ trans('cmdb.choose') }}</option>
                                                        @foreach($row->device->assets as $linked)<option value="{{ $linked->id }}" @selected($row->physical_asset_id == $linked->id)>{{ $linked->asset_tag }} · {{ $linked->serial }}</option>@endforeach
                                                    </select></label>
                                                @endif
                                                <label>{{ trans('cmdb.rack') }}<select name="target_rack" class="form-control">
                                                    @foreach($racks as $target)<option value="{{ $target->id }}" @selected($target->id === $rack->id)>{{ $target->name }}</option>@endforeach
                                                </select></label>
                                                @foreach(['start_u','height_u'] as $field)
                                                    <label>{{ trans('cmdb.'.$field) }}<input type="number" class="form-control" min="1" max="100" name="{{ $field }}" value="{{ $row->$field }}" required></label>
                                                @endforeach
                                                @include('cmdb.partials.mount-documentation', ['entry'=>$row, 'prefix'=>'edit-'.$row->id])
                                                <button class="btn btn-primary">{{ trans('general.save') }}</button>
                                            </form>
                                        @endif
                                        <form method="post" action="{{ route('cmdb.mounts.delete', [$rack->id,$row->id]) }}" class="sr-remove">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-default text-danger">{{ trans('cmdb.unmount') }}</button>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        </article>
                    @empty <p class="cm-empty">{{ trans('cmdb.no_items') }}</p> @endforelse
                </section>
            </div>
        </div>
    @endif
    </div>
</x-cmdb.workspace>
@endsection
@section('moar_scripts')
<script nonce="{{ csrf_token() }}">
    document.querySelectorAll('.sr-remove').forEach(form => form.addEventListener('submit', event => {
        if (!confirm(@json(trans('cmdb.remove_confirm')))) event.preventDefault();
    }));
    document.getElementById('rack-kind')?.addEventListener('change', event => event.target.form.submit());
    document.querySelectorAll('button.sr-slot').forEach(button => button.addEventListener('click', () => {
        document.querySelector('.sr-slot.picked')?.classList.remove('picked');
        button.classList.add('picked');
        const start = document.getElementById('mount-start');
        start.value = button.dataset.unit;
        start.focus();
    }));
</script>
@endsection
