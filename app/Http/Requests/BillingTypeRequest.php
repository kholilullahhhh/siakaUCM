<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class BillingTypeRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('billing_types', 'code')->ignore($this->route('billing_type')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode jenis tagihan wajib diisi.',
            'code.unique' => 'Kode jenis tagihan sudah digunakan.',
            'name.required' => 'Nama jenis tagihan wajib diisi.',
            'default_amount.required' => 'Nominal default wajib diisi.',
        ];
    }
}
