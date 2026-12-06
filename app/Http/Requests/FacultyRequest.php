<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class FacultyRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('faculties', 'code')->ignore($this->route('faculty')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'dean_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode fakultas wajib diisi.',
            'code.unique' => 'Kode fakultas sudah digunakan.',
            'name.required' => 'Nama fakultas wajib diisi.',
        ];
    }
}
