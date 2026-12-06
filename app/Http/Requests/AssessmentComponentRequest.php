<?php

namespace App\Http\Requests;

use App\Models\AssessmentComponent;
use Illuminate\Validation\Rule;

class AssessmentComponentRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'class_offering_id' => ['required', 'integer', 'exists:class_offerings,id'],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('assessment_components', 'name')
                    ->where(fn ($query) => $query->where('class_offering_id', $this->input('class_offering_id')))
                    ->ignore($this->route('assessment_component')),
            ],
            'type' => ['required', Rule::in(array_keys(AssessmentComponent::TYPES))],
            'weight' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'max_score' => ['required', 'numeric', 'min:0.01', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_offering_id.required' => 'Kelas wajib dipilih.',
            'name.required' => 'Nama komponen wajib diisi.',
            'name.unique' => 'Nama komponen sudah ada pada kelas ini.',
            'type.required' => 'Jenis komponen wajib dipilih.',
            'weight.required' => 'Bobot wajib diisi.',
            'weight.max' => 'Bobot maksimal 100%.',
            'max_score.required' => 'Nilai maksimal wajib diisi.',
        ];
    }
}
