@extends('layouts/default')

{{-- Page title --}}
@section('title')
{{ auth()->id() == $user->id ? trans('portal.mine') : trans('general.assigned_to', ['name' => $user->display_name]) }}
@parent
@stop

{{-- Account page content --}}
@section('content')
    @include('account.styles')
    @php($personal = auth()->id() == $user->id)
    <div class="employee-space">
    <header class="ep-panel ep-bar ep-identity">
        <div class="ep-person">
            <img src="{{ $user->present()->gravatar() }}" alt="" width="48" height="48">
            <div><h2>{{ $user->display_name }}</h2><small>{{ collect([$user->employee_num, $user->department?->name, $user->userloc?->name])->filter()->join(' · ') }}</small></div>
        </div>
        <div class="ep-actions hidden-print">
            <a class="btn btn-default btn-sm" href="{{ route('account.portal') }}"><i class="fas fa-home" aria-hidden="true"></i>{{ trans('portal.title') }}</a>
            @if($personal)
                <a class="btn btn-primary btn-sm" href="{{ route('profile.print') }}" target="_blank" rel="noopener"><i class="fas fa-print" aria-hidden="true"></i>{{ trans('portal.print_all') }}</a>
            @endif
        </div>
    </header>

    @if ($personal && ($acceptanceQuantity = \App\Models\CheckoutAcceptance::forUser(auth()->user())->pending()->count()))
        <a class="ep-panel ep-bar" href="{{ route('account.accept') }}">
            <strong><i class="fas fa-signature" aria-hidden="true"></i>{{ trans('portal.acceptance') }}</strong>
            <span class="ep-pill">{{ $acceptanceQuantity }}</span>
        </a>
    @endif

{{-- Manager View Dropdown --}}
@if (isset($settings) && $settings->manager_view_enabled && isset($subordinates) && $subordinates->count() > 1)
  <div class="hidden-print">
    <div class="col-md-12">
      <form method="GET" action="{{ route('view-assets') }}" class="pull-right" role="form">
        <div class="form-group" style="margin-bottom: 0;">
          <label for="user_id" class="control-label" style="margin-right: 10px;">
            {{ trans('general.view_user_assets') }}:
          </label>
          <select name="user_id" id="user_id" class="form-control select2" onchange="this.form.submit()" style="width: 250px; display: inline-block;">
            @foreach ($subordinates as $subordinate)
              <option value="{{ $subordinate->id }}" {{ (int)$selectedUserId === (int)$subordinate->id ? ' selected' : '' }}>
                {{ $subordinate->display_name }}
                @if ($subordinate->id == auth()->id())
                  ({{ trans('general.me') }})
                @endif
              </option>
            @endforeach
          </select>
        </div>
      </form>
    </div>
  </div>
