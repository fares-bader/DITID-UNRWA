<?php

namespace App\Http\Requests;

class CmdbPerformanceRequest extends Request
{
    protected $rules = [
        'from' => 'required_with:to|date_format:Y-m-d|before_or_equal:today',
        'to' => 'required_with:from|date_format:Y-m-d|after_or_equal:from|before_or_equal:today',
        'site' => 'nullable|integer|min:1',
        'type_id' => 'nullable|integer|min:1',
        'scope' => 'nullable|in:services,devices',
    ];
}
