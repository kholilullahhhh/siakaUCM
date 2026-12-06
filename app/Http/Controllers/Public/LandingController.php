<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\NewsArticle;
use App\Models\StudyProgram;
use App\Repositories\LandingPageRepository;
use App\Services\LandingPublicService;

class LandingController extends Controller
{
    public function __construct(
        protected LandingPublicService $landingPublicService,
        protected LandingPageRepository $pageRepository
    ) {}

    public function home()
    {
        return view('pages.public.home', [
            'data' => $this->landingPublicService->homeData(),
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }

    public function page(string $key)
    {
        $page = $this->pageRepository->publishedByKey($key);

        abort_unless($page, 404);

        return view('pages.public.page', [
            'page' => $page,
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }

    public function contact()
    {
        return view('pages.public.contact', [
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }

    public function sitemap()
    {
        $news = NewsArticle::published()->orderByDesc('published_at')->get(['slug', 'updated_at']);
        $faculties = Faculty::publicActive()->orderBy('name')->get(['slug', 'updated_at']);
        $programs = StudyProgram::publicActive()->orderBy('name')->get(['slug', 'updated_at']);

        return response()->view('pages.public.sitemap', compact('news', 'faculties', 'programs'), 200, [
            'Content-Type' => 'application/xml',
        ]);
    }
}
