<?php

namespace App\Http\Requests;

use App\Models\CampusFacility;
use Illuminate\Validation\Rule;

class CampusFacilityRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'image_path' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(array_keys(CampusFacility::STATUSES))],
        ];
    }
}
