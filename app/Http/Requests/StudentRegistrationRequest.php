<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StudentRegistrationRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'student_id' => [
                'required',
                'integer',
                'exists:students,id',
                Rule::unique('student_registrations', 'student_id')
                    ->where(fn ($query) => $query->where('semester_id', $this->input('semester_id')))
                    ->ignore($this->route('student_registration')),
            ],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Mahasiswa wajib dipilih.',
            'student_id.unique' => 'Mahasiswa sudah memiliki registrasi pada semester tersebut.',
            'semester_id.required' => 'Semester wajib dipilih.',
        ];
    }
}
