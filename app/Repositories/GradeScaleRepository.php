<?php

namespace App\Repositories;

use App\Contracts\Repositories\GradeScaleRepository as GradeScaleRepositoryContract;
use App\Models\GradeScale;
use App\Support\AcademicScope;

class GradeScaleRepository extends BaseRepository implements GradeScaleRepositoryContract
{
    public function __construct(GradeScale $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->orderByDesc('min_score')->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->all();
    }

    public function hasOverlappingActiveRange(float $minScore, float $maxScore, ?int $exceptId = null): bool
    {
        $query = $this->model->newQuery()
            ->where('is_active', true)
            ->where('min_score', '<=', $maxScore)
            ->where('max_score', '>=', $minScore);

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        return $query->exists();
    }
}
