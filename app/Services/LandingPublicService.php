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
            $stats = $this->resolvedStats();

            $orgPeriod = $this->chartService->activePublishedPeriod();
            $orgLeaders = $orgPeriod ? $this->orgLeaders($orgPeriod) : collect();

            return [
                'slides' => $this->heroRepository->published(),
                'stats' => $stats,
                'accreditation' => $stats->first(fn ($stat) => str_contains(strtolower($stat->label), 'akreditasi')),
                'profile' => $this->pageRepository->publishedByKey('profil'),
                'sambutan' => $this->pageRepository->publishedByKey('sambutan'),
                'research' => $this->pageRepository->publishedByKey('penelitian-pengabdian'),
                'advantages' => $this->pageRepository->publishedByKey('keunggulan'),
                'campusLife' => $this->pageRepository->publishedByKey('kehidupan-kampus'),
                'faq' => $this->pageRepository->publishedByKey('faq'),
                'visionMission' => $this->pageRepository->publishedByKey('visi-misi'),
                'faculties' => Faculty::query()
                    ->publicActive()
                    ->with(['studyPrograms' => fn ($q) => $q->publicActive()->orderBy('name')])
                    ->orderBy('name')
                    ->get(),
                'latestNews' => $this->newsRepository->published()->take(3),
                'gallery' => $this->galleryRepository->published()->take(6),
                'facilities' => $this->facilityRepository->published()->take(4),
                'orgPeriod' => $orgPeriod,
                'orgLeaders' => $orgLeaders,
                'rector' => $orgLeaders->first(fn ($node) => strtolower(trim($node['position']->position_name)) === 'rektor'),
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
        $pageRoutes = [
            'landing.profile' => 'profil',
            'landing.history' => 'sejarah',
            'landing.vision-mission' => 'visi-misi',
            'landing.about' => 'tentang',
            'landing.research' => 'penelitian-pengabdian',
        ];

        $filter = function (Collection $items) use (&$filter, $pageRoutes): Collection {
            return $items
                ->filter(function ($item) use ($pageRoutes) {
                    if ($item->route_name && isset($pageRoutes[$item->route_name])) {
                        return $this->pageRepository->publishedByKey($pageRoutes[$item->route_name]) !== null;
                    }

                    return true;
                })
                ->map(function ($item) use (&$filter) {
                    $item->setRelation('children', $filter($item->children ?? collect()));

                    return $item;
                })
                ->filter(fn ($item) => ! (! $item->route_name && ! $item->url && $item->children->isEmpty()))
                ->values();
        };

        return $filter($this->navigationRepository->publishedTree($location));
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
