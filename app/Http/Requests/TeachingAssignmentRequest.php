<?php

namespace App\Http\Requests;

use App\Models\TeachingAssignment;
use Illuminate\Validation\Rule;

class TeachingAssignmentRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'class_offering_id' => ['required', 'integer', 'exists:class_offerings,id'],
            'lecturer_id' => ['required', 'integer', 'exists:lecturers,id'],
            'role' => [
                'required',
                Rule::in(array_keys(TeachingAssignment::ROLES)),
                Rule::unique('teaching_assignments', 'role')
                    ->where(function ($query) {
                        $query->where('class_offering_id', $this->input('class_offering_id'))
                            ->where('lecturer_id', $this->input('lecturer_id'));
                    })
                    ->ignore($this->route('teaching_assignment')),
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_offering_id.required' => 'Kelas wajib dipilih.',
            'lecturer_id.required' => 'Dosen pengampu wajib dipilih.',
            'role.required' => 'Peran dosen wajib dipilih.',
            'role.unique' => 'Dosen tersebut sudah memiliki peran yang sama pada kelas ini.',
        ];
    }
}
