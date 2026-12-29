<nav class="workspace-account-nav" aria-label="{{ trans('portal.services') }}">
    <a href="{{ route('account.portal') }}"><i class="fas fa-id-card" aria-hidden="true"></i>{{ trans('portal.title') }}</a>
    <a href="{{ route('view-assets') }}"><x-icon type="assets"/>{{ trans('portal.inventory') }}</a>
    <a href="{{ route('account.notifications') }}"><i class="fas fa-bell" aria-hidden="true"></i>{{ trans('portal.center') }}</a>
    @can('viewRequestable', \App\Models\Asset::class)
        <a href="{{ route('requestable-assets') }}"@if(request()->routeIs('requestable-assets')) aria-current="page" @endif>{{ trans('portal.catalog') }}</a>
        <a href="{{ route('account.requested') }}"@if(request()->routeIs('account.requested')) aria-current="page" @endif>{{ trans('portal.catalog_requests') }}</a>
    @endcan
    <a href="{{ route('profile') }}"@if(request()->routeIs('profile')) aria-current="page" @endif>{{ trans('general.editprofile') }}</a>
    @can('self.profile')
        @if (!auth()->user()->ldap_import)
            <a href="{{ route('account.password.index') }}"@if(request()->routeIs('account.password.index')) aria-current="page" @endif>{{ trans('general.changepassword') }}</a>
        @endif
    @endcan
    @can('self.api')
        <a href="{{ route('user.api') }}"@if(request()->routeIs('user.api')) aria-current="page" @endif>{{ trans('general.manage_api_keys') }}</a>
    @endcan
</nav>
