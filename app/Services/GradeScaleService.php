<?php

namespace App\Services;

use App\Repositories\GradeScaleRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class GradeScaleService extends BaseService
{
    public function __construct(GradeScaleRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function create(array $data)
    {
        $this->validateRange($data);

        return parent::create($data);
    }

    public function update(int $id, array $data)
    {
        $this->validateRange($data, $id);

        return parent::update($id, $data);
    }

    protected function validateRange(array $data, ?int $ignoreId = null): void
    {
        if ((float) $data['min_score'] > (float) $data['max_score']) {
            throw ValidationException::withMessages([
                'min_score' => 'Nilai minimum tidak boleh lebih besar dari nilai maksimum.',
            ]);
        }

        if (! empty($data['is_active'])
            && $this->repository->hasOverlappingActiveRange((float) $data['min_score'], (float) $data['max_score'], $ignoreId)) {
            throw ValidationException::withMessages([
                'min_score' => 'Rentang skala nilai aktif tidak boleh tumpang tindih dengan skala lain.',
            ]);
        }
    }
}
