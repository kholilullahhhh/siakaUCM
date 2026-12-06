<?php

namespace App\Http\Requests;

use App\Models\OrganizationPosition;
use Illuminate\Validation\Rule;

class OrganizationPositionRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'organization_period_id' => ['required', 'integer', 'exists:organization_periods,id'],
            'parent_id' => ['nullable', 'integer', 'exists:organization_positions,id'],
            'position_name' => ['required', 'string', 'max:255'],
            'position_code' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('organization_positions', 'position_code')
                    ->where(fn ($query) => $query->where('organization_period_id', $this->input('organization_period_id')))
                    ->ignore($this->route('organization_position')),
            ],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(array_keys(OrganizationPosition::STATUSES))],
        ];
    }
}
