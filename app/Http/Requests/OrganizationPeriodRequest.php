<?php

namespace App\Http\Requests;

use App\Models\OrganizationPeriod;
use Illuminate\Validation\Rule;

class OrganizationPeriodRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', Rule::in(array_keys(OrganizationPeriod::STATUSES))],
        ];
    }
}
