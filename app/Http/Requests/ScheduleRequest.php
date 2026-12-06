<?php

namespace App\Http\Requests;

class ScheduleRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'class_offering_id' => ['required', 'integer', 'exists:class_offerings,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/', 'after:start_time'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_offering_id.required' => 'Kelas wajib dipilih.',
            'room_id.required' => 'Ruangan wajib dipilih.',
            'day_of_week.required' => 'Hari wajib dipilih.',
            'day_of_week.between' => 'Hari harus antara Senin dan Minggu.',
            'start_time.required' => 'Waktu mulai wajib diisi.',
            'end_time.required' => 'Waktu selesai wajib diisi.',
            'end_time.after' => 'Waktu selesai harus setelah waktu mulai.',
        ];
    }
}
