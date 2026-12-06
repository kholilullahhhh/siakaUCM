<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class LecturerRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('lecturers', 'user_id')->ignore($this->route('lecturer')),
            ],
            'nidn' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('lecturers', 'nidn')->ignore($this->route('lecturer')),
            ],
            'nip' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('lecturers', 'nip')->ignore($this->route('lecturer')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'study_program_id' => ['required', 'integer', 'exists:study_programs,id'],
            'academic_position' => ['nullable', 'string', 'max:100'],
            'employment_status' => ['nullable', 'string', 'max:50'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.unique' => 'Akun pengguna tersebut sudah terhubung dengan dosen lain.',
            'nidn.unique' => 'NIDN sudah digunakan.',
            'nip.unique' => 'NIP sudah digunakan.',
            'name.required' => 'Nama dosen wajib diisi.',
            'study_program_id.required' => 'Program studi wajib dipilih.',
        ];
    }
}
