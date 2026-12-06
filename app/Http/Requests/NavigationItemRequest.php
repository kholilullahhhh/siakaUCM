<?php

namespace App\Http\Requests;

use App\Models\NavigationItem;
use Illuminate\Validation\Rule;

class NavigationItemRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', 'exists:navigation_items,id'],
            'location' => ['required', Rule::in(['header', 'footer'])],
            'label' => ['required', 'string', 'max:100'],
            'url' => ['nullable', 'string', 'max:255'],
            'route_name' => ['nullable', 'string', 'max:100'],
            'target' => ['nullable', Rule::in(['_self', '_blank'])],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(array_keys(NavigationItem::STATUSES))],
        ];
    }
}
