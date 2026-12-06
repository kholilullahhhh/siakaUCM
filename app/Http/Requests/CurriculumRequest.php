<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CurriculumRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'study_program_id' => ['required', 'integer', 'exists:study_programs,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('curriculums', 'code')->ignore($this->route('curriculum')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'study_program_id.required' => 'Program studi wajib dipilih.',
            'academic_year_id.required' => 'Tahun akademik wajib dipilih.',
            'code.required' => 'Kode kurikulum wajib diisi.',
            'code.unique' => 'Kode kurikulum sudah digunakan.',
            'name.required' => 'Nama kurikulum wajib diisi.',
        ];
    }
}
