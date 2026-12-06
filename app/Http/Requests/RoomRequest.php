<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class RoomRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('rooms', 'code')->ignore($this->route('room')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1'],
            'floor' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'building_id.exists' => 'Gedung yang dipilih tidak valid.',
            'code.required' => 'Kode ruangan wajib diisi.',
            'code.unique' => 'Kode ruangan sudah digunakan.',
            'name.required' => 'Nama ruangan wajib diisi.',
            'capacity.required' => 'Kapasitas ruangan wajib diisi.',
            'capacity.min' => 'Kapasitas ruangan minimal 1.',
        ];
    }
}
