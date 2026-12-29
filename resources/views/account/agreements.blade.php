@extends('account.print-layout', ['title' => trans('general.eula_long'), 'returnFragment' => '#eulas'])

@section('document')
    <div class="summary">
        <span>{{ trans('portal.agreements_register') }}</span>
        <span>{{ trans('portal.lines') }} {{ $rows->count() }}</span>
    </div>
    @if($rows->isEmpty())
        <p>{{ trans('portal.no_agreements') }}</p>
    @else
        <table>
            <colgroup><col style="width:7%"><col style="width:39%"><col style="width:22%"><col></colgroup>
            <thead>
                <tr>
                    <th>#</th>
                    <th class="start">{{ trans('general.item') }}</th>
                    <th>{{ trans('general.accepted_date') }}</th>
                    <th class="start">{{ trans('general.notes') }}</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $agreement)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="start">
                        <strong><bdi>{{ $agreement->item?->display_name ?: trans('portal.unavailable') }}</bdi></strong>
                        <small><bdi>#{{ $agreement->id }}</bdi>
                            <a class="screen-only" href="{{ route('profile.storedeula.download', ['filename' => $agreement->filename]) }}">{{ trans('general.download') }}</a>
                        </small>
                    </td>
                    <td><bdi>{{ Helper::getFormattedDateObject($agreement->created_at, 'datetime', false) }}</bdi></td>
                    <td class="start" dir="auto">{{ $agreement->note ?: '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
@endsection
