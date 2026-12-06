<?php

namespace App\Http\Requests;

class StudentAcademicAdvisorRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'lecturer_id' => ['required', 'integer', 'exists:lecturers,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Mahasiswa wajib dipilih.',
            'lecturer_id.required' => 'Dosen wali wajib dipilih.',
            'academic_year_id.required' => 'Tahun akademik wajib dipilih.',
        ];
    }
}
