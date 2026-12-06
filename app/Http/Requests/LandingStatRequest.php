<?php

namespace App\Http\Requests;

use App\Models\LandingStat;
use Illuminate\Validation\Rule;

class LandingStatRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'source_type' => ['required', Rule::in(['auto', 'manual'])],
            'auto_key' => ['nullable', 'string', Rule::in(array_keys(LandingStat::AUTO_KEYS))],
            'manual_value' => ['nullable', 'string', 'max:100'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'icon' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(array_keys(LandingStat::STATUSES))],
        ];
    }
}
