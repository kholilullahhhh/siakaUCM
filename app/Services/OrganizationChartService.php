<?php

namespace App\Services;

use App\Models\OrganizationPeriod;
use App\Models\OrganizationPosition;
use App\Repositories\OrganizationPeriodRepository;
use App\Repositories\OrganizationPositionRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationChartService
{
    public function __construct(
        protected OrganizationPeriodRepository $periodRepository,
        protected OrganizationPositionRepository $positionRepository
    ) {}

    public function activePublishedPeriod(): ?OrganizationPeriod
    {
        return $this->periodRepository->activePublished();
    }

    public function treeForPeriod(OrganizationPeriod $period, bool $publishedOnly = false): Collection
    {
        $positions = $this->positionRepository->byPeriod($period->id, $publishedOnly);
        $byId = $positions->keyBy('id');

        if ($publishedOnly) {
            $positions = $positions->filter(function ($position) use ($byId) {
                $parentId = $position->parent_id;

                return $parentId === null || $byId->has($parentId);
            });
            $byId = $positions->keyBy('id');
        }

        $childrenByParent = $positions->groupBy(fn ($position) => $position->parent_id ?: 0);

        $build = function ($parentId) use (&$build, $childrenByParent, $publishedOnly) {
            $children = $childrenByParent->get($parentId, collect());

            return $children->map(function ($position) use (&$build, $publishedOnly) {
                $appointment = $position->appointments->first(function ($item) use ($publishedOnly) {
                    if ($publishedOnly && $item->status !== 'published') {
                        return false;
                    }

                    return $item->start_date->lte(now()->toDateString())
                        && ($item->end_date === null || $item->end_date->gte(now()->toDateString()));
                });

                return [
                    'position' => $position,
                    'person' => $appointment?->person,
                    'appointment' => $appointment,
                    'children' => $build($position->id),
                ];
            })->values();
        };

        $roots = $build(0);

        $orphans = $positions
            ->whereNotNull('parent_id')
            ->reject(fn ($position) => $byId->has($position->parent_id));

        foreach ($orphans as $orphan) {
            $roots->push([
                'position' => $orphan,
                'person' => null,
                'appointment' => null,
                'children' => $build($orphan->id),
            ]);
        }

        return $roots;
    }

    public function validateParent(int $periodId, ?int $parentId, ?int $positionId = null): ?OrganizationPosition
    {
        if ($parentId === null) {
            return null;
        }

        if ($positionId !== null && $parentId === $positionId) {
            throw ValidationException::withMessages([
                'parent_id' => 'Jabatan tidak dapat menjadi parent bagi dirinya sendiri.',
            ]);
        }

        $parent = OrganizationPosition::query()
            ->whereKey($parentId)
            ->where('organization_period_id', $periodId)
            ->first();

        if (! $parent) {
            throw ValidationException::withMessages([
                'parent_id' => 'Jabatan induk tidak valid untuk periode ini.',
            ]);
        }

        if ($positionId !== null) {
            $cursor = $parent;

            while ($cursor) {
                if ((int) $cursor->id === $positionId) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Pemilihan jabatan induk ini akan membentuk siklus hierarki.',
                    ]);
                }

                $cursor = $cursor->parent;
            }
        }

        return $parent;
    }

    public function levelForParent(?OrganizationPosition $parent): int
    {
        return $parent ? ((int) $parent->level + 1) : 0;
    }

    public function recalculateSubtreeLevels(OrganizationPosition $position): void
    {
        $children = $position->children()->get();

        foreach ($children as $child) {
            $child->update(['level' => (int) $position->level + 1]);
            $this->recalculateSubtreeLevels($child->fresh());
        }
    }

    public function movePosition(OrganizationPosition $position, ?int $newParentId, ?int $sortOrder = null): OrganizationPosition
    {
        return DB::transaction(function () use ($position, $newParentId, $sortOrder) {
            $parent = $this->validateParent($position->organization_period_id, $newParentId, $position->id);

            $updates = [
                'parent_id' => $newParentId,
                'level' => $this->levelForParent($parent),
            ];

            if ($sortOrder !== null) {
                $updates['sort_order'] = $sortOrder;
            }

            $position->update($updates);
            $position = $position->fresh();
            $this->recalculateSubtreeLevels($position);
            app(LandingCacheService::class)->bump();

            return $position->fresh(['parent', 'period']);
        });
    }

    public function copyPeriod(OrganizationPeriod $source, string $name, string $startDate, ?string $endDate, ?int $actorId = null): OrganizationPeriod
    {
        return DB::transaction(function () use ($source, $name, $startDate, $endDate, $actorId) {
            $target = OrganizationPeriod::create([
                'name' => $name,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => 'draft',
                'is_active' => false,
                'created_by' => $actorId,
            ]);

            $positions = OrganizationPosition::query()
                ->where('organization_period_id', $source->id)
                ->orderBy('level')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $idMap = [];

            foreach ($positions as $position) {
                $newParentId = $position->parent_id ? ($idMap[$position->parent_id] ?? null) : null;

                $copy = OrganizationPosition::create([
                    'organization_period_id' => $target->id,
                    'parent_id' => $newParentId,
                    'position_name' => $position->position_name,
                    'position_code' => $position->position_code,
                    'description' => $position->description,
                    'level' => $newParentId ? $position->level : 0,
                    'sort_order' => $position->sort_order,
                    'is_visible' => $position->is_visible,
                    'status' => 'draft',
                ]);

                $idMap[$position->id] = $copy->id;
            }

            app(LandingCacheService::class)->bump();

            return $target->fresh('positions');
        });
    }

    public function publishPeriod(OrganizationPeriod $period, ?int $actorId = null): OrganizationPeriod
    {
        return DB::transaction(function () use ($period) {
            OrganizationPeriod::query()
                ->whereKeyNot($period->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $period->update([
                'status' => 'published',
                'is_active' => true,
                'published_at' => now(),
            ]);

            app(LandingCacheService::class)->bump();

            return $period->fresh('positions');
        });
    }

    public function descendantsOf(int $positionId): Collection
    {
        $result = collect();
        $queue = OrganizationPosition::query()->where('parent_id', $positionId)->pluck('id')->all();

        while ($queue !== []) {
            $currentIds = array_splice($queue, 0);
            $children = OrganizationPosition::query()->whereIn('parent_id', $currentIds)->get();
            $result = $result->merge($children);
            $queue = $children->pluck('id')->all();
        }

        return $result;
    }
}
