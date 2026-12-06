<?php

namespace App\Services;

use App\Models\NewsArticle;
use App\Models\User;
use App\Repositories\NewsArticleRepository;
use App\Services\Concerns\PublishesLandingContent;
use Illuminate\Support\Str;

class NewsArticleService extends BaseService
{
    use PublishesLandingContent;

    public function __construct(
        NewsArticleRepository $repository,
        protected ContentSanitizerService $sanitizer
    ) {
        parent::__construct($repository);
    }

    public function create(array $data, ?int $actorId = null)
    {
        $data = $this->prepare($data, $actorId);
        $result = parent::create($data);
        app(LandingCacheService::class)->bump();

        return $result;
    }

    public function update(int $id, array $data)
    {
        if (array_key_exists('content', $data)) {
            $data['content'] = $this->sanitizer->sanitize($data['content']);
        }

        $result = parent::update($id, $data);
        app(LandingCacheService::class)->bump();

        return $result;
    }

    protected function prepare(array $data, ?int $actorId): array
    {
        $data['content'] = $this->sanitizer->sanitize($data['content'] ?? null);
        $data['author_id'] = $data['author_id'] ?? $actorId;

        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug($data['title'] ?? 'berita');
        }

        if (empty($data['author_name']) && ! empty($data['author_id'])) {
            $data['author_name'] = User::find($data['author_id'])?->name;
        }

        if (($data['status'] ?? null) === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }

    protected function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'berita';
        $slug = $base;
        $suffix = 1;

        while (NewsArticle::withTrashed()->where('slug', $slug)->exists()) {
            $suffix++;
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }
}
