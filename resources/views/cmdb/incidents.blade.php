@extends('layouts/default')
@section('title', trans('cmdb.incidents'))
@section('content')
<x-cmdb.workspace :title="trans('cmdb.incidents').($item ? ' · '.$item->name : '')" icon="triangle-exclamation" :subtitle="trans('cmdb.active').' · '.$open">
    <x-slot:actions>
        @if($item)
            <a class="btn btn-default" href="{{ route('cmdb.objects.show', $item) }}">{{ trans('cmdb.details') }}</a>
            <a class="btn btn-default" href="{{ route('cmdb.incidents') }}">{{ trans('cmdb.all_incidents') }}</a>
        @else
            <a class="btn btn-primary" href="{{ route('cmdb.objects.index') }}">{{ trans('general.cmdb_items') }}</a>
        @endif
    </x-slot:actions>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if($item && auth()->user()->can('cmdb.incidents') && auth()->user()->can('cmdb.manage_service', $item))
        <details class="cm-panel" style="margin-bottom:16px" @if($editing || $errors->any()) open @endif>
            <summary style="cursor:pointer;font-size:16px;font-weight:600"><i class="fas fa-{{ $editing ? 'pen' : 'plus' }}"></i> {{ $editing ? trans('cmdb.handle').' · INC-'.sprintf('%06d',$editing->id) : trans('cmdb.new_incident') }}</summary>
            <p class="help-block">{{ trans('cmdb.incident_help') }}</p>
            <form method="post" action="{{ $editing ? route('cmdb.incidents.update', [$item, $editing->id]) : route('cmdb.incidents.store', $item) }}">
                @csrf
                @if($editing) @method('PUT') @endif
                <div class="form-group">
                    <label for="description">{{ trans('cmdb.description') }}</label>
                    <textarea class="form-control" id="description" name="description" rows="2" required maxlength="12000">{{ old('description', $editing?->description) }}</textarea>
                </div>
                <div class="row">
                    <div class="form-group col-md-3">
                        <label for="priority">{{ trans('cmdb.priority') }}</label>
                        <select class="form-control" id="priority" name="priority" required>
                            @foreach(\App\Models\CmdbObject::CRITICALITIES as $level)
                                <option value="{{ $level }}" @selected(old('priority', $editing?->priority ?? 'medium') === $level)>{{ trans('cmdb.'.$level) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="assigned_to">{{ trans('cmdb.handler') }}</label>
                        <select class="form-control select2" style="width:100%" id="assigned_to" name="assigned_to">
                            <option value="">—</option>
                            @foreach($people as $person)
                                <option value="{{ $person->id }}" @selected(old('assigned_to', $editing ? $editing->assigned_to : $item->responsible_id) == $person->id)>{{ $person->display_name }} ({{ $person->username }})</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach(['started_at','ended_at'] as $field)
                        <div class="form-group col-md-3">
                            <label for="{{ $field }}">{{ trans('cmdb.'.$field) }}</label>
                            <input class="form-control" type="datetime-local" name="{{ $field }}" id="{{ $field }}" @required($field === 'started_at') value="{{ old($field, $editing?->$field ? substr(str_replace(' ', 'T', $editing->$field), 0, 16) : ($field === 'started_at' ? now()->format('Y-m-d\TH:i') : '')) }}">
                        </div>
                    @endforeach
                </div>
                <div class="row">
                    @foreach(['root_cause','solution'] as $field)
                        <div class="col-sm-6 form-group">
                            <label for="{{ $field }}">{{ trans('cmdb.'.$field) }}</label>
                            <textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="2" maxlength="12000">{{ old($field, $editing?->$field) }}</textarea>
                        </div>
                    @endforeach
                </div>
                <button class="btn btn-primary">{{ trans('general.save') }}</button>
                @if($editing)<a class="btn btn-default" href="{{ route('cmdb.objects.incidents', $item) }}">{{ trans('general.cancel') }}</a>@endif
            </form>
        </details>
    @endif
    <section class="cm-panel">
        <div class="cm-actions" style="margin-bottom:15px">
            @foreach(['' => 'all_incidents','active' => 'active','resolved' => 'resolved'] as $key => $label)
                <a class="btn btn-sm {{ $state === $key ? 'btn-primary' : 'btn-default' }}" href="{{ $item ? route('cmdb.objects.incidents', [$item,'state'=>$key]) : route('cmdb.incidents', ['state'=>$key]) }}">{{ trans('cmdb.'.$label) }}</a>
            @endforeach
        </div>
        @forelse($incidents as $row)
            @php($record = $items->get($row->object_id))
            @continue(!$record)
            <article class="cm-row" style="align-items:flex-start;padding:16px 0">
                <div style="flex:2 1 270px;overflow-wrap:anywhere">
                    <a href="{{ route('cmdb.objects.incidents', $record) }}"><strong>INC-{{ sprintf('%06d',$row->id) }} · {{ $record->name }}</strong></a>
                    <span class="label label-{{ $row->ended_at ? 'success' : 'danger' }}">{{ trans($row->ended_at ? 'cmdb.resolved' : 'cmdb.active') }}</span>
                    <p style="white-space:pre-line;margin-top:8px">{{ $row->description }}</p>
                    @foreach(['root_cause','solution'] as $field)
                        @if($row->$field)<p style="white-space:pre-line"><b>{{ trans('cmdb.'.$field) }}</b> · {{ $row->$field }}</p>@endif
                    @endforeach
                </div>
                <div style="flex:1 1 180px">
                    <strong>{{ trans('cmdb.priority') }} · {{ trans('cmdb.'.$row->priority) }}</strong><br>
                    {{ trans('cmdb.handler') }} · {{ $handlers->get($row->assigned_to)?->display_name ?? '—' }}
                </div>
                <div style="flex:1 1 230px">
                    <strong>{{ trans('cmdb.downtime') }} · {{ trans('cmdb.elapsed', ['hours'=>intdiv($row->minutes,60),'minutes'=>$row->minutes%60]) }}</strong><br>
                    {{ trans('cmdb.started_at') }} · <bdi>{{ substr($row->started_at,0,16) }}</bdi><br>
                    {{ trans('cmdb.ended_at') }} · <bdi>{{ $row->ended_at ? substr($row->ended_at,0,16) : '—' }}</bdi>
                </div>
                @if(!$row->ended_at && auth()->user()->can('cmdb.incidents') && auth()->user()->can('cmdb.manage_service', $record))
                    <a class="btn btn-sm btn-default" href="{{ route('cmdb.objects.incidents', [$record,'edit'=>$row->id]) }}">{{ trans('cmdb.handle') }}</a>
                @endif
            </article>
        @empty <p class="cm-empty">{{ trans('cmdb.no_incidents') }}</p> @endforelse
        {{ $incidents->links() }}
    </section>
</x-cmdb.workspace>
@endsection
