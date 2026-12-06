<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CurriculumCourseRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'curriculum_id' => ['required', 'integer', 'exists:curriculums,id'],
            'course_id' => [
                'required',
                'integer',
                'exists:courses,id',
                Rule::unique('curriculum_courses', 'course_id')
                    ->where(fn ($query) => $query->where('curriculum_id', $this->input('curriculum_id')))
                    ->ignore($this->route('curriculum_course')),
            ],
            'semester_no' => ['required', 'integer', 'between:1,8'],
            'is_required' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'curriculum_id.required' => 'Kurikulum wajib dipilih.',
            'course_id.required' => 'Mata kuliah wajib dipilih.',
            'course_id.unique' => 'Mata kuliah tersebut sudah ada pada kurikulum ini.',
            'semester_no.required' => 'Semester wajib diisi.',
            'semester_no.between' => 'Semester harus antara 1 sampai 8.',
        ];
    }
}
