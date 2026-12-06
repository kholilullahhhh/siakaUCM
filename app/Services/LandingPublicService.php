<?php

namespace App\Services;

use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\OrganizationPeriod;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Repositories\CampusFacilityRepository;
use App\Repositories\GalleryItemRepository;
use App\Repositories\HeroSlideRepository;
use App\Repositories\LandingPageRepository;
use App\Repositories\LandingStatRepository;
use App\Repositories\NavigationItemRepository;
use App\Repositories\NewsArticleRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class LandingPublicService
{
    public function __construct(
        protected HeroSlideRepository $heroRepository,
        protected LandingStatRepository $statRepository,
        protected LandingPageRepository $pageRepository,
        protected NewsArticleRepository $newsRepository,
        protected GalleryItemRepository $galleryRepository,
        protected CampusFacilityRepository $facilityRepository,
        protected NavigationItemRepository $navigationRepository,
        protected LandingCacheService $cacheService,
        protected OrganizationChartService $chartService
    ) {}

    public function homeData(): array
    {
        return Cache::remember($this->cacheService->key('landing:home'), 300, function () {
            return [
                'slides' => $this->heroRepository->published(),
                'stats' => $this->resolvedStats(),
                'profile' => $this->pageRepository->publishedByKey('profil'),
                'sambutan' => $this->pageRepository->publishedByKey('sambutan'),
                'research' => $this->pageRepository->publishedByKey('penelitian-pengabdian'),
                'visionMission' => $this->pageRepository->publishedByKey('visi-misi'),
                'faculties' => Faculty::query()
                    ->publicActive()
                    ->with(['studyPrograms' => fn ($q) => $q->publicActive()->orderBy('name')])
                    ->orderBy('name')
                    ->get(),
                'latestNews' => $this->newsRepository->published()->take(3),
                'gallery' => $this->galleryRepository->published()->take(6),
                'facilities' => $this->facilityRepository->published()->take(4),
                'orgPeriod' => $orgPeriod = $this->chartService->activePublishedPeriod(),
                'orgLeaders' => $orgPeriod ? $this->orgLeaders($orgPeriod) : collect(),
            ];
        });
    }

    protected function orgLeaders(OrganizationPeriod $period): Collection
    {
        $queue = $this->chartService->treeForPeriod($period, true)->values();
        $leaders = collect();

        while ($queue->isNotEmpty() && $leaders->count() < 4) {
            $node = $queue->shift();
            if ($node['person'] !== null) {
                $leaders->push($node);
            }
            foreach ($node['children'] ?? [] as $child) {
                $queue->push($child);
            }
        }

        return $leaders;
    }

    public function resolvedStats(): Collection
    {
        return $this->statRepository->published()->map(function ($stat) {
            $stat->resolved_value = $stat->source_type === 'auto'
                ? $this->autoValue($stat->auto_key)
                : $stat->manual_value;

            return $stat;
        });
    }

    public function navigation(string $location): Collection
    {
        return $this->navigationRepository->publishedTree($location);
    }

    protected function autoValue(?string $key): string
    {
        $value = match ($key) {
            'students' => Student::query()->count(),
            'lecturers' => Lecturer::query()->where('is_active', true)->count(),
            'faculties' => Faculty::query()->where('is_active', true)->count(),
            'study_programs' => StudyProgram::query()->where('is_active', true)->count(),
            default => 0,
        };

        return number_format((int) $value, 0, ',', '.');
    }
}
