<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class AcademicLevelRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('academic_levels', 'code')->ignore($this->route('academic_level')),
            ],
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode jenjang wajib diisi.',
            'code.unique' => 'Kode jenjang sudah digunakan.',
            'name.required' => 'Nama jenjang wajib diisi.',
        ];
    }
}
