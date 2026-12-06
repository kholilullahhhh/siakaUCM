<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Repositories\GalleryCategoryRepository;
use App\Repositories\GalleryItemRepository;
use App\Services\LandingPublicService;

class PublicGalleryController extends Controller
{
    public function __construct(
        protected GalleryItemRepository $galleryRepository,
        protected GalleryCategoryRepository $categoryRepository,
        protected LandingPublicService $landingPublicService
    ) {}

    public function index()
    {
        $categoryId = request()->integer('category');

        return view('pages.public.gallery-index', [
            'items' => $this->galleryRepository->published()
                ->when($categoryId, fn ($q) => $q->where('gallery_category_id', $categoryId)),
            'categories' => $this->categoryRepository->all()->where('is_active', true),
            'selectedCategory' => $categoryId ?: null,
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }
}
