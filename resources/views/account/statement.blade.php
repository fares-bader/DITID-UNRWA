@extends('account.print-layout', ['title' => trans('portal.statement')])

@section('document')
    <div class="summary">
        <span>{{ $items !== null ? trans('portal.selection') : ($type === 'all' ? trans('portal.entire') : trans('general.'.$type)) }}</span>
        <span>{{ trans('portal.lines') }} {{ $rows->count() }} · {{ trans('general.quantity') }} {{ $rows->sum('quantity') }}</span>
    </div>
    @php($number = 0)
    @forelse($rows->groupBy('group') as $group => $lines)
        @php($parent = $lines->first()['parent'])
        @php($identified = $parent || $group === 'assets')
        <table>
            @if($identified)
            <colgroup><col style="width:6%"><col style="width:34%"><col style="width:18%"><col style="width:19%"><col style="width:15%"><col style="width:8%"></colgroup>
            @else
            <colgroup><col style="width:7%"><col><col style="width:21%"><col style="width:12%"></colgroup>
            @endif
            <thead>
                <tr><th colspan="{{ $identified ? 6 : 4 }}" class="group">
                    @if($parent)
                        {{ trans('portal.linked') }} · <bdi>{{ $parent->name ?: $parent->model?->name }} [{{ $parent->asset_tag }}]</bdi>
                    @else
                        {{ trans('general.'.$group) }}
                    @endif
                </th></tr>
                <tr>
                    <th>#</th><th class="start">{{ trans('general.item') }}</th>
                    @if($identified)
                        <th>{{ trans('admin/hardware/table.asset_tag') }}</th><th>{{ trans('general.serial') }}</th>
                    @endif
                    <th>{{ trans('portal.issued') }}</th><th>{{ trans('general.qty') }}</th>
                </tr>
            </thead>
            <tbody>
            @foreach($lines as $line)
                <tr>
                    <td>{{ ++$number }}</td>
                    <td class="start"><strong><bdi>{{ $line['name'] }}</bdi></strong><small>@if($parent){{ trans('general.'.$line['type']) }} · @endif{{ $line['description'] }}</small></td>
                    @if($identified)
                        <td><bdi>{{ $line['tag'] ?: '—' }}</bdi></td>
                        <td><bdi>{{ $line['serial'] ?: '—' }}</bdi></td>
                    @endif
                    <td>{{ $line['date'] ? Helper::getFormattedDateObject($line['date'], 'date', false) : '—' }}</td>
                    <td>{{ $line['quantity'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @empty
        <p>{{ trans('portal.inventory_empty') }}</p>
    @endforelse
    @if($rows->isNotEmpty())
        <footer>
            @foreach(['employee' => $user->display_name, 'reviewer' => $user->manager?->display_name] as $role => $name)
                <div class="sign">
                    <div><small>{{ trans('portal.'.$role) }}</small><strong>{{ $name }}</strong></div>
                    <span>{{ trans('general.signature') }}</span><span>{{ trans('general.date') }}</span>
                </div>
            @endforeach
        </footer>
    @endif
@endsection
