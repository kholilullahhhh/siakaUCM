<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ClassOfferingRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'study_program_id' => ['required', 'integer', 'exists:study_programs,id'],
            'curriculum_id' => ['nullable', 'integer', 'exists:curriculums,id'],
            'class_type_id' => ['nullable', 'integer', 'exists:class_types,id'],
            'class_code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('class_offerings', 'class_code')
                    ->where(function ($query) {
                        $query->where('semester_id', $this->input('semester_id'))
                            ->where('course_id', $this->input('course_id'))
                            ->where('study_program_id', $this->input('study_program_id'));
                    })
                    ->ignore($this->route('class_offering')),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'semester_id.required' => 'Semester wajib dipilih.',
            'course_id.required' => 'Mata kuliah wajib dipilih.',
            'study_program_id.required' => 'Program studi target wajib dipilih.',
            'class_code.required' => 'Kode kelas wajib diisi.',
            'class_code.unique' => 'Kode kelas tersebut sudah digunakan pada semester, mata kuliah, dan prodi yang sama.',
            'capacity.required' => 'Kapasitas kelas wajib diisi.',
            'capacity.min' => 'Kapasitas kelas minimal 1.',
        ];
    }
}
