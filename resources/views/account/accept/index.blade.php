@extends('layouts/default')

{{-- Page title --}}
@section('title')
{{ trans('portal.acceptance') }}
@parent
@stop

{{-- Account page content --}}
@section('content')
@include('account.styles')
<div class="employee-space">
    <section class="ep-panel">
        <div class="ep-bar">
            <h2><i class="fas fa-signature" aria-hidden="true"></i>{{ trans('portal.acceptance') }} <span class="ep-pill">{{ $acceptances->count() }}</span></h2>
            <div class="ep-actions">
                <a class="btn btn-default btn-sm" href="{{ route('account.portal') }}">{{ trans('portal.title') }}</a>
                <a class="btn btn-default btn-sm" href="{{ route('view-assets') }}">{{ trans('portal.mine') }}</a>
            </div>
        </div>
        @if($acceptances->isEmpty())
            <p class="ep-empty">{{ trans('portal.no_acceptance') }}</p>
        @else
            <div class="table-responsive">
                <table
                  data-cookie-id-table="pendingAcceptances"
                  data-id-table="pendingAcceptances"
                  data-side-pagination="client"
                  data-show-refresh="false"
                  data-sort-order="asc"
                  id="pendingAcceptances"
                  class="table table-striped snipe-table"
                  data-export-options='{
                  "fileName": "my-pending-acceptances-{{ date('Y-m-d') }}",
                  "ignoreColumn": ["actions","image","change","checkbox","checkincheckout","icon"]
                  }'>
            <thead>
              <tr>
                <th scope="col">{{ trans('general.name')}}</th>
                  <th scope="col">{{ trans('portal.kind')}}</th>
                  <th scope="col">{{ trans('general.category')}}</th>
                  <th scope="col">{{ trans('general.qty') }}</th>
                <th scope="col">{{ trans('general.serial')}}</th>
                <th scope="col">{{ trans('table.actions')}}</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($acceptances as $acceptance)
              <tr>
                @if ($acceptance->checkoutable)
                <td>{{ ($acceptance->checkoutable) ? $acceptance->checkoutable->present()->name : '' }}</td>
                <td>{{ $acceptance->checkoutable_item_type }}</td>
                <td>{{ $acceptance->checkoutable_category_name ?? '' }}</td>
                <td>{{ $acceptance->qty ?? '1' }}</td>
                <td>{{ $acceptance->checkoutable instanceof \App\Models\Asset ? $acceptance->checkoutable->serial : '' }}</td>
                <td><a href="{{ route('account.accept.item', $acceptance) }}" class="btn btn-primary btn-sm">{{ trans('general.accept_decline') }}</a></td>
                @else
                <td>{{ trans('portal.unavailable') }}</td>
                <td>{{ trans('general.error_user_company_accept_view') }}</td>
                <td></td><td></td><td></td><td></td>
                @endif
              </tr>
              @endforeach
            </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@stop

@section('moar_scripts')
  @include ('partials.bootstrap-table')
@stop
