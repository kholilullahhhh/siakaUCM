<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class AcademicYearRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('academic_years', 'code')->ignore($this->route('academic_year')),
            ],
            'name' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode tahun akademik wajib diisi.',
            'code.unique' => 'Kode tahun akademik sudah digunakan.',
            'name.required' => 'Nama tahun akademik wajib diisi.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
