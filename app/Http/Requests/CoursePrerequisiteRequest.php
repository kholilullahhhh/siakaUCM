<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CoursePrerequisiteRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'prerequisite_course_id' => [
                'required',
                'integer',
                'exists:courses,id',
                'different:course_id',
                Rule::unique('course_prerequisites', 'prerequisite_course_id')
                    ->where(fn ($query) => $query->where('course_id', $this->input('course_id')))
                    ->ignore($this->route('course_prerequisite')),
            ],
            'minimum_grade' => ['nullable', 'string', 'max:3'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'Mata kuliah wajib dipilih.',
            'prerequisite_course_id.required' => 'Mata kuliah prasyarat wajib dipilih.',
            'prerequisite_course_id.different' => 'Mata kuliah tidak boleh menjadi prasyarat bagi dirinya sendiri.',
            'prerequisite_course_id.unique' => 'Relasi prasyarat tersebut sudah ada.',
        ];
    }
}
