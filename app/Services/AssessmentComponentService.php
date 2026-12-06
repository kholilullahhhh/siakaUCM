<?php

namespace App\Services;

use App\Models\CourseGrade;
use App\Repositories\AssessmentComponentRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class AssessmentComponentService extends BaseService
{
    public function __construct(AssessmentComponentRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function create(array $data)
    {
        $this->assertOfferingUnlocked((int) $data['class_offering_id']);
        $this->validateWeight($data);

        return parent::create($data);
    }

    public function update(int $id, array $data)
    {
        $component = $this->repository->find($id);
        $this->assertOfferingUnlocked((int) $data['class_offering_id']);
        $this->validateWeight($data, $id, (int) $component->class_offering_id);

        return parent::update($id, $data);
    }

    public function delete(int $id)
    {
        $component = $this->repository->find($id);
        $this->assertOfferingUnlocked((int) $component->class_offering_id);

        if ($component->studentAssessments()->exists()) {
            throw ValidationException::withMessages([
                'assessment_component' => 'Komponen nilai tidak dapat dihapus karena sudah memiliki nilai mahasiswa.',
            ]);
        }

        return parent::delete($id);
    }

    protected function validateWeight(array $data, ?int $ignoreId = null, ?int $currentOfferingId = null): void
    {
        $offeringId = (int) $data['class_offering_id'];

        if ($currentOfferingId !== null && $currentOfferingId !== $offeringId) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Komponen nilai tidak dapat dipindah ke kelas lain.',
            ]);
        }

        if (empty($data['is_active'])) {
            return;
        }

        $total = $this->repository->activeWeightTotal($offeringId, $ignoreId) + (float) $data['weight'];

        if (round($total, 2) > 100.00) {
            throw ValidationException::withMessages([
                'weight' => 'Total bobot komponen aktif tidak boleh melebihi 100%.',
            ]);
        }
    }

    protected function assertOfferingUnlocked(int $classOfferingId): void
    {
        $locked = CourseGrade::query()
            ->where('class_offering_id', $classOfferingId)
            ->whereIn('status', ['finalized', 'published'])
            ->exists();

        if ($locked) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Komponen nilai tidak dapat diubah karena nilai kelas sudah difinalisasi atau dipublikasi.',
            ]);
        }
    }
}
