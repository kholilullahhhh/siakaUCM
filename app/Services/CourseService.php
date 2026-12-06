<?php

namespace App\Services;

use App\Repositories\CourseRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class CourseService extends BaseService
{
    public function __construct(CourseRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope, bool $onlyActive = false)
    {
        return $this->repository->allForScope($scope, $onlyActive);
    }

    public function delete(int $id)
    {
        $course = $this->repository->find($id);

        if ($course->curriculumCourses()->exists()) {
            throw ValidationException::withMessages([
                'course' => 'Mata kuliah tidak dapat dihapus karena masih terhubung dengan kurikulum.',
            ]);
        }

        if ($course->prerequisites()->exists() || $course->requiredBy()->exists()) {
            throw ValidationException::withMessages([
                'course' => 'Mata kuliah tidak dapat dihapus karena masih menjadi prasyarat atau memiliki prasyarat.',
            ]);
        }

        return parent::delete($id);
    }
}
