<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ClassTypeRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('class_types', 'code')->ignore($this->route('class_type')),
            ],
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode jenis kelas wajib diisi.',
            'code.unique' => 'Kode jenis kelas sudah digunakan.',
            'name.required' => 'Nama jenis kelas wajib diisi.',
        ];
    }
}
