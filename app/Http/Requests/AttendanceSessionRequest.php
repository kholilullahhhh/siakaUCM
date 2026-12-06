<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class AttendanceSessionRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'class_offering_id' => ['required', 'integer', 'exists:class_offerings,id'],
            'meeting_no' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('attendance_sessions', 'meeting_no')
                    ->where(fn ($query) => $query->where('class_offering_id', $this->input('class_offering_id')))
                    ->ignore($this->route('attendance_session')),
            ],
            'session_date' => ['required', 'date'],
            'start_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'topic' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_offering_id.required' => 'Kelas wajib dipilih.',
            'meeting_no.required' => 'Nomor pertemuan wajib diisi.',
            'meeting_no.unique' => 'Nomor pertemuan sudah digunakan pada kelas ini.',
            'session_date.required' => 'Tanggal sesi wajib diisi.',
        ];
    }
}
