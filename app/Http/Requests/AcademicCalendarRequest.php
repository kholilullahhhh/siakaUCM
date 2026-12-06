<?php

namespace App\Http\Requests;

use App\Models\AcademicCalendar;
use Illuminate\Validation\Rule;

class AcademicCalendarRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'event_type' => ['required', Rule::in(array_keys(AcademicCalendar::EVENT_TYPES))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'semester_id.required' => 'Semester wajib dipilih.',
            'semester_id.exists' => 'Semester yang dipilih tidak valid.',
            'title.required' => 'Judul agenda wajib diisi.',
            'event_type.required' => 'Jenis agenda wajib dipilih.',
            'event_type.in' => 'Jenis agenda tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
