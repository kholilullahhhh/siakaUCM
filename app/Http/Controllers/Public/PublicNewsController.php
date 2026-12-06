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

        return view('pages.public.news-index', [
            'articles' => $this->newsRepository->published()
                ->when($categoryId, fn ($q) => $q->where('news_category_id', $categoryId)),
            'categories' => $this->categoryRepository->all()->where('is_active', true),
            'selectedCategory' => $categoryId ?: null,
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
