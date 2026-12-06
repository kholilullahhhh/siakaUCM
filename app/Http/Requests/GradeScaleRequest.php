<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class GradeScaleRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'letter' => [
                'required',
                'string',
                'max:3',
                Rule::unique('grade_scales', 'letter')->ignore($this->route('grade_scale')),
            ],
            'label' => ['nullable', 'string', 'max:50'],
            'min_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_score' => ['required', 'numeric', 'min:0', 'max:100', 'gte:min_score'],
            'grade_point' => ['required', 'numeric', 'min:0', 'max:4'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'letter.required' => 'Huruf nilai wajib diisi.',
            'letter.unique' => 'Huruf nilai sudah digunakan.',
            'min_score.required' => 'Nilai minimum wajib diisi.',
            'max_score.required' => 'Nilai maksimum wajib diisi.',
            'max_score.gte' => 'Nilai maksimum tidak boleh lebih kecil dari nilai minimum.',
            'grade_point.required' => 'Grade point wajib diisi.',
            'grade_point.max' => 'Grade point maksimal 4.',
        ];
    }
}
