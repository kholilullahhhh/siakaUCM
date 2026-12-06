<?php

namespace App\Http\Requests;

use App\Models\Announcement;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'audience_scope' => ['required', Rule::in(array_keys(Announcement::SCOPES))],
            'publish_start' => ['nullable', 'date'],
            'publish_end' => ['nullable', 'date', 'after_or_equal:publish_start'],
            'is_active' => ['nullable', 'boolean'],
            'target_ids' => ['nullable', 'array'],
            'target_ids.*' => ['integer'],
            'cohort_years' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul pengumuman wajib diisi.',
            'content.required' => 'Isi pengumuman wajib diisi.',
            'audience_scope.required' => 'Audiens wajib dipilih.',
            'publish_end.after_or_equal' => 'Waktu selesai tidak boleh sebelum waktu mulai.',
        ];
    }
}
