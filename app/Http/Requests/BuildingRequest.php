<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class BuildingRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('buildings', 'code')->ignore($this->route('building')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode gedung wajib diisi.',
            'code.unique' => 'Kode gedung sudah digunakan.',
            'name.required' => 'Nama gedung wajib diisi.',
        ];
    }
}
