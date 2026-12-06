<?php

namespace App\Http\Requests;

use App\Models\Semester;
use Illuminate\Validation\Rule;

class SemesterRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('semesters', 'code')->ignore($this->route('semester')),
            ],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_keys(Semester::TYPES))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'registration_start' => ['nullable', 'date', 'required_with:registration_end'],
            'registration_end' => ['nullable', 'date', 'required_with:registration_start', 'after_or_equal:registration_start'],
            'krs_start' => ['nullable', 'date', 'required_with:krs_end', 'after_or_equal:start_date', 'before_or_equal:end_date'],
            'krs_end' => ['nullable', 'date', 'required_with:krs_start', 'after_or_equal:krs_start', 'before_or_equal:end_date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'academic_year_id.required' => 'Tahun akademik wajib dipilih.',
            'academic_year_id.exists' => 'Tahun akademik yang dipilih tidak valid.',
            'code.required' => 'Kode semester wajib diisi.',
            'code.unique' => 'Kode semester sudah digunakan.',
            'type.required' => 'Jenis semester wajib dipilih.',
            'type.in' => 'Jenis semester tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'registration_end.after_or_equal' => 'Akhir registrasi tidak boleh sebelum awal registrasi.',
            'krs_start.after_or_equal' => 'Tanggal KRS harus berada di dalam rentang semester.',
            'krs_start.before_or_equal' => 'Tanggal KRS harus berada di dalam rentang semester.',
            'krs_end.after_or_equal' => 'Akhir KRS tidak boleh sebelum awal KRS.',
            'krs_end.before_or_equal' => 'Tanggal KRS harus berada di dalam rentang semester.',
        ];
    }
}
