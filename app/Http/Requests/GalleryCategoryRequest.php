<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class GalleryCategoryRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:160', Rule::unique('gallery_categories', 'slug')->ignore($this->route('gallery_category'))],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
