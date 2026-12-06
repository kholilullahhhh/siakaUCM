<?php

namespace App\Services;

use App\Models\Course;
use App\Repositories\CurriculumCourseRepository;
use App\Repositories\CurriculumRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class CurriculumCourseService extends BaseService
{
    public function __construct(
        CurriculumCourseRepository $repository,
        protected CurriculumRepository $curriculumRepository
    ) {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function create(array $data)
    {
        $this->validateCourseProgram($data);

        return parent::create($data);
    }

    public function update(int $id, array $data)
    {
        $this->validateCourseProgram($data);

        return parent::update($id, $data);
    }

    protected function validateCourseProgram(array $data): void
    {
        $curriculum = $this->curriculumRepository->find((int) $data['curriculum_id']);
        $course = Course::findOrFail((int) $data['course_id']);

        if ($course->study_program_id !== null && (int) $course->study_program_id !== (int) $curriculum->study_program_id) {
            throw ValidationException::withMessages([
                'course_id' => 'Mata kuliah harus berasal dari program studi yang sama atau merupakan mata kuliah universitas.',
            ]);
        }
    }
}
