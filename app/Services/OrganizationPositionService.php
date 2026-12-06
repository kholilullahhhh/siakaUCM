<?php

namespace App\Services;

use App\Models\OrganizationPosition;
use App\Repositories\OrganizationPositionRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationPositionService extends BaseService
{
    public function __construct(
        OrganizationPositionRepository $repository,
        protected OrganizationChartService $chartService
    ) {
        parent::__construct($repository);
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $parent = $this->chartService->validateParent(
                (int) $data['organization_period_id'],
                ! empty($data['parent_id']) ? (int) $data['parent_id'] : null
            );
            $data['level'] = $this->chartService->levelForParent($parent);

            if (empty($data['parent_id'])) {
                $data['parent_id'] = null;
            }

            $result = parent::create($data);
            app(LandingCacheService::class)->bump();

            return $result;
        });
    }

    public function update(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $position = $this->repository->find($id);
            $periodId = (int) ($data['organization_period_id'] ?? $position->organization_period_id);

            if ($periodId !== (int) $position->organization_period_id) {
                throw ValidationException::withMessages([
                    'organization_period_id' => 'Jabatan tidak dapat dipindah ke periode lain. Gunakan salin periode.',
                ]);
            }

            $parent = $this->chartService->validateParent(
                $periodId,
                ! empty($data['parent_id']) ? (int) $data['parent_id'] : null,
                $id
            );
            $data['parent_id'] = $parent?->id;
            $data['level'] = $this->chartService->levelForParent($parent);

            $result = parent::update($id, $data);
            $this->chartService->recalculateSubtreeLevels($position->fresh());
            app(LandingCacheService::class)->bump();

            return $result;
        });
    }

    public function move(int $id, ?int $newParentId, ?int $sortOrder = null): OrganizationPosition
    {
        return $this->chartService->movePosition($this->repository->find($id), $newParentId, $sortOrder);
    }

    public function delete(int $id)
    {
        $position = $this->repository->find($id);

        if ($position->children()->exists()) {
            throw ValidationException::withMessages([
                'organization_position' => 'Jabatan tidak dapat dihapus karena masih memiliki jabatan bawahan.',
            ]);
        }

        if ($position->appointments()->exists()) {
            throw ValidationException::withMessages([
                'organization_position' => 'Jabatan tidak dapat dihapus karena masih memiliki histori penugasan.',
            ]);
        }

        $result = parent::delete($id);
        app(LandingCacheService::class)->bump();

        return $result;
    }
}
