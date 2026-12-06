<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StudyProgramRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'academic_level_id' => ['required', 'integer', 'exists:academic_levels,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('study_programs', 'code')->ignore($this->route('study_program')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'head_name' => ['nullable', 'string', 'max:255'],
            'accreditation' => ['nullable', 'string', 'max:50'],
            'total_sks_required' => ['nullable', 'integer', 'min:1', 'max:300'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'faculty_id.required' => 'Fakultas wajib dipilih.',
            'faculty_id.exists' => 'Fakultas yang dipilih tidak valid.',
            'academic_level_id.required' => 'Jenjang akademik wajib dipilih.',
            'academic_level_id.exists' => 'Jenjang akademik yang dipilih tidak valid.',
            'code.required' => 'Kode program studi wajib diisi.',
            'code.unique' => 'Kode program studi sudah digunakan.',
            'name.required' => 'Nama program studi wajib diisi.',
            'total_sks_required.integer' => 'Total SKS harus berupa angka.',
            'total_sks_required.min' => 'Total SKS minimal 1.',
        ];
    }
}
