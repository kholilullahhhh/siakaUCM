<?php

namespace App\Http\Requests;

use App\Models\OrganizationAppointment;
use Illuminate\Validation\Rule;

class OrganizationAppointmentRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'organization_position_id' => ['required', 'integer', 'exists:organization_positions,id'],
            'organization_person_id' => ['required', 'integer', 'exists:organization_people,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(array_keys(OrganizationAppointment::STATUSES))],
            'notes' => ['nullable', 'string'],
        ];
    }
}
