<?php

namespace App\Http\Requests;

use App\Models\Student;
use Illuminate\Validation\Rule;

class StudentAcademicHistoryRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'study_program_id' => ['required', 'integer', 'exists:study_programs,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'status' => ['nullable', Rule::in(array_keys(Student::STATUSES))],
            'decision_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'effective_date' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Mahasiswa wajib dipilih.',
            'study_program_id.required' => 'Program studi wajib dipilih.',
            'effective_date.required' => 'Tanggal berlaku wajib diisi.',
        ];
    }
}
