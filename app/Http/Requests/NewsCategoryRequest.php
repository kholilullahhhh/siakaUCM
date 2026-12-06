<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class NewsCategoryRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:160', Rule::unique('news_categories', 'slug')->ignore($this->route('news_category'))],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
