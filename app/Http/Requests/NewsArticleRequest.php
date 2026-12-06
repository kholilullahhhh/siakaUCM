<?php

namespace App\Http\Requests;

use App\Models\NewsArticle;
use Illuminate\Validation\Rule;

class NewsArticleRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'news_category_id' => ['nullable', 'integer', 'exists:news_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:200', Rule::unique('news_articles', 'slug')->ignore($this->route('news_article'))],
            'excerpt' => ['nullable', 'string'],
            'content' => ['required', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'thumbnail_path' => ['nullable', 'string'],
            'og_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'og_image_path' => ['nullable', 'string'],
            'author_name' => ['nullable', 'string', 'max:255'],
            'author_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::in(array_keys(NewsArticle::STATUSES))],
            'is_featured' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ];
    }
}
