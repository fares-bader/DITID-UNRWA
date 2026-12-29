<?php

namespace App\Http\Requests;

use App\Models\Setting;
use Illuminate\Support\Facades\Gate;

class StoreSharePointSettings extends Request
{
    protected $rules = [
        'sharepoint_method' => ['required', 'string', 'in:local,email,api'],
        'sharepoint_archive_email' => ['exclude_unless:sharepoint_method,email', 'required', 'string', 'email', 'max:191'],
        'sharepoint_tenant_id' => ['exclude_unless:sharepoint_method,api', 'required', 'string', 'max:191'],
        'sharepoint_client_id' => ['exclude_unless:sharepoint_method,api', 'required', 'string', 'max:191'],
        'sharepoint_site_id' => ['exclude_unless:sharepoint_method,api', 'required', 'string', 'max:191'],
        'sharepoint_drive_id' => ['exclude_unless:sharepoint_method,api', 'required', 'string', 'max:191'],
        'sharepoint_client_secret' => ['exclude_unless:sharepoint_method,api', 'string', 'max:4096'],
    ];

    public function authorize(): bool
    {
        return Gate::allows('superuser');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['sharepoint_client_secret'][] = filled(Setting::getSettings()?->sharepoint_client_secret) ? 'nullable' : 'required';

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return trans('admin/settings/sharepoint.fields');
    }
}