@endif

    <div class="nav-tabs-custom ep-tabs">
        <ul class="nav nav-tabs hidden-print">
            @foreach(['inventory' => ['layer-group', trans('portal.inventory')], 'assets' => ['laptop', trans('general.assets')], 'accessories' => ['headphones', trans('general.accessories')], 'consumables' => ['box-open', trans('general.consumables')], 'licenses' => ['key', trans('general.licenses')], 'eulas' => ['file-contract', trans('general.eula_long')], 'details' => ['user', trans('portal.profile')]] as $id => [$icon, $label])
                <li @class(['active' => $loop->first])>
                    <a href="#{{ $id }}" data-toggle="tab" title="{{ $label }}" aria-label="{{ $label }}" data-tooltip="true">
                        <i class="fas fa-{{ $icon }}" aria-hidden="true"></i>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="tab-content">
          <div class="tab-pane active" id="inventory">
            @include('account.inventory')
          </div>
          <div class="tab-pane" id="details">
            <div class="ep-bar">
                <h2>{{ trans('portal.profile') }}</h2>
                @if($personal)
                    <div class="ep-actions hidden-print">
                        @can('self.profile')
                            <a class="btn btn-default btn-sm" href="{{ route('profile') }}">{{ trans('general.editprofile') }}</a>
                            @if(!$user->ldap_import)
                                <a class="btn btn-default btn-sm" href="{{ route('account.password.index') }}">{{ trans('general.changepassword') }}</a>
                            @endif
                        @endcan
                        @can('self.api')
                            <a class="btn btn-default btn-sm" href="{{ route('user.api') }}">{{ trans('general.manage_api_keys') }}</a>
                        @endcan
                        <form action="{{ route('profile.email_assets') }}" method="POST">
                            @csrf
                            <button class="btn btn-default btn-sm" @disabled(!$user->email)>{{ trans('admin/users/general.email_assigned') }}</button>
                        </form>
                    </div>
                @endif
            </div>
            <div class="row-new-striped">

                  <div class="row">
                    <!-- name -->

                    <div class="col-md-3 col-sm-2">
                      {{ trans('admin/users/table.name') }}
                    </div>
                    <div class="col-md-9 col-sm-2">
                      {{ $user->display_name }}
                    </div>

                  </div>



                  <!-- company -->
                    @if ($user->companies->isNotEmpty())
                    <div class="row">

                      <div class="col-md-3">
                          {{ trans_choice('general.companies_var', $user->companies->count()) }}
                      </div>
                      <div class="col-md-9">
                          @foreach ($user->companies as $userCompany)
                              <span class="label label-light">{!! $userCompany->present()->formattedNameLink !!}</span>
                              @if (!$loop->last)
                                  &nbsp;
                              @endif
                          @endforeach
                      </div>

                    </div>

                  @endif

                  <!-- username -->
                  <div class="row">

                    <div class="col-md-3">
                      {{ trans('admin/users/table.username') }}
                    </div>
                    <div class="col-md-9">

                      @if ($user->isSuperUser())
                        <label class="label label-danger"><i class="fas fa-crown" title="superuser"></i></label>&nbsp;
                      @elseif ($user->hasAccess('admin'))
                        <label class="label label-warning"><i class="fas fa-crown" title="admin"></i></label>&nbsp;
                      @endif
                      {{ $user->username }}

                    </div>

                  </div>

                  <!-- address -->
                  @if (($user->address) || ($user->city) || ($user->state) || ($user->country))
                    <div class="row">
                      <div class="col-md-3">
                        {{ trans('general.address') }}
                      </div>
                      <div class="col-md-9">

                        @if ($user->address)
                          {{ $user->address }} <br>
                        @endif
                        @if ($user->city)
                          {{ $user->city }}
                        @endif
                        @if ($user->state)
                          {{ $user->state }}
                        @endif
                        @if ($user->country)
                          {{ $user->country }}
                        @endif
                        @if ($user->zip)
                          {{ $user->zip }}
                        @endif

                      </div>
                    </div>
                  @endif

                  @if ($user->jobtitle)
                    <!-- jobtitle -->
                    <div class="row">

                      <div class="col-md-3">
                        {{ trans('admin/users/table.job') }}
                      </div>
                      <div class="col-md-9">
                        {{ $user->jobtitle }}
                      </div>

                    </div>
                  @endif

                  @if ($user->employee_num)
                    <!-- employee_num -->
                    <div class="row">

                      <div class="col-md-3">
                        {{ trans('admin/users/table.employee_num') }}
                      </div>
                      <div class="col-md-9">
                        {{ $user->employee_num }}
                      </div>

                    </div>
                  @endif

                  @if ($user->manager)
                    <!-- manager -->
                    <div class="row">

                      <div class="col-md-3">
                        {{ trans('admin/users/table.manager') }}
                      </div>
                      <div class="col-md-9">
                          {!!  $user->manager?->present()->formattedNameLink !!}
                      </div>

                    </div>

                  @endif


                  @if ($user->email)
                    <!-- email -->
                    <div class="row">
                      <div class="col-md-3">
                        {{ trans('admin/users/table.email') }}
                      </div>
                      <div class="col-md-9">
                        <a href="mailto:{{ $user->email }}"><x-icon type="email" /> {{ $user->email }}</a>
                      </div>
                    </div>
                  @endif

                  @if ($user->website)
                    <!-- website -->
                    <div class="row">
                      <div class="col-md-3">
                        {{ trans('general.website') }}
                      </div>
                      <div class="col-md-9">
                        <a href="{{ $user->website }}" target="_blank"><x-icon type="external-link" /> {{ $user->website }}</a>
                      </div>
                    </div>
                  @endif

                  @if ($user->phone)
                    <!-- phone -->
                    <div class="row">
                      <div class="col-md-3">
                        {{ trans('admin/users/table.phone') }}
                      </div>
                      <div class="col-md-9">
                        <a href="tel:{{ $user->phone }}"><x-icon type="phone" /> {{ $user->phone }}</a>
                      </div>
                    </div>
                  @endif

                @if ($user->mobile)
                    <!-- phone -->
                    <div class="row">
                        <div class="col-md-3">
                            {{ trans('admin/users/table.mobile') }}
                        </div>
                        <div class="col-md-9">
                            <a href="tel:{{ $user->mobile }}" data-tooltip="true" title="{{ trans('general.call') }}">
                                <x-icon type="mobile" />
                                {{ $user->mobile }}</a>
                        </div>
                    </div>
                @endif

                  @if ($user->userloc)
                    <!-- location -->
                    <div class="row">
                      <div class="col-md-3">
                        {{ trans('admin/users/table.location') }}
                      </div>
                      <div class="col-md-9">
                          {!!  $user->userloc->present()->formattedNameLink !!}
                      </div>
                    </div>
                  @endif

                  <!-- last login -->
                  <div class="row">
                    <div class="col-md-3">
                      {{ trans('general.last_login') }}
                    </div>
                    <div class="col-md-9">
                      {{ \App\Helpers\Helper::getFormattedDateObject($user->last_login, 'datetime', false) }}
                    </div>
                  </div>


                  @if ($user->department)
                    <!-- empty -->
                    <div class="row">
                      <div class="col-md-3">
                        {{ trans('portal.department') }}
                      </div>
                      <div class="col-md-9">
                          {!!  $user->department->present()->formattedNameLink !!}
                      </div>
                    </div>
                  @endif

                  @if ($user->created_at)
                    <!-- created at -->
                    <div class="row">
                      <div class="col-md-3">
                        {{ trans('general.created_at') }}
                      </div>
                      <div class="col-md-9">
                        {{ \App\Helpers\Helper::getFormattedDateObject($user->created_at, 'datetime')['formatted']}}
                      </div>
                    </div>
                  @endif

            </div>
          </div>
          <div class="tab-pane" id="assets">
            <div class="ep-bar ep-table-title">
                <h2 id="assets-title">{{ trans('general.assets') }}</h2>
            </div>
            <!-- checked out assets table -->

            <table aria-labelledby="assets-title"
                  data-cookie-id-table="userAssignedAssets"
                  data-id-table="userAssets"
                  data-side-pagination="client"
                  data-show-footer="true"
                  data-sort-order="asc"
                  id="userAssets"
                  class="table table-striped snipe-table"
                  data-export-options='{
                  "fileName": "my-assets-{{ date('Y-m-d') }}",
                  "ignoreColumn": ["actions","image","change","checkbox","checkincheckout","icon"]
                  }'>

                    <thead>
                    <tr>
                      <th scope="col" class="col-md-1">
                        #
                      </th>
                      <th scope="col">
                        {{ trans('general.image') }}
                      </th>
                      <th scope="col" data-switchable="true" data-visible="true">
                        {{ trans('general.category') }}
                      </th>
                      <th scope="col" data-switchable="true" data-visible="true">
                        {{ trans('admin/hardware/table.asset_tag') }}
                      </th>
                      <th scope="col" data-switchable="true" data-visible="false">
                        {{ trans('general.name') }}
                      </th>
                      <th scope="col" data-switchable="true" data-visible="false">
                        {{ trans('general.status') }}
                      </th>
                      <th scope="col" data-switchable="true" data-visible="true">
                        {{ trans('admin/hardware/table.asset_model') }}
                      </th>
                      <th scope="col" data-switchable="true" data-visible="false">
                        {{ trans('general.model_no') }}
                      </th>
                      <th scope="col" data-switchable="true" data-visible="true">
                        {{ trans('admin/hardware/table.serial') }}
                      </th>
                        <th scope="col" data-switchable="true" data-visible="true">
                            {{ trans('general.manufacturer') }}
                        </th>
                      <th scope="col" data-switchable="true" data-visible="false">
                        {{ trans('admin/hardware/form.default_location') }}
                      </th>
                      <th scope="col" data-switchable="true" data-visible="false">
                        {{ trans('general.location') }}
                      </th>
                      <th scope="col"  data-switchable="true" data-visible="true">
                        {{ trans('admin/hardware/form.expected_checkin') }}
                      </th>
                      @can('self.view_purchase_cost')
                        <th scope="col" data-footer-formatter="sumFormatter" data-fieldname="purchase_cost">
                          {{ trans('general.purchase_cost') }}
                        </th>
                      @endcan
                      <th scope="col" data-switchable="true" data-visible="true">
                        {{ trans('admin/hardware/form.eol_date') }}
                      </th>
                      <th scope="col" data-switchable="true" data-visible="false">
                        {{ trans('general.last_audit') }}
                      </th>
                      <th scope="col" data-switchable="true" data-visible="false">
                        {{ trans('general.next_audit_date') }}
                      </th>
                    <th scope="col" data-switchable="true" data-visible="false" data-formatter="trueFalseFormatter">
                        {{ trans('general.byod') }}
                    </th>

                      @foreach ($field_array as $db_column => $field_name)
                        <th scope="col" data-switchable="true" data-visible="true">{{ $field_name }}</th>
                      @endforeach

                    </tr>

                    </thead>
                    <tbody>
                    @foreach ($user->assets as $asset)
                      <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                          @if (($asset->image) && ($asset->image!=''))
                            <img src="{{ Storage::disk('public')->url(app('assets_upload_path').e($asset->image)) }}" style="max-height: 30px; width: auto" class="img-responsive" alt="">
                          @elseif (($asset->model) && ($asset->model->image!=''))
                            <img src="{{ Storage::disk('public')->url(app('models_upload_path').e($asset->model->image)) }}" style="max-height: 30px; width: auto" class="img-responsive" alt="">
                          @endif
                        </td>
                        <td>
                          @if (($asset->model) && ($asset->model->category))
                         {!! $asset->model->category->present()->formattedNameLink  !!}
                          @endif
                        </td>
                        <td>
                          {{ $asset->asset_tag }}
                        </td>
                        <td>
                          {{ $asset->name }}
                        </td>
                        <td>
                          <x-icon type="circle-solid" class="text-blue" />
                            {{ $asset->status?->name }}
                          <label class="label label-default">{{ trans('general.deployed') }}</label>
                        </td>
                        <td>
                            {!!  ($asset->model) ? $asset->model->present()->formattedNameLink : trans('general.deleted') !!}
                        </td>
                        <td>
                          {{ $asset->model?->model_number }}
                        </td>
                        <td>
                          {{ $asset->serial }}
                        </td>
                          <td>
                              @if (($asset->model) && ($asset->model->manufacturer))
                                  {!! $asset->model->manufacturer->present()->formattedNameLink  !!}
                              @endif
                          </td>
                        <td>
                            {!!  ($asset->defaultLoc) ? $asset->defaultLoc->present()->formattedNameLink : '' !!}

                        </td>
                        <td>
                            {!!  ($asset->location) ? $asset->location->present()->formattedNameLink : '' !!}
                        </td>
                        <td>
                          {{ ($asset->expected_checkin) ? $asset->expected_checkin_formatted_date : '' }}
                        </td>
                        @can('self.view_purchase_cost')
                        <td>
                          {!! Helper::formatCurrencyOutput($asset->purchase_cost) !!}
                        </td>
                        @endcan

                        <td>
                          {{ ($asset->asset_eol_date != '') ? Helper::getFormattedDateObject($asset->asset_eol_date, 'date', false) : null }}
                        </td>

                        <td>
                          {{ Helper::getFormattedDateObject($asset->last_audit_date, 'datetime', false) }}
                        </td>
                        <td>
                          {{ Helper::getFormattedDateObject($asset->next_audit_date, 'date', false) }}
                        </td>

                          <td>
                              {{ $asset->byod }}
                          </td>

                        @foreach ($field_array as $db_column => $field_value)
                          <td>
                            {{ $asset->{$db_column} }}
                          </td>
                        @endforeach

                      </tr>

                    @endforeach
                    </tbody>
                  </table>
          </div><!-- /asset -->


          <div class="tab-pane" id="licenses">
            <div class="ep-bar ep-table-title">
                <h2 id="licenses-title">{{ trans('general.licenses') }}</h2>
            </div>

              <table aria-labelledby="licenses-title"
                      data-cookie-id-table="userLicenses"
                      data-id-table="userLicenses"
                      data-side-pagination="client"
                      data-show-refresh="false"
                      data-sort-order="asc"
                      id="userLicenses"
                      class="table table-striped snipe-table"
                      data-export-options='{
                    "fileName": "my-licenses-{{ date('Y-m-d') }}",
                    "ignoreColumn": ["actions","image","change","checkbox","checkincheckout","icon"]
                    }'>

                <thead>
                <tr>
                  <th scope="col" class="col-md-2">{{ trans('general.name') }}</th>
                  <th scope="col" class="col-md-4">{{ trans('admin/licenses/form.license_key') }}</th>
                  <th scope="col" class="col-md-2">{{ trans('admin/licenses/form.to_name') }}</th>
                  <th scope="col" class="col-md-2">{{ trans('admin/licenses/form.to_email') }}</th>
                  <th scope="col" class="col-md-2">{{ trans('general.category') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($user->licenses as $license)
                  <tr>
                    <td>
                      {{ $license->name }}
                    </td>
                    <td>
                      @can('viewKeys', $license)
                        <code class="single-line"><span class="js-copy-link" data-clipboard-target=".js-copy-key-{{ $license->id }}" aria-hidden="true" data-tooltip="true" data-placement="top" title="{{ trans('general.copy_to_clipboard') }}"><span class="js-copy-key-{{ $license->id }}">{{ $license->serial }}</span></span></code>
                      @else
                        ------------
                      @endcan
                    </td>
                    <td>
                      @can('viewKeys', $license)
                        {{ $license->license_name }}
                      @else
                        ------------
                      @endcan
                    </td>
                      <td>
                      @can('viewKeys', $license)
                         {{$license->license_email}}
                      @else
                          ------------
                     @endcan
                     </td>

                    <td>{!!  ($license->category) ? $license->category->present()->formattedNameLink : trans('general.deleted') !!}</td>
                  </tr>
                @endforeach
                </tbody>
              </table>
          </div>

          <div class="tab-pane" id="accessories">
            <div class="ep-bar ep-table-title">
                <h2 id="accessories-title">{{ trans('general.accessories') }}</h2>
            </div>
              <table aria-labelledby="accessories-title"
                      data-cookie-id-table="userAccessoryTable"
                      data-id-table="userAccessoryTable"
                      id="userAccessoryTable"
                      data-side-pagination="client"
                      data-show-footer="true"
                      data-show-refresh="false"
                      data-sort-order="asc"
                      data-sort-name="name"
                      class="table table-striped snipe-table table-hover"
                      data-export-options='{
                    "fileName": "export-accessory-{{ str_slug($user->username) }}-{{ date('Y-m-d') }}",
                    "ignoreColumn": ["actions","image","change","checkbox","checkincheckout","delete","download","icon"]
                    }'>


                <thead>
                <tr>
                  <th scope="col" class="col-md-5">{{ trans('general.name') }}</th>
                  @can('self.view_purchase_cost')
                    <th scope="col" class="col-md-6" data-footer-formatter="sumFormatter" data-fieldname="purchase_cost">{{ trans('general.purchase_cost') }}</th>
                  @endcan
                </tr>
                </thead>
                <tbody>
                @foreach ($user->accessories as $accessory)
                  <tr>
                    <td>{{ $accessory->name }}</td>
                    @can('self.view_purchase_cost')
                      <td>
                        {!! Helper::formatCurrencyOutput($accessory->lastOrderDefaults()['unit_cost'] ?? null) !!}
                      </td>
                    @endcan

                  </tr>
                @endforeach
                </tbody>
              </table>
          </div><!-- /accessories-tab -->

          <div class="tab-pane" id="consumables">
            <div class="ep-bar ep-table-title">
                <h2 id="consumables-title">{{ trans('general.consumables') }}</h2>
            </div>
              <table aria-labelledby="consumables-title"
                      data-cookie-id-table="userConsumableTable"
                      data-id-table="userConsumableTable"
                      id="userConsumableTable"
                      data-side-pagination="client"
                      data-show-footer="true"
                      data-show-refresh="false"
                      data-sort-order="asc"
                      data-sort-name="name"
                      class="table table-striped snipe-table table-hover"
                      data-export-options='{
                    "fileName": "export-consumable-{{ str_slug($user->username) }}-{{ date('Y-m-d') }}",
                    "ignoreColumn": ["actions","image","change","checkbox","checkincheckout","delete","download","icon"]
                    }'>

                <thead>
                <tr>
                  <th scope="col" class="col-md-3">{{ trans('general.name') }}</th>
                  @can('self.view_purchase_cost')
                    <th scope="col" class="col-md-2" data-footer-formatter="sumFormatter" data-fieldname="purchase_cost">{{ trans('general.purchase_cost') }}</th>
                  @endcan
                  <th scope="col" class="col-md-2">{{ trans('general.date') }}</th>
                  <th scope="col" class="col-md-5">{{ trans('general.notes') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($user->consumables as $consumable)
                  <tr>
                    <td>{{ $consumable->name }}</td>
                    @can('self.view_purchase_cost')
                      <td>
                        {!! Helper::formatCurrencyOutput($consumable->lastOrderDefaults()['unit_cost'] ?? null) !!}
                      </td>
                    @endcan
                    <td>{{ Helper::getFormattedDateObject($consumable->pivot->created_at, 'datetime',  false) }}</td>
                    <td>{{ $consumable->pivot->note }}</td>
                  </tr>
                @endforeach
                </tbody>
              </table>
          </div><!-- /consumables-tab -->
          <div class="tab-pane" id="eulas">
            <div class="ep-bar ep-table-title">
                <h2 id="eulas-title">{{ trans('general.eula_long') }}</h2>
                @if($personal)
                    <a class="btn btn-primary btn-sm" href="{{ route('profile.print.agreements') }}" target="_blank" rel="noopener"><i class="fas fa-print" aria-hidden="true"></i>{{ trans('portal.print_agreements') }}</a>
                @endif
            </div>
            <table aria-labelledby="eulas-title"
                    data-cookie-id-table="userEULATable"
                    data-id-table="userEULATable"
                    id="userEULATable"
                    data-side-pagination="client"
                    data-show-footer="true"
                    data-show-refresh="false"
                    data-sort-order="asc"
                    data-sort-name="name"
                    class="table table-striped snipe-table table-hover"
                    data-url="{{ route('api.self.eulas', $personal ? [] : ['user_id' => $selectedUserId]) }}"
                    data-export-options='{
                    "fileName": "export-eula-{{ str_slug($user->username) }}-{{ date('Y-m-d') }}",
                    "ignoreColumn": ["actions","image","change","checkbox","checkincheckout","delete","purchasecost", "icon"]
                    }'>

              <thead>
              <tr>
                <th scope="col" data-visible="true" data-field="icon" style="width: 40px;" class="hidden-xs" data-formatter="iconFormatter">{{ trans('admin/hardware/table.icon') }}</th>
                <th scope="col" data-visible="true" data-field="item.name">{{ trans('general.item') }}</th>
                <th scope="col" data-visible="true" data-field="created_at" data-sortable="true" data-formatter="dateDisplayFormatter">{{ trans('general.accepted_date') }}</th>
                <th scope="col" data-field="note">{{ trans('general.notes') }}</th>
                <th scope="col" data-field="url" data-formatter="downloadFormatter">{{ trans('general.download') }}</th>
              </tr>
              </thead>
            </table>
          </div><!-- /eulas-tab -->
        </div><!-- /.tab-content -->
    </div>
    </div>
@stop

@section('moar_scripts')
  @include ('partials.bootstrap-table')
@stop
