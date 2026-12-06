<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Repositories\NewsArticleRepository;
use App\Repositories\NewsCategoryRepository;
use App\Services\LandingPublicService;

class PublicNewsController extends Controller
{
    public function __construct(
        protected NewsArticleRepository $newsRepository,
        protected NewsCategoryRepository $categoryRepository,
        protected LandingPublicService $landingPublicService
    ) {}

    public function index()
    {
        $categoryId = request()->integer('category');
        $search = trim((string) request()->query('q', ''));

        return view('pages.public.news-index', [
            'articles' => $this->newsRepository->published()
                ->when($categoryId, fn ($q) => $q->where('news_category_id', $categoryId))
                ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%");
                })),
            'categories' => $this->categoryRepository->all()->where('is_active', true),
            'selectedCategory' => $categoryId ?: null,
            'search' => $search,
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }

    public function show(string $slug)
    {
        $article = NewsArticle::published()
            ->with('category')
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.public.news-show', [
            'article' => $article,
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }
}
