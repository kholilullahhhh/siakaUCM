<?php

namespace App\Http\Requests;

use App\Models\LandingPage;
use Illuminate\Validation\Rule;

class LandingPageRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'page_key' => ['required', 'string', 'max:80', Rule::unique('landing_pages', 'page_key')->ignore($this->route('landing_page'))],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'og_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'image_path' => ['nullable', 'string'],
            'og_image_path' => ['nullable', 'string'],
            'status' => ['required', Rule::in(array_keys(LandingPage::STATUSES))],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ];
    }
}
