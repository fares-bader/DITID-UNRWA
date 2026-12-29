@extends('layouts/default')
@section('title', trans('cmdb.versions'))
@section('content')
<x-cmdb.workspace :title="trans('cmdb.versions').' · '.$item->name" icon="code-compare" :subtitle="trans('cmdb.version_help')">
    <x-slot:actions>
        <a href="{{ route('cmdb.objects.show', $item) }}" class="btn btn-default">{{ trans('cmdb.details') }}</a>
    </x-slot:actions>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <section class="cm-panel">
        @if($versions->isEmpty())
            <p class="cm-empty">{{ trans('cmdb.no_versions') }}</p>
        @else
            <form method="get" class="cm-actions" style="align-items:end;margin-bottom:20px">
                @foreach(['before'=>$before,'after'=>$after] as $field=>$selected)
                    <div style="flex:1 1 240px;min-width:0">
                        <label for="{{ $field }}">{{ trans('cmdb.'.$field) }}</label>
                        <select id="{{ $field }}" name="{{ $field }}" class="form-control">
                            @if($field === 'after')<option value="0">{{ trans('cmdb.current') }}</option>@endif
                            @foreach($versions as $row)
                                <option value="{{ $row->id }}" @selected($row->id == $selected)>#{{ $row->id }} · {{ $row->created_at }} · {{ $authors->get($row->changed_by)?->display_name ?? trans('general.cmdb_system') }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <button class="btn btn-primary">{{ trans('cmdb.compare') }}</button>
            </form>
            <div class="table-responsive">
                <table class="table table-hover" style="table-layout:fixed;min-width:500px;overflow-wrap:anywhere">
                    <thead><tr><th style="width:23%">{{ trans('cmdb.field') }}</th><th>#{{ $before }}</th><th>{{ $after ? '#'.$after : trans('cmdb.current') }}</th></tr></thead>
                    <tbody>
                        @forelse($changes as [$label,$old,$new])
                            <tr><th>{{ $label }}</th><td style="white-space:pre-wrap" dir="auto">{{ $old }}</td><td style="white-space:pre-wrap" dir="auto">{{ $new }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="cm-empty">{{ trans('cmdb.same_version') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($before && auth()->user()->can('cmdb.versions.restore') && auth()->user()->can('cmdb.edit') && auth()->user()->can('cmdb.manage_service', $item))
                <form method="post" action="{{ route('cmdb.versions.restore', [$item,$before]) }}" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ trans('cmdb.confirm_version') }}">
                    @csrf
                    <button class="btn btn-warning"><i class="fas fa-rotate-left"></i> {{ trans('cmdb.restore_version') }} #{{ $before }}</button>
                </form>
            @endif
        @endif
    </section>
</x-cmdb.workspace>
@endsection
