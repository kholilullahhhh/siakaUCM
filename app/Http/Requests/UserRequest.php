<?php

namespace App\Http\Requests;

use App\Models\StudyProgram;
use Illuminate\Validation\Validator;

class UserRequest extends BaseRequest
{
    public function rules(): array
    {
        $userId = $this->route('user');

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'role_id' => 'required|exists:roles,id',
            'faculty_id' => 'nullable|integer|exists:faculties,id',
            'study_program_id' => 'nullable|integer|exists:study_programs,id',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        // Password required only on create
        if ($this->isMethod('post')) {
            $rules['password'] = 'required|string|min:6|max:255';
            $rules['email'] .= '|unique:users,email';
        } else {
            // On update, password is optional
            $rules['password'] = 'nullable|string|min:6|max:255';
            $rules['email'] .= '|unique:users,email,'.$userId;
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah digunakan',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 6 karakter',
            'role_id.required' => 'Role wajib dipilih',
            'role_id.exists' => 'Role yang dipilih tidak valid',
            'faculty_id.exists' => 'Fakultas yang dipilih tidak valid',
            'study_program_id.exists' => 'Program studi yang dipilih tidak valid',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->filled('faculty_id') || ! $this->filled('study_program_id')) {
                    return;
                }

                $matches = StudyProgram::query()
                    ->whereKey($this->input('study_program_id'))
                    ->where('faculty_id', $this->input('faculty_id'))
                    ->exists();

                if (! $matches) {
                    $validator->errors()->add('study_program_id', 'Program studi tidak berada di fakultas yang dipilih.');
                }
            },
        ];
    }
}
