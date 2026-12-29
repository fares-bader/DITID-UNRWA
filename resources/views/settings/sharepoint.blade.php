@extends('layouts/default')

@section('title', trans('admin/settings/sharepoint.title'))

@section('content')
    @php
        $method = old('sharepoint_method', $snipeSettings->sharepoint_method ?? 'local');
        $labels = trans('admin/settings/sharepoint.fields');
        $locked = config('app.lock_passwords');
        $hasSecret = filled($snipeSettings->sharepoint_client_secret);
    @endphp

    <x-container class="col-sm-10 col-sm-offset-1 col-md-8 col-md-offset-2">
        <x-form :route="route('settings.sharepoint.save')">
            <x-box>
                <x-slot:header>
                    <i class="fab fa-microsoft text-info" aria-hidden="true"></i> {{ trans('admin/settings/sharepoint.title') }}
                </x-slot:header>

                <x-demo-callout />

                <fieldset class="col-md-12" @disabled($locked)>
                    <p>{{ trans('admin/settings/sharepoint.description') }}</p>
                    <x-form.row name="sharepoint_method" :label="$labels['sharepoint_method']" input_div_class="col-md-8">
                        <x-slot:input>
                            <x-input.select id="sharepoint_method" name="sharepoint_method" class="form-control"
                                :options="trans('admin/settings/sharepoint.methods')" :selected="$method" :disabled="$locked" required />
                        </x-slot:input>
                    </x-form.row>

                    <fieldset data-method="email" @if ($method !== 'email') hidden disabled @endif>
                        <x-form.row name="sharepoint_archive_email" :label="$labels['sharepoint_archive_email']"
                            :help_text="trans('admin/settings/sharepoint.email_help')" input_div_class="col-md-8">
                            <x-slot:input>
                                <x-input.text type="email" id="sharepoint_archive_email" name="sharepoint_archive_email"
                                    :value="old('sharepoint_archive_email', $snipeSettings->sharepoint_archive_email)" dir="ltr" maxlength="191" required />
                            </x-slot:input>
                        </x-form.row>
                    </fieldset>

                    <fieldset data-method="api" @if ($method !== 'api') hidden disabled @endif>
                        <p class="help-block">{{ trans('admin/settings/sharepoint.api_help') }}</p>
                        @foreach (['sharepoint_tenant_id', 'sharepoint_client_id', 'sharepoint_site_id', 'sharepoint_drive_id'] as $field)
                            <x-form.row :name="$field" :label="$labels[$field]" input_div_class="col-md-8">
                                <x-slot:input>
                                    <x-input.text :id="$field" :name="$field" :value="old($field, $snipeSettings->{$field})"
                                        dir="ltr" maxlength="191" required />
                                </x-slot:input>
                            </x-form.row>
                        @endforeach

                        <x-form.row name="sharepoint_client_secret" :label="$labels['sharepoint_client_secret']"
                            :help_text="$hasSecret ? trans('admin/settings/sharepoint.secret_help') : null" input_div_class="col-md-8">
                            <x-slot:input>
                                <x-input.text type="password" id="sharepoint_client_secret" name="sharepoint_client_secret"
                                    dir="ltr" autocomplete="new-password" maxlength="4096" :required="! $hasSecret" />
                            </x-slot:input>
                        </x-form.row>
                    </fieldset>
                </fieldset>

                <x-slot:customfooter>
                    <div class="box-footer text-right">
                        <a class="btn btn-link" href="{{ route('settings.index') }}">{{ trans('general.cancel') }}</a>
                        <x-button.submit class="btn-success" :disabled="$locked" />
                    </div>
                </x-slot:customfooter>
            </x-box>
        </x-form>
    </x-container>
@endsection

@section('moar_scripts')
    <script nonce="{{ csrf_token() }}">
        $(function () {
            $('#sharepoint_method').on('change', function () {
                const method = this.value;
                $(this.form).find('fieldset[data-method]').each(function () {
                    this.hidden = this.disabled = this.dataset.method !== method;
                });
            }).trigger('change');
        });
    </script>
@endsection
