<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Validation\Rule;

class CourseRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'study_program_id' => ['nullable', 'integer', 'exists:study_programs,id'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('courses', 'code')->ignore($this->route('course')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'sks' => ['required', 'integer', 'min:1', 'max:24'],
            'semester_recommended' => ['nullable', 'integer', 'between:1,8'],
            'type' => ['required', Rule::in(array_keys(Course::TYPES))],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode mata kuliah wajib diisi.',
            'code.unique' => 'Kode mata kuliah sudah digunakan.',
            'name.required' => 'Nama mata kuliah wajib diisi.',
            'sks.required' => 'SKS wajib diisi.',
            'sks.min' => 'SKS minimal 1.',
            'sks.max' => 'SKS maksimal 24.',
            'semester_recommended.between' => 'Semester yang disarankan harus antara 1 sampai 8.',
            'type.required' => 'Jenis mata kuliah wajib dipilih.',
        ];
    }
}
