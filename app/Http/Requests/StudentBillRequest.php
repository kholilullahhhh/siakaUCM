<?php

namespace App\Http\Requests;

use App\Models\StudentBill;
use Illuminate\Validation\Rule;

class StudentBillRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'student_id' => [
                'required',
                'integer',
                'exists:students,id',
                Rule::unique('student_bills', 'student_id')
                    ->where(fn ($query) => $query->where('semester_id', $this->input('semester_id'))->where('billing_type_id', $this->input('billing_type_id')))
                    ->ignore($this->route('student_bill')),
            ],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'billing_type_id' => ['required', 'integer', 'exists:billing_types,id'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(array_keys(StudentBill::STATUSES))],
            'description' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Mahasiswa wajib dipilih.',
            'student_id.unique' => 'Tagihan tersebut sudah ada untuk mahasiswa, semester, dan jenis tagihan ini.',
            'semester_id.required' => 'Semester wajib dipilih.',
            'billing_type_id.required' => 'Jenis tagihan wajib dipilih.',
        ];
    }
}
