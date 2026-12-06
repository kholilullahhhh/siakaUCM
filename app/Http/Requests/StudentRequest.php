<?php

namespace App\Http\Requests;

use App\Models\Curriculum;
use App\Models\Student;
use Illuminate\Validation\Rule;

class StudentRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('students', 'user_id')->ignore($this->route('student')),
            ],
            'nim' => [
                'required',
                'string',
                'max:30',
                Rule::unique('students', 'nim')->ignore($this->route('student')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::in(array_keys(Student::GENDERS))],
            'address' => ['nullable', 'string'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'study_program_id' => ['required', 'integer', 'exists:study_programs,id'],
            'curriculum_id' => ['nullable', 'integer', 'exists:curriculums,id'],
            'entry_year' => ['required', 'integer', 'between:1900,2100'],
            'admission_path' => ['nullable', 'string', 'max:50'],
            'entry_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(Student::STATUSES))],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.unique' => 'Akun pengguna tersebut sudah terhubung dengan mahasiswa lain.',
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM sudah digunakan.',
            'name.required' => 'Nama mahasiswa wajib diisi.',
            'study_program_id.required' => 'Program studi wajib dipilih.',
            'entry_year.required' => 'Tahun masuk wajib diisi.',
            'status.required' => 'Status mahasiswa wajib dipilih.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $curriculumId = $this->input('curriculum_id');
            $studyProgramId = $this->input('study_program_id');

            if (! $curriculumId || ! $studyProgramId) {
                return;
            }

            $matches = Curriculum::query()
                ->whereKey($curriculumId)
                ->where('study_program_id', $studyProgramId)
                ->exists();

            if (! $matches) {
                $validator->errors()->add(
                    'curriculum_id',
                    'Kurikulum yang dipilih harus berasal dari program studi mahasiswa.'
                );
            }
        });
    }
}
