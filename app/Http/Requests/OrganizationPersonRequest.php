<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class OrganizationPersonRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'full_name' => ['required', 'string', 'max:255'],
            'title_prefix' => ['nullable', 'string', 'max:100'],
            'title_suffix' => ['nullable', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'photo_path' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'employee_number' => ['nullable', 'string', 'max:50', Rule::unique('organization_people', 'employee_number')->ignore($this->route('organization_person'))],
            'email_public' => ['nullable', 'email', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
