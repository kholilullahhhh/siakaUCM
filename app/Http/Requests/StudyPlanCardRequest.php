<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StudyPlanCardRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'student_id' => [
                'required',
                'integer',
                'exists:students,id',
                Rule::unique('study_plan_cards', 'student_id')
                    ->where(fn ($query) => $query->where('semester_id', $this->input('semester_id')))
                    ->ignore($this->route('study_plan_card')),
            ],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'academic_advisor_id' => ['nullable', 'integer', 'exists:lecturers,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Mahasiswa wajib dipilih.',
            'student_id.unique' => 'Mahasiswa sudah memiliki KRS pada semester tersebut.',
            'semester_id.required' => 'Semester wajib dipilih.',
        ];
    }
}
